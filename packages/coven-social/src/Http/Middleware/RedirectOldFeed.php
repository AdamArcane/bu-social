<?php

declare(strict_types=1);

namespace Coven\Social\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * The /app following feed now lives on the Coven home, and its single-post view on
 * /posts/{post}. Old links, including notification links, land in the new places.
 */
final class RedirectOldFeed
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || ! $request->routeIs('filament.app.pages.entries')) {
            return $next($request);
        }

        $post = $request->query('post');

        return is_string($post) && Str::isUuid($post)
            ? redirect()->route('coven.post', ['post' => $post])
            : redirect()->route('coven.home');
    }
}
