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
        $models = array_values($models);
        $key = 'parts-menu:'.$locale;
        if ($models && self::cached($key) !== $models && Cache::put($key, $models, 604800)) {
            request()->attributes->set($key, $models);
        }
    }

    public static function models(string $locale): array
    {
        return self::cached('parts-menu:'.$locale) ?? self::cached('parts-menu:'.($locale === 'ru' ? 'uk' : 'ru')) ?? [];
    }

    private static function cached(string $key): ?array
    {
        // Share hits and misses between the catalog, header and footer only for this request.
        $attributes = request()->attributes;
        if (!$attributes->has($key)) {
            $attributes->set($key, Cache::get($key));
        }
        return $attributes->get($key);
    }
}
