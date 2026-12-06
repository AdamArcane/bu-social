<?php

declare(strict_types=1);

namespace Coven\Social;

use App\Models\GroupDiscussion;
use Coven\Social\Feed\FanOutPublication;
use Coven\Social\Http\Middleware\EnsureNotSuspended;
use Coven\Social\Live\NudgeGroupMembers;
use Coven\Social\Live\NudgeNotificationOwner;
use Coven\Social\Live\Nudger;
use Coven\Social\Messaging\MessageGuard;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Liberu\SocialNetwork\Messaging\Models\Message;
use Liberu\SocialNetwork\Notifications\Events\NotificationCreated;
use Liberu\SocialNetwork\Notifications\Events\NotificationStateChanged;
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
        $this->registerLiveConnection();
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
        Event::listen([NotificationCreated::class, NotificationStateChanged::class], NudgeNotificationOwner::class);
        GroupDiscussion::created(fn (GroupDiscussion $discussion) => app(NudgeGroupMembers::class)->handle($discussion));

        // No message crosses a block, whichever route it arrives by.
        Message::creating(fn (Message $message) => app(MessageGuard::class)->creating($message));

        $this->publishes([__DIR__.'/../config/coven.php' => config_path('coven.php')], 'coven-config');
    }

    /**
     * Coven's live nudges go through their own broadcasting connection, built from the app's
     * Reverb settings. The default connection is left alone, so upstream modules' own broadcasts
     * (which carry content, and one of which uses a presence channel) are not switched on with it.
     */
    private function registerLiveConnection(): void
    {
        $key = 'broadcasting.connections.'.Nudger::CONNECTION;

        if (config($key) !== null) {
            return;
        }

        $reverb = (array) config('broadcasting.connections.reverb', []);
        $reverb['client_options'] = [...(array) ($reverb['client_options'] ?? []), 'timeout' => (int) config('coven.live.timeout', 2), 'connect_timeout' => (int) config('coven.live.timeout', 2)];

        config([$key => $reverb]);
    }
}
