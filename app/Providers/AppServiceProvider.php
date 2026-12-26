<?php

namespace App\Providers;

use App\Http\Middleware\TimedStartSession;
use App\Services\CatalogRequestTiming;
use App\Services\CatalogTiming;
use App\Services\SkladStorefrontClient;
use App\Services\StorefrontFileStore;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Routing\Events\PreparingResponse;
use Illuminate\Routing\Events\ResponsePrepared;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\SessionManager;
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
        CatalogRequestTiming::register($this->app);
        $this->app->extend(StartSession::class, static function (StartSession $middleware, $app) {
            return $middleware::class === StartSession::class
                ? new TimedStartSession($app->make(SessionManager::class), static fn () => $app->make(CacheFactory::class))
                : $middleware;
        });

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
        Event::listen(RouteMatched::class, CatalogRequestTiming::matched(...));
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
                ] + SkladStorefrontClient::failureContext($request));
            } catch (\Throwable) {
                // A logging failure must not replace the response or its Retry-After header.
            }
        });
    }
}
