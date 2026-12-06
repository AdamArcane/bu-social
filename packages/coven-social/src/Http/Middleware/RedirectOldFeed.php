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
 *
 * The /app Publications page was a bare copy of the same composer plus a list of your own
 * posts, both of which the home and your profile now cover; it opens the home composer.
 *
 * The /app Conversations page listed conversation titles and nothing more; messages now live
 * at /messages.
 *
 * Notifications moved into the shell at /notifications, where gestures read as sentences.
 *
 * Edit profile moved into the shell at /settings/profile.
 */
final class RedirectOldFeed
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET')) {
            return $next($request);
        }

        if ($request->routeIs('filament.app.pages.conversations')) {
            return redirect()->route('coven.messages');
        }

        if ($request->routeIs('filament.app.pages.publications')) {
            return redirect()->route('coven.home', ['compose' => 1]);
        }

        if ($request->routeIs('filament.app.pages.notifications')) {
            return redirect()->route('coven.notifications');
        }

        if ($request->routeIs('filament.app.pages.edit-profile')) {
            return redirect()->route('coven.settings.profile');
        }

        if (! $request->routeIs('filament.app.pages.entries')) {
            return $next($request);
        }

        $post = $request->query('post');

        return is_string($post) && Str::isUuid($post)
            ? redirect()->route('coven.post', ['post' => $post])
            : redirect()->route('coven.home');
    }
}
