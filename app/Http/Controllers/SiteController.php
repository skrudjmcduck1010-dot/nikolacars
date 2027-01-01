<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Services\SkladStorefrontClient;
use App\Services\CatalogPath;
use App\Services\ProductTransfers;
use App\Services\SitemapPartsIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Response;

class SiteController extends Controller
{
    private const NON_INDEXABLE_CATEGORY_SLUGS = [
        'ne-viznaceno',
        'ne-opredeleno',
    ];

    public function publication(Request $request, string $id)
    {
        $secret = trim((string) config('services.sklad_storefront.token'));
        $time = (string) $request->header('X-Publication-Time');
        $signature = (string) $request->header('X-Publication-Signature');
        abort_unless($secret !== '' && preg_match('/^[0-9]{10}$/D', $time)
            && abs(time() - (int) $time) <= 90
            && hash_equals(hash_hmac('sha256', 'publication:'.$id.':'.$time, $secret), $signature), 403);

        // Changing generations also isolates fills already running before the switch.
        // No callback into the warehouse while its worker is waiting for this response.
        $generation = ':'.bin2hex(random_bytes(12));
        abort_unless(Cache::put('storefront:publication:'.$id, $generation, now()->addDays(2))
            && Cache::put('storefront:publication:index', $generation, now()->addDays(9)), 503);

        return response()->noContent();
    }

    public function show(Request $request, ?string $path = null)
    {
        $locale = $request->route('locale') ?? 'uk';
        $path = $path ? '/'.trim($path, '/').'/' : '/';

        // Cache on path+locale for speed
        $cacheKey = "route:{$locale}:{$path}";

        return Cache::remember($cacheKey, 60, function () use ($locale, $path) {

            // Try Page first
            $page = Page::where('path', $path)->first();
            if ($page) {
                $data = $page->toViewData($locale);
                abort_if($data['noindex'] ?? false, 404); // optional: or just set meta robots noindex

                return response()->view('page', $data);
            }

            // Try Post
            $post = Post::where('path', $path)->first();
            if ($post) {
                $data = $post->toViewData($locale);

                return response()->view('post', $data);
            }

            abort(404);
        });
    }

    public function sitemap(Request $request)
    {
        $xml = Cache::rememberForever('sitemap:index:xml:v1', fn (): string => view('sitemap-index', [
            'sitemaps' => [
                'https://nikolacars.kiev.ua/sitemaps/pages.xml',
                'https://nikolacars.kiev.ua/sitemaps/parts-uk.xml',
                'https://nikolacars.kiev.ua/sitemaps/parts-ru.xml',
            ],
        ])->render());

        return $this->xmlResponse($request, $xml, 86400);
    }

    public function sitemapPages(Request $request)
    {
        $xml = Cache::remember('sitemap:pages:xml:v2', now()->addDay(), function (): string {
            $paths = [
                '/',
                '/ru/',
                '/services/',
                '/ru/services/',
                '/testimonial/',
                '/ru/testimonial/',
                '/contacts/',
                '/ru/contacts/',
                '/privacy-policy/',
                '/ru/privacy-policy/',
                '/services/tesla-service/',
                '/ru/services/tesla-service/',
                '/services/tesla-electricmotor-repair/',
                '/ru/services/tesla-electricmotor-repair/',
                '/services/tesla-battery-repair/',
                '/ru/services/tesla-battery-repair/',
                '/services/repair-tesla-door-handle/',
                '/ru/services/repair-tesla-door-handle/',
                '/services/tesla-subframe-repair/',
                '/ru/services/tesla-subframe-repair/',
                '/services/vidnovlennya-sertyfikativ-tesla/',
                '/ru/services/vidnovlennya-sertyfikativ-tesla/',
                '/services/firmware-auto/',
                '/ru/services/firmware-auto/',
                '/services/prigon-tesla-usa/',
                '/ru/services/prigon-tesla-usa/',
            ];

            foreach (config('targeted_services', []) as $service) {
                $slug = $service['slug'] ?? null;
                if ($slug && view()->exists('services.targeted.'.$slug)) {
                    $paths[] = '/services/'.$slug.'/';
                    $paths[] = '/ru/services/'.$slug.'/';
                }
            }

            return view('sitemap', ['urls' => $this->sitemapItems($paths)])->render();
        });

        return $this->xmlResponse($request, $xml, 86400);
    }

    public function sitemapParts(Request $request, string $locale, SkladStorefrontClient $storefront)
    {
        abort_unless(in_array($locale, ['uk', 'ru'], true), 404);

        // Expire the XML rather than serving a week-old response on the first
        // crawler hit. SitemapPartsIndex still falls back on upstream failure.
        $xml = Cache::remember(
            'sitemap:parts:'.$locale.':xml:v13:'.ProductTransfers::version().Cache::get('storefront:publication:index', ''),
            SitemapPartsIndex::FRESH_SECONDS,
            function () use ($locale, $storefront): string {
                $partsIndex = SitemapPartsIndex::read($storefront);
                $prefix = $locale === 'ru' ? '/ru/parts' : '/parts';
                $paths = [[$prefix, $partsIndex['updated_at'] ?? null]];
                $sections = $partsIndex['locales'][$locale] ?? [];

                foreach (($sections['models'] ?? []) as $model) {
                    if (! empty($model['slug'])) {
                        $paths[] = [$prefix.'/'.CatalogPath::canonicalModel($model['slug']), $partsIndex['updated_at'] ?? null];
                    }
                }

                foreach (($sections['categories'] ?? []) as $category) {
                    if (! empty($category['slug'])
                        && ! in_array($category['slug'], self::NON_INDEXABLE_CATEGORY_SLUGS, true)) {
                        $paths[] = [$prefix.'/'.CatalogPath::localized($category['slug'], $locale), $partsIndex['updated_at'] ?? null];
                    }
                }

                // Deep category-path combinations remain crawlable through the
                // catalog. The sitemap stays focused on products and top-level
                // model/category landing pages.
                foreach (($sections['sections'] ?? []) as $section) {
                    if (! empty($section['model_slug'])
                        && ! empty($section['category_slug'])
                        && ! in_array($section['category_slug'], self::NON_INDEXABLE_CATEGORY_SLUGS, true)) {
                        $paths[] = [
                            $prefix.'/'.CatalogPath::canonicalModel($section['model_slug']).'/'.CatalogPath::localized($section['category_slug'], $locale),
                            $partsIndex['updated_at'] ?? null,
                        ];
                    }
                }

                $products = [];
                foreach (($partsIndex['products'] ?? []) as $product) {
                    if (! empty($product['id']) && ! empty($product['url_slug'])) {
                        $slug = ProductTransfers::resolve($product['url_slug']);
                        // A cached index can contain both records or just the
                        // source. Only a real destination owns its date/images.
                        if ($slug !== $product['url_slug']) {
                            $products[$slug] ??= [$prefix.'/'.$slug];
                            continue;
                        }
                        $products[$slug] = [
                            $prefix.'/'.$slug,
                            $product['updated_at'] ?? null,
                            array_values(array_filter([$product['image_url'] ?? null])),
                        ];
                    }
                }

                return view('sitemap', ['urls' => $this->sitemapItems(array_merge($paths, $products))])->render();
            },
        );

        $response = $this->xmlResponse($request, $xml, 3600);
        $response->headers->set('Cache-Control', 'public, no-cache, must-revalidate');

        return $response;
    }

    protected function sitemapItems(array $paths): array
    {
        $base = 'https://nikolacars.kiev.ua';
        $items = [];

        foreach ($paths as $entry) {
            [$path, $lastModified, $images] = is_array($entry)
                ? [$entry[0], $entry[1] ?? null, $entry[2] ?? []]
                : [$entry, null, []];
            $path = '/'.trim((string) $path, '/');
            $url = $base.($path === '/' ? '/' : $path.'/');
            $items[$url] = array_filter([
                'loc' => $url,
                'lastmod' => $lastModified ? substr((string) $lastModified, 0, 10) : null,
                'images' => array_values(array_filter($images, static function ($image): bool {
                    if (!is_string($image) || !filter_var($image, FILTER_VALIDATE_URL)) {
                        return false;
                    }
                    $host = strtolower((string) parse_url($image, PHP_URL_HOST));
                    return parse_url($image, PHP_URL_SCHEME) === 'https'
                        && !str_ends_with($host, '.test') && !str_ends_with($host, '.local')
                        && $host !== 'localhost' && !filter_var(trim($host, '[]'), FILTER_VALIDATE_IP);
                })),
            ]);
        }

        return array_values($items);
    }

    protected function xmlResponse(Request $request, string $xml, int $maxAge)
    {
        $response = Response::make($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
        $response->setEtag(sha1($xml));
        $response->headers->set('Cache-Control', 'public, max-age='.$maxAge.', s-maxage='.$maxAge.', stale-while-revalidate=86400');
        $response->isNotModified($request);

        return $response;
    }

    public function robots(Request $request)
    {
        $txt = "User-agent: *\nAllow: /\nDisallow: /parts/api/\nDisallow: /ru/parts/api/\n\nSitemap: https://nikolacars.kiev.ua/sitemap.xml\n";

        return Response::make($txt, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
