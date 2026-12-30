<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

final class ProductPayloadCache
{
    private const STOREFRONT_CACHE_FRESH_SECONDS = 300;

    private const STOREFRONT_CACHE_STALE_SECONDS = 86400;

    /**
     * Cache read-only storefront responses so crawlers do not trigger a remote
     * warehouse request for every product page view.
     *
     * @param  callable(): Response  $fetch
     * @param  list<int>  $notFoundStatuses
     */
    public static function read(string $cacheKey, callable $fetch, array $notFoundStatuses = [404], bool $prepare = false): array
    {
        if (preg_match('/^storefront:product:v8:(?:uk|ru):([0-9]+)$/D', $cacheKey, $match)) {
            $cacheKey .= Cache::get('storefront:publication:'.$match[1], '');
        }
        // Legacy entries have a separate creation timestamp. New entries carry
        // it alongside the payload, so one read/write suffices for fresh cards.
        $createdKey = 'illuminate:cache:flexible:created:'.$cacheKey;
        $fill = static function () use ($fetch, $notFoundStatuses, $cacheKey): array {
            if (Cache::has($cacheKey.':backoff')) {
                SkladStorefrontClient::markBackoff('product');
                throw new RuntimeException('Product temporarily unavailable.');
            }
            try {
                $response = $fetch();
                $status = $response->status();
                StorefrontFill::observeStatus($status);
                $data = $response->json();
                if (! in_array($status, $notFoundStatuses, true) && ($status < 200 || $status >= 300 || ! is_array($data))) {
                    throw new RuntimeException('Warehouse storefront returned HTTP '.$status.'.');
                }
            } catch (ConnectionException|RuntimeException $e) {
                Cache::put($cacheKey.':backoff', true, 30);
                throw $e;
            }

            $payload = ['product_created' => now()->getTimestamp(), 'status' => $status, 'data' => $data];
            Cache::put($cacheKey, $payload, in_array($status, $notFoundStatuses, true) ? 900 : self::STOREFRONT_CACHE_STALE_SECONDS);

            return $payload;
        };

        $read = static function () use ($cacheKey, $prepare): ?array {
            $entry = Cache::get($cacheKey);
            if ($prepare && ($entry['product_created'] ?? 0) + self::STOREFRONT_CACHE_FRESH_SECONDS <= now()->getTimestamp()) {
                return null;
            }
            return $entry;
        };
        $result = StorefrontFill::read($cacheKey, 35, $read, $fill, 'Product');
        if ($prepare && $read() === null) {
            throw new RuntimeException('Product was not retained.');
        }

        $needsRefresh = static fn (?array $entry): bool => (int) ($entry['product_created'] ?? Cache::get($createdKey, 0))
            + self::STOREFRONT_CACHE_FRESH_SECONDS <= now()->getTimestamp()
            && ! Cache::has($cacheKey.':backoff') && ! StorefrontFill::refreshPaused();
        if ($needsRefresh($result)) {
            // Refresh after 404 responses too, so restored inventory can return.
            \Illuminate\Support\defer(static function () use ($cacheKey, $needsRefresh, $fill) {
                StorefrontFill::refresh($cacheKey, 35, static function () use ($cacheKey, $needsRefresh, $fill) {
                    if ($needsRefresh(Cache::get($cacheKey))) {
                        $fill();
                    }
                });
            }, 'refresh:'.$cacheKey, true);
        }

        $status = (int) ($result['status'] ?? 500);
        if (in_array($status, $notFoundStatuses, true)) {
            abort(404);
        }
        if ($status < 200 || $status >= 300 || ! is_array($result['data'] ?? null)) {
            throw new RuntimeException('Warehouse storefront returned HTTP '.$status.'.');
        }

        return \App\Services\StorefrontPhotoFilter::clean($result['data']);
    }
}
