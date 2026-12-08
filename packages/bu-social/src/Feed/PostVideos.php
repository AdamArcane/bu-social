<?php

declare(strict_types=1);

namespace bu\Social\Feed;

use bu\Social\Support\ImageStore;
use Illuminate\Filesystem\LocalFilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Liberu\SocialNetwork\Media\Actions\MarkMediaReady;
use Liberu\SocialNetwork\Media\Actions\RegisterMediaAsset;
use Liberu\SocialNetwork\Media\Models\MediaAsset;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use SplTempFileObject;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final readonly class PostVideos
{
    public const MAX_KB = 12288;

    public function __construct(
        private RegisterMediaAsset $register,
        private MarkMediaReady $ready,
        private ImageStore $images,
    ) {}

    public static function accepts(?UploadedFile $file): bool
    {
        return $file !== null && str_starts_with((string) $file->getMimeType(), 'video/');
    }

    public function store(TemporaryUploadedFile $file): string
    {
        $extension = $file->guessExtension() ?? 'bin';
        $path = 'post-videos/'.Str::uuid().'.'.$extension;
        $stream = $file->readStream();

        if (! is_resource($stream)) {
            throw ValidationException::withMessages(['photo' => __('The video could not be saved. Try again.')]);
        }

        try {
            $stored = $this->images->disk(private: true)->put($path, $stream, [
                'ContentType' => $file->getMimeType(),
            ]);
        } finally {
            fclose($stream);
        }

        if (! $stored) {
            throw ValidationException::withMessages(['photo' => __('The video could not be saved. Try again.')]);
        }

        return $path;
    }

    public function register(Profile $author, string $path, UploadedFile $file): MediaAsset
    {
        $asset = $this->register->handle($author, [
            'type' => 'video',
            'disk' => ImageStore::diskName(private: true),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
        ]);

        return $this->ready->handle($author, $asset);
    }

    public function response(MediaAsset $asset): BinaryFileResponse
    {
        abort_unless(str_starts_with((string) $asset->mime_type, 'video/'), 404);

        $disk = Storage::disk($asset->disk);
        abort_unless($disk->exists($asset->path), 404);
        $headers = [
            'Content-Type' => $asset->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($disk instanceof LocalFilesystemAdapter) {
            return new BinaryFileResponse($disk->path($asset->path), headers: $headers, public: false);
        }

        $stream = $disk->readStream($asset->path);
        abort_unless(is_resource($stream), 404);

        // Seekable even when the private disk is remote. Symfony handles browser byte ranges.
        $file = new SplTempFileObject();
        try {
            $bytes = 0;
            while (! feof($stream)) {
                $chunk = fread($stream, 65536);
                if ($chunk === false || $file->fwrite($chunk) !== strlen($chunk)) {
                    throw new RuntimeException('The post video could not be read.');
                }
                $bytes += strlen($chunk);
                abort_if($bytes > self::MAX_KB * 1024, 404);
            }
        } finally {
            fclose($stream);
        }

        return new BinaryFileResponse($file, headers: $headers, public: false);
    }
}
