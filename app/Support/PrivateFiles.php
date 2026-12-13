<?php

namespace App\Support;

use App\Data\StoredImage;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use InvalidArgumentException;

/**
 * Every upload lives on the private `local` disk, outside the web root, and
 * is reached only through short-lived signed links handed to people who may
 * see it (NFR-SEC-005, NFR-FILE-006, D-021).
 */
final class PrivateFiles
{
    public const string DISK = 'local';

    public const int MAX_SIDE = 2048;

    public const int THUMBNAIL_SIDE = 480;

    private const int WEBP_QUALITY = 80;

    /**
     * Rules for an uploaded photo or image: JPG, PNG or WebP judged by the
     * file's real content, not its name (NFR-SEC-006), up to 10 MB before
     * resizing (NFR-FILE-002).
     *
     * @return array<int, File|string>
     */
    public static function imageRules(int $maxKilobytes = 10 * 1024): array
    {
        return ['file', File::types(['jpg', 'jpeg', 'png', 'webp'])->max($maxKilobytes)];
    }

    /**
     * Save an already validated image as WebP, shrunk to 2048 px on its long
     * side, plus a thumbnail for lists (NFR-PERF-005).
     */
    public static function storeImage(UploadedFile $file, string $directory): StoredImage
    {
        $image = self::readImage($file);
        $display = self::fitWithin($image, self::MAX_SIDE);
        $thumbnail = self::fitWithin($image, self::THUMBNAIL_SIDE);

        $name = trim($directory, '/').'/'.Str::uuid7();
        $path = "{$name}.webp";
        $thumbnailPath = "{$name}-thumb.webp";

        Storage::disk(self::DISK)->put($path, self::encodeWebp($display));
        Storage::disk(self::DISK)->put($thumbnailPath, self::encodeWebp($thumbnail));

        return new StoredImage($path, $thumbnailPath, imagesx($display), imagesy($display));
    }

    /**
     * A signed link to a private file. Links stay the same for the rest of
     * the current hour and expire one to two hours from now, so browsers can
     * cache photos between page loads.
     */
    public static function url(string $path): string
    {
        return URL::temporarySignedRoute(
            'files.show',
            Carbon::now()->startOfHour()->addHours(2),
            ['path' => $path],
            absolute: false,
        );
    }

    private static function readImage(UploadedFile $file): GdImage
    {
        $image = @imagecreatefromstring((string) $file->getContent());

        if ($image === false) {
            throw new InvalidArgumentException('The uploaded file is not a readable image.');
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    private static function fitWithin(GdImage $image, int $maxSide): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = $maxSide / max($width, $height);

        if ($scale >= 1) {
            return $image;
        }

        $resized = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));

        if ($resized === false) {
            throw new InvalidArgumentException('The image could not be resized.');
        }

        imagealphablending($resized, false);
        imagesavealpha($resized, true);

        return $resized;
    }

    private static function encodeWebp(GdImage $image): string
    {
        ob_start();
        imagewebp($image, null, self::WEBP_QUALITY);

        return (string) ob_get_clean();
    }
}
