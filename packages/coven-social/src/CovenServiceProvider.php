<?php

declare(strict_types=1);

namespace Coven\Social;

use App\Models\GroupDiscussion;
use Coven\Social\Encouragement\ReplyWishes;
use Coven\Social\Encouragement\WarmThoughts;
use Coven\Social\Feed\FanOutPublication;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Liberu\SocialNetwork\Publishing\Events\PublicationPublished;
use Liberu\SocialNetwork\Publishing\Models\Publication;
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

        Event::listen(PublicationPublished::class, FanOutPublication::class);
        $this->forgetEncouragementWithItsSubject();

        $this->publishes([__DIR__.'/../config/coven.php' => config_path('coven.php')], 'coven-config');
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
