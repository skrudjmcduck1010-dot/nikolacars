<?php

namespace App\Services;

use App\Http\Controllers\PartsController;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;

/** Request-local observations outside catalog preparation and view rendering. */
final class CatalogRequestTiming
{
    private ?int $registered = null;
    private ?int $cpuStart = null;
    private ?int $booted = null;
    private int $matched;
    public ?int $sessionRead = null;
    public ?int $sessionWrite = null;
    public ?int $sessionGc = null;

    public static function register(Application $app): void
    {
        if (!$app->bound('request') || !$app['request']->is('parts', 'parts/*', 'ru/parts', 'ru/parts/*')) {
            return;
        }

        $profile = new self();
        $profile->registered = hrtime(true);
        $profile->cpuStart = self::cpuMicros();
        $app['request']->attributes->set(self::class, $profile);
        $app->booted(static function () use ($profile): void {
            $profile->booted = hrtime(true);
        });
    }

    public static function matched(RouteMatched $event): void
    {
        $attributes = $event->request->attributes;
        if ($event->route->getActionName() !== PartsController::class.'@index') {
            $attributes->remove(self::class);
            return;
        }

        // Reused applications do not bootstrap on every request. Never reuse a previous baseline.
        $profile = $attributes->get(self::class) ?? new self();
        $profile->matched = hrtime(true);
        $attributes->set(self::class, $profile);
    }

    public static function pull(Request $request): ?self
    {
        $profile = $request->attributes->get(self::class);
        $request->attributes->remove(self::class);

        return $profile;
    }

    private static function cpuMicros(): ?int
    {
        if (!function_exists('getrusage')) {
            return null;
        }
        $usage = getrusage();
        if (!isset($usage['ru_utime.tv_sec'], $usage['ru_utime.tv_usec'], $usage['ru_stime.tv_sec'], $usage['ru_stime.tv_usec'])) {
            return null;
        }

        return ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec']) * 1_000_000
            + $usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec'];
    }

    public function header(float $php, int $catalogStart, int $end): string
    {
        $metrics = [];
        if ($this->booted !== null) {
            $metrics['bootstrap'] = max(0, $php - ($end - $this->booted) / 1e6);
            $metrics['routing'] = ($this->matched - $this->booted) / 1e6;
        }
        $metrics['before_catalog'] = ($catalogStart - $this->matched) / 1e6;
        foreach (['session_read' => $this->sessionRead, 'session_gc' => $this->sessionGc, 'session_write' => $this->sessionWrite] as $name => $time) {
            if ($time !== null) {
                $metrics[$name] = $time / 1e6;
            }
        }
        // CPU counters are process-wide. Compare only deltas over the same register-to-response interval.
        if ($this->cpuStart !== null && ($cpu = self::cpuMicros()) !== null && $cpu >= $this->cpuStart) {
            $metrics['cpu_wall'] = ($end - $this->registered) / 1e6;
            $metrics['cpu'] = ($cpu - $this->cpuStart) / 1000;
        }
        $header = '';
        foreach ($metrics as $name => $duration) {
            $header .= sprintf(', %s;dur=%.2F', $name, $duration);
        }

        return $header;
    }
}
