<?php

declare(strict_types=1);

namespace Coven\Social;

use App\Models\GroupDiscussion;
use Coven\Social\Encouragement\ReplyWishes;
use Coven\Social\Encouragement\WarmThoughts;
use Coven\Social\Feed\FanOutPublication;
use Coven\Social\Http\Middleware\EnsureNotSuspended;
use Coven\Social\Live\NudgeGroupMembers;
use Coven\Social\Live\NudgeNotificationOwner;
use Coven\Social\Live\Nudger;
use Coven\Social\Messaging\MessageGuard;
use Coven\Social\Privacy\Closeness;
use Coven\Social\Privacy\Level;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Liberu\SocialNetwork\Messaging\Models\Message;
use Liberu\SocialNetwork\Notifications\Events\NotificationCreated;
use Liberu\SocialNetwork\Notifications\Events\NotificationStateChanged;
use Liberu\SocialNetwork\Publishing\Events\PublicationPublished;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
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

        // Read once per request, forgotten before the next: safe under Octane.
        $this->app->scoped(Closeness::class);
        $this->registerLiveConnection();
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'coven');
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'coven');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        $this->acceptPrivacyLevels();

        // Livewire 4 resolves "coven::name" through a namespace, not explicit registrations.
        Livewire::addNamespace('coven', classNamespace: 'Coven\\Social\\Livewire');

        // A suspension takes effect on the next click, not only the next page load.
        Livewire::addPersistentMiddleware([EnsureNotSuspended::class]);

        Event::listen(PublicationPublished::class, FanOutPublication::class);
        $this->forgetEncouragementWithItsSubject();
        Event::listen([NotificationCreated::class, NotificationStateChanged::class], NudgeNotificationOwner::class);
        GroupDiscussion::created(fn (GroupDiscussion $discussion) => app(NudgeGroupMembers::class)->handle($discussion));

        // A friendship made or ended anywhere, even through a module, is seen at once.
        Relationship::saved(fn () => $this->app->make(Closeness::class)->flush());
        Relationship::deleted(fn () => $this->app->make(Closeness::class)->flush());

        // No message crosses a block, whichever route it arrives by.
        Message::creating(fn (Message $message) => app(MessageGuard::class)->creating($message));

        $this->publishes([__DIR__.'/../config/coven.php' => config_path('coven.php')], 'coven-config');
    }

    /**
     * Let the modules store Coven's privacy levels in their own audience and visibility columns.
     * Module code that does not know a level treats it as hidden, so this can only fail closed.
     */
    private function acceptPrivacyLevels(): void
    {
        config([
            // "followers" stays accepted because the feed module's own publish action writes it.
            'social-network-publishing.audiences' => [...array_map(fn (Level $level): string => $level->value, Level::forPosts()), ...array_keys(Level::LEGACY)],
            'social-network-profiles.visibilities' => array_map(fn (Level $level): string => $level->value, array_reverse(Level::forSettings())),
        ]);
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

    /** A deleted post or discussion takes its reply wish and warm thoughts with it. */
    private function forgetEncouragementWithItsSubject(): void
    {
        $forget = function (string $type, string $id): void {
            $this->app->make(ReplyWishes::class)->forget($type, $id);
            $this->app->make(WarmThoughts::class)->forget($type, $id);
        };

        Publication::deleted(fn (Publication $post) => $forget(ReplyWishes::POST, (string) $post->getKey()));

        if (class_exists(GroupDiscussion::class)) {
            GroupDiscussion::deleted(fn (GroupDiscussion $discussion) => $forget(ReplyWishes::DISCUSSION, (string) $discussion->getKey()));
        }
    }
}
