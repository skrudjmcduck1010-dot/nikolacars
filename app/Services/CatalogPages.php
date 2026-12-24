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
        $family = 'storefront:pages:v2:'.hash('sha256', serialize($filters));
        $key = $family.':'.hash('sha256', serialize($query['page']));
        $versionKey = $family.':order';
        $fetch = static function () use ($client, $query, $versionKey, $json): array {
            $observedVersion = self::orderVersion($versionKey);
            $response = $client->catalog($query);
            StorefrontFill::observeStatus($response->status());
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
                if (!Cache::put($versionKey, ['storefront_order' => 1, 'version' => $version], self::BROWSE_TTL + 3600)) {
                    self::writeFailed('order');
                }
            }
            return $data;
        };

        // An updated block invalidates older neighbours even if their TTL has not elapsed.
        $current = static function () use ($key, $versionKey): ?array {
            $entry = Cache::get($key);
            $cached = $entry['data'] ?? null;
            $version = $cached['pagination']['order_version'] ?? null;
            if (isset($cached['missing_status'])) {
                return array_key_exists('missing_version', $cached) && ($entry['fresh_until'] ?? 0) > now()->timestamp
                    && self::orderVersion($versionKey) === $cached['missing_version']
                    ? $entry : CatalogTiming::miss('negative');
            }
            if ($cached === null) {
                return CatalogTiming::miss($entry === null ? 'absent' : 'invalid');
            }
            return self::orderVersion($versionKey, $version) === $version ? $entry : CatalogTiming::miss('order_changed');
        };
        [$fresh, $ttl] = $grouped && ($query['q'] ?? '') === '' ? [300, 86400] : [60, 300];
        $fill = static function (?array $earlyBlock = null) use ($fetch, $key, $fresh, $ttl): array {
            if (Cache::has($key.':backoff')) {
                throw new RuntimeException('Catalog block temporarily unavailable.');
            }
            try {
                $data = $fetch();
            } catch (HttpResponseException $e) {
                throw $e;
            } catch (ConnectionException|RuntimeException $e) {
                // Never replace or extend the last successful block on a failed refresh.
                Cache::put($key.':backoff', true, 30);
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
            $entry = ['storefront_page' => 1, 'fresh_until' => now()->getTimestamp() + ($missing ? 60 : $fresh), 'data' => $data];
            $retention = $ttl === 86400 ? self::BROWSE_TTL : $ttl;
            if (!Cache::put($key, $entry, $missing ? 60 : $retention)) {
                self::writeFailed('block');
            }
            return $entry;
        };
        // The maintenance command refreshes stale entries under the normal fill lock.
        $read = $prepare ? static function () use ($current): ?array {
            $entry = $current();
            return ($entry['fresh_until'] ?? 0) > now()->getTimestamp() ? $entry : null;
        } : $current;
        $entry = StorefrontFill::read($key, self::FILL_LOCK, $read, $fill, 'Catalog');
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
        if (!$prepare && $due($entry)) {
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
