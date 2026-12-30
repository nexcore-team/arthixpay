<?php

namespace App\Support;

class Assets
{
    public static function url(string $path): string
    {
        static $versions = [];

        $version = $versions[$path] ??= substr(hash_file('sha256', public_path($path)), 0, 12);

        return asset($path).'?v='.$version;
    }
}
