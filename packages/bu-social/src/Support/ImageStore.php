<?php

declare(strict_types=1);

namespace bu\Social\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Turns an uploaded photo into the file that is kept.
 *
 * The upload is decoded, turned upright, scaled down to a maximum edge and encoded again as WebP
 * (JPEG, or PNG for a PNG upload, where this PHP build has no WebP). Only that result is stored,
 * under a random name, so the original never reaches the disk and every piece of metadata it
 * carried (location, camera, owner, timestamps) goes with it. Disks come from config('bu.media'),
 * so the same code writes to local storage or to an S3 compatible bucket such as Cloudflare R2.
 */
final class ImageStore
{
    /**
     * @param  string  $directory  folder on the disk, such as "avatars"
     * @param  string  $size  a key of config('bu.media.sizes'), the longest edge in pixels
     * @param  bool  $private  use the private disk (served by the app after a permission check)
     * @return string|null the stored path, or null when the file could not be read or saved
     */
    public function store(UploadedFile $file, string $directory, string $size, bool $private = false): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $path = (string) $file->getRealPath();
        $contents = $path !== '' ? file_get_contents($path) : false;
        $image = $contents === false ? false : @imagecreatefromstring($contents);

        if (! $image instanceof GdImage) {
            return null;
        }

        $image = $this->scaled($this->upright($image, $path), $this->longestEdge($size));
        [$bytes, $extension] = $this->encoded($image, (string) $file->getMimeType());

        if ($bytes === null) {
            return null;
        }

        $target = trim($directory, '/').'/'.Str::uuid()->toString().'.'.$extension;

        return $this->disk($private)->put($target, $bytes) ? $target : null;
    }

    /** The disk uploads of this kind live on. */
    public static function diskName(bool $private = false): string
    {
        return (string) config($private ? 'bu.media.private_disk' : 'bu.media.disk');
    }

    /** @return \Illuminate\Contracts\Filesystem\Filesystem */
    public function disk(bool $private = false)
    {
        return Storage::disk(self::diskName($private));
    }

    private function longestEdge(string $size): int
    {
        return max(64, (int) config("bu.media.sizes.{$size}", 1600));
    }

    /** Camera photos are often stored sideways with an orientation tag; apply it, because the tag is dropped. */
    private function upright(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $degrees = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($degrees === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $degrees, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function scaled(GdImage $image, int $longestEdge): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if (max($width, $height) <= $longestEdge) {
            return $image;
        }

        $ratio = $longestEdge / max($width, $height);
        $scaled = imagescale($image, max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)), IMG_BICUBIC);

        return $scaled instanceof GdImage ? $scaled : $image;
    }

    /** @return array{0: ?string, 1: string} the encoded bytes and their file extension */
    private function encoded(GdImage $image, string $sourceMime): array
    {
        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        $quality = min(100, max(40, (int) config('bu.media.quality', 82)));
        [$extension, $encode] = match (true) {
            function_exists('imagewebp') => ['webp', fn () => imagewebp($image, null, $quality)],
            $sourceMime === 'image/png' => ['png', fn () => imagepng($image)],
            default => ['jpg', fn () => imagejpeg($image, null, $quality)],
        };

        ob_start();
        $ok = $encode();
        $bytes = (string) ob_get_clean();

        return [$ok && $bytes !== '' ? $bytes : null, $extension];
    }
}
