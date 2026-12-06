<?php

use Coven\Social\Http\Controllers\InviteController;
use Coven\Social\Http\Controllers\LiveController;
use Coven\Social\Http\Controllers\SupportUsController;
use Coven\Social\Http\Middleware\EnsureNotSuspended;
use Coven\Social\Http\Middleware\EnsureOnboarded;
use Coven\Social\Livewire\Conversation;
use Coven\Social\Livewire\Discussion;
use Coven\Social\Livewire\EditProfile;
use Coven\Social\Livewire\Group;
use Coven\Social\Livewire\Groups;
use Coven\Social\Livewire\Home;
use Coven\Social\Livewire\InviteFriends;
use Coven\Social\Livewire\Journal;
use Coven\Social\Livewire\KindWords;
use Coven\Social\Livewire\MemberProfile;
use Coven\Social\Livewire\Messages;
use Coven\Social\Livewire\MessageSettings;
use Coven\Social\Livewire\NewMessage;
use Coven\Social\Livewire\Notifications;
use Coven\Social\Livewire\People;
use Coven\Social\Livewire\Post;
use Coven\Social\Livewire\Privacy;
use Coven\Social\Livewire\ReportsQueue;
use Coven\Social\Livewire\SafetySettings;
use Coven\Social\Livewire\Welcome;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:sanctum', config('jetstream.auth_session', 'auth.session'), EnsureNotSuspended::class, EnsureOnboarded::class])
    ->group(function (): void {
        Route::livewire('/home', Home::class)->name('coven.home');
        Route::livewire('/posts/{post}', Post::class)->where('post', '[0-9a-fA-F-]{36}')->name('coven.post');
        Route::livewire('/people', People::class)->name('coven.people');
        Route::livewire('/privacy', Privacy::class)->name('coven.privacy');
        Route::livewire('/settings/profile', EditProfile::class)->name('coven.settings.profile');
        Route::livewire('/groups', Groups::class)->name('coven.groups');
        Route::livewire('/groups/{group}', Group::class)->where('group', '[a-z0-9-]+')->name('coven.groups.show');
        Route::livewire('/groups/{group}/{discussion}', Discussion::class)
            ->where(['group' => '[a-z0-9-]+', 'discussion' => '[0-9]+'])->name('coven.groups.discussion');
        Route::livewire('/notifications', Notifications::class)->name('coven.notifications');
        Route::livewire('/invite', InviteFriends::class)->name('coven.invite');
        Route::livewire('/kind-words', KindWords::class)->name('coven.kind-words');
        Route::livewire('/reflections', Journal::class)->name('coven.reflections');
        Route::livewire('/messages', Messages::class)->name('coven.messages');
        Route::livewire('/messages/settings', MessageSettings::class)->name('coven.messages.settings');
        Route::livewire('/messages/new', NewMessage::class)->name('coven.messages.new');
        Route::livewire('/messages/new/{handle}', Conversation::class)->where('handle', '[A-Za-z0-9_.-]{1,64}')->name('coven.messages.new.to');
        Route::livewire('/messages/{conversation}', Conversation::class)->where('conversation', '[0-9a-fA-F-]{36}')->name('coven.messages.show');
        Route::livewire('/settings/safety', SafetySettings::class)->name('coven.safety.settings');
        Route::livewire('/safety/reports', ReportsQueue::class)->name('coven.safety.reports');
        Route::livewire('/@{handle}', MemberProfile::class)->where('handle', '[A-Za-z0-9_.-]{1,64}')->name('coven.profile');
    });

// First arrival: outside EnsureOnboarded, since this is where that middleware sends people.
Route::middleware(['web', 'auth:sanctum', config('jetstream.auth_session', 'auth.session'), EnsureNotSuspended::class])
    ->group(function (): void {
        Route::livewire('/welcome', Welcome::class)->name('coven.welcome');
    });

// Public: readable before joining, and by anyone who needs help without signing in.
Route::middleware('web')->group(function (): void {
    Route::view('/guidelines', 'coven::pages.guidelines')->name('coven.guidelines');
    Route::view('/support', 'coven::pages.support')->name('coven.support');
    Route::get('/support-us', SupportUsController::class)->name('coven.support-us');

    // An invite link. Throttled per visitor so codes cannot be guessed at speed.
    Route::get('/i/{code}', [InviteController::class, 'show'])->where('code', '[A-Za-z0-9]{1,32}')
        ->middleware('throttle:30,1')->name('coven.invite.show');
});

// Live updates. Outside EnsureOnboarded: a background check must never answer with a redirect.
Route::middleware(['web', 'auth:sanctum', config('jetstream.auth_session', 'auth.session')])
    ->prefix('live')->name('coven.live.')
    ->group(function (): void {
        Route::get('/counts', [LiveController::class, 'counts'])->name('counts');
        Route::post('/preference', [LiveController::class, 'preference'])->middleware('throttle:20,1')->name('preference');
        Route::post('/auth', [LiveController::class, 'auth'])->middleware('throttle:60,1')->name('auth');
    });
