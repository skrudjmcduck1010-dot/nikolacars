<?php

namespace App\Services;

use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Routing\Events\PreparingResponse;
use Illuminate\Routing\Events\ResponsePrepared;
use Illuminate\View\View;

final class CatalogTiming
{
    private int $started;
    private int $catalog = 0;
    private int $cache = 0;
    private ?string $state = null;
    private ?string $missReason = null;
    private ?string $refresh = null;
    private int $warehouse = 0;
    private ?int $renderStart = null;
    private ?int $blade = null;
    private int $prepare;
    private int $renderEnd;

    public function __construct(Request $request)
    {
        $this->started = hrtime(true);
        $request->attributes->set(self::class, $this);
    }

    public static function current(): ?self
    {
        return app()->bound('request') ? request()->attributes->get(self::class) : null;
    }

    public function catalogReady(): void
    {
        $this->catalog = hrtime(true) - $this->started;
    }

    public static function miss(string $reason): null
    {
        $timing = self::current();
        if ($timing && $timing->state === null && in_array($reason, ['absent', 'order_changed', 'expired', 'negative', 'invalid'], true)) {
            $timing->missReason = $reason;
        }
        return null;
    }

    public function scheduled(bool $early): void
    {
        $this->refresh = $early ? 'early' : 'stale';
    }

    // Count all block probes, but describe the initial lookup even after waiting on another worker.
    public function probe(callable $current): ?array
    {
        $start = hrtime(true);
        $entry = $current();
        $this->cache += hrtime(true) - $start;
        $this->state ??= $entry === null ? 'miss' : ($entry['fresh_until'] <= now()->timestamp ? 'stale' : 'hit');

        return $entry;
    }

    public function warehouseRead(int $elapsed): void
    {
        $this->warehouse += $elapsed;
    }

    public static function rendering(PreparingResponse $event): void
    {
        $timing = $event->request->attributes->get(self::class);
        if ($timing && $event->response instanceof View && $event->response->name() === 'parts.index') {
            $timing->renderStart = hrtime(true);
            $timing->prepare = $timing->renderStart - $timing->started - $timing->catalog;
        }
    }

    public static function rendered(ResponsePrepared $event): void
    {
        $timing = $event->request->attributes->get(self::class);
        if ($timing?->renderStart !== null) {
            $timing->renderEnd = hrtime(true);
            $timing->blade = $timing->renderEnd - $timing->renderStart;
            $timing->renderStart = null;
        }
    }

    public static function finish(RequestHandled $event): void
    {
        $profile = CatalogRequestTiming::pull($event->request);
        $timing = $event->request->attributes->get(self::class);
        if (!$timing) {
            return;
        }
        $event->request->attributes->remove(self::class);
        if (!$event->response->isOk() || $timing->blade === null) {
            return;
        }

        // PHP includes the whole request. Catalog includes cache and synchronous warehouse reads.
        $start = defined('LARAVEL_START') ? LARAVEL_START : $event->request->server->get('REQUEST_TIME_FLOAT');
        $end = hrtime(true);
        $php = $start ? max(0, microtime(true) - $start) * 1000 : ($end - $timing->started) / 1e6;
        $event->response->headers->set('Server-Timing', sprintf(
            'php;dur=%.2F, catalog;dur=%.2F, cache;dur=%.2F;desc="%s", warehouse;dur=%.2F, blade;dur=%.2F, prepare;dur=%.2F, finish;dur=%.2F',
            $php, $timing->catalog / 1e6, $timing->cache / 1e6, $timing->state ?? 'none',
            $timing->warehouse / 1e6, $timing->blade / 1e6, $timing->prepare / 1e6, ($end - $timing->renderEnd) / 1e6,
        ).$profile?->header($php, $timing->started, $end)
            .($timing->state === 'miss' && $timing->missReason ? ', miss_reason;desc="'.$timing->missReason.'"' : '')
            .($timing->refresh ? ', refresh;desc="'.$timing->refresh.'"' : ''), false);
    }
}
