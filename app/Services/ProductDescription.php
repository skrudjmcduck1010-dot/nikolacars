<?php

namespace App\Services;

final class ProductDescription
{
    public static function generate(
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
        $condition = self::localizedProductAttribute((string) ($product['condition'] ?? ''), $locale, 'condition');
        $color = self::localizedProductAttribute((string) ($product['color'] ?? ''), $locale, 'color');
        $quantity = max(0, (int) ($product['quantity'] ?? 0));
        $isSold = ($product['availability_status'] ?? '') === 'sold';
        $compactArticle = preg_replace('/[^\p{L}\p{N}]+/u', '', $article) ?: $article;
        $articleLabel = $product['article_label'] ?? 'Артикул';

        $ru = $locale === 'ru';
        $text = [
            'part' => $ru ? ' — запчасть для ' : ' — запчастина для ',
            'category' => $ru ? 'Категория: ' : 'Категорія: ',
            'compatibility' => $ru ? 'Совместимость: ' : 'Сумісність: ',
            'condition' => $ru ? 'Состояние: ' : 'Стан: ',
            'color' => $ru ? 'Цвет: ' : 'Колір: ',
            'unavailable' => $ru ? 'Этой детали нет в наличии. Для подбора замены сообщите VIN автомобиля и артикул детали.' : 'Цієї деталі немає в наявності. Для підбору заміни повідомте VIN автомобіля та артикул деталі.',
            'sold' => $ru ? 'Эта запчасть продана. Посмотрите похожие запчасти в каталоге.' : 'Цю запчастину продано. Перегляньте схожі запчастини в каталозі.',
            'stock' => $ru ? 'Запчасть в наличии на складе NikolaCars: ' : 'Запчастина є в наявності на складі NikolaCars: ',
            'lastPrice' => $ru ? 'Последняя указанная цена — ' : 'Остання вказана ціна — ',
            'price' => $ru ? 'Купить запчасть можно по цене ' : 'Купити запчастину можна за ціною ',
            'askPrice' => $ru ? 'Цену запчасти уточняйте у менеджера NikolaCars.' : 'Ціну запчастини уточнюйте у менеджера NikolaCars.',
            'reminder' => $ru ? ' Перед заказом сверьте артикул и совместимость детали с вашим автомобилем Tesla.' : ' Перед замовленням звірте артикул і сумісність деталі з вашим автомобілем Tesla.',
        ];

        $details = [
            $name.$text['part'].$vehicle.'.',
            $articleLabel.': '.$article.($compactArticle !== $article ? ' ('.$compactArticle.')' : '').'.',
        ];
        if ($category !== '') {
            $details[] = $text['category'].$category.'.';
        }
        if ($compatibility !== '') {
            $details[] = $text['compatibility'].$compatibility.'.';
        }
        if ($condition !== '') {
            $details[] = $text['condition'].$condition.'.';
        }
        if ($color !== '') {
            $details[] = $text['color'].$color.'.';
        }

        if (($product['availability_status'] ?? '') === 'price_on_request') {
            return implode(' ', $details)."\n\n".($locale === 'ru'
                ? 'Уточните цену у менеджера NikolaCars.' : 'Уточніть ціну в менеджера NikolaCars.');
        }
        if (($product['availability_status'] ?? '') === 'needs_check') {
            return implode(' ', $details);
        }
        if (! $isSold && $quantity === 0) {
            return implode(' ', $details)."\n\n".$text['unavailable'];
        }
        $availability = $isSold
            ? $text['sold']
            : $text['stock'].$quantity.' шт.';

        $priceSentence = $isSold && $hasPrice
            ? $text['lastPrice'].$price.' грн.'
            : ($hasPrice
                ? $text['price'].$price.' грн.'
                : $text['askPrice']);

        return implode(' ', $details)."\n\n".$availability.' '.$priceSentence.$text['reminder'];
    }

    private static function localizedProductAttribute(string $value, string $locale, string $attribute): string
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
}
