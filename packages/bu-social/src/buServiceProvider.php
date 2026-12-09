<?php

declare(strict_types=1);

namespace bu\Social;

use App\Models\GroupDiscussion;
use App\Models\User;
use bu\Social\Console\EndSuspensions;
use bu\Social\Console\PruneRestrictions;
use bu\Social\Digest\SendDigests;
use bu\Social\Encouragement\ReplyWishes;
use bu\Social\Encouragement\WarmThoughts;
use bu\Social\Feed\FanOutPublication;
use bu\Social\Http\Middleware\EnsureNotSuspended;
use bu\Social\Live\NudgeGroupMembers;
use bu\Social\Live\NudgeNotificationOwner;
use bu\Social\Live\Nudger;
use bu\Social\Messaging\MessageGuard;
use bu\Social\Notifications\Push;
use bu\Social\Privacy\Closeness;
use bu\Social\Privacy\Level;
use bu\Social\Profile\DeletedMemberFiles;
use bu\Social\Promotions\Campaign;
use bu\Social\Promotions\CampaignPolicy;
use bu\Social\Releases\Releases;
use bu\Social\Support\Markup;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;
use Liberu\SocialNetwork\Messaging\Models\Message;
use Liberu\SocialNetwork\Notifications\Events\NotificationCreated;
use Liberu\SocialNetwork\Notifications\Events\NotificationStateChanged;
use Liberu\SocialNetwork\Publishing\Events\PublicationPublished;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;
use Minishlink\WebPush\WebPush;

/**
 * Composes bu's own front end over the upstream social-network modules.
 *
 * Nothing here edits a module: it consumes their public actions, models and events,
 * so `composer update` can replace modules/ without touching bu.
 */
final class buServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/bu.php', 'bu');

        $this->app->singleton(Markup::class);
        $this->app->singleton(Releases::class, fn (): Releases => new Releases(base_path('VERSION'), base_path('releases')));

        // Read once per request, forgotten before the next: safe under Octane.
        $this->app->scoped(Closeness::class);
        $this->registerLiveConnection();

        // Holds a queue of messages, so every send gets its own.
        $this->app->bind(WebPush::class, Push::sender(...));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'bu');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'bu');
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'bu');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        Gate::policy(Campaign::class, CampaignPolicy::class);
        $this->acceptPrivacyLevels();
        $this->acceptReactions();

        // Livewire holds every upload to 12 MB by default; the largest thing a member may upload is a video.
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:'.(int) config('bu.video.max_kb')]]);

        $this->commands([EndSuspensions::class, PruneRestrictions::class, SendDigests::class]);
        Schedule::command(EndSuspensions::class)->everyMinute()->onOneServer()->withoutOverlapping();
        Schedule::command(PruneRestrictions::class)->daily()->at('02:30')->onOneServer();
        // Every hour, because 9 AM arrives at a different hour for each timezone. Sends nothing while the admin switch is off.
        Schedule::command(SendDigests::class)->hourly()->onOneServer()->withoutOverlapping();

        // Livewire 4 resolves "bu::name" through a namespace, not explicit registrations.
        Livewire::addNamespace('bu', classNamespace: 'bu\\Social\\Livewire');

        // A suspension takes effect on the next click, not only the next page load.
        Livewire::addPersistentMiddleware([EnsureNotSuspended::class]);

        Event::listen(PublicationPublished::class, FanOutPublication::class);

        // Account deletion takes the member's uploaded files with it, not only their rows.
        User::deleting(fn (User $user) => app(DeletedMemberFiles::class)->forgetAfterDelete($user));
        $this->forgetEncouragementWithItsSubject();
        Event::listen([NotificationCreated::class, NotificationStateChanged::class], NudgeNotificationOwner::class);
        GroupDiscussion::created(fn (GroupDiscussion $discussion) => app(NudgeGroupMembers::class)->handle($discussion));

        // A friendship made or ended anywhere, even through a module, is seen at once.
        Relationship::saved(fn () => $this->app->make(Closeness::class)->flush());
        Relationship::deleted(fn () => $this->app->make(Closeness::class)->flush());

        // No message crosses a block, whichever route it arrives by.
        Message::creating(fn (Message $message) => app(MessageGuard::class)->creating($message));

        $this->publishes([__DIR__.'/../config/bu.php' => config_path('bu.php')], 'bu-config');
    }

    /**
     * Let the modules store bu's privacy levels in their own audience and visibility columns.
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

    /** The engagement module only stores reactions it has been told about, so tell it bu's. */
    private function acceptReactions(): void
    {
        config(['social-network-engagement.reaction_types' => array_keys(config('bu.reactions'))]);
    }

    /**
     * bu's live nudges go through their own broadcasting connection, built from the app's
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
        $reverb['client_options'] = [...(array) ($reverb['client_options'] ?? []), 'timeout' => (int) config('bu.live.timeout', 2), 'connect_timeout' => (int) config('bu.live.timeout', 2)];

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
