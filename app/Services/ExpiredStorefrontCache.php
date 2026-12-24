<?php

namespace App\Services;

use RuntimeException;

final class ExpiredStorefrontCache
{
    private const GRACE_SECONDS = 48 * 3600;
    private const MAX_BUCKETS = 4096;
    private const MAX_FILES = 6000;
    private const MAX_REMOVALS = 2000;
    private const MAX_SECONDS = 10;

    /**
     * Visit part of the 256 x 256 FileStore tree. A persisted cursor lets the next
     * run continue even if one unusually busy bucket consumes most of the budget.
     */
    public function run(string $root, int $bucket, string $after, bool $apply): array
    {
        $guard = $apply ? StorefrontFileStore::guard($root) : null;
        try {
            return $this->scan($root, $bucket, $after, $guard);
        } finally {
            if ($guard !== null) {
                fclose($guard);
            }
        }
    }

    /** @param resource|null $guard Null means preview only. */
    private function scan(string $root, int $bucket, string $after, $guard): array
    {
        $started = hrtime(true);
        $deadline = $started + self::MAX_SECONDS * 1_000_000_000;
        $cutoff = time() - self::GRACE_SECONDS;
        $inspected = $eligible = $removed = $bytes = 0;
        $empty = $removedDirs = 0;
        for ($visited = 0; $visited < self::MAX_BUCKETS; $visited++) {
            if ($eligible + $empty >= self::MAX_REMOVALS || hrtime(true) >= $deadline) {
                break;
            }
            $shards = sprintf('%04x', $bucket);
            $parent = $root.DIRECTORY_SEPARATOR.substr($shards, 0, 2);
            $dir = $parent.DIRECTORY_SEPARATOR.substr($shards, 2);
            if (is_dir($dir) && ! is_link($parent) && ! is_link($dir) && realpath($dir) === $dir) {
                $files = scandir($dir);
                if ($files === false) {
                    throw new RuntimeException('Cannot list a storefront cache bucket.');
                }
                // Leave newly emptied buckets alone for the same 48-hour grace.
                // Keep the first-level directories and all non-FileStore paths.
                if ($files === ['.', '..'] && $this->emptyBucket($dir, $cutoff, $guard)) {
                    $empty++;
                    $removedDirs += (int) ($guard !== null);
                }
                foreach ($files as $name) {
                    if (! str_starts_with($name, $shards) || ! preg_match('/^[a-f0-9]{40}$/D', $name) || strcmp($name, $after) <= 0) {
                        continue;
                    }
                    if ($inspected >= self::MAX_FILES || $eligible + $empty >= self::MAX_REMOVALS || hrtime(true) >= $deadline) {
                        break 2;
                    }
                    $after = $name;
                    $inspected++;
                    $size = $this->process($dir.DIRECTORY_SEPARATOR.$name, $dir, $cutoff, $guard);
                    if ($size !== null) {
                        $eligible++;
                        $bytes += $size;
                        if ($guard !== null) {
                            $removed++;
                        }
                    }
                }
            }
            $bucket = ($bucket + 1) % 65536;
            $after = '';
        }

        return [
            'next_bucket' => $bucket, 'after' => $after, 'inspected' => $inspected,
            'eligible' => $eligible, 'removed' => $removed, 'eligible_bytes' => $bytes,
            'eligible_dirs' => $empty, 'removed_dirs' => $removedDirs,
            'completed_utc' => gmdate(DATE_ATOM), 'elapsed_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
        ];
    }

    /** @param resource|null $guard */
    private function emptyBucket(string $dir, int $cutoff, $guard): bool
    {
        clearstatcache(true, $dir);
        $entry = @lstat($dir);
        if (! $entry || ($entry['mode'] & 0170000) !== 0040000 || $entry['mtime'] > $cutoff
            || (function_exists('posix_geteuid') && $entry['uid'] !== posix_geteuid())) {
            return false;
        }
        if ($guard === null) {
            return true;
        }
        if (! flock($guard, LOCK_EX | LOCK_NB)) {
            return false;
        }
        try {
            clearstatcache(true);
            // rmdir is atomic and fails if even one new file appeared.
            return realpath($dir) === $dir && $this->sameFile($entry, @lstat($dir)) && @rmdir($dir);
        } finally {
            flock($guard, LOCK_UN);
        }
    }

    /** @param resource|null $guard */
    private function process(string $path, string $dir, int $cutoff, $guard): ?int
    {
        clearstatcache(true, $path);
        $entry = @lstat($path);
        if (! $entry || ($entry['mode'] & 0170000) !== 0100000 || $entry['nlink'] !== 1
            || $entry['mtime'] > $cutoff || (function_exists('posix_geteuid') && $entry['uid'] !== posix_geteuid())) {
            return null;
        }
        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return null;
        }
        try {
            if (! flock($handle, ($guard !== null ? LOCK_EX : LOCK_SH) | LOCK_NB)) {
                return null;
            }
            $held = fstat($handle);
            $header = fread($handle, 128);
            if (! $held || ! $this->sameFile($held, $entry) || ! is_string($header) || ! $this->expiredPublicValue($header, $held, $cutoff)) {
                return null;
            }
            if ($guard !== null) {
                if (! flock($guard, LOCK_EX | LOCK_NB)) {
                    return null;
                }
                try {
                    clearstatcache(true);
                    if (realpath($dir) !== $dir || ! $this->sameFile($held, @lstat($path))) {
                        return null;
                    }
                    if (! @unlink($path)) {
                        throw new RuntimeException('Could not remove a verified expired storefront cache entry.');
                    }
                } finally {
                    flock($guard, LOCK_UN);
                }
            }

            return $held['size'];
        } finally {
            fclose($handle);
        }
    }

    private function sameFile(array $held, array|false $entry): bool
    {
        if ($entry === false) {
            return false;
        }
        foreach (['dev', 'ino', 'mode', 'size', 'mtime', 'ctime', 'nlink', 'uid'] as $field) {
            if ($held[$field] !== $entry[$field]) {
                return false;
            }
        }
        return true;
    }

    private function expiredPublicValue(string $header, array $stat, int $cutoff): bool
    {
        $expiry = substr($header, 0, 10);
        if (! preg_match('/^[1-9][0-9]{9}$/D', $expiry) || (int) $expiry > $cutoff) {
            return false;
        }
        $value = substr($header, 10);
        if (preg_match('/^a:2:\{s:16:"storefront_order";i:1;s:7:"version";s:([0-9]{1,8}):"/', $value, $match)) {
            // Prefix + version bytes + closing quote, semicolon and brace.
            return $stat['size'] === 10 + strlen($match[0]) + (int) $match[1] + 3;
        }
        if (preg_match('/^a:3:\{s:15:"product_created";i:[1-9][0-9]{9};s:6:"status";i:(200|201|204|404|410|422);s:4:"data";(?:a:[0-9]+:\{|N;)/', $value)
            || preg_match('/^a:3:\{s:15:"storefront_page";i:1;s:11:"fresh_until";i:[1-9][0-9]{9};s:4:"data";a:[0-9]+:\{/', $value)) {
            return true;
        }
        if (preg_match('/^a:2:\\{s:6:"status";i:(200|201|204|404|410|422);s:4:"data";(?:a:[0-9]+:\\{|N;)/', $value)) {
            return true;
        }
        // Cache::flexible stores its creation timestamp in a second file. Its
        // write time and hard TTL identify it without unserializing cached data.
        if (! preg_match('/^i:([1-9][0-9]{9});$/D', $value, $matches) || $stat['size'] !== strlen($header)) {
            return false;
        }
        $created = (int) $matches[1];
        return abs($stat['mtime'] - $created) <= 2
            && in_array((int) $expiry - $created, [300, 301, 900, 901, 86400, 86401, 604800, 604801], true);
    }
}
