<?php

namespace App\Services;

final class CategoryCatalogSeo
{
    private const SECTIONS = [
        'wheels' => [
            'model' => 'model-3-highland-01-2024',
            'uk' => 'diski-i-sini/diski/diski',
            'ru' => 'diski-i-siny/diski/diski',
            'heading_uk' => 'Диски та ковпаки Tesla Model 3 Highland',
            'heading_ru' => 'Диски и колпаки Tesla Model 3 Highland',
        ],
        'plate' => [
            'model' => '',
            'uk' => 'zovnisnia-furnitura/podium-nomernogo-znaka/podium-nomernogo-znaka',
            'ru' => 'naruznaia-furnitura/podium-nomernogo-znaka/podium-nomernogo-znaka',
            'heading_uk' => 'Подіуми та кронштейни номерного знака Tesla',
            'heading_ru' => 'Подиумы и кронштейны номерного знака Tesla',
        ],
        'rear_brakes' => [
            'model' => '',
            'uk' => 'galma/galmivni-diski-i-suporta/zadni-tormozni-diski-suporta-i-kolodki',
            'ru' => 'tormoza/tormoznye-diski-i-supporta/zadnie-tormoznye-diski-supporta-i-kolodki',
            'heading_uk' => 'Задні гальмівні диски, супорти та колодки Tesla',
            'heading_ru' => 'Задние тормозные диски, суппорты и колодки Tesla',
        ],
    ];

    public static function forSection(string $model, string $path, string $locale, array $translations = []): ?array
    {
        $path = CatalogPath::preferred($path, $model);
        // Use the paired catalog path for translated slugs. Never invent an alternate URL.
        $ruPath = $locale === 'ru' ? $path : CatalogPath::normalize((string) ($translations['ru'] ?? ''));
        if ($path !== '' && $model === '' && $ruPath === 'elektrika/datciki-parkovki') {
            return $locale === 'ru' ? [
                'heading' => 'Датчики парковки Tesla',
                'title' => 'Датчики парковки Tesla — купить парктроник в Киеве',
                'description' => 'Подберите датчик парковки Tesla для переднего или заднего бампера. Сравните номер детали, разъём и крепление по фото. Совместимость уточняйте по VIN.',
            ] : [
                'heading' => 'Датчики паркування Tesla',
                'title' => 'Датчики паркування Tesla — купити парктронік у Києві',
                'description' => 'Підберіть датчик паркування Tesla для переднього або заднього бампера. Звірте номер деталі, роз’єм і кріплення за фото. Сумісність уточнюйте за VIN.',
            ];
        }

        if ($path !== '' && $model === 'model-s-02-2012-03-2016'
            && $ruPath === 'upravlenie-temperaturnym-rezimom/hvac-klimaticeskaia-sistema-salona/nagrevatelnyi-element-xiter') {
            return $locale === 'ru' ? [
                'heading' => 'Отопитель салона Tesla Model S 2012–2016',
                'title' => 'Отопитель салона Tesla Model S 2012–2016 — купить хитер',
                'description' => 'Нагреватель салона Tesla Model S с февраля 2012 по март 2016 года. Перед заказом сверьте артикул и разъёмы по фото. Для обогрева батареи нужен другой узел.',
            ] : [
                'heading' => 'Обігрівач салону Tesla Model S 2012–2016',
                'title' => 'Обігрівач салону Tesla Model S 2012–2016 — купити нагрівач',
                'description' => 'Нагрівач салону Tesla Model S з лютого 2012 до березня 2016 року. Перед замовленням звірте артикул і роз’єми за фото. Для обігріву батареї потрібен інший вузол.',
            ];
        }

        foreach (self::SECTIONS as $section) {
            if ($section['model'] === $model && $section[$locale] === $path) {
                $heading = $section['heading_'.$locale];

                return [
                    'heading' => $heading,
                    'title' => $heading.($locale === 'ru' ? ' в Киеве' : ' у Києві'),
                    'description' => $heading.($locale === 'ru'
                        ? ': каталог NikolaCars, артикулы, фото и состояние деталей. Проверяйте наличие и комплектность в карточке; совместимость уточняйте по VIN.'
                        : ': каталог NikolaCars, артикули, фото та стан деталей. Перевіряйте наявність і комплектність у картці; сумісність уточнюйте за VIN.'),
                ];
            }
        }

        return null;
    }

}
