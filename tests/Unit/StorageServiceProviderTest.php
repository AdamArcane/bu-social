<?php

use App\Providers\StorageServiceProvider;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

it('leaves the s3 driver alone when TLS verification is not disabled', function () {
    config(['filesystems.disks.r2.options.verify' => true]);

    (new StorageServiceProvider(app()))->boot();

    $disk = Storage::build(s3DiskConfig() + ['endpoint' => 'https://r2.invalid']);

    expect($disk)->toBeInstanceOf(FilesystemAdapter::class);
});

it('builds an s3 disk with a configured endpoint when TLS verification is disabled', function () {
    config(['filesystems.disks.r2.options.verify' => false]);

    (new StorageServiceProvider(app()))->boot();

    $disk = Storage::build(s3DiskConfig() + ['endpoint' => 'https://r2.invalid']);

    expect($disk)->toBeInstanceOf(FilesystemAdapter::class)
        ->and($disk->getClient()->getEndpoint()->getHost())->toBe('r2.invalid');
});

it('builds an s3 disk without an endpoint when TLS verification is disabled', function () {
    config(['filesystems.disks.r2.options.verify' => false]);

    (new StorageServiceProvider(app()))->boot();

    expect(Storage::build(s3DiskConfig()))->toBeInstanceOf(FilesystemAdapter::class);
});

/**
 * @return array{driver: string, key: string, secret: string, region: string, bucket: string, throw: bool}
 */
function s3DiskConfig(): array
{
    return [
        'driver' => 's3',
        'key' => 'key',
        'secret' => 'secret',
        'region' => 'auto',
        'bucket' => 'bucket',
        'throw' => false,
    ];
}
