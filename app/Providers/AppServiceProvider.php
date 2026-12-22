<?php

namespace App\Providers;

use Illuminate\Foundation\Http\Events\RequestHandled;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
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
