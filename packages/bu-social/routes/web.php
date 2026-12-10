<?php

use bu\Social\Http\Controllers\AccountStatusLinkController;
use bu\Social\Http\Controllers\DigestUnsubscribeController;
use bu\Social\Http\Controllers\EmbedThumbnailController;
use bu\Social\Http\Controllers\GroupCoverController;
use bu\Social\Http\Controllers\InviteController;
use bu\Social\Http\Controllers\LiveController;
use bu\Social\Http\Controllers\ManifestController;
use bu\Social\Http\Controllers\PostLinkPreviewImageController;
use bu\Social\Http\Controllers\PostPhotoController;
use bu\Social\Http\Controllers\PostVideoController;
use bu\Social\Http\Controllers\RobotsController;
use bu\Social\Http\Controllers\SitemapController;
use bu\Social\Http\Controllers\SupportUsController;
use bu\Social\Http\Middleware\EnsureOnboarded;
use bu\Social\Livewire\AccountStatus;
use bu\Social\Livewire\Conversation;
use bu\Social\Livewire\Discover;
use bu\Social\Livewire\DiscoverPreview;
use bu\Social\Livewire\Discussion;
use bu\Social\Livewire\EditPost;
use bu\Social\Livewire\EditProfile;
use bu\Social\Livewire\Group;
use bu\Social\Livewire\Groups;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\InviteFriends;
use bu\Social\Livewire\Journal;
use bu\Social\Livewire\KindWords;
use bu\Social\Livewire\MemberProfile;
use bu\Social\Livewire\Messages;
use bu\Social\Livewire\MessageSettings;
use bu\Social\Livewire\NewMessage;
use bu\Social\Livewire\Notifications;
use bu\Social\Livewire\NotificationSettings;
use bu\Social\Livewire\People;
use bu\Social\Livewire\Post;
use bu\Social\Livewire\Privacy;
use bu\Social\Livewire\ReportsQueue;
use bu\Social\Livewire\SafetySettings;
use bu\Social\Livewire\Settings;
use bu\Social\Livewire\Welcome;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:sanctum', config('jetstream.auth_session', 'auth.session'), EnsureOnboarded::class])
    ->group(function (): void {
        Route::livewire('/home', Home::class)->name('bu.home');
        Route::livewire('/posts/{post}', Post::class)->where('post', '[0-9a-fA-F-]{36}')->name('bu.post');
        Route::livewire('/posts/{post}/edit', EditPost::class)->where('post', '[0-9a-fA-F-]{36}')->name('bu.post.edit');
        Route::get('/posts/{post}/link-preview-image', PostLinkPreviewImageController::class)->where('post', '[0-9a-fA-F-]{36}')->name('bu.post.link-preview-image');
        Route::get('/posts/{post}/photo', PostPhotoController::class)->where('post', '[0-9a-fA-F-]{36}')->name('bu.post.photo');
        Route::get('/posts/{post}/video', PostVideoController::class)->where('post', '[0-9a-fA-F-]{36}')->name('bu.post.video');
        Route::get('/posts/{post}/video-thumbnail', [EmbedThumbnailController::class, 'post'])->where('post', '[0-9a-fA-F-]{36}')->name('bu.post.video-thumbnail');
        Route::get('/comments/{comment}/video-thumbnail', [EmbedThumbnailController::class, 'comment'])->where('comment', '[0-9a-fA-F-]{36}')->name('bu.comment.video-thumbnail');
        Route::livewire('/people', People::class)->name('bu.people');
        Route::livewire('/discover', Discover::class)->name('bu.discover');
        Route::livewire('/discover/preview/{campaign}', DiscoverPreview::class)->where('campaign', '[0-9]+')->name('bu.discover.preview');
        Route::livewire('/privacy', Privacy::class)->name('bu.privacy');
        Route::livewire('/settings', Settings::class)->name('bu.settings');
        Route::livewire('/settings/profile', EditProfile::class)->name('bu.settings.profile');
        Route::livewire('/groups', Groups::class)->name('bu.groups');
        Route::livewire('/groups/{group}', Group::class)->where('group', '[a-z0-9-]+')->name('bu.groups.show');
        Route::get('/groups/{group}/cover', GroupCoverController::class)->where('group', '[a-z0-9-]+')->name('bu.groups.cover');
        Route::livewire('/groups/{group}/{discussion}', Discussion::class)
            ->where(['group' => '[a-z0-9-]+', 'discussion' => '[0-9]+'])->name('bu.groups.discussion');
        Route::livewire('/notifications', Notifications::class)->name('bu.notifications');
        Route::livewire('/settings/notifications', NotificationSettings::class)->name('bu.settings.notifications');
        Route::livewire('/invite', InviteFriends::class)->name('bu.invite');
        Route::livewire('/kind-words', KindWords::class)->name('bu.kind-words');
        Route::livewire('/reflections', Journal::class)->name('bu.reflections');
        Route::livewire('/messages', Messages::class)->name('bu.messages');
        Route::livewire('/messages/settings', MessageSettings::class)->name('bu.messages.settings');
        Route::livewire('/messages/new', NewMessage::class)->name('bu.messages.new');
        Route::livewire('/messages/new/{handle}', Conversation::class)->where('handle', '[A-Za-z0-9_.-]{1,64}')->name('bu.messages.new.to');
        Route::livewire('/messages/{conversation}', Conversation::class)->where('conversation', '[0-9a-fA-F-]{36}')->name('bu.messages.show');
        Route::livewire('/settings/safety', SafetySettings::class)->name('bu.safety.settings');
        Route::livewire('/safety/reports', ReportsQueue::class)->name('bu.safety.reports');
        Route::livewire('/@{handle}', MemberProfile::class)->where('handle', '[A-Za-z0-9_.-]{1,64}')->name('bu.profile');
    });

// First arrival: outside EnsureOnboarded, since this is where that middleware sends people.
Route::middleware(['web', 'auth:sanctum', config('jetstream.auth_session', 'auth.session')])
    ->group(function (): void {
        Route::livewire('/welcome', Welcome::class)->name('bu.welcome');
    });

// Public: readable before joining, and by anyone who needs help without signing in.
Route::middleware('web')->group(function (): void {
    Route::view('/about', 'bu::pages.about')->name('bu.about');
    Route::view('/how-it-works', 'bu::pages.how-it-works')->name('bu.how-it-works');
    Route::view('/accessibility', 'bu::pages.accessibility')->name('bu.accessibility');
    Route::view('/updates', 'bu::pages.updates')->name('bu.updates');
    Route::view('/guidelines', 'bu::pages.guidelines')->name('bu.guidelines');
    Route::view('/support', 'bu::pages.support')->name('bu.support');
    Route::view('/terms', 'bu::pages.terms')->name('bu.terms');
    Route::view('/privacy-policy', 'bu::pages.privacy-policy')->name('bu.privacy-policy');
    Route::view('/child-safety', 'bu::pages.child-safety')->name('bu.child-safety');
    Route::view('/contact', 'bu::pages.contact')->name('bu.contact');
    Route::get('/support-us', SupportUsController::class)->name('bu.support-us');

    // Where a paused or closed member lands. Nobody is signed in: the session remembers who they are,
    // set by the refused sign-in or by the signed link in the email we sent them.
    Route::livewire('/account/status', AccountStatus::class)->name('bu.account.status');
    Route::get('/account/status/open', AccountStatusLinkController::class)->middleware('signed')->name('bu.account.status.open');

    // The unsubscribe link in every digest. The signature is the only credential; the POST is the mail app's one-click form.
    Route::match(['get', 'post'], '/digest/unsubscribe/{profile}', DigestUnsubscribeController::class)->where('profile', '[0-9a-fA-F-]{36}')
        ->middleware('signed')->withoutMiddleware(PreventRequestForgery::class)->name('bu.digest.unsubscribe');

    // The installed app: its manifest, and the page the service worker shows when there is no connection.
    Route::get('/manifest.webmanifest', ManifestController::class)->name('bu.manifest');
    Route::view('/offline', 'bu::pages.offline')->name('bu.offline');

    // An invite link. Throttled per visitor so codes cannot be guessed at speed.
    Route::get('/i/{code}', [InviteController::class, 'show'])->where('code', '[A-Za-z0-9]{1,32}')
        ->middleware('throttle:30,1')->name('bu.invite.show');
});

// For crawlers: no session, no cookies.
Route::get('/robots.txt', RobotsController::class)->name('bu.robots');
Route::get('/sitemap.xml', SitemapController::class)->name('bu.sitemap');

// Live updates. Outside EnsureOnboarded: a background check must never answer with a redirect.
Route::middleware(['web', 'auth:sanctum', config('jetstream.auth_session', 'auth.session')])
    ->prefix('live')->name('bu.live.')
    ->group(function (): void {
        Route::get('/counts', [LiveController::class, 'counts'])->name('counts');
        Route::post('/preference', [LiveController::class, 'preference'])->middleware('throttle:20,1')->name('preference');
        Route::post('/auth', [LiveController::class, 'auth'])->middleware('throttle:60,1')->name('auth');
    });
