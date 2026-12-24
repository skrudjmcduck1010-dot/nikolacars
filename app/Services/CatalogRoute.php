<?php

namespace App\Services;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CatalogRoute
{
    private const CATEGORY_LOCALE_SLUGS = [
        ['uk' => 'ne-viznaceno', 'ru' => 'ne-opredeleno'],
        ['uk' => 'informaciino-rozvazalna-sistema', 'ru' => 'informacionno-razvlekatelnaia-sistema'],
        ['uk' => 'bezpeka-i-zaxist', 'ru' => 'bezopasnost-i-zashhita'],
        ['uk' => 'visokovoltna-batareia', 'ru' => 'vysokovoltnaia-batareia'],
        ['uk' => 'visokovoltna-sistema', 'ru' => 'vysokovoltnaia-sistema'],
        ['uk' => 'vnutrisnje-ozdoblennia', 'ru' => 'vnutrenniaia-otdelka'],
        ['uk' => 'galma', 'ru' => 'tormoza'],
        ['uk' => 'diski-i-sini', 'ru' => 'diski-i-siny'],
        ['uk' => 'elektrika', 'ru' => 'elektrika'],
        ['uk' => 'zadnii-motor', 'ru' => 'zadnii-motor'],
        ['uk' => 'zovnisnia-furnitura', 'ru' => 'naruznaia-furnitura'],
        ['uk' => 'komponenti-zakrittia', 'ru' => 'komponenty-zakrytiia'],
        ['uk' => 'krisa', 'ru' => 'krysa'],
        ['uk' => 'kuzov', 'ru' => 'kuzov'],
        ['uk' => 'panel-priladiv', 'ru' => 'pribornaia-panel'],
        ['uk' => 'perednii-motor', 'ru' => 'perednii-motor'],
        ['uk' => 'pidviska', 'ru' => 'podveska'],
        ['uk' => 'rulyovii-mexanizm', 'ru' => 'rulevoi-mexanizm'],
        ['uk' => 'sidinnia', 'ru' => 'sidenia'],
        ['uk' => 'upravlinnia-temperaturnim-rezimom', 'ru' => 'upravlenie-temperaturnym-rezimom'],
        ['uk' => 'xodova-sassi', 'ru' => 'xodovaia-sassi'],
    ];

    private function __construct(
        public readonly string $locale,
        public readonly string $modelSlug,
        public readonly string $categorySlug,
        public readonly string $categoryPathSlug,
        public readonly bool $legacySubcategoryUrl,
        public readonly bool $legacyCategoryUrl,
    ) {}

    public static function resolve(Request $request): self|RedirectResponse
    {
        $locale = $request->route('locale') === 'ru' ? 'ru' : 'uk';
        $modelSlug = (string) $request->route('modelSlug', '');
        $categorySlug = (string) $request->route('categorySlug', '');
        $categoryPathSlug = (string) $request->route('categoryPathSlug', '');
        $categoryPath = trim((string) $request->route('categoryPath', ''), '/');
        $catalogPath = trim((string) $request->route('catalogPath', ''), '/');
        $routeName = (string) $request->route()?->getName();
        $legacySubcategoryUrl = $categoryPathSlug !== ''
            && str_contains($routeName, 'subcategory');
        $legacyCategoryUrl = $categoryPath !== ''
            && str_contains($routeName, 'legacy-category');

        if ($catalogPath !== '' && CatalogPath::normalize($catalogPath) !== $catalogPath) {
            $target = ($locale === 'ru' ? '/ru/parts/' : '/parts/').CatalogPath::normalize($catalogPath).'/';

            return self::redirectTo($target, $request->query());
        }

        if ($catalogPath !== '') {
            $pathSegments = array_values(array_filter(explode('/', $catalogPath)));
            $firstSegment = (string) ($pathSegments[0] ?? '');
            $categorySlugs = collect(self::CATEGORY_LOCALE_SLUGS)->flatten()->all();

            if (in_array($firstSegment, $categorySlugs, true)) {
                if (count($pathSegments) === 1) {
                    $categorySlug = $firstSegment;
                } else {
                    $categoryPathSlug = implode('--', $pathSegments);
                }
            } else {
                $modelSlug = $firstSegment;
                $categorySegments = array_slice($pathSegments, 1);
                if (count($categorySegments) === 1) {
                    $categorySlug = $categorySegments[0];
                } elseif ($categorySegments !== []) {
                    $categoryPathSlug = implode('--', $categorySegments);
                }
            }
        }

        if ($categoryPath !== '') {
            $pathSegments = array_values(array_filter(explode('/', $categoryPath)));
            if (count($pathSegments) === 1) {
                $categorySlug = $pathSegments[0];
            } else {
                $categoryPathSlug = implode('--', $pathSegments);
            }
        }

        $canonicalModel = CatalogPath::canonicalModel($modelSlug);

        // Redirect reviewed duplicates directly, including legacy /subcategory/
        // URLs. Do not collapse repeated official taxonomy levels globally.
        $preferredCategoryPath = CatalogPath::preferred(CatalogPath::localized($categoryPathSlug, $locale), $canonicalModel);
        $preferredCategorySlug = CatalogPath::localized($categorySlug, $locale);
        if ($canonicalModel !== $modelSlug
            || ($categoryPathSlug !== '' && $preferredCategoryPath !== CatalogPath::normalize($categoryPathSlug))
            || $preferredCategorySlug !== $categorySlug) {
            $suffix = $preferredCategoryPath ?: $preferredCategorySlug;
            $target = ($locale === 'ru' ? '/ru/parts/' : '/parts/')
                .($canonicalModel !== '' ? $canonicalModel.'/' : '').$suffix;

            return self::redirectTo($target, $request->query());
        }

        return new self($locale, $modelSlug, $categorySlug, $categoryPathSlug, $legacySubcategoryUrl, $legacyCategoryUrl);
    }

    public static function redirectTo(string $path, array $query, int $status = 301): RedirectResponse
    {
        $queryString = http_build_query($query);
        $url = rtrim(url($path), '/').'/';

        return redirect()->away($url.($queryString !== '' ? '?'.$queryString : ''), $status);
    }

    /** @return array{uk: string, ru: string} */
    public static function localeUrls(string $modelSlug, string $categorySlug, array $categoryPathLocaleSlugs = [], string $currentLocale = 'uk'): array
    {
        $categoryPathLocaleSlugs = CatalogPath::equivalentLocalePaths($categoryPathLocaleSlugs, $currentLocale, $modelSlug);
        $categorySlugs = ['uk' => $categorySlug, 'ru' => $categorySlug];
        foreach (self::CATEGORY_LOCALE_SLUGS as $localizedSlugs) {
            if (in_array($categorySlug, $localizedSlugs, true)) {
                $categorySlugs = $localizedSlugs;
                break;
            }
        }

        $urls = [];
        foreach (['uk', 'ru'] as $locale) {
            $base = $locale === 'ru' ? '/ru/parts' : '/parts';
            $categoryPathSlug = trim((string) ($categoryPathLocaleSlugs[$locale] ?? ''));
            $categoryPath = CatalogPath::preferred(CatalogPath::localized($categoryPathSlug, $locale), $modelSlug);
            if ($modelSlug !== '' && $categoryPathSlug !== '') {
                $urls[$locale] = $base.'/'.$modelSlug.'/'.$categoryPath.'/';
            } elseif ($categoryPathSlug !== '') {
                $urls[$locale] = $base.'/'.$categoryPath.'/';
            } elseif ($modelSlug !== '' && $categorySlugs[$locale] !== '') {
                $urls[$locale] = $base.'/'.$modelSlug.'/'.$categorySlugs[$locale].'/';
            } elseif ($modelSlug !== '') {
                $urls[$locale] = $base.'/'.$modelSlug.'/';
            } elseif ($categorySlugs[$locale] !== '') {
                $urls[$locale] = $base.'/'.$categorySlugs[$locale].'/';
            } else {
                $urls[$locale] = $base.'/';
            }
        }

        return $urls;
    }
}
