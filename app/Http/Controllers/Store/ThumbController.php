<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Support\Thumb;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ThumbController extends Controller
{
    public function __invoke(Request $request)
    {
        $width = (int) $request->query('w');
        $src = (string) base64_decode(strtr((string) $request->query('u'), '-_', '+/'), true);

        abort_unless(in_array($width, Thumb::WIDTHS, true) && Thumb::allowed($src), 404);

        $path = Thumb::path($src, $width);

        if (! Storage::disk('public')->exists($path) && ! $this->make($src, $width, $path)) {
            // Could not resize (no image library, Square slow): show the original this time.
            return redirect()->away(str_starts_with($src, 'http') ? $src : asset($src), 302)->header('Cache-Control', 'no-store');
        }

        return response()->file(Storage::disk('public')->path($path), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    private function make(string $src, int $width, string $path): bool
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return false;
        }

        $bytes = str_starts_with($src, 'http')
            ? rescue(fn () => Http::timeout(8)->get($src)->throw()->body(), null, false)
            : file_get_contents(public_path($src));

        $image = $bytes ? @imagecreatefromstring($bytes) : false;

        if (! $image) {
            return false;
        }

        if (imagesx($image) > $width) {
            $image = imagescale($image, $width, -1, IMG_BICUBIC) ?: $image;
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, 80);
        $webp = (string) ob_get_clean();

        return $webp !== '' && Storage::disk('public')->put($path, $webp);
    }
}
