<?php

use App\Support\Thumb;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

function thumbQuery(string $src, int $w = 160): string
{
    return route('thumb', ['w' => $w, 'u' => rtrim(strtr(base64_encode($src), '+/', '-_'), '=')]);
}

test('a local photo is resized to a small cached WebP, then served as a plain file', function () {
    $src = 'images/store/home/best-seller-banner.webp';

    $first = Thumb::url($src, 160);
    expect($first)->toContain('/thumb?');

    $response = $this->get($first)->assertOk();
    expect($response->headers->get('Content-Type'))->toBe('image/webp')
        ->and($response->headers->get('Cache-Control'))->toContain('max-age=31536000');

    [$w] = getimagesize(Storage::disk('public')->path(Thumb::path($src, 160)));
    expect($w)->toBe(160)
        ->and(Storage::disk('public')->size(Thumb::path($src, 160)))->toBeLessThan(filesize(public_path($src)));

    // Next time the page links straight to the saved file.
    expect(Thumb::url($src, 160))->toContain('/storage/thumbs/');
});

test('only our own files and Square photos can be resized', function () {
    $this->get(thumbQuery('https://evil.example.com/a.jpg'))->assertNotFound();
    $this->get(thumbQuery('images/../.env'))->assertNotFound();
    $this->get(thumbQuery('app/Models/User.php'))->assertNotFound();
    $this->get(thumbQuery('images/store/home/best-seller-banner.webp', 999))->assertNotFound();
    $this->get(route('thumb', ['w' => 160, 'u' => '!!!']))->assertNotFound();
});

test('the shop listing uses the small photos', function () {
    $this->seed(Database\Seeders\DemoCatalogSeeder::class);

    $this->get('/shop')->assertOk()->assertSee('/thumb?w=480', false);
});

test('SVG placeholders are linked directly, not resized', function () {
    expect(Thumb::url('images/store/no-image.svg', 480))->toBe(asset('images/store/no-image.svg'));
});
