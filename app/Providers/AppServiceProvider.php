<?php

namespace App\Providers;

use App\Services\CatalogTiming;
use App\Services\StorefrontFileStore;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Routing\Events\PreparingResponse;
use Illuminate\Routing\Events\ResponsePrepared;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->resolving('cache', static function ($manager) {
            $manager->extend('file', function ($app, array $config) {
                $store = new StorefrontFileStore(
                    $app['files'], $config['path'], $config['permission'] ?? null,
                    $app['config']['cache.serializable_classes'] ?? null,
                );

                return $app['cache']->repository($store->setLockDirectory($config['lock_path'] ?? null), $config);
            });
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(PreparingResponse::class, CatalogTiming::rendering(...));
        Event::listen(ResponsePrepared::class, CatalogTiming::rendered(...));
        Event::listen(RequestHandled::class, CatalogTiming::finish(...));

        // A failed warehouse read may still yield a cached 200. Count the final response separately.
        Event::listen(RequestHandled::class, static function (RequestHandled $event): void {
            if ($event->response->getStatusCode() !== 503) {
                return;
            }

            $request = $event->request;
            try {
                Log::warning('Site returned HTTP 503.', [
                    'route' => $request->route()?->uri(),
                    'method' => $request->getRealMethod(),
                    'duration_ms' => defined('LARAVEL_START')
                        ? (int) round((microtime(true) - LARAVEL_START) * 1000)
                        : null,
                ]);
            } catch (\Throwable) {
                // A logging failure must not replace the response or its Retry-After header.
            }
        });
    }
}
