<?php

declare(strict_types=1);

namespace Coven\Social;

use Coven\Social\Feed\FanOutPublication;
use Coven\Social\Http\Middleware\EnsureNotSuspended;
use Coven\Social\Messaging\MessageGuard;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Liberu\SocialNetwork\Messaging\Models\Message;
use Liberu\SocialNetwork\Publishing\Events\PublicationPublished;
use Livewire\Livewire;

/**
 * Composes Coven's own front end over the upstream social-network modules.
 *
 * Nothing here edits a module: it consumes their public actions, models and events,
 * so `composer update` can replace modules/ without touching Coven.
 */
final class CovenServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/coven.php', 'coven');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'coven');
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'coven');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        // Livewire 4 resolves "coven::name" through a namespace, not explicit registrations.
        Livewire::addNamespace('coven', classNamespace: 'Coven\\Social\\Livewire');

        // A suspension takes effect on the next click, not only the next page load.
        Livewire::addPersistentMiddleware([EnsureNotSuspended::class]);

        Event::listen(PublicationPublished::class, FanOutPublication::class);

        // No message crosses a block, whichever route it arrives by.
        Message::creating(fn (Message $message) => app(MessageGuard::class)->creating($message));

        $this->publishes([__DIR__.'/../config/coven.php' => config_path('coven.php')], 'coven-config');
    }
}
