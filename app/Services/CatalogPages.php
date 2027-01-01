<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class CatalogPages
{
    private const SIZE = 24;
    private const PAGES = 4; // The storefront API accepts at most 100 products.
    private const FILL_LOCK = 75; // Catalog, category index, then a possible legacy-path retry.
    private const BROWSE_TTL = 172800;
    private const BROWSE_RESERVE = 21600;
    private const ROOT_REFRESH_AHEAD = 60;

    public const FILTERS = [
        'locale', 'model', 'model_slug', 'category', 'category_slug', 'category_path_slug',
        'q', 'sort', 'page', 'per_page',
    ];

    private static function orderVersion(string $key, ?string $fallback = null): ?string
    {
        $value = Cache::get($key);
        if (is_array($value) && ($value['storefront_order'] ?? null) === 1) {
            $value = $value['version'] ?? null;
        }

        // Previously the file contained just the unmarked version string.
        return is_string($value) ? $value : $fallback;
    }

    public static function read(SkladStorefrontClient $client, array $query, bool $json = false, ?string &$missingParent = null, bool $prepare = false): array
    {
        $query = array_intersect_key($query, array_flip(self::FILTERS));
        $query += ['page' => 1, 'per_page' => self::SIZE, 'sort' => 'newest'];
        $page = filter_var($query['page'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $grouped = $page !== false && in_array($query['per_page'], [24, '24'], true);
        if ($grouped) {
            $query['page'] = 1 + intdiv($page - 1, self::PAGES);
            $query['per_page'] = self::SIZE * self::PAGES;
        }
        ksort($query);
        $filters = $query;
        unset($filters['page']);
        // Warehouse search is case-insensitive. Keep the original request for
        // validation, and share the block, order guard and lock only for equivalent filters.
        foreach (['model', 'model_slug', 'category', 'category_slug', 'category_path_slug', 'q'] as $name) {
            if (($filters[$name] ?? '') === '') {
                unset($filters[$name]);
            }
        }
        if (isset($filters['q']) && is_string($filters['q']) && mb_strlen($filters['q'], 'UTF-8') <= 255) {
            $term = mb_strtolower(trim($filters['q']), 'UTF-8');
            if ($term !== '' && mb_strlen($term, 'UTF-8') <= 255) {
                $filters['q'] = $term;
            }
        }
        $family = 'storefront:pages:v2:'.hash('sha256', serialize($filters).Cache::get('storefront:publication:index', ''));
        $key = $family.':'.hash('sha256', serialize($query['page']));
        $versionKey = $family.':order';
        $fetch = static function (?int &$status) use ($client, $query, $versionKey, $json): array {
            $observedVersion = self::orderVersion($versionKey);
            $response = $client->catalog($query);
            $status = $response->status();
            StorefrontFill::observeStatus($status);
            $data = $response->json();
            if (in_array($response->status(), [404, 410, 422], true)) {
                // A cached miss can outlive the category index used to resolve it.
                return [
                    'missing_status' => $response->status(), 'error' => $data, 'missing_version' => $observedVersion,
                    'parent' => $client->indexedParent(
                        $query['locale'] ?? 'uk', $query['model_slug'] ?? '', $query['category_path_slug'] ?? ''
                    ),
                ];
            }
            if ($response->clientError() && $json) {
                throw new HttpResponseException(response()->json($data ?? ['message' => 'Invalid catalog request.'], $response->status()));
            }
            if (!$response->successful() || !is_array($data) || !is_array($data['products'] ?? null)
                || !is_numeric($data['pagination']['total'] ?? null)) {
                throw new RuntimeException('Warehouse catalog returned HTTP '.$response->status().'.');
            }
            $version = $data['pagination']['order_version'] ?? null;
            if (is_string($version)) {
                // Keep the order guard longer than any surviving block, even on unchanged refreshes.
                if (!Cache::put($versionKey, ['storefront_order' => 1, 'version' => $version], self::BROWSE_TTL + self::BROWSE_RESERVE + 3600)) {
                    self::writeFailed('order');
                }
            }
            return $data;
        };

        [$fresh, $ttl, $reserve] = $grouped && ($query['q'] ?? '') === ''
            ? [300, self::BROWSE_TTL, self::BROWSE_RESERVE] : [60, 300, 300];
        // An updated block invalidates older neighbours, even during an outage.
        $current = static function (bool $afterFailure = false) use ($key, $versionKey, $fresh, $ttl, $reserve, $page, $grouped, $prepare): ?array {
            $entry = Cache::get($key);
            $cached = $entry['data'] ?? null;
            $version = $cached['pagination']['order_version'] ?? null;
            if (!is_array($cached) || !is_int($entry['fresh_until'] ?? null)) {
                return CatalogTiming::miss($entry === null ? 'absent' : 'invalid');
            }
            if (isset($cached['missing_status'])) {
                return !$afterFailure && array_key_exists('missing_version', $cached) && ($entry['fresh_until'] ?? 0) > now()->timestamp
                    && self::orderVersion($versionKey) === $cached['missing_version']
                    ? $entry : CatalogTiming::miss('negative');
            }
            if (!is_array($cached['products'] ?? null) || !is_numeric($cached['pagination']['total'] ?? null)
                || ($version !== null && !is_string($version))) {
                return CatalogTiming::miss('invalid');
            }
            // Refresh only affected pre-transfer blocks, retaining the outage reserve.
            if (!$afterFailure && ($cached['_transfer_version'] ?? null) !== ProductTransfers::version()) {
                foreach ($cached['products'] as $row) {
                    if (is_array($row) && ProductTransfers::isSource($row)) {
                        return CatalogTiming::miss('invalid');
                    }
                }
            }
            // Keep the existing on-disk format and absolute expiry. Never renew a failed read.
            $age = now()->timestamp - ($entry['fresh_until'] ?? 0) + $fresh;
            if ($age < $ttl) {
                if ($afterFailure) {
                    return null;
                }
                return self::orderVersion($versionKey, $version) === $version ? $entry : CatalogTiming::miss('order_changed');
            }
            $offset = $grouped ? (($page - 1) % self::PAGES) * self::SIZE : 0;
            if ($prepare || $age >= $ttl + $reserve || !is_string($version) || $version === ''
                || !is_array($cached['products'][$offset] ?? null)
                || (!$afterFailure && Cache::get($key.':backoff') !== 'transient')) {
                return CatalogTiming::miss('expired');
            }
            return self::orderVersion($versionKey) === $version ? $entry : CatalogTiming::miss('order_changed');
        };
        $emergency = static function (?int $status, bool $waitExpired = false) use ($current, $fresh, $key, $prepare): ?array {
            // A waiter must not override a permanent error reported by the owner.
            if ($prepare || ($waitExpired && Cache::has($key.':backoff')) || ($backup = $current(true)) === null) {
                return null;
            }
            try {
                Log::info('Catalog emergency copy served.', [
                    'status' => $status, 'age_seconds' => now()->timestamp - $backup['fresh_until'] + $fresh,
                ] + ($waitExpired ? ['reason' => 'fill_timeout'] : [])
                    + ($status === 503 ? SkladStorefrontClient::failureContext() : []));
            } catch (\Throwable) {
                // Diagnostics cannot make a usable catalog unavailable.
            }
            // Local flag only. Never refresh a reserve while another worker owns the key.
            $backup['emergency'] = true;
            return $backup;
        };
        $fill = static function (?array $earlyBlock = null) use ($fetch, $key, $fresh, $ttl, $reserve, $emergency): array {
            if (Cache::has($key.':backoff')) {
                SkladStorefrontClient::markBackoff('catalog');
                throw new RuntimeException('Catalog block temporarily unavailable.');
            }
            $status = null;
            try {
                $data = $fetch($status);
            } catch (ConnectionException|RuntimeException $e) {
                $transient = $e instanceof ConnectionException || in_array($status, [408, 429], true)
                    || ($status >= 500 && $status < 600);
                if ($e instanceof HttpResponseException && !$transient) {
                    throw $e;
                }
                Cache::put($key.':backoff', $transient ? 'transient' : true, 30);
                if ($transient && ($backup = $emergency($status)) !== null) {
                    return $backup;
                }
                throw $e;
            }
            $missing = isset($data['missing_status']);
            // A speculative negative response must not replace a still-fresh root.
            if ($missing && $earlyBlock !== null) {
                Cache::put($key.':backoff', true, 30);
                return $earlyBlock;
            }
            // A stable prefix lets the pruner identify only our expired blocks
            // without loading or decoding the entire catalog response.
            $data['_transfer_version'] = ProductTransfers::version();
            $entry = ['storefront_page' => 1, 'fresh_until' => now()->getTimestamp() + ($missing ? 60 : $fresh), 'data' => $data];
            if (!Cache::put($key, $entry, $missing ? 60 : $ttl + $reserve)) {
                self::writeFailed('block');
            }
            return $entry;
        };
        // The maintenance command refreshes stale entries under the normal fill lock.
        $read = $prepare ? static function () use ($current): ?array {
            $entry = $current();
            return ($entry['fresh_until'] ?? 0) > now()->getTimestamp() ? $entry : null;
        } : $current;
        $entry = StorefrontFill::read($key, self::FILL_LOCK, $read, $fill, 'Catalog',
            onTimeout: static fn () => $emergency(null, true));
        if ($prepare && $read() === null) {
            throw new RuntimeException('Catalog block was not retained.');
        }
        // Only the first unfiltered 96-item block is refreshed ahead of expiry, on demand.
        // All other blocks retain the normal stale-while-revalidate behaviour.
        $ahead = $grouped && $query['page'] === 1 && $query['sort'] === 'newest'
            && in_array($filters['locale'] ?? null, ['uk', 'ru'], true)
            && array_keys($filters) === ['locale', 'per_page', 'sort']
            ? self::ROOT_REFRESH_AHEAD : 0;
        $due = static fn (array $block): bool => !isset($block['data']['missing_status'])
            && $block['fresh_until'] <= now()->getTimestamp() + $ahead
            && !Cache::has($key.':backoff') && !StorefrontFill::refreshPaused();
        if (!$prepare && !isset($entry['emergency']) && $due($entry)) {
            CatalogTiming::current()?->scheduled($entry['fresh_until'] > now()->timestamp);
            \Illuminate\Support\defer(static function () use ($key, $current, $fill, $due) {
                StorefrontFill::refresh($key, self::FILL_LOCK, static function () use ($current, $fill, $due) {
                    $latest = $current();
                    if ($latest !== null && $due($latest)) {
                        $fill($latest['fresh_until'] > now()->timestamp ? $latest : null);
                    }
                });
            }, 'refresh:'.$key, true);
        }
        $data = $entry['data'];
        unset($data['_transfer_version']);
        if (isset($data['missing_status'])) {
            if ($json) {
                throw new HttpResponseException(response()->json($data['error'] ?? ['message' => 'Invalid catalog request.'], $data['missing_status']));
            }
            $missingParent = $data['parent'] ?? null;
            abort(404);
        }
        if ($page === 1 && !array_filter(array_diff_key($query, array_flip(['locale', 'page', 'per_page', 'sort'])))) {
            PartsMenu::remember($query['locale'] ?? 'uk', $data);
        }
        if ($grouped) {
            $data['products'] = array_slice($data['products'], (($page - 1) % self::PAGES) * self::SIZE, self::SIZE);
            $data['pagination'] = array_replace($data['pagination'], [
                'page' => $page, 'per_page' => self::SIZE,
                'last_page' => max(1, (int) ceil($data['pagination']['total'] / self::SIZE)),
            ]);
        }
        return StorefrontPhotoFilter::clean($data);
    }

    private static function writeFailed(string $type): void
    {
        try {
            Log::warning('Catalog cache write failed.', ['type' => $type]);
        } catch (\Throwable) {
            // A logging failure must not hide a successful warehouse response.
        }
    }
}
