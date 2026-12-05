<?php

declare(strict_types=1);

namespace Liberu\SocialNetwork\Notifications\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Notifications\Actions\MarkRead;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;

final class Notifications extends Page
{
    protected string $view = 'social-network-notifications-filament::pages.notifications';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bell';

    protected static string|\UnitEnum|null $navigationGroup = 'Social Network';

    protected function getViewData(): array
    {
        return ['notifications' => app()->call([$this, 'notifications'])];
    }

    public function openPost(string $notificationId, GetProfile $get, MarkRead $mark): void
    {
        abort_unless(auth()->check() && Str::isUuid($notificationId) && Route::has('filament.app.pages.entries'), 404);

        $profile = $get->forUser(auth()->id());
        $notification = SocialNotification::query()->where('profile_id', $profile->getKey())
            ->whereIn('kind', ['post_comment', 'comment_reply'])->findOrFail($notificationId);
        $postId = $notification->payload['publication_id'] ?? null;
        abort_unless(is_string($postId) && Str::isUuid($postId), 404);

        if ($notification->state === 'unread') {
            $mark->handle($profile, $notificationId);
        }

        $this->redirectRoute('filament.app.pages.entries', ['post' => $postId]);
    }

    public function notifications(GetProfile $get): mixed
    {
        abort_unless(auth()->check(), 404);

        return SocialNotification::query()->where('profile_id', $get->forUser(auth()->id())->getKey())->latest()->limit(50)->get();
    }
}
