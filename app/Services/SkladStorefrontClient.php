<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SkladStorefrontClient
{
    // Reuse the taxonomy consulted for the missing path. Never fetch a second index.
    public function indexedParent(string $locale, string $model, string $path): ?string
    {
        $segments = explode('/', CatalogPath::normalize($path));
        if ($model === '' || count($segments) < 2) {
            return null;
        }
        array_pop($segments);
        $parent = implode('/', $segments);
        $index = Cache::get(SitemapPartsIndex::CATEGORY_INDEX, []);
        $paths = $index[$locale] ?? [];
        $key = 'category_path_slug';
        if (count($segments) === 1) {
            $paths = $index['sections'][$locale] ?? [];
            $key = 'category_slug';
        }
        foreach ($paths as $row) {
            if (($row['model_slug'] ?? '') === $model && CatalogPath::normalize((string) ($row[$key] ?? '')) === $parent) {
                return CatalogPath::preferred($parent, $model);
            }
        }

        return null;
    }

    public function catalog(array $query): Response
    {
        // All three possible GETs must fit inside a single cold-fill wait.
        $deadline = hrtime(true) + 20000000000;
        $response = $this->read('catalog', $query, $deadline);
        $path = trim((string) ($query['category_path_slug'] ?? ''));
        if ($path === '' || ! in_array($response->status(), [404, 422], true)) {
            return $response;
        }
        // Known full paths have their own empty view. The catalog is still queried
        // first so returning inventory takes precedence over the historical list.
        $section = config('empty_parts_sections', [])[$query['model_slug'] ?? ''] ?? [];
        if (($section[$query['locale'] ?? 'uk'][0] ?? null) === CatalogPath::normalize($path)) {
            return $response;
        }

        // Resolve old shortened paths from the actual taxonomy, never by guessing
        // or changing warehouse categories. A valid exact path always wins.
        $paths = SitemapPartsIndex::aliases($this, $deadline);

        $matches = [];
        foreach ($paths[$query['locale'] ?? 'uk'] ?? [] as $row) {
            if (! is_array($row) || (! empty($query['model_slug']) && ($row['model_slug'] ?? '') !== $query['model_slug'])) {
                continue;
            }
            $candidate = (string) ($row['category_path_slug'] ?? '');
            if ($candidate !== '' && CatalogPath::legacyCollapsed($candidate) === CatalogPath::legacyCollapsed($path)) {
                $matches[$candidate] = true;
            }
        }

        if (count($matches) !== 1 || isset($matches[$path])) {
            return $response;
        }

        $query['category_path_slug'] = array_key_first($matches);

        return $this->read('catalog', $query, $deadline);
    }

    public function cities(array $query): Response
    {
        return $this->read('nova-poshta/cities', $query);
    }

    public function product(int $productId, string $locale): Response
    {
        return $this->read('products/'.$productId, ['locale' => $locale]);
    }

    public function seoIndex(?int $deadline = null): Response
    {
        return $this->read('seo-index', [], $deadline);
    }

    public function warehouses(array $query): Response
    {
        return $this->read('nova-poshta/warehouses', $query);
    }

    public function createOrder(array $payload): Response
    {
        return $this->request()->post($this->url('orders'), $payload);
    }

    public function createStoWebsiteRequest(array $payload): Response
    {
        return $this->request()
            ->retry(2, 200, throw: false)
            ->post($this->url('sto-website-requests'), $payload);
    }

    public function createPartsCallback(array $payload): Response
    {
        return $this->request()->post($this->url('parts-callbacks'), $payload);
    }

    protected function request(): PendingRequest
    {
        $token = trim((string) config('services.sklad_storefront.token'));
        if ($token === '') {
            throw new RuntimeException('Storefront connection is not configured.');
        }

        return Http::acceptJson()
            ->asJson()
            ->withToken($token)
            ->connectTimeout(5)
            ->timeout((int) config('services.sklad_storefront.timeout', 20));
    }

    private function read(string $path, array $query = [], ?int $deadline = null): Response
    {
        $started = hrtime(true);
        $status = null;
        $transportError = null;
        $stats = [];
        try {
            // Guzzle's default cURL handler decodes gzip but omits Accept-Encoding.
            $request = $this->request();
            if (function_exists('curl_version') && !empty(curl_version()['libz_version'])) {
                $request->withOptions(['decode_content' => 'gzip']);
            }
            if ($deadline !== null) {
                $remaining = ($deadline - hrtime(true)) / 1e9;
                if ($remaining < 0.05) {
                    throw new RuntimeException('Warehouse catalog read budget exhausted.');
                }
                $request->timeout(min($remaining, max(1, (int) config('services.sklad_storefront.timeout', 20))))
                    ->connectTimeout(min($remaining, 5));
            }
            $response = $request->get($this->url($path), $query);
            $status = $response->status();

            return $response;
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $cause = $e->getPrevious();
            if ($cause instanceof \GuzzleHttp\Exception\ConnectException) {
                $stats = $cause->getHandlerContext();
                $transportError = $stats['errno'] ?? null;
            }
            throw $e;
        } finally {
            $elapsed = hrtime(true) - $started;
            CatalogTiming::current()?->warehouseRead($elapsed);
            $duration = round($elapsed / 1_000_000);
            if ($duration >= 2000 || $status === null || $status >= 500) {
                try {
                    if (isset($response)) {
                        $stats = $response->handlerStats();
                    }
                    Log::warning('Warehouse read slow or failed.', [
                        'endpoint' => preg_replace('~/[0-9]+~', '/{id}', $path),
                        'status' => $status,
                        'transport_errno' => $transportError,
                        'page' => is_numeric($query['page'] ?? null) ? (int) $query['page'] : null,
                        'per_page' => is_numeric($query['per_page'] ?? null) ? (int) $query['per_page'] : null,
                        'duration_ms' => $duration,
                    ] + self::readTimings($stats, (string) ($response ?? null)?->header('Server-Timing')));
                } catch (\Throwable) {
                    // Logging must not turn a successful read into a failed request.
                }
            }
        }
    }

    private static function readTimings(array $stats, string $header): array
    {
        // cURL reports cumulative milestones from the start, not phase durations.
        $timings = [];
        foreach (['namelookup_time' => 'dns', 'connect_time' => 'connect',
            'appconnect_time' => 'tls', 'pretransfer_time' => 'ready',
            'starttransfer_time' => 'first_byte', 'total_time' => 'transfer'] as $key => $name) {
            if (is_numeric($stats[$key] ?? null) && $stats[$key] >= 0) {
                $timings[$name.'_ms'] = round(1000 * $stats[$key], 1);
            }
        }
        if (preg_match('/(?:^|,)\s*storefront;dur=(\d{1,8}(?:\.\d{1,6})?)\s*(?:,|$)/i', $header, $match)) {
            $timings['warehouse_php_ms'] = (float) $match[1];
        }

        return $timings;
    }

    protected function url(string $path): string
    {
        return rtrim((string) config('services.sklad_storefront.base_url'), '/').'/'.ltrim($path, '/');
    }
}
