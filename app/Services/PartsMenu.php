<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

final class PartsMenu
{
    public static function remember(string $locale, array $catalog): void
    {
        if (!is_array($catalog['models'] ?? null)) {
            return;
        }
        $models = [];
        foreach ($catalog['models'] as $row) {
            $slug = $row['slug'] ?? null;
            $label = $row['label'] ?? null;
            if (is_string($slug) && preg_match('/^[a-z0-9-]+$/D', $slug) && is_string($label) && trim($label) !== '') {
                $models[$slug] = ['slug' => $slug, 'label' => trim($label)];
            }
        }
        if ($models && Cache::get('parts-menu:'.$locale) !== array_values($models)) {
            Cache::put('parts-menu:'.$locale, array_values($models), 604800);
        }
    }

    public static function models(string $locale): array
    {
        return Cache::get('parts-menu:'.$locale) ?? Cache::get('parts-menu:'.($locale === 'ru' ? 'uk' : 'ru'), []);
    }
}
