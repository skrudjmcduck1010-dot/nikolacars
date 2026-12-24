<?php

namespace App\Console\Commands;

use App\Services\CatalogPages;
use App\Services\ProductPayloadCache;
use App\Services\SkladStorefrontClient;
use App\Services\StorefrontFill;
use Illuminate\Console\Command;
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
            foreach (['uk', 'ru'] as $locale) {
                foreach (array_merge([''], $models) as $model) {
                    $this->checkAvailability();
                    $query = ['locale' => $locale];
                    if ($model !== '') {
                        $query['model_slug'] = $model;
                    }
                    $data = CatalogPages::read($client, $query, prepare: true);
                    ++$count;
                    if ($model === '') {
                        $ids[$locale] = array_unique(array_merge($extra, array_column(array_slice($data['products'], 0, $cards), 'id')));
                    }
                }
            }
            foreach ($ids as $locale => $products) {
                foreach ($products as $id) {
                    $this->checkAvailability();
                    ProductPayloadCache::read(
                        'storefront:product:v8:'.$locale.':'.$id,
                        fn () => $client->product((int) $id, $locale),
                        [404, 410, 422],
                        prepare: true,
                    );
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
