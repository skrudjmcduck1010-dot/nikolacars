<?php

namespace App\Services;

use Illuminate\Cache\FileStore;
use RuntimeException;

/**
 * Laravel creates a bucket before opening its file. Protect this gap (and
 * writers queued on a file lock) from the scheduled unlink/rmdir pass.
 * Readers do not take this lock. Writers share it and never wait for a scan.
 */
final class StorefrontFileStore extends FileStore
{
    protected function getPayload($key)
    {
        if ((! str_starts_with($key, 'storefront:product:')
            && ! str_starts_with($key, 'storefront:pages:')
            && ! str_starts_with($key, 'illuminate:cache:flexible:created:storefront:product:'))
            || str_ends_with($key, ':backoff')) {
            return parent::getPayload($key);
        }

        // FileStore normally calls forget() after releasing its read lock.
        // At that point a refill can already own this path. Treat old payloads
        // as misses and let the guarded pruner or the next fill reclaim them.
        try {
            $contents = $this->files->get($this->path($key), true);
            $expires = substr($contents, 0, 10);
            $now = $this->currentTime();
            if (! ctype_digit($expires) || strlen($expires) !== 10 || (int) $expires <= $now) {
                return $this->emptyPayload();
            }

            return ['data' => $this->unserialize(substr($contents, 10)), 'time' => (int) $expires - $now];
        } catch (\Exception) {
            return $this->emptyPayload();
        }
    }

    public function put($key, $value, $seconds)
    {
        return $this->writing(fn () => parent::put($key, $value, $seconds));
    }

    public function add($key, $value, $seconds)
    {
        return $this->writing(fn () => parent::add($key, $value, $seconds));
    }

    public function refreshIfOwned($key, $expectedOwner, $seconds)
    {
        return $this->writing(fn () => parent::refreshIfOwned($key, $expectedOwner, $seconds));
    }

    /** @return resource */
    public static function guard(string $directory)
    {
        // Keep the inode outside the FileStore tree, including during cache:clear.
        $path = rtrim($directory, '/\\').'-prune.guard';
        if (is_link($path) || ! ($handle = @fopen($path, 'c+b'))) {
            throw new RuntimeException('Cannot open cache mutation guard.');
        }

        return $handle;
    }

    private function writing(callable $write): bool
    {
        $guard = self::guard($this->getDirectory());
        try {
            if (! flock($guard, LOCK_SH)) {
                throw new RuntimeException('Cannot protect cache write.');
            }

            return $write();
        } finally {
            fclose($guard);
        }
    }
}
