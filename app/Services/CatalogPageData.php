<?php

namespace App\Services;

final class CatalogPageData
{
    // Shared by Blade cards, parts.js and the cart (including photo fallback).
    private const CARD_FIELDS = [
        'id', 'url_slug', 'name', 'model', 'sku', 'part_number', 'display_part_number',
        'availability_status', 'price_uah', 'quantity', 'images', 'image_url',
        'thumbnail_url', 'thumbnail_width', 'thumbnail_height',
    ];

    public static function build(CatalogRoute $route, array $initialCatalog, int $page, bool $hasCatalogFilters): array
    {
        $locale = $route->locale;
        $modelSlug = $route->modelSlug;
        $categorySlug = $route->categorySlug;
        $categoryPathSlug = $route->categoryPathSlug;
        $selection = $initialCatalog['selection'] ?? [];
        $baseTitle = $locale === 'ru' ? 'Запчасти Tesla' : 'Запчастини Tesla';
        $categoryName = collect($selection['category_breadcrumbs'] ?? [])->last()['label'] ?? '';
        if ($categoryName === '') {
            $categoryPath = trim((string) ($selection['category_path'] ?? ''));
            $categoryParts = preg_split('/\s*\/\s*/u', $categoryPath, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $categoryName = trim((string) (end($categoryParts) ?: ($selection['category'] ?? '')));
        }

        $modelName = trim((string) ($selection['model'] ?? ''));
        $vehicleName = $modelName !== ''
            ? 'Tesla '.trim((string) preg_replace('/^tesla\s+/iu', '', $modelName))
            : '';

        if ($categoryName !== '' && $vehicleName !== '') {
            $catalogTitle = $categoryName.' — '.$vehicleName;
        } elseif ($categoryName !== '') {
            $catalogTitle = $categoryName.' — '.$baseTitle;
        } elseif ($vehicleName !== '') {
            $catalogTitle = $baseTitle.' — '.$vehicleName;
        } else {
            $catalogTitle = $baseTitle;
        }

        $pageLabel = $page > 1 ? ($locale === 'ru' ? 'Страница '.$page : 'Сторінка '.$page) : '';
        $seoTitle = implode(' — ', array_filter([$catalogTitle, $pageLabel, 'NikolaCars']));
        $sectionName = trim(implode(' — ', array_filter([$categoryName, $vehicleName])));
        $seoDescription = $locale === 'ru'
            ? 'Оригинальные запчасти Tesla в наличии в Киеве'.($sectionName !== '' ? ': '.$sectionName : '').($page > 1 ? '. Страница '.$page : '').'.'
            : 'Оригінальні запчастини Tesla в наявності у Києві'.($sectionName !== '' ? ': '.$sectionName : '').($page > 1 ? '. Сторінка '.$page : '').'.';
        $modelLanding = $categoryName === '' && $categorySlug === '' && $categoryPathSlug === ''
            ? ModelCatalogSeo::forModel($modelSlug, $locale)
            : null;
        $catalogLanding = $modelLanding ?? CategoryCatalogSeo::forSection($modelSlug, $categoryPathSlug, $locale, (array) ($selection['category_path_locale_slugs'] ?? []));
        if ($catalogLanding !== null) {
            $catalogTitle = $catalogLanding['heading'];
            $seoTitle = implode(' — ', array_filter([$catalogLanding['title'], $pageLabel, 'NikolaCars']));
            $seoDescription = $catalogLanding['description'].($pageLabel !== '' ? ' '.$pageLabel.'.' : '');
        }
        $seoNoindex = $hasCatalogFilters || in_array($categorySlug, ['ne-viznaceno', 'ne-opredeleno'], true);
        // Unclassified inventory stays noindex, but each page has its own products and language pair.
        $seoPage = $hasCatalogFilters ? 1 : $page;
        $localizedPaths = (array) ($selection['category_path_locale_slugs'] ?? []);
        // A missing translation must not redirect a valid sold-only path to the model root.
        if ($categoryPathSlug !== '' && empty($localizedPaths[$locale])) {
            $localizedPaths[$locale] = $categoryPathSlug;
        }
        $localeUrls = CatalogRoute::localeUrls(
            $modelSlug,
            $categorySlug,
            $localizedPaths,
            $locale,
        );
        $seoUaAlternate = $categoryPathSlug === '' || ! empty($localizedPaths['uk']);
        $seoRuAlternate = ($categoryPathSlug === '' || ! empty($localizedPaths['ru']))
            && CatalogPath::hasEquivalentRussianAlternate($categoryPathSlug, $locale, $modelSlug);

        // Trim only the initial page, after navigation and SEO have been resolved.
        // The cached warehouse response and the catalog API retain the full records.
        unset($initialCatalog['category_navigation']);
        $cardKeys = array_flip(self::CARD_FIELDS);
        $initialCatalog['products'] = array_map(
            static fn (array $product): array => array_intersect_key($product, $cardKeys),
            $initialCatalog['products'] ?? [],
        );

        return compact(
            'locale',
            'modelSlug',
            'categorySlug',
            'categoryPathSlug',
            'initialCatalog',
            'catalogTitle',
            'seoTitle',
            'seoDescription',
            'seoNoindex',
            'seoPage',
            'localeUrls',
            'seoUaAlternate',
            'seoRuAlternate',
            'modelLanding',
            'catalogLanding',
        );
    }
}
