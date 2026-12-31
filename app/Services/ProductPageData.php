<?php

namespace App\Services;

final class ProductPageData
{
    public static function build(array $productData, int $product, string $locale, string $catalogPath): array
    {
        $canonicalSegment = $productData['url_slug'];
        $priceRequest = ($productData['availability_status'] ?? '') === 'price_on_request';
        $needsCheck = $priceRequest || ($productData['availability_status'] ?? '') === 'needs_check';
        $name = trim((string) ($productData['name'] ?? ''));
        $model = trim((string) ($productData['model'] ?? ''));
        $model = trim((string) preg_replace('/^tesla\s+/iu', '', $model));
        $vehicle = trim('Tesla '.$model);
        $article = trim((string) ($productData['part_number'] ?? ''));
        if ($article === '') {
            $article = trim((string) ($productData['sku'] ?? '')) ?: (string) ($productData['id'] ?? $product);
        }

        $suffix = (string) ($productData['damage_title_suffix'] ?? '');
        if ($suffix !== '' && ! str_ends_with($name, $suffix)) {
            $suffix = '';
        }
        $productTitle = $suffix === '' ? $name : rtrim(substr($name, 0, -strlen($suffix)));
        if ($vehicle !== '' && mb_stripos($productTitle, $vehicle) === false) {
            $productTitle = trim($productTitle.' '.$vehicle);
        }
        $ru = $locale === 'ru';
        $articleDisplay = trim((string) ($productData['display_part_number'] ?? '')) ?: $article;
        $identity = $productTitle;
        if ($articleDisplay !== '' && (isset($productData['article_label'])
            || ! preg_match('/(?<![\pL\pN-])'.preg_quote($articleDisplay, '/').'(?![\pL\pN-])/iu', $productTitle))) {
            $identity .= ' — '.$articleDisplay;
        }

        if ($suffix !== '') {
            $identity .= $suffix;
            $productTitle = $identity;
        }

        $priceValue = (float) ($productData['price_uah'] ?? 0);
        $price = number_format($priceValue, 0, '.', ' ');
        $hasPrice = $priceValue > 0 && ! $needsCheck;
        $hasStock = (int) ($productData['quantity'] ?? 0) > 0;
        $isSold = ($productData['availability_status'] ?? '') === 'sold';
        $status = match (true) {
            $isSold => 'Продано',
            $priceRequest => $ru ? 'Уточнить цену' : 'Уточнити ціну',
            $needsCheck => $ru ? 'Уточнить наличие' : 'Уточнити наявність',
            ! $hasStock => $ru ? 'Нет в наличии' : 'Немає в наявності',
            default => $ru ? 'В наличии' : 'В наявності',
        };
        $seoTitle = $identity.' | '.$status.' | NikolaCars';
        $fitment = ! empty($productData['reviewed_fitment'])
            ? trim((string) ($productData['compatibility'] ?? ''))
            : '';
        $origin = mb_strtolower(trim((string) ($productData['part_origin'] ?? '')));
        $original = in_array($origin, ['оригінал', 'оригинал'], true);
        $details = match (true) {
            $isSold => $ru ? 'Запчасть продана.' : 'Запчастину продано.',
            $priceRequest => $ru ? 'Уточните цену у менеджера NikolaCars.' : 'Уточніть ціну в менеджера NikolaCars.',
            $needsCheck => $ru
                ? 'Оставьте номер телефона. Менеджер NikolaCars уточнит наличие и состояние детали и перезвонит.'
                : 'Залиште номер телефону. Менеджер NikolaCars уточнить наявність і стан деталі та передзвонить.',
            ! $hasStock => $status.'. '.($ru ? 'Подберём замену по VIN.' : 'Підберемо заміну за VIN.'),
            default => ($ru ? 'В наличии в Киеве.' : 'В наявності у Києві.').' '
                .($hasPrice ? ($ru ? 'Цена ' : 'Ціна ').$price.' грн.' : ($ru ? 'Цену уточняйте.' : 'Ціну уточнюйте.')),
        };
        $condition = mb_strtolower(trim((string) ($productData['condition'] ?? '')), 'UTF-8');
        $itemCondition = match (true) {
            preg_match('/(^|\s)(new|нов|нова|новая)(\s|$)/u', $condition) === 1 => 'https://schema.org/NewCondition',
            preg_match('/(used|б\/у|вживан|уживан)/u', $condition) === 1 => 'https://schema.org/UsedCondition',
            default => null,
        };
        if ($hasStock && ! $needsCheck && ! $isSold) {
            $details .= match ($itemCondition) {
                'https://schema.org/NewCondition' => $ru ? ' Новая деталь.' : ' Нова деталь.',
                'https://schema.org/UsedCondition' => $ru ? ' Б/у.' : ' Вживана.',
                default => '',
            };
            if ($original) {
                $details .= $ru ? ' Оригинал.' : ' Оригінал.';
            }
            $details .= $ru ? ' Доставка Новой почтой по Украине.' : ' Доставка Новою поштою по Україні.';
        }
        $seoDescription = $identity.'. '.$details;
        if ($fitment !== '') {
            $seoDescription .= ' '.rtrim($fitment, '.').'.';
        } elseif ($isSold) {
            $seoDescription .= $ru ? ' Проверьте другие предложения в каталоге Tesla.' : ' Перевірте інші пропозиції в каталозі Tesla.';
        }
        $productData['description'] = ProductDescription::generate(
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
        $merchantId = $baseUrl.'/#parts-store';
        $shippingServiceId = $productUrl.'#delivery-and-returns';
        $offer = $hasPrice ? array_filter([
            '@type' => 'Offer',
            'url' => $productUrl,
            'priceCurrency' => 'UAH',
            'price' => number_format((float) ($productData['price_uah'] ?? 0), 2, '.', ''),
            'availability' => $isSold
                ? 'https://schema.org/SoldOut'
                : ($hasStock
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

        $breadcrumbItems = self::breadcrumbs($productData, $locale, $baseUrl.$catalogPath, $name, $productUrl);

        return [
            'locale' => $locale,
            'product' => $productData,
            'localeUrls' => [
                'uk' => '/parts/'.$canonicalSegment.'/',
                'ru' => '/ru/parts/'.$canonicalSegment.'/',
            ],
            'damageHeading' => $suffix !== '' ? $identity : null,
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
        ];
    }

    private static function breadcrumbs(array $productData, string $locale, string $catalogUrl, string $name, string $productUrl): array
    {
        $breadcrumbItems = [[
            '@type' => 'ListItem',
            'position' => 1,
            'name' => $locale === 'ru' ? 'Запчасти Tesla' : 'Запчастини Tesla',
            'item' => $catalogUrl,
        ]];
        $modelSlug = trim((string) ($productData['model_slug'] ?? ''));
        if ($modelSlug !== '') {
            $breadcrumbItems[] = [
                '@type' => 'ListItem',
                'position' => count($breadcrumbItems) + 1,
                'name' => (string) ($productData['catalog_model'] ?? $productData['model'] ?? ''),
                'item' => $catalogUrl.$modelSlug.'/',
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
            if (end($breadcrumbItems)['item'] === $catalogUrl.$categoryPath) {
                continue;
            }
            $breadcrumbItems[] = [
                '@type' => 'ListItem',
                'position' => count($breadcrumbItems) + 1,
                'name' => (string) $breadcrumb['label'],
                'item' => $catalogUrl.$categoryPath,
            ];
        }
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => count($breadcrumbItems) + 1,
            'name' => $name,
            'item' => $productUrl,
        ];

        return $breadcrumbItems;
    }
}
