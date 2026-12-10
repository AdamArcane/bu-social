<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use bu\Social\Support\PublicPages;
use Illuminate\Http\Response;

final class SitemapController
{
    public function __invoke(): Response
    {
        $entries = implode('', array_map(
            fn (string $path): string => '<url><loc>'.e(PublicPages::url($path)).'</loc></url>'."\n",
            PublicPages::paths(),
        ));

        return response(
            '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .$entries
            .'</urlset>'."\n",
        )->header('Content-Type', 'application/xml');
    }
}
