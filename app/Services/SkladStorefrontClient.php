<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SkladStorefrontClient
{
    private const FAILURE = 'storefront.failure';

    // Internal request attributes only. Never take identifiers from incoming headers.
    public static function failureContext(?Request $request = null): array
    {
        try {
            $context = ($request ?? request())->attributes->get(self::FAILURE);
            if (!is_array($context)) {
                return [];
            }
            if (in_array($context['cache_backoff'] ?? null, ['catalog', 'product'], true)) {
                return ['cache_backoff' => $context['cache_backoff']];
            }
            $id = $context['warehouse_503_id'] ?? null;
            return is_string($id) && preg_match('/^[a-f0-9]{16}$/D', $id)
                ? ['warehouse_503_id' => $id] : [];
        } catch (\Throwable) {
            return [];
        }
    }

    public static function markBackoff(string $type): void
    {
        try {
            request()->attributes->set(self::FAILURE, ['cache_backoff' => $type]);
        } catch (\Throwable) {
            // No HTTP request is required for command-line cache preparation.
        }
    }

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
                    $extra = [];
                    if ($status === 503) {
                        try {
                            $extra['warehouse_503_id'] = bin2hex(random_bytes(8));
                            request()->attributes->set(self::FAILURE, $extra);
                        } catch (\Throwable) {
                            // Still record the upstream response if correlation is unavailable.
                        }
                        try {
                            $extra += self::unavailableDetails($response);
                        } catch (\Throwable) {
                            $extra['response_marker'] = 'inspection_failed';
                        }
                    }
                    Log::warning('Warehouse read slow or failed.', [
                        'endpoint' => preg_replace('~/[0-9]+~', '/{id}', $path),
                        'status' => $status,
                        'transport_errno' => $transportError,
                        'page' => is_numeric($query['page'] ?? null) ? (int) $query['page'] : null,
                        'per_page' => is_numeric($query['per_page'] ?? null) ? (int) $query['per_page'] : null,
                        'duration_ms' => $duration,
                    ] + self::readTimings($stats, (string) ($response ?? null)?->header('Server-Timing')) + $extra);
                } catch (\Throwable) {
                    // Logging must not turn a successful read into a failed request.
                }
            }
        }
    }

    // Record observable signals only. A proxy can replace both headers and body.
    private static function unavailableDetails(Response $response): array
    {
        $mime = strtolower(trim(explode(';', (string) $response->header('Content-Type'), 2)[0]));
        $retry = trim((string) $response->header('Retry-After'));
        $stream = $response->toPsrResponse()->getBody();
        $details = [
            'response_type' => match ($mime) {
                'application/json', 'application/problem+json' => 'json',
                'text/html' => 'html',
                'text/plain' => 'text',
                default => 'other',
            },
            'response_bytes' => $stream->getSize(),
            'retry_after_seconds' => preg_match('/^[0-9]{1,8}$/D', $retry) ? (int) $retry : null,
            'has_retry_after' => $retry !== '',
            'has_cloudflare_ray' => (string) $response->header('CF-Ray') !== '',
            'has_litespeed_header' => stripos((string) $response->header('Server'), 'LiteSpeed') !== false,
        ];
        if ($stream->isSeekable() && $stream->isReadable()) {
            $position = $stream->tell();
            try {
                $stream->rewind();
                $prefix = strtolower($stream->read(4096));
                $details['response_marker'] = match (true) {
                    str_contains($prefix, 'resource limit is reached'),
                    str_contains($prefix, 'resource limit reached') => 'resource_limit',
                    str_contains($prefix, 'maintenance') => 'maintenance',
                    str_contains($prefix, 'too many connections') => 'connection_limit',
                    str_contains($prefix, 'service unavailable') => 'service_unavailable',
                    default => 'unknown',
                };
            } finally {
                $stream->seek($position);
            }
        }

        return $details;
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
