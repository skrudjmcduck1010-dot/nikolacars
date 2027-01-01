<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

final class FeaturedParts
{
    public static function load(SkladStorefrontClient $client, string $locale): array
    {
        try {
            return StorefrontPhotoFilter::clean(Cache::flexible(
                'home:featured-parts:'.$locale.':v3:'.ProductTransfers::version(),
                [3600, 86400],
                static function () use ($client, $locale): array {
                    $response = $client->catalog([
                        'locale' => $locale,
                        'sort' => 'newest',
                        'page' => 1,
                        'per_page' => 8,
                    ]);
                    $payload = $response->json();

                    if (! $response->successful() || ! is_array($payload)) {
                        throw new RuntimeException('Warehouse storefront returned HTTP '.$response->status().'.');
                    }

                    PartsMenu::remember($locale, $payload);
                    $products = array_values(array_filter(
                        $payload['products'] ?? [],
                        static fn (mixed $product): bool => is_array($product)
                            && ! empty($product['id'])
                            && ! empty($product['name'])
                            && !ProductTransfers::isSource($product),
                    ));

                    return array_map(static function (array $product): array {
                        $product['url_slug'] = PublicCatalogProducts::generatedSlug($product, (int) $product['id']);

                        return $product;
                    }, $products);
                },
            ));
        } catch (ConnectionException|RuntimeException $exception) {
            report($exception);

            return [];
        }
    }
}
