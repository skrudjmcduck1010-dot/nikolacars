<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

final class SitemapPartsIndex
{
    public static function read(SkladStorefrontClient $storefront): array
    {
        try {
            return Cache::remember('sitemap:parts-index:v8', now()->addHour(), function () use ($storefront): array {
                $response = $storefront->seoIndex();
                $payload = $response->json();
                if (! $response->successful() || ! self::valid($payload)) {
                    throw new RuntimeException('Invalid warehouse SEO index, HTTP '.$response->status().'.');
                }

                Cache::put('sitemap:parts-index:stale:v8', $payload, now()->addDays(7));

                return $payload;
            });
        } catch (ConnectionException|RuntimeException $exception) {
            report($exception);

            foreach (['v8', 'v7', 'v6', 'v5'] as $version) {
                $backup = Cache::get('sitemap:parts-index:stale:'.$version);
                if (self::valid($backup)) {
                    return $backup;
                }
            }

            // Never cache a one-URL sitemap during an upstream outage.
            abort(503, 'Sitemap temporarily unavailable', ['Retry-After' => '300', 'Cache-Control' => 'no-store']);
        }
    }

    private static function valid(mixed $payload): bool
    {
        if (! is_array($payload['products'] ?? null) || ! $payload['products']) {
            return false;
        }
        foreach (['uk', 'ru'] as $language) {
            foreach (['models', 'categories', 'sections'] as $key) {
                if (! is_array($payload['locales'][$language][$key] ?? null) || ! $payload['locales'][$language][$key]) {
                    return false;
                }
            }
        }
        foreach ($payload['products'] as $product) {
            if (empty($product['id']) || empty($product['url_slug'])) {
                return false;
            }
        }

        return true;
    }
}
