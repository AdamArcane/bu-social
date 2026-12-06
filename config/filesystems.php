<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

        // Cloudflare R2, through the S3 driver, for public files such as avatars (BU_MEDIA_DISK=r2).
        // The public URL is the bucket's custom domain, so files come from Cloudflare's CDN.
        // Never use this disk for photos inside posts: they must not have a public URL (see r2-private).
        'r2' => [
            'driver' => 's3',
            'key' => env('R2_ACCESS_KEY_ID'),
            'secret' => env('R2_SECRET_ACCESS_KEY'),
            'region' => 'auto',
            'bucket' => env('R2_BUCKET'),
            'endpoint' => env('R2_ENDPOINT'),
            'url' => env('R2_PUBLIC_URL'),
            'use_path_style_endpoint' => true,
            // R2 does not support the SDK's newer default checksum headers.
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
            // Merge cache control and SSL verification options for the AWS HTTP client
            'options' => [
                'CacheControl' => 'public, max-age=31536000, immutable',
                // Local development: disable SSL verification for Cloudflare R2
                'verify' => env('AWS_VERIFY_SSL', true),
            ],
            'throw' => false,
            'report' => false,
        ],

        // A second R2 bucket for photos inside posts (BU_MEDIA_PRIVATE_DISK=r2-private). It has no
        // public URL and no custom domain: the only way to a file is the app's permission-checked
        // route, which streams it, so the privacy levels cannot be bypassed with a link.
        'r2-private' => [
            'driver' => 's3',
            'key' => env('R2_PRIVATE_ACCESS_KEY_ID'),
            'secret' => env('R2_PRIVATE_SECRET_ACCESS_KEY'),
            'region' => 'auto',
            'bucket' => env('R2_PRIVATE_BUCKET'),
            'endpoint' => env('R2_PRIVATE_ENDPOINT'),
            'visibility' => 'private',
            'use_path_style_endpoint' => true,
            // R2 does not support the SDK's newer default checksum headers.
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
            // Local development: disable SSL verification for Cloudflare R2 (passed to Guzzle HTTP client)
            'options' => [
                'verify' => env('AWS_VERIFY_SSL', true),
            ],
            'throw' => true,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
