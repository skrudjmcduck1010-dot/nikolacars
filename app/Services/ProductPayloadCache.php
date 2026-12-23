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
    public static function read(string $cacheKey, callable $fetch, array $notFoundStatuses = [404]): array
    {
        // Preserve the two-key layout used by flexible and the expired-file pruner.
        // Only an actual payload can satisfy a read. An orphan timestamp is not a hit.
        $createdKey = 'illuminate:cache:flexible:created:'.$cacheKey;
        $lockKey = $cacheKey.':cold';
        $fill = static function () use ($fetch, $notFoundStatuses, $cacheKey, $createdKey): array {
            if (Cache::has($cacheKey.':backoff')) {
                throw new RuntimeException('Product temporarily unavailable.');
            }
            try {
                $response = $fetch();
                $status = $response->status();
                $data = $response->json();
                if (! in_array($status, $notFoundStatuses, true) && ($status < 200 || $status >= 300 || ! is_array($data))) {
                    throw new RuntimeException('Warehouse storefront returned HTTP '.$status.'.');
                }
            } catch (ConnectionException|RuntimeException $e) {
                Cache::put($cacheKey.':backoff', true, 30);
                throw $e;
            }

            $payload = ['status' => $status, 'data' => $data];
            Cache::putMany([
                $cacheKey => $payload,
                $createdKey => now()->getTimestamp(),
            ], self::STOREFRONT_CACHE_STALE_SECONDS);

            return $payload;
        };

        try {
            $result = Cache::get($cacheKey) ?? Cache::lock($lockKey, 35)->block(
                20, static fn () => Cache::get($cacheKey) ?? $fill()
            );
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
            $result = Cache::get($cacheKey) ?? throw new RuntimeException('Product cache fill timed out.', 0, $e);
        }

        $needsRefresh = static fn (): bool => (int) Cache::get($createdKey, 0) + self::STOREFRONT_CACHE_FRESH_SECONDS <= now()->getTimestamp()
            && ! Cache::has($cacheKey.':backoff');
        if ($needsRefresh()) {
            // Refresh after 404 responses too, so restored inventory can return.
            \Illuminate\Support\defer(static function () use ($lockKey, $needsRefresh, $fill) {
                Cache::lock($lockKey, 35)->get(static function () use ($needsRefresh, $fill) {
                    if ($needsRefresh()) {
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
