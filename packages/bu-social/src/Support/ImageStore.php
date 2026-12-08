<?php

declare(strict_types=1);

namespace bu\Social\Support;

use finfo;
use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Turns an uploaded photo into the file that is kept.
 *
 * The upload is decoded, turned upright, scaled down to a maximum edge and encoded again as WebP.
 * Only that result is stored, under a random name, so the original never reaches the disk and
 * every piece of metadata it carried (location, camera, owner, timestamps) goes with it. The one
 * exception is an animated GIF where the caller asks to keep it (see store()). Disks come from
 * config('bu.media'), so the same code writes to local storage or to an S3 compatible bucket
 * such as Cloudflare R2.
 */
final class ImageStore
{
    /**
     * @param  string  $directory  folder on the disk, such as "avatars"
     * @param  string  $size  a key of config('bu.media.sizes'), the longest edge in pixels
     * @param  bool  $private  use the private disk (served by the app after a permission check)
     * @param  float|null  $aspect  width over height to crop the centre of the photo to before scaling (null keeps the photo's own shape)
     * @param  bool  $keepAnimation  keep a GIF as the GIF it is. Re-encoding would freeze it on its first frame,
     *                               so it is stored as uploaded (the caller has already capped its size and dimensions)
     * @return string|null the stored path, or null when the file is not an image that can be decoded
     *
     * @throws RuntimeException when the server cannot store the result (no WebP support, or the disk refuses it)
     */
    public function store(UploadedFile $file, string $directory, string $size, bool $private = false, bool $keepAnimation = false, ?float $aspect = null): ?string
    {
        $path = (string) $file->getRealPath();
        $original = (string) file_get_contents($path);
        $image = @imagecreatefromstring($original);

        if (! $image instanceof GdImage) {
            return null;
        }

        $folder = trim($directory, '/').'/'.Str::uuid()->toString();

        if ($keepAnimation && (getimagesizefromstring($original)[2] ?? null) === IMAGETYPE_GIF) {
            return $this->write($folder.'.gif', $original, $private);
        }

        return $this->write($folder.'.webp', $this->encoded($this->scaled($this->cropped($this->upright($image, $path), $aspect), $size)), $private);
    }

    /** @throws RuntimeException when the disk refuses the file */
    private function write(string $target, string $bytes, bool $private): string
    {
        if (! $this->disk($private)->put($target, $bytes)) {
            throw new RuntimeException("The {$target} photo could not be written to disk ".self::diskName($private).'.');
        }

        return $target;
    }

    /**
     * The disk uploads of this kind live on.
     *
     * @throws RuntimeException when BU_MEDIA_DISK or BU_MEDIA_PRIVATE_DISK is not set
     */
    public static function diskName(bool $private = false): string
    {
        $key = $private ? 'bu.media.private_disk' : 'bu.media.disk';
        $name = config($key);

        return is_string($name) && $name !== '' ? $name : throw new RuntimeException("Set {$key} (".($private ? 'BU_MEDIA_PRIVATE_DISK' : 'BU_MEDIA_DISK').') to the name of a disk in config/filesystems.php.');
    }

    /** @return Filesystem */
    public function disk(bool $private = false)
    {
        return Storage::disk(self::diskName($private));
    }

    /**
     * A stored private image as a response, for a route that has already checked who may see it.
     * The type comes from the file's own first bytes: the disk's mimeType() falls back to the
     * extension for anything it cannot place, so a text file named .webp would be served as an image.
     */
    public function response(string $path): StreamedResponse
    {
        $disk = $this->disk(private: true);
        abort_unless($disk->exists($path), 404);

        $stream = $disk->readStream($path);
        $contentType = (new finfo(FILEINFO_MIME_TYPE))->buffer((string) fread($stream, 64));
        fclose($stream);
        abort_unless(in_array($contentType, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true), 404);

        return $disk->response($path, headers: [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Camera photos are often stored sideways with an orientation tag; apply it, because the tag is dropped. */
    private function upright(GdImage $image, string $path): GdImage
    {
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

        return imagerotate($image, $degrees, 0) ?: throw new RuntimeException('The photo could not be turned upright.');
    }

    /** Cuts the largest centred rectangle of the given shape out of the photo. */
    private function cropped(GdImage $image, ?float $aspect): GdImage
    {
        if ($aspect === null) {
            return $image;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $cropWidth = min($width, (int) round($height * $aspect));
        $cropHeight = min($height, (int) round($width / $aspect));

        return imagecrop($image, ['x' => intdiv($width - $cropWidth, 2), 'y' => intdiv($height - $cropHeight, 2), 'width' => $cropWidth, 'height' => $cropHeight])
            ?: throw new RuntimeException('The photo could not be cropped.');
    }

    private function scaled(GdImage $image, string $size): GdImage
    {
        $longestEdge = (int) config("bu.media.sizes.{$size}");
        $width = imagesx($image);
        $height = imagesy($image);

        if (max($width, $height) <= $longestEdge) {
            return $image;
        }

        $ratio = $longestEdge / max($width, $height);

        return imagescale($image, max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)), IMG_BICUBIC) ?: throw new RuntimeException('The photo could not be resized.');
    }

    private function encoded(GdImage $image): string
    {
        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        $ok = imagewebp($image, null, (int) config('bu.media.quality'));
        $bytes = (string) ob_get_clean();

        return $ok && $bytes !== '' ? $bytes : throw new RuntimeException('The photo could not be encoded as WebP.');
    }
}
