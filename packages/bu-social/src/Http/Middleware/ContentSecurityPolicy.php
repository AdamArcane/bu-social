<?php

declare(strict_types=1);

namespace bu\Social\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The one Content-Security-Policy directive bu sets: which sites a page may frame. Only the
 * players of the video platforms in config('bu.embeds') are allowed, so a page can never frame
 * anything else. Nothing else is restricted here: a full policy would need per-app tuning of the
 * scripts and styles Livewire and Vite rely on, and is a separate, deliberate step.
 */
final class ContentSecurityPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $hosts = collect((array) config('bu.embeds'))->pluck('embed_host')->unique()->map(fn (string $host): string => "https://{$host}");
        $response->headers->set('Content-Security-Policy', 'frame-src '.$hosts->implode(' '));

        // Livewire navigation retains the policy of the first document in the member shell.
        if ($request->routeIs('bu.*') && $request->user() && $response->isSuccessful()
            && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Permissions-Policy', 'geolocation=(), camera=(self), microphone=(), interest-cohort=()');
        }

        return $response;
    }
}
