<?php

declare(strict_types=1);

namespace Liberu\SocialNetwork\Feed\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Support\Facades\Route;

final class FeedFilamentPlugin implements Plugin
{
    public static function make(): self
    {
        return new self();
    }

    public function getId(): string
    {
        return 'module-social-network-feed-filament';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([Pages\Entries::class])
            ->authenticatedRoutes(function (): void {
                Route::get('following/photos/{postId}', Http\ShowFollowingPhoto::class)
                    ->whereUuid('postId')->name('following.photo');
            });
    }

    public function boot(Panel $panel): void {}
}
