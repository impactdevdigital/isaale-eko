<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Small, cached copies of product photos for cards and the basket. Square
 * hosts the originals at full size (some are 600KB), which is far more than a
 * 200px card needs. The first request makes a WebP copy; after that the web
 * server hands out the saved file.
 */
class Thumb
{
    public const WIDTHS = [160, 320, 480, 640];

    public static function url(?string $src, int $width = 480): string
    {
        // Vector placeholders are already tiny and can't be resized.
        if (! $src || str_ends_with(strtolower($src), '.svg')) {
            return asset((string) $src);
        }

        $width = collect(self::WIDTHS)->first(fn ($w) => $w >= $width) ?? max(self::WIDTHS);
        $path = self::path($src, $width);

        if (Storage::disk('public')->exists($path)) {
            return asset('storage/'.$path);
        }

        return route('thumb', ['w' => $width, 'u' => rtrim(strtr(base64_encode($src), '+/', '-_'), '=')]);
    }

    public static function path(string $src, int $width): string
    {
        return 'thumbs/'.sha1($src).'-'.$width.'.webp';
    }

    /**
     * Only our own files and Square's photo host may be resized.
     */
    public static function allowed(string $src): bool
    {
        if (preg_match('#^https://items-images-[a-z]+\.s3\.[a-z0-9-]+\.amazonaws\.com/[\w./-]+$#i', $src)) {
            return true;
        }

        return ! str_contains($src, '..') && preg_match('#^(storage|images)/[\w./-]+$#', $src) === 1 && is_file(public_path($src));
    }
}
