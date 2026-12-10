<?php

declare(strict_types=1);

namespace bu\Social\Support;

/**
 * The pages search engines are invited to, and the one way to spell their public address.
 * Addresses come from app.url, so a proxy or a second domain never becomes the canonical one.
 */
final class PublicPages
{
    /** @return list<string> the paths listed in the sitemap */
    public static function paths(): array
    {
        return [
            '/',
            route('login', [], false),
            route('bu.about', [], false),
            route('bu.how-it-works', [], false),
            route('bu.guidelines', [], false),
            route('bu.contact', [], false),
            route('bu.accessibility', [], false),
            route('bu.updates', [], false),
            route('bu.terms', [], false),
            route('bu.privacy-policy', [], false),
            route('bu.child-safety', [], false),
        ];
    }

    public static function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }
}
