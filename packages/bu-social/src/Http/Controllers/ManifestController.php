<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use Illuminate\Http\JsonResponse;

/** The web app manifest: what a phone needs to install the site as an app. */
final class ManifestController
{
    public function __invoke(): JsonResponse
    {
        $name = (string) config('bu.brand.name');
        $icon = fn (string $key, string $size, string $purpose): array => [
            'src' => '/'.ltrim((string) config("bu.brand.{$key}"), '/'),
            'sizes' => $size,
            'type' => 'image/png',
            'purpose' => $purpose,
        ];

        return response()->json([
            'id' => '/',
            'name' => $name,
            'short_name' => $name,
            'description' => (string) config('bu.brand.description'),
            'start_url' => route('bu.home', [], false),
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#f8f1e9',
            'theme_color' => '#f8f1e9',
            'icons' => [
                $icon('app_icon_small', '192x192', 'any'),
                $icon('app_icon', '512x512', 'any'),
                $icon('app_icon_maskable', '512x512', 'maskable'),
            ],
        ], options: JSON_UNESCAPED_SLASHES)->header('Content-Type', 'application/manifest+json');
    }
}
