<?php

use App\Support\PrivateFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

test('stores a large photo as WebP shrunk to 2048 px with a thumbnail', function () {
    Storage::fake('local');

    $stored = PrivateFiles::storeImage(UploadedFile::fake()->image('site.jpg', 4000, 3000), 'studios/1/photos');

    expect($stored->path)->toStartWith('studios/1/photos/')->toEndWith('.webp')
        ->and([$stored->width, $stored->height])->toBe([2048, 1536]);

    $display = getimagesizefromstring(Storage::disk('local')->get($stored->path));
    $thumbnail = getimagesizefromstring(Storage::disk('local')->get($stored->thumbnailPath));

    expect($display['mime'])->toBe('image/webp')
        ->and([$display[0], $display[1]])->toBe([2048, 1536])
        ->and([$thumbnail[0], $thumbnail[1]])->toBe([480, 360]);
});

test('keeps a small image at its own size', function () {
    Storage::fake('local');

    $stored = PrivateFiles::storeImage(UploadedFile::fake()->image('logo.png', 300, 200), 'studios/1/logo');

    expect([$stored->width, $stored->height])->toBe([300, 200]);
    Storage::disk('local')->assertExists([$stored->path, $stored->thumbnailPath]);
});

test('keeps uploads off the public web root', function () {
    Storage::fake('local');

    $stored = PrivateFiles::storeImage(UploadedFile::fake()->image('site.jpg'), 'studios/1/photos');

    $this->get('/storage/'.$stored->path)->assertNotFound();
    $this->get('/'.$stored->path)->assertNotFound();
});

test('serves a file through its signed link with private caching', function () {
    Storage::fake('local');
    $this->freezeTime();

    $stored = PrivateFiles::storeImage(UploadedFile::fake()->image('site.jpg'), 'studios/1/photos');

    $response = $this->get(PrivateFiles::url($stored->path));

    $response->assertOk()->assertHeader('Content-Type', 'image/webp');
    expect($response->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=');
});

test('keeps the same link for the rest of the hour', function () {
    $this->travelTo(now()->setTime(10, 5));
    $first = PrivateFiles::url('studios/1/photos/a.webp');

    $this->travelTo(now()->setTime(10, 55));

    expect(PrivateFiles::url('studios/1/photos/a.webp'))->toBe($first);
});

test('refuses a file request without a signature', function () {
    Storage::fake('local');

    $stored = PrivateFiles::storeImage(UploadedFile::fake()->image('site.jpg'), 'studios/1/photos');

    $this->get(route('files.show', ['path' => $stored->path], absolute: false))->assertForbidden();
});

test('refuses a signature made for another file', function () {
    Storage::fake('local');

    $allowed = PrivateFiles::storeImage(UploadedFile::fake()->image('a.jpg'), 'studios/1/photos');
    $other = PrivateFiles::storeImage(UploadedFile::fake()->image('b.jpg'), 'studios/2/photos');

    $forged = str_replace($allowed->path, $other->path, PrivateFiles::url($allowed->path));

    $this->get($forged)->assertForbidden();
});

test('refuses an expired link', function () {
    Storage::fake('local');

    $stored = PrivateFiles::storeImage(UploadedFile::fake()->image('site.jpg'), 'studios/1/photos');
    $url = PrivateFiles::url($stored->path);

    $this->travel(3)->hours();

    $this->get($url)->assertForbidden();
});

test('accepts JPG, PNG and WebP images', function (string $name) {
    $validator = Validator::make(['photo' => UploadedFile::fake()->image($name)], ['photo' => PrivateFiles::imageRules()]);

    expect($validator->passes())->toBeTrue();
})->with(['site.jpg', 'plan.png', 'render.webp']);

test('rejects a file that only pretends to be an image', function () {
    $path = tempnam(sys_get_temp_dir(), 'upload');
    file_put_contents($path, 'Bukan foto, hanya teks biasa.');
    $renamed = new UploadedFile($path, 'site.jpg', 'image/jpeg', test: true);

    $validator = Validator::make(['photo' => $renamed], ['photo' => PrivateFiles::imageRules()]);

    expect($validator->fails())->toBeTrue();
});

test('rejects images larger than 10 MB', function () {
    $large = UploadedFile::fake()->image('site.jpg')->size(10 * 1024 + 1);

    $validator = Validator::make(['photo' => $large], ['photo' => PrivateFiles::imageRules()]);

    expect($validator->errors()->first('photo'))->toContain('10240');
});
