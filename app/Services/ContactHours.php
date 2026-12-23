<?php

namespace App\Services;

use Carbon\CarbonInterface;

final class ContactHours
{
    // Only the success notice depends on this schedule. Delivery is immediate.
    public static function nextOpening(): ?CarbonInterface
    {
        $now = now('Europe/Kyiv');
        if (! $now->isWeekend() && $now->hour >= 10 && $now->hour < 18) {
            return null;
        }

        $opening = $now->copy()->setTime(10, 0);
        if ($now->hour >= 18) {
            $opening->addDay();
        }
        while ($opening->isWeekend()) {
            $opening->addDay();
        }

        return $opening;
    }
}
