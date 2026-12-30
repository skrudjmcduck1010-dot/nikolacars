<?php

namespace App\Services;

final class VersionedAsset
{
    public static function url(string $path): string
    {
        return asset($path).'?v='.substr(hash_file('sha256', public_path($path)), 0, 16);
    }
}
