<?php

namespace App\Services;

use Illuminate\Support\Str;

final class PublicCatalogProducts
{
    public static function imageAlt(array $product): string
    {
        $name = trim((string) ($product['name'] ?? ''));
        $number = trim((string) ($product['part_number'] ?? ''));
        $compact = static fn (string $value): string => mb_strtolower(preg_replace('/[\s\p{Pd}]+/u', '', $value));

        if ($number === '' || str_contains($compact($name), $compact($number))) {
            return $name;
        }

        return trim($name.' '.(trim((string) ($product['display_part_number'] ?? '')) ?: $number));
    }

    public static function detail(array $productData, int $product, string $locale): array
    {
        $needsCheck = in_array($productData['availability_status'] ?? '', ['needs_check', 'price_on_request'], true);
        if ($needsCheck) {
            $productData['price_uah'] = null;
            $productData['condition'] = null;
        }
        if ($needsCheck || ($productData['availability_status'] ?? '') === 'out_of_stock') {
            $productData['quantity'] = 0;
        }
        $canonicalSegment = self::productUrlSlug($productData, $product);
        $productData['url_slug'] = $canonicalSegment;
        // Recommendations must point to available stock, including on sold pages.
        $recommendedIds = [$product];
        foreach (['similar_products', 'subcategory_products'] as $key) {
            $productData[$key] = collect($productData[$key] ?? [])
                ->filter(function ($item) use (&$recommendedIds): bool {
                    if (! is_array($item) || (int) ($item['quantity'] ?? 0) <= 0
                        || in_array($item['availability_status'] ?? '', ['sold', 'out_of_stock', 'needs_check', 'price_on_request'], true)
                        || (int) ($item['id'] ?? 0) <= 0
                        || in_array((int) $item['id'], $recommendedIds, true)) {
                        return false;
                    }
                    $recommendedIds[] = (int) $item['id'];

                    return true;
                })->values()->all();
        }

        return self::localize(ProductCatalogFacts::apply($productData, $locale), $locale);
    }

    public static function listing(array $payload, string $locale): array
    {
        $payload = self::localize($payload, $locale);
        $payload['navigation'] = CatalogNavigation::items($payload, $locale);

        return $payload;
    }

    private static function productUrlSlug(array $product, int $id): string
    {
        $urlSlug = trim((string) ($product['url_slug'] ?? ''));
        if ($urlSlug !== '') {
            return $urlSlug;
        }

        return self::generatedSlug($product, $id);
    }

    public static function generatedSlug(array $product, int $id): string
    {
        $source = trim((string) ($product['part_number'] ?? '')) ?: trim((string) ($product['sku'] ?? ''));
        $slug = Str::slug($source);

        return ($slug !== '' ? $slug : 'part').'-'.$id;
    }

    private static function localize(array $payload, string $locale): array
    {
        if (is_array($payload['selection'] ?? null)) {
            $payload['selection'] = ProductCatalogFacts::localizeCategory($payload['selection'], $locale);
        }
        if (is_array($payload['category_navigation'] ?? null)) {
            $payload['category_navigation'] = array_map(
                fn (array $node): array => ProductCatalogFacts::localizeCategory($node, $locale),
                $payload['category_navigation']
            );
        }
        foreach (['products', 'similar_products', 'subcategory_products'] as $key) {
            if (! is_array($payload[$key] ?? null)) {
                continue;
            }

            $payload[$key] = array_values(array_filter($payload[$key],
                static fn ($row): bool => !is_array($row) || !ProductTransfers::isSource($row)
            ));
            $payload[$key] = array_map(function (mixed $product) use ($locale): mixed {
                if (! is_array($product) || empty($product['id'])) {
                    return $product;
                }

                $product['url_slug'] = self::productUrlSlug($product, (int) $product['id']);

                return ProductCatalogFacts::apply($product, $locale);
            }, $payload[$key]);
        }

        return $payload;
    }
}
