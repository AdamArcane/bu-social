<?php

declare(strict_types=1);

namespace Coven\Social;

use Coven\Social\Feed\FanOutPublication;
use Coven\Social\Livewire\Composer;
use Coven\Social\Livewire\Home;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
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
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'coven');
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'coven');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        Livewire::component('coven::home', Home::class);
        Livewire::component('coven::composer', Composer::class);

        Event::listen(PublicationPublished::class, FanOutPublication::class);

        $this->publishes([__DIR__.'/../config/coven.php' => config_path('coven.php')], 'coven-config');
    }
}
