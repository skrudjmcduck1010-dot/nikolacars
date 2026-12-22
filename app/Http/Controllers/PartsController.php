<?php

namespace App\Http\Controllers;

use App\Services\SkladStorefrontClient;
use App\Services\CatalogPath;
use App\Services\CatalogPages;
use App\Services\ModelCatalogSeo;
use App\Services\CategoryCatalogSeo;
use App\Services\CatalogNavigation;
use App\Services\ProductCatalogFacts;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PartsController extends Controller
{
    private const STOREFRONT_CACHE_FRESH_SECONDS = 300;

    private const STOREFRONT_CACHE_STALE_SECONDS = 86400;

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

    public function checkout(Request $request): View
    {
        $locale = $request->route('locale') === 'ru' ? 'ru' : 'uk';
        return view('parts.checkout', [
            'locale' => $locale,
            'seoTitle' => ($locale === 'ru' ? 'Оформление заказа' : 'Оформлення замовлення').' — NikolaCars',
            'seoNoindex' => true,
            'localeUrls' => ['uk' => '/parts/checkout/', 'ru' => '/ru/parts/checkout/'],
        ]);
    }

    private function emptySection(Request $request, string $locale, string $modelSlug, string $categoryPathSlug, bool $legacySubcategoryUrl): View|RedirectResponse|null
    {
        $section = config('empty_parts_sections.'.$modelSlug);
        if ($modelSlug !== '' && is_array($section)
            && ($section[$locale][0] ?? null) === CatalogPath::normalize($categoryPathSlug)) {
            abort_if($request->integer('page', 1) > 1, 404);
            $localeUrls = [
                'uk' => '/parts/'.$modelSlug.'/'.$section['uk'][0].'/',
                'ru' => '/ru/parts/'.$modelSlug.'/'.$section['ru'][0].'/',
            ];
            if ($legacySubcategoryUrl) {
                $params = http_build_query($request->query());
                return redirect()->away(rtrim(url($localeUrls[$locale]), '/').'/'.($params !== '' ? '?'.$params : ''), 301);
            }
            $modelUrl = ($locale === 'ru' ? '/ru/parts/' : '/parts/').$modelSlug.'/';
            $heading = $section[$locale][1].' — Tesla '.$section['model'];

            return view('parts.empty_section', [
                'locale' => $locale, 'localeUrls' => $localeUrls, 'heading' => $heading,
                'seoTitle' => $heading.' | NikolaCars', 'seoNoindex' => true,
                'seoDescription' => $locale === 'ru' ? 'Сейчас нет товаров в наличии.' : 'Наразі немає товарів у наявності.',
                'modelUrl' => $modelUrl, 'parentLabel' => $section[$locale][2],
                'parentUrl' => $modelUrl.dirname($section[$locale][0]).'/',
            ]);
        }

        return null;
    }

    public function index(Request $request, SkladStorefrontClient $client): View|RedirectResponse
    {
        abort_if($this->hasArrayFilter($request->query()), 400);

        if ($request->query('cart') === 'open') {
            $queryString = http_build_query($request->except('cart'));

            return redirect()->away(rtrim($request->url(), '/').'/'.($queryString !== '' ? '?'.$queryString : '').'#cart', 301);
        }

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
            $queryString = http_build_query($request->query());

            return redirect()->away(rtrim(url($target), '/').'/'.($queryString !== '' ? '?'.$queryString : ''), 301);
        }

        if ($catalogPath !== '') {
            $pathSegments = array_values(array_filter(explode('/', $catalogPath)));
            $firstSegment = (string) ($pathSegments[0] ?? '');
            $categorySlugs = collect(self::CATEGORY_LOCALE_SLUGS)->flatten()->all();
            $categorySlugs[] = 'vysokovoltnaia-batareia';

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
            $queryString = http_build_query($request->query());

            return redirect()->away(rtrim(url($target), '/').'/'.($queryString !== '' ? '?'.$queryString : ''), 301);
        }

        $page = max(1, $request->integer('page', 1));
        $query = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'newest');
        if (! in_array($sort, ['newest', 'price_asc', 'price_desc', 'name'], true)) {
            $sort = 'newest';
        }

        $catalogQuery = array_filter([
            'locale' => $locale,
            'model_slug' => $modelSlug,
            'category_slug' => $categorySlug,
            'category_path_slug' => $categoryPathSlug,
            'q' => $query,
            'sort' => $sort,
            'page' => $page,
            'per_page' => 24,
        ], fn (mixed $value): bool => $value !== '');
        $catalogQuery = CatalogPath::expandedCatalogQuery($catalogQuery);

        try {
            $initialCatalog = CatalogPages::read($client, $catalogQuery, false, $parent);
            $initialCatalog = $this->withPublicProducts($initialCatalog, $locale);
            $initialCatalog['navigation'] = CatalogNavigation::items($initialCatalog, $locale);
        } catch (ConnectionException|RuntimeException $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                if ($exception->getStatusCode() === 404 && $categoryPathSlug !== '') {
                    $emptySection = $this->emptySection($request, $locale, $modelSlug, $categoryPathSlug, $legacySubcategoryUrl);
                    if ($emptySection !== null) {
                        return $emptySection;
                    }
                    if (isset($parent) && $parent !== CatalogPath::normalize($categoryPathSlug)) {
                        // Inventory may return. Pagination of the missing child does not apply to its parent.
                        $target = ($locale === 'ru' ? '/ru/parts/' : '/parts/').$modelSlug.'/'.$parent;
                        $queryString = http_build_query($request->except('page'));

                        return redirect()->away(rtrim(url($target), '/').'/'.($queryString !== '' ? '?'.$queryString : ''), 302);
                    }
                    $target = ($locale === 'ru' ? '/ru/parts/' : '/parts/')
                        .($modelSlug !== '' ? $modelSlug.'/' : '');
                    $queryString = http_build_query($request->query());

                    return redirect()->away(
                        rtrim(url($target), '/').'/'.($queryString !== '' ? '?'.$queryString : ''),
                        301,
                    );
                }

                throw $exception;
            }

            report($exception);
            abort(503, 'Склад временно недоступен.', ['Retry-After' => '300']);
        }

        if ($categoryPathSlug !== '' && $query === '' && (int) ($initialCatalog['pagination']['total'] ?? -1) === 0) {
            $emptySection = $this->emptySection($request, $locale, $modelSlug, $categoryPathSlug, $legacySubcategoryUrl);
            if ($emptySection !== null) {
                return $emptySection;
            }
        }

        if ($legacySubcategoryUrl) {
            $targetPath = CatalogPath::normalize($categoryPathSlug);
            $target = ($locale === 'ru' ? '/ru/parts/' : '/parts/')
                .($modelSlug !== '' ? $modelSlug.'/' : '')
                .$targetPath.'/';
            $queryString = http_build_query($request->query());

            return redirect()->away(
                rtrim(url($target), '/').'/'.($queryString !== '' ? '?'.$queryString : ''),
                301,
            );
        }

        if ($legacyCategoryUrl) {
            $targetPath = $categoryPathSlug !== ''
                ? CatalogPath::normalize($categoryPathSlug)
                : $categorySlug;
            $target = ($locale === 'ru' ? '/ru/parts/' : '/parts/').$targetPath.'/';
            $queryString = http_build_query($request->query());

            return redirect()->away(
                rtrim(url($target), '/').'/'.($queryString !== '' ? '?'.$queryString : ''),
                301,
            );
        }

        $lastPage = (int) ($initialCatalog['pagination']['last_page'] ?? 1);
        abort_if($page > max(1, $lastPage), 404);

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
        $catalogLanding = $modelLanding ?? CategoryCatalogSeo::forSection($modelSlug, $categoryPathSlug, $locale);
        if ($catalogLanding !== null) {
            $catalogTitle = $catalogLanding['heading'];
            $seoTitle = implode(' — ', array_filter([$catalogLanding['title'], $pageLabel, 'NikolaCars']));
            $seoDescription = $catalogLanding['description'].($pageLabel !== '' ? ' '.$pageLabel.'.' : '');
        }
        $hasCatalogFilters = $query !== ''
            || $request->has('sort')
            || $request->has('model')
            || $request->has('category');
        $seoNoindex = $hasCatalogFilters || in_array($categorySlug, ['ne-viznaceno', 'ne-opredeleno'], true);
        // Unclassified inventory stays noindex, but each page has its own products and language pair.
        $seoPage = $hasCatalogFilters ? 1 : $page;
        $localizedPaths = (array) ($selection['category_path_locale_slugs'] ?? []);
        // A missing translation must not redirect a valid sold-only path to the model root.
        if ($categoryPathSlug !== '' && empty($localizedPaths[$locale])) {
            $localizedPaths[$locale] = $categoryPathSlug;
        }
        $localeUrls = $this->partsLocaleUrls(
            $modelSlug,
            $categorySlug,
            $localizedPaths,
            $locale,
        );
        $seoUaAlternate = $categoryPathSlug === '' || !empty($localizedPaths['uk']);
        $seoRuAlternate = ($categoryPathSlug === '' || !empty($localizedPaths['ru']))
            && CatalogPath::hasEquivalentRussianAlternate($categoryPathSlug, $locale, $modelSlug);

        if (($categorySlug !== '' || $categoryPathSlug !== '')
            && '/'.trim($request->path(), '/').'/' !== $localeUrls[$locale]) {
            $queryString = http_build_query($request->query());

            return redirect()->away(rtrim(url($localeUrls[$locale]), '/').'/'.($queryString !== '' ? '?'.$queryString : ''), 301);
        }

        return view('parts.index', compact(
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
        ));
    }

    /** @return array{uk: string, ru: string} */
    private function partsLocaleUrls(string $modelSlug, string $categorySlug, array $categoryPathLocaleSlugs = [], string $currentLocale = 'uk'): array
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

    private function hasArrayFilter(array $query): bool
    {
        foreach (CatalogPages::FILTERS as $key) {
            if (is_array($query[$key] ?? null)) {
                return true;
            }
        }
        return false;
    }

    public function catalog(Request $request, SkladStorefrontClient $client, string $locale = 'uk'): JsonResponse
    {
        $query = ['locale' => $locale] + $request->query();
        if ($this->hasArrayFilter($query)) {
            return response()->json(['message' => $locale === 'ru'
                ? 'Укажите одно значение для каждого фильтра.'
                : 'Вкажіть одне значення для кожного фільтра.'], 422);
        }
        $query = CatalogPath::expandedCatalogQuery($query);
        try {
            $payload = $this->withPublicProducts(CatalogPages::read($client, $query, true), $locale);
            $payload['navigation'] = CatalogNavigation::items($payload, $locale);

            return response()->json($payload);
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $exception) {
            return $exception->getResponse();
        } catch (ConnectionException|RuntimeException $exception) {
            report($exception);

            return response()->json(['message' => 'Склад временно недоступен. Попробуйте немного позже.'], 503, ['Retry-After' => '300']);
        }
    }

    public function show(SkladStorefrontClient $client, string $productSlug, string $locale = 'uk'): View|RedirectResponse
    {
        $locale = $locale === 'ru' ? 'ru' : 'uk';
        $product = ctype_digit($productSlug)
            ? (int) $productSlug
            : (preg_match('/-(\d+)$/', $productSlug, $matches) === 1 ? (int) $matches[1] : 0);
        abort_if($product <= 0, 404);

        try {
            $productData = $this->cachedStorefrontPayload(
                'storefront:product:v8:'.$locale.':'.$product,
                fn (): Response => $client->product($product, $locale),
                [404, 410, 422],
            );
        } catch (ConnectionException|RuntimeException $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }

            report($exception);
            abort(503, 'Склад временно недоступен.', ['Retry-After' => '300']);
        }

        $needsCheck = ($productData['availability_status'] ?? '') === 'needs_check';
        if ($needsCheck) {
            $productData['price_uah'] = null;
            $productData['condition'] = null;
        }
        if ($needsCheck || ($productData['availability_status'] ?? '') === 'out_of_stock') {
            $productData['quantity'] = 0;
        }
        $canonicalSegment = $this->productUrlSlug($productData, $product);
        $productData['url_slug'] = $canonicalSegment;
        // Recommendations must point to available stock, including on sold pages.
        $recommendedIds = [$product];
        foreach (['similar_products', 'subcategory_products'] as $key) {
            $productData[$key] = collect($productData[$key] ?? [])
                ->filter(function ($item) use (&$recommendedIds): bool {
                    if (! is_array($item) || (int) ($item['quantity'] ?? 0) <= 0
                        || in_array($item['availability_status'] ?? '', ['sold', 'out_of_stock', 'needs_check'], true)
                        || (int) ($item['id'] ?? 0) <= 0
                        || in_array((int) $item['id'], $recommendedIds, true)) {
                        return false;
                    }
                    $recommendedIds[] = (int) $item['id'];

                    return true;
                })->values()->all();
        }
        $productData = $this->withPublicProducts(ProductCatalogFacts::apply($productData, $locale), $locale);
        $catalogPath = $locale === 'ru' ? '/ru/parts/' : '/parts/';
        if ($productSlug !== $canonicalSegment) {
            $queryString = http_build_query(request()->query());

            return redirect()->away(rtrim(url($catalogPath.$canonicalSegment), '/').'/'.($queryString !== '' ? '?'.$queryString : ''), 301);
        }

        $name = trim((string) ($productData['name'] ?? ''));
        $model = trim((string) ($productData['model'] ?? ''));
        $model = trim((string) preg_replace('/^tesla\s+/iu', '', $model));
        $vehicle = trim('Tesla '.$model);
        $article = trim((string) ($productData['part_number'] ?? ''));
        if ($article === '') {
            $article = trim((string) ($productData['sku'] ?? $productData['id'] ?? $product));
        }

        $productTitle = $name;
        if ($vehicle !== '' && mb_stripos($productTitle, $vehicle) === false) {
            $productTitle = trim($productTitle.' '.$vehicle);
        }
        $articleDisplay = $productData['display_part_number'] ?? $article;
        $articleLabel = $productData['article_label'] ?? 'Артикул';
        $seoTitle = $productTitle.' — '.$articleDisplay.' | NikolaCars';
        $partOrigin = mb_strtolower(trim((string) ($productData['part_origin'] ?? '')));
        if (in_array($partOrigin, ['оригінал', 'оригинал'], true)) {
            $seoTitle .= $locale === 'ru' ? ' — Оригинал' : ' — Оригінал';
        }
        $priceValue = (float) ($productData['price_uah'] ?? 0);
        $hasPrice = $priceValue > 0;
        $hasStock = (int) ($productData['quantity'] ?? 0) > 0;
        $isSold = ($productData['availability_status'] ?? '') === 'sold';
        if ($isSold) {
            $seoTitle = 'Продано — '.$seoTitle;
        } elseif ($needsCheck) {
            $seoTitle = $productTitle.' — '.$articleDisplay.($locale === 'ru' ? ' | Уточнить наличие' : ' | Уточнити наявність');
        } elseif (!$hasStock) {
            $seoTitle = ($locale === 'ru' ? 'Нет в наличии — ' : 'Немає в наявності — ').$seoTitle;
        }
        $price = number_format($priceValue, 0, '.', ' ');
        $priceDescription = $hasPrice
            ? $price.' грн'
            : ($locale === 'ru' ? 'цену уточняйте' : 'ціну уточнюйте');
        $availabilityDescription = $isSold
            ? ($locale === 'ru' ? 'Запчасть продана.' : 'Запчастину продано.')
            : ($hasStock
                ? ($locale === 'ru' ? 'В наличии в NikolaCars, Киев.' : 'В наявності у NikolaCars, Київ.')
                : ($locale === 'ru' ? 'Нет в наличии.' : 'Немає в наявності.'));
        $seoDescription = $productTitle.', '.mb_strtolower($articleLabel).' '.$article.' — '.$priceDescription.'. '.$availabilityDescription;
        if (! empty($productData['reviewed_fitment'])) {
            $seoDescription = $productTitle.' — '.$articleDisplay.'. '.$productData['compatibility'].'.';
        }
        if ($isSold && !empty($productData['reviewed_fitment'])) {
            $seoDescription = $availabilityDescription.' '.$seoDescription;
        } elseif ($isSold) {
            $seoDescription = $availabilityDescription.' '.$productTitle.', '.mb_strtolower($articleLabel).' '.$article.'. '
                .($locale === 'ru' ? 'Проверьте другие предложения в каталоге Tesla.' : 'Перевірте інші пропозиції в каталозі Tesla.');
        } elseif ($needsCheck) {
            $seoDescription = $productTitle.' — '.$articleDisplay.'. '.($locale === 'ru'
                ? 'Оставьте номер телефона. Менеджер NikolaCars уточнит наличие и состояние детали и перезвонит.'
                : 'Залиште номер телефону. Менеджер NikolaCars уточнить наявність і стан деталі та передзвонить.');
        } elseif (!$hasStock) {
            $seoDescription = $availabilityDescription.' '.$productTitle.' — '.$articleDisplay.'. '
                .($locale === 'ru' ? 'Подберём замену по VIN.' : 'Підберемо заміну за VIN.');
        }
        $productData['description'] = $this->generateProductDescription(
            $productData,
            $locale,
            $name,
            $vehicle,
            $article,
            $price,
            $hasPrice,
        );

        $baseUrl = 'https://nikolacars.kiev.ua';
        $productUrl = $baseUrl.$catalogPath.$canonicalSegment.'/';
        $images = collect($productData['images'] ?? [])
            ->push($productData['image_url'] ?? null)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $condition = mb_strtolower(trim((string) ($productData['condition'] ?? '')), 'UTF-8');
        $itemCondition = match (true) {
            preg_match('/(^|\s)(new|нов|нова|новая)(\s|$)/u', $condition) === 1 => 'https://schema.org/NewCondition',
            preg_match('/(used|б\/у|вживан|уживан)/u', $condition) === 1 => 'https://schema.org/UsedCondition',
            default => null,
        };
        $merchantId = $baseUrl.'/#parts-store';
        $shippingServiceId = $productUrl.'#delivery-and-returns';
        $offer = $hasPrice ? array_filter([
            '@type' => 'Offer',
            'url' => $productUrl,
            'priceCurrency' => 'UAH',
            'price' => number_format((float) ($productData['price_uah'] ?? 0), 2, '.', ''),
            'availability' => $isSold
                ? 'https://schema.org/SoldOut'
                : ((int) ($productData['quantity'] ?? 0) > 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock'),
            'itemCondition' => $itemCondition,
            'seller' => ['@type' => 'Organization', '@id' => $merchantId, 'name' => 'NikolaCars'],
            // Reference an Organization-level policy: ShippingConditions can
            // describe transit times without inventing a fixed carrier rate.
            'shippingDetails' => [
                '@type' => 'OfferShippingDetails',
                'hasShippingService' => ['@id' => $shippingServiceId],
            ],
            'hasMerchantReturnPolicy' => [
                '@type' => 'MerchantReturnPolicy',
                'applicableCountry' => 'UA',
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                'merchantReturnDays' => 14,
                'returnMethod' => [
                    'https://schema.org/ReturnByMail',
                    'https://schema.org/ReturnInStore',
                ],
                'returnFees' => 'https://schema.org/ReturnFeesCustomerResponsibility',
            ],
        ]) : null;

        $merchantSchema = $images !== [] && $offer !== null ? [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $merchantId,
            'name' => 'NikolaCars',
            'url' => $baseUrl,
            'hasShippingService' => [
                '@type' => 'ShippingService',
                '@id' => $shippingServiceId,
                'name' => $locale === 'ru' ? 'Новая почта по Украине' : 'Нова пошта по Україні',
                'description' => $locale === 'ru'
                    ? 'Доставку оплачивает клиент по тарифам Новой почты; стоимость зависит от веса, габаритов и способа получения. Подготовка заказа — от 1 до 16 часов без учёта выходных, обработка и отправка — с понедельника по пятницу. Заказы вне рабочего времени обрабатываем с 10:00 следующего рабочего дня. Ориентировочная доставка — 1–3 дня после отправки.'
                    : 'Доставку оплачує клієнт за тарифами Нової пошти; вартість залежить від ваги, габаритів і способу отримання. Підготовка замовлення — від 1 до 16 годин без урахування вихідних, обробка та відправлення — з понеділка по п’ятницю. Замовлення поза робочим часом обробляємо з 10:00 наступного робочого дня. Орієнтовна доставка — 1–3 дні після відправлення.',
                'handlingTime' => [
                    '@type' => 'ServicePeriod',
                    'businessDays' => array_map(
                        fn (string $day): string => 'https://schema.org/'.$day,
                        ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                    ),
                    'cutoffTime' => '18:00:00'.(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Kyiv')))->format('P'),
                    // Google accepts whole days, not fractional days or hours.
                    // 0–1 working days conservatively covers the stated 1–16h.
                    'duration' => [
                        '@type' => 'QuantitativeValue',
                        'minValue' => 0,
                        'maxValue' => 1,
                        'unitCode' => 'DAY',
                    ],
                ],
                'shippingConditions' => [
                    '@type' => 'ShippingConditions',
                    'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'UA'],
                    'transitTime' => [
                        '@type' => 'ServicePeriod',
                        'duration' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 1,
                            'maxValue' => 3,
                            'unitCode' => 'DAY',
                        ],
                    ],
                ],
            ],
        ] : null;
        $productSchema = $images !== [] && $offer !== null ? array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            '@id' => $productUrl.'#product',
            'mainEntityOfPage' => ['@id' => $productUrl.'#webpage'],
            'name' => $productTitle,
            'image' => $images,
            'description' => $productData['description'],
            'sku' => trim((string) ($productData['sku'] ?? '')) ?: (isset($productData['article_label']) ? (string) $product : $article),
            'mpn' => isset($productData['article_label']) ? null : (trim((string) ($productData['part_number'] ?? '')) ?: null),
            'brand' => ['@type' => 'Brand', 'name' => 'Tesla'],
            // Store category names remain visible on the page; Google receives
            // an explicit code from its taxonomy rather than a custom path.
            'category' => [
                '@type' => 'CategoryCode',
                'inCodeSet' => 'https://www.google.com/basepages/producttype/taxonomy-with-ids.en-US.txt',
                'codeValue' => '5613',
            ],
            'offers' => $offer,
        ]) : null;

        $breadcrumbItems = [[
            '@type' => 'ListItem',
            'position' => 1,
            'name' => $locale === 'ru' ? 'Запчасти Tesla' : 'Запчастини Tesla',
            'item' => $baseUrl.$catalogPath,
        ]];
        $modelSlug = trim((string) ($productData['model_slug'] ?? ''));
        if ($modelSlug !== '') {
            $breadcrumbItems[] = [
                '@type' => 'ListItem',
                'position' => count($breadcrumbItems) + 1,
                'name' => (string) ($productData['catalog_model'] ?? $productData['model'] ?? ''),
                'item' => $baseUrl.$catalogPath.$modelSlug.'/',
            ];
        }
        $categorySlug = trim((string) ($productData['category_slug'] ?? ''));
        $categoryBreadcrumbs = collect($productData['category_breadcrumbs'] ?? [])
            ->filter(fn (mixed $breadcrumb): bool => is_array($breadcrumb)
                && trim((string) ($breadcrumb['label'] ?? '')) !== ''
                && trim((string) ($breadcrumb['slug'] ?? '')) !== '')
            ->values();
        if ($categoryBreadcrumbs->isEmpty() && $categorySlug !== '') {
            $categoryBreadcrumbs = collect([[
                'label' => (string) ($productData['category'] ?? ''),
                'slug' => $categorySlug,
            ]]);
        }
        foreach ($categoryBreadcrumbs as $index => $breadcrumb) {
            $slug = trim((string) $breadcrumb['slug']);
            $slug = CatalogPath::localized($slug, $locale);
            $path = CatalogPath::preferred($slug, $modelSlug);
            $categoryPath = $index === 0
                ? ($modelSlug !== '' ? $modelSlug.'/'.$slug.'/' : $slug.'/')
                : ($modelSlug !== '' ? $modelSlug.'/'.$path.'/' : $path.'/');
            if (end($breadcrumbItems)['item'] === $baseUrl.$catalogPath.$categoryPath) {
                continue;
            }
            $breadcrumbItems[] = [
                '@type' => 'ListItem',
                'position' => count($breadcrumbItems) + 1,
                'name' => (string) $breadcrumb['label'],
                'item' => $baseUrl.$catalogPath.$categoryPath,
            ];
        }
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => count($breadcrumbItems) + 1,
            'name' => $name,
            'item' => $productUrl,
        ];

        return view('parts.show', [
            'locale' => $locale,
            'product' => $productData,
            'localeUrls' => [
                'uk' => '/parts/'.$canonicalSegment.'/',
                'ru' => '/ru/parts/'.$canonicalSegment.'/',
            ],
            'seoTitle' => $seoTitle,
            'seoDescription' => $seoDescription,
            'seoImage' => $images[0] ?? null,
            'seoStructuredData' => array_values(array_filter([
                $productSchema,
                $images !== [] ? array_filter([
                    '@context' => 'https://schema.org',
                    '@type' => 'WebPage',
                    '@id' => $productUrl.'#webpage',
                    'url' => $productUrl,
                    'primaryImageOfPage' => $images[0],
                    'mainEntity' => $productSchema !== null ? ['@id' => $productUrl.'#product'] : null,
                ]) : null,
                $merchantSchema,
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => $breadcrumbItems,
                ],
            ])),
        ]);
    }

    protected function productUrlSlug(array $product, int $id): string
    {
        $urlSlug = trim((string) ($product['url_slug'] ?? ''));
        if ($urlSlug !== '') {
            return $urlSlug;
        }

        $source = trim((string) ($product['part_number'] ?? '')) ?: trim((string) ($product['sku'] ?? ''));
        $slug = Str::slug($source);

        return ($slug !== '' ? $slug : 'part').'-'.$id;
    }

    protected function withPublicProducts(array $payload, string $locale): array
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

            $payload[$key] = array_map(function (mixed $product) use ($locale): mixed {
                if (! is_array($product) || empty($product['id'])) {
                    return $product;
                }

                $product['url_slug'] = $this->productUrlSlug($product, (int) $product['id']);

                return ProductCatalogFacts::apply($product, $locale);
            }, $payload[$key]);
        }

        return $payload;
    }

    /**
     * Cache read-only storefront responses so crawlers do not trigger a remote
     * warehouse request for every catalog and product page view.
     *
     * @param  callable(): Response  $fetch
     * @param  list<int>  $notFoundStatuses
     */
    private function cachedStorefrontPayload(string $cacheKey, callable $fetch, array $notFoundStatuses = [404]): array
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

    protected function generateProductDescription(
        array $product,
        string $locale,
        string $name,
        string $vehicle,
        string $article,
        string $price,
        bool $hasPrice,
    ): string {
        $category = trim((string) ($product['category_path'] ?? $product['category'] ?? ''));
        $compatibility = trim((string) ($product['compatibility'] ?? ''));
        $condition = $this->localizedProductAttribute((string) ($product['condition'] ?? ''), $locale, 'condition');
        $color = $this->localizedProductAttribute((string) ($product['color'] ?? ''), $locale, 'color');
        $quantity = max(0, (int) ($product['quantity'] ?? 0));
        $isSold = ($product['availability_status'] ?? '') === 'sold';
        $compactArticle = preg_replace('/[^\p{L}\p{N}]+/u', '', $article) ?: $article;
        $articleLabel = $product['article_label'] ?? 'Артикул';

        if ($locale === 'ru') {
            $details = [
                $name.' — запчасть для '.$vehicle.'.',
                $articleLabel.': '.$article.($compactArticle !== $article ? ' ('.$compactArticle.')' : '').'.',
            ];
            if ($category !== '') {
                $details[] = 'Категория: '.$category.'.';
            }
            if ($compatibility !== '') {
                $details[] = 'Совместимость: '.$compatibility.'.';
            }
            if ($condition !== '') {
                $details[] = 'Состояние: '.$condition.'.';
            }
            if ($color !== '') {
                $details[] = 'Цвет: '.$color.'.';
            }

            if (($product['availability_status'] ?? '') === 'needs_check') {
                return implode(' ', $details);
            }
            if (!$isSold && $quantity === 0) {
                return implode(' ', $details)."\n\n".'Этой детали нет в наличии. Для подбора замены сообщите VIN автомобиля и артикул детали.';
            }
            $availability = $isSold
                ? 'Эта запчасть продана. Посмотрите похожие запчасти в каталоге.'
                : 'Запчасть в наличии на складе NikolaCars: '.$quantity.' шт.';

            $priceSentence = $isSold && $hasPrice
                ? 'Последняя указанная цена — '.$price.' грн.'
                : ($hasPrice
                    ? 'Купить запчасть можно по цене '.$price.' грн.'
                    : 'Цену запчасти уточняйте у менеджера NikolaCars.');

            return implode(' ', $details)."\n\n".$availability.' '.$priceSentence.' Перед заказом сверьте артикул и совместимость детали с вашим автомобилем Tesla.';
        }

        $details = [
            $name.' — запчастина для '.$vehicle.'.',
            $articleLabel.': '.$article.($compactArticle !== $article ? ' ('.$compactArticle.')' : '').'.',
        ];
        if ($category !== '') {
            $details[] = 'Категорія: '.$category.'.';
        }
        if ($compatibility !== '') {
            $details[] = 'Сумісність: '.$compatibility.'.';
        }
        if ($condition !== '') {
            $details[] = 'Стан: '.$condition.'.';
        }
        if ($color !== '') {
            $details[] = 'Колір: '.$color.'.';
        }

        if (($product['availability_status'] ?? '') === 'needs_check') {
            return implode(' ', $details);
        }
        if (!$isSold && $quantity === 0) {
            return implode(' ', $details)."\n\n".'Цієї деталі немає в наявності. Для підбору заміни повідомте VIN автомобіля та артикул деталі.';
        }
        $availability = $isSold
            ? 'Цю запчастину продано. Перегляньте схожі запчастини в каталозі.'
            : 'Запчастина є в наявності на складі NikolaCars: '.$quantity.' шт.';

        $priceSentence = $isSold && $hasPrice
            ? 'Остання вказана ціна — '.$price.' грн.'
            : ($hasPrice
                ? 'Купити запчастину можна за ціною '.$price.' грн.'
                : 'Ціну запчастини уточнюйте у менеджера NikolaCars.');

        return implode(' ', $details)."\n\n".$availability.' '.$priceSentence.' Перед замовленням звірте артикул і сумісність деталі з вашим автомобілем Tesla.';
    }

    protected function localizedProductAttribute(string $value, string $locale, string $attribute): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        if ($value === '' || $locale === 'ru') {
            return $value;
        }

        $translations = $attribute === 'condition'
            ? [
                'new' => 'нова',
                'новая' => 'нова',
                'новый' => 'новий',
                'used' => 'вживана',
                'б/у' => 'вживана',
            ]
            : [
                'black' => 'чорний',
                'черный' => 'чорний',
                'чёрный' => 'чорний',
                'white' => 'білий',
                'белый' => 'білий',
                'red' => 'червоний',
                'красный' => 'червоний',
                'blue' => 'синій',
                'синий' => 'синій',
                'grey' => 'сірий',
                'gray' => 'сірий',
                'серый' => 'сірий',
                'silver' => 'сріблястий',
                'серебристый' => 'сріблястий',
                'green' => 'зелений',
                'зеленый' => 'зелений',
                'brown' => 'коричневий',
                'коричневый' => 'коричневий',
                'beige' => 'бежевий',
                'бежевый' => 'бежевий',
                'yellow' => 'жовтий',
                'желтый' => 'жовтий',
                'orange' => 'помаранчевий',
                'оранжевый' => 'помаранчевий',
            ];

        return strtr($value, $translations);
    }

    public function cities(Request $request, SkladStorefrontClient $client): JsonResponse
    {
        return $this->proxy(fn () => $client->cities($request->query()));
    }

    public function warehouses(Request $request, SkladStorefrontClient $client): JsonResponse
    {
        return $this->proxy(fn () => $client->warehouses($request->query()));
    }

    public function storeOrder(Request $request, SkladStorefrontClient $client, string $locale = 'uk'): JsonResponse
    {
        $response = $this->proxy(fn () => $client->createOrder($request->all() + ['locale' => $locale]));

        if ($response->isSuccessful()) {
            // Parts orders are processed Mon–Fri, 10:00–18:00 Kyiv time.
            $kyivTime = now('Europe/Kyiv');
            $payload = $response->getData(true);
            $payload['after_hours'] = $kyivTime->isWeekend() || $kyivTime->hour < 10 || $kyivTime->hour >= 18;
            $response->setData($payload);
        }

        return $response;
    }

    protected function proxy(callable $callback, ?callable $transform = null): JsonResponse
    {
        try {
            $response = $callback();
            $payload = $response->json();
            if (is_array($payload) && $transform !== null) {
                $payload = $transform($payload);
            }

            return response()->json(is_array($payload) ? $payload : ['message' => 'Invalid warehouse response.'], $response->status());
        } catch (ConnectionException|RuntimeException $exception) {
            report($exception);

            return response()->json(['message' => 'Склад временно недоступен. Попробуйте немного позже.'], 503);
        }
    }
}
