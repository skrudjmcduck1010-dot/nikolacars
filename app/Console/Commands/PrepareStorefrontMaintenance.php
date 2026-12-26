<?php

namespace App\Console\Commands;

use App\Services\CatalogPages;
use App\Services\ProductPayloadCache;
use App\Services\SkladStorefrontClient;
use App\Services\StorefrontFill;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class PrepareStorefrontMaintenance extends Command
{
    protected $signature = 'storefront:prepare-maintenance {--cards=8} {--model=*} {--product=*}';

    protected $description = 'Prime bilingual catalog blocks and selected product cards before warehouse downtime';

    public function handle(SkladStorefrontClient $client): int
    {
        $cards = filter_var($this->option('cards'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 24]]);
        $models = array_unique($this->option('model'));
        $extra = array_unique($this->option('product'));
        if ($cards === false || count($models) > 6 || count($extra) > 24
            || array_filter($models, fn ($slug) => !preg_match('/^[a-z0-9-]{1,100}$/D', $slug))
            || array_filter($extra, fn ($id) => !preg_match('/^[1-9][0-9]{0,12}$/D', $id))) {
            return self::INVALID;
        }

        $count = 0;
        $ids = [];
        try {
            $store = Cache::getStore();
            if ($store instanceof \Illuminate\Cache\ArrayStore || $store instanceof \Illuminate\Cache\NullStore) {
                $this->error('Maintenance preparation requires a persistent cache shared with HTTP requests.');
                return self::FAILURE;
            }
            // The release runner has a hard deadline. Cover both roots before
            // optional models, then alternate the locales at each card rank.
            foreach (array_merge([''], $models) as $model) {
                foreach (['uk', 'ru'] as $locale) {
                    $this->checkAvailability();
                    $query = ['locale' => $locale];
                    if ($model !== '') {
                        $query['model_slug'] = $model;
                    }
                    $data = CatalogPages::read($client, $query, prepare: true);
                    ++$count;
                    if ($model === '') {
                        $selected = $extra;
                        foreach (array_slice($data['products'], 0, $cards) as $product) {
                            $id = $product['id'] ?? null;
                            if ((!is_int($id) && !is_string($id)) || !preg_match('/^[1-9][0-9]{0,12}$/D', (string) $id)) {
                                throw new \RuntimeException('Invalid storefront card identifier.');
                            }
                            $selected[] = $id;
                        }
                        $ids[$locale] = array_values(array_unique($selected));
                    }
                }
            }
            $ranks = max(count($ids['uk']), count($ids['ru']));
            for ($rank = 0; $rank < $ranks; ++$rank) {
                foreach ($ids as $locale => $products) {
                    if (!isset($products[$rank])) {
                        continue;
                    }
                    $id = $products[$rank];
                    $this->checkAvailability();
                    $card = ProductPayloadCache::read(
                        'storefront:product:v8:'.$locale.':'.$id,
                        fn () => $client->product((int) $id, $locale),
                        [404, 410, 422],
                        prepare: true,
                    );
                    if ((string) ($card['id'] ?? '') !== (string) $id) {
                        throw new \RuntimeException('Unexpected warehouse product identity.');
                    }
                    ++$count;
                }
            }
        } catch (Throwable $e) {
            $this->error('Preparation incomplete after '.$count.' entries ('.get_class($e).').');
            return self::FAILURE;
        }
        $this->info('Prepared '.$count.' storefront entries.');
        return self::SUCCESS;
    }

    private function checkAvailability(): void
    {
        if (StorefrontFill::refreshPaused()) {
            throw new \RuntimeException('Warehouse unavailable.');
        }
    }
}
