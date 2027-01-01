<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

final class SitemapPartsIndex
{
    public const CATEGORY_INDEX = 'storefront:category-path-aliases:v2';

    private const INDEX = 'sitemap:parts-index:v9';

    public const FRESH_SECONDS = 300;

    public static function aliases(SkladStorefrontClient $storefront, int $deadline): array
    {
        return self::load($storefront, true, $deadline);
    }

    private static function load(SkladStorefrontClient $storefront, bool $aliases, ?int $deadline): array
    {
        // The two projections share one fetch lock, but retain different freshness
        // windows. Never resolve a permanent redirect using the seven-day backup.
        $index = self::INDEX.Cache::get('storefront:publication:index', '');
        $key = $aliases ? self::CATEGORY_INDEX : $index;
        return StorefrontFill::read($index, 35, static fn () => Cache::get($key),
            static function () use ($storefront, $aliases, $deadline, $index): array {
                if (Cache::has(self::INDEX.':backoff')) {
                    throw new RuntimeException('SEO index temporarily unavailable.');
                }
                $shortBudget = $deadline !== null && $deadline < hrtime(true) + 1000000000;
                try {
                    $response = $deadline === null ? $storefront->seoIndex() : $storefront->seoIndex($deadline);
                } catch (ConnectionException $exception) {
                    // A nearly exhausted alias budget must not block independent sitemap requests.
                    if (!$shortBudget) {
                        Cache::put(self::INDEX.':backoff', true, 15);
                    }
                    throw $exception;
                }
                $payload = $response->json();
                if (!$response->successful() || !is_array($payload['locales'] ?? null)) {
                    Cache::put(self::INDEX.':backoff', true, 15);
                    throw new RuntimeException('Invalid warehouse SEO index, HTTP '.$response->status().'.');
                }
                $paths = [];
                foreach (['uk', 'ru'] as $locale) {
                    $paths[$locale] = $payload['locales'][$locale]['category_path_sections'] ?? [];
                    $paths['sections'][$locale] = $payload['locales'][$locale]['sections'] ?? [];
                }
                $valid = self::valid($payload);
                if ($valid) {
                    Cache::put('sitemap:parts-index:stale:v8', $payload, now()->addDays(7));
                    Cache::put($index, $payload, self::FRESH_SECONDS);
                } elseif (!$aliases) {
                    Cache::put(self::INDEX.':backoff', true, 15);
                    throw new RuntimeException('Incomplete warehouse SEO index.');
                }
                $hasPaths = is_array($payload['locales']['uk']['category_path_sections'] ?? null)
                    && is_array($payload['locales']['ru']['category_path_sections'] ?? null)
                    && is_array($paths['sections']['uk']) && is_array($paths['sections']['ru']);
                if ($hasPaths) {
                    Cache::put(self::CATEGORY_INDEX, $paths, now()->addMinutes(5));
                } elseif ($aliases) {
                    Cache::put(self::INDEX.':backoff', true, 15);
                    throw new RuntimeException('Incomplete warehouse category paths.');
                }

                return $aliases ? $paths : $payload;
            }, 'SEO index', $deadline);
    }

    public static function read(SkladStorefrontClient $storefront): array
    {
        try {
            return self::load($storefront, false, null);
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
