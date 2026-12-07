<?php

namespace App\Providers;

use Aws\S3\S3Client;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\Filesystem;

class StorageServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // For local development with ddev, disable SSL verification for Cloudflare R2.
        // ddev's OpenSSL 3.5.7 cannot negotiate TLS with Cloudflare due to cipher/protocol
        // mismatches. This workaround passes verify => false directly to the S3Client options.
        //
        // Production MUST NOT use this: set AWS_VERIFY_SSL=true or omit it (defaults to true).
        if (config('filesystems.disks.r2.options.verify') === false) {
            app('filesystem')->extend('s3', function ($app, $config) {
                $options = [
                    'version' => 'latest',
                    'region' => $config['region'],
                    'credentials' => [
                        'key' => $config['key'],
                        'secret' => $config['secret'],
                    ],
                ];

                if (isset($config['endpoint'])) {
                    $options['endpoint'] = $config['endpoint'];
                }

                // Pass verify: false directly to the S3 client. The AWS SDK v3 passes
                // any unrecognized options through to Guzzle's client options.
                $options['verify'] = false;

                $client = new S3Client($options);

                $adapter = new AwsS3V3Adapter($client, $config['bucket'], $config['path'] ?? '');

                return new FilesystemAdapter(
                    new Filesystem($adapter),
                    $adapter,
                    $config
                );
            });
        }
    }
}
