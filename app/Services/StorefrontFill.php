<?php

namespace App\Services;

use Illuminate\Cache\FileStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class StorefrontFill
{
    private const REFRESH_PAUSE = 'storefront:refresh-pause:v1';

    // A single maintenance response is enough to postpone optional refreshes.
    // Cold reads, validation, checkout and the original expiry remain independent.
    public static function observeStatus(int $status): void
    {
        if ($status === 503) {
            Cache::put(self::REFRESH_PAUSE, true, 15);
        }
    }

    public static function refreshPaused(): bool
    {
        return Cache::has(self::REFRESH_PAUSE);
    }

    // Optional stale reads share two slots across all cards and catalog pages.
    // Returning true distinguishes an acquired slot from a void callback.
    public static function refresh(string $key, int $lease, callable $work): void
    {
        self::attempt($key, $lease, static function () use ($lease, $work): void {
            for ($slot = 0; $slot < 2; ++$slot) {
                if (self::attempt('storefront:refresh-slot:'.$slot, $lease, static function () use ($work): bool {
                    $work();

                    return true;
                })) {
                    return;
                }
            }
        });
    }

    public static function read(string $key, int $lease, callable $current, callable $fill, string $name, ?int $deadline = null, ?callable $onTimeout = null): array
    {
        if ($name === 'Catalog' && ($timing = CatalogTiming::current())) {
            $current = static fn () => $timing->probe($current);
        }
        if (($entry = $current()) !== null) {
            return $entry;
        }

        $start = hrtime(true);
        $until = min($deadline ?? PHP_INT_MAX, $start + 22000000000);
        $delay = 50000;
        do {
            // Owners publish the value or backoff before unlocking. Both fill
            // callbacks recheck backoff, so avoid two cache reads on every poll.
            $entry = self::attempt($key, $lease, static fn () => $current() ?? $fill());
            if ($entry !== null) {
                return $entry;
            }

            $remaining = intdiv($until - hrtime(true), 1000);
            if ($remaining <= 0) {
                break;
            }
            usleep(min($remaining, $delay + random_int(0, 35000)));
            $delay = min(500000, $delay * 2);
        } while (hrtime(true) < $until);

        if (($entry = $current()) !== null) {
            return $entry;
        }
        try {
            Log::warning('Storefront cache wait exhausted.', [
                'type' => $name, 'key_hash' => substr(hash('sha256', $key), 0, 16),
                'wait_ms' => (int) ((hrtime(true) - $start) / 1000000),
            ]);
        } catch (\Throwable) {
            // A logging outage must not prevent the final read or replace the timeout.
        }
        if ($onTimeout !== null && ($entry = $onTimeout()) !== null) {
            return $entry;
        }
        throw new RuntimeException($name.' cache fill timed out.');
    }

    public static function attempt(string $key, int $lease, callable $work): mixed
    {
        $store = Cache::store()->getStore();
        if (!$store instanceof FileStore) {
            $lock = Cache::lock($key.':cold', $lease);
            if (!$lock->get()) {
                return null;
            }
            try {
                return $work();
            } finally {
                $lock->release();
            }
        }

        $hash = hash('sha256', $key);
        $directory = $store->getDirectory().'-storefront-locks/'.substr($hash, 0, 2);
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create storefront lock directory.');
        }
        // A permanent guard serializes opening and removing inodes only.
        // Never hold it during warehouse calls. All contenders close failed
        // handles before releasing the guard, so no waiter can own a stale inode.
        $guard = @fopen($directory.'/guard', 'c+b');
        if (!$guard) {
            throw new RuntimeException('Cannot open storefront guard.');
        }
        $path = $directory.'/'.$hash.'.lock';
        try {
            if (!flock($guard, LOCK_EX | LOCK_NB, $busy)) {
                if ($busy) {
                    return null;
                }
                throw new RuntimeException('Cannot acquire storefront guard.');
            }
            clearstatcache(true, $path);
            if (!is_file($path)) {
                // Clean up files left by terminated workers on bucket reuse.
                foreach (new \DirectoryIterator($directory) as $file) {
                    if (!preg_match('/^[0-9a-f]{64}\.lock$/D', $file->getFilename())) {
                        continue;
                    }
                    $other = $file->getPathname();
                    $old = @fopen($other, 'r+b');
                    if ($old) {
                        $unused = flock($old, LOCK_EX | LOCK_NB);
                        fclose($old);
                        if ($unused) {
                            @unlink($other);
                        }
                    }
                }
            }
            $handle = @fopen($path, 'c+b');
            if (!$handle) {
                throw new RuntimeException('Cannot open storefront lock.');
            }
            if (!flock($handle, LOCK_EX | LOCK_NB, $busy)) {
                fclose($handle);
                if ($busy) {
                    return null;
                }
                throw new RuntimeException('Cannot acquire storefront lock.');
            }
        } finally {
            fclose($guard);
        }
        try {
            return $work();
        } finally {
            // Closing (including process death) releases the lock without waiting for a TTL.
            fclose($handle);
        }
    }
}
