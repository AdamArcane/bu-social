<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use bu\Social\Support\PublicPages;
use Filament\Facades\Filament;
use Illuminate\Http\Response;

/** Keeps crawlers out of the admin panels and everything that belongs to members. */
final class RobotsController
{
    public function __invoke(): Response
    {
        $panels = array_map(fn (string $id): string => '/'.Filament::getPanel($id)->getPath(), ['admin', 'app']);

        // A rule is a prefix match: "$" and a trailing slash keep /privacy off /privacy-policy,
        // and /app off anything that merely starts with those letters.
        $disallowed = [
            ...array_merge(...array_map(fn (string $path): array => [$path.'$', $path.'/'], $panels)),
            '/@',
            '/account/',
            '/api/',
            '/dashboard',
            '/discover',
            '/groups',
            '/home',
            '/invite',
            '/kind-words',
            '/live/',
            '/messages',
            '/notifications',
            '/people',
            '/posts/',
            '/privacy$',
            '/reflections',
            '/safety/',
            '/settings',
            '/teams/',
            '/user/',
            '/welcome',
        ];

        $lines = [
            'User-agent: *',
            ...array_map(fn (string $path): string => 'Disallow: '.$path, $disallowed),
            '',
            'Sitemap: '.PublicPages::url('sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
