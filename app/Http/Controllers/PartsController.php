<?php

namespace App\Http\Controllers;

use App\Services\ContactHours;
use App\Services\SkladStorefrontClient;
use App\Services\CatalogPath;
use App\Services\CatalogPages;
use App\Services\CatalogTiming;
use App\Services\CatalogRoute;
use App\Services\CatalogPageData;
use App\Services\ProductPageData;
use App\Services\ProductTransfers;
use App\Services\PublicCatalogProducts;
use App\Services\ProductPayloadCache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PartsController extends Controller
{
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
                return CatalogRoute::redirectTo($localeUrls[$locale], $request->query());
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

        $route = CatalogRoute::resolve($request);
        if ($route instanceof RedirectResponse) {
            return $route;
        }
        $locale = $route->locale;
        $modelSlug = $route->modelSlug;
        $categorySlug = $route->categorySlug;
        $categoryPathSlug = $route->categoryPathSlug;
        $legacySubcategoryUrl = $route->legacySubcategoryUrl;
        $legacyCategoryUrl = $route->legacyCategoryUrl;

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
            $timing = new CatalogTiming($request);
            $initialCatalog = CatalogPages::read($client, $catalogQuery, false, $parent);
            $initialCatalog = PublicCatalogProducts::listing($initialCatalog, $locale);
            $timing->catalogReady();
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
                        return CatalogRoute::redirectTo($target, $request->except('page'), 302);
                    }
                    $target = ($locale === 'ru' ? '/ru/parts/' : '/parts/')
                        .($modelSlug !== '' ? $modelSlug.'/' : '');
                    return CatalogRoute::redirectTo($target, $request->query());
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
            return CatalogRoute::redirectTo($target, $request->query());
        }

        if ($legacyCategoryUrl) {
            $targetPath = $categoryPathSlug !== ''
                ? CatalogPath::normalize($categoryPathSlug)
                : $categorySlug;
            $target = ($locale === 'ru' ? '/ru/parts/' : '/parts/').$targetPath.'/';
            return CatalogRoute::redirectTo($target, $request->query());
        }

        $lastPage = (int) ($initialCatalog['pagination']['last_page'] ?? 1);
        abort_if($page > max(1, $lastPage), 404);

        $hasCatalogFilters = $query !== ''
            || $request->has('sort')
            || $request->has('model')
            || $request->has('category');
        $data = CatalogPageData::build($route, $initialCatalog, $page, $hasCatalogFilters);
        $localeUrls = $data['localeUrls'];

        if (($categorySlug !== '' || $categoryPathSlug !== '')
            && '/'.trim($request->path(), '/').'/' !== $localeUrls[$locale]) {
            return CatalogRoute::redirectTo($localeUrls[$locale], $request->query());
        }

        return view('parts.index', $data);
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
            $payload = PublicCatalogProducts::listing(CatalogPages::read($client, $query, true), $locale);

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
        $target = ProductTransfers::resolve($productSlug);
        if ($target !== $productSlug) {
            return CatalogRoute::redirectTo(($locale === 'ru' ? '/ru/parts/' : '/parts/').$target, request()->query());
        }

        $product = ctype_digit($productSlug)
            ? (int) $productSlug
            : (preg_match('/-(\d+)$/', $productSlug, $matches) === 1 ? (int) $matches[1] : 0);
        abort_if($product <= 0, 404);

        try {
            $productData = ProductPayloadCache::read(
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

        $productData = PublicCatalogProducts::detail($productData, $product, $locale);
        $canonicalSegment = $productData['url_slug'];
        $catalogPath = $locale === 'ru' ? '/ru/parts/' : '/parts/';
        if ($productSlug !== $canonicalSegment) {
            return CatalogRoute::redirectTo($catalogPath.$canonicalSegment, request()->query());
        }

        return view('parts.show', ProductPageData::build($productData, $product, $locale, $catalogPath));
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
            $payload = $response->getData(true);
            $payload['after_hours'] = ContactHours::nextOpening() !== null;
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
