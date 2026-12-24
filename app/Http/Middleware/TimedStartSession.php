<?php

namespace App\Http\Middleware;

use App\Services\CatalogRequestTiming;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

/** Leave session driver, locking, cookie handling and middleware ordering to Laravel. */
final class TimedStartSession extends StartSession
{
    protected function startSession(Request $request, $session)
    {
        $profile = $request->attributes->get(CatalogRequestTiming::class);
        if (!$profile) {
            return parent::startSession($request, $session);
        }
        $start = hrtime(true);
        $result = parent::startSession($request, $session);
        $profile->sessionRead = hrtime(true) - $start;

        return $result;
    }

    protected function collectGarbage(Session $session)
    {
        $profile = request()->attributes->get(CatalogRequestTiming::class);
        if (!$profile) {
            parent::collectGarbage($session);
            return;
        }
        // Includes the lottery check. A near-zero value does not mean collection ran.
        $start = hrtime(true);
        parent::collectGarbage($session);
        $profile->sessionGc = hrtime(true) - $start;
    }

    protected function saveSession($request)
    {
        $profile = $request->attributes->get(CatalogRequestTiming::class);
        if (!$profile || $request->isPrecognitive()) {
            parent::saveSession($request);
            return;
        }
        $start = hrtime(true);
        parent::saveSession($request);
        $profile->sessionWrite = hrtime(true) - $start;
    }
}
