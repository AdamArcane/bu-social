<?php

use bu\Social\Encouragement\CheckIns;
use bu\Social\Encouragement\Feeling;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Home;
use bu\Social\Support\Avatar;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Livewire\Livewire;

it('names support once on a heavy day: in the check-in, not again in Settling in', function () {
    $user = buMember();
    $this->actingAs($user);
    $profile = app(GetProfile::class)->forUser($user->id);

    Livewire::test(Home::class)->assertSee('Settling in')->assertSee('Support is always here');

    app(CheckIns::class)->record($profile, Feeling::Heavy, null);
    Livewire::test(Home::class)->assertSee('Settling in')->assertDontSee('Support is always here');

    app(CheckIns::class)->record($profile, Feeling::Tired, null);
    Livewire::test(Home::class)->assertSee('Support is always here');
});

it('offers every level in the composer and says when a post is open to everyone', function () {
    $this->actingAs(buMember());

    Livewire::test(Composer::class)
        ->assertSee(['Circle', 'Friends', 'Friends of friends', 'Everyone', 'Only me'])
        ->assertSee('Anyone with an account here can see this post on your profile.');
});

it('shows the collapsed post line without waiting for the script', function () {
    $this->actingAs(buMember());

    Livewire::test(Composer::class)
        ->assertSeeHtml('<button type="button"  x-show="! open || recovering"');
});

it('restores a formatted attachment draft with its original audience', function () {
    $this->actingAs(buMember());

    Livewire::test(Composer::class)
        ->call('restoreAttachmentDraft', 'A **good** day', 'circle', 'listening')
        ->assertReturned('<p>A <strong>good</strong> day</p>')
        ->assertSet('body', 'A **good** day')
        ->assertSet('expanded', true)
        ->assertSet('audience', 'circle')
        ->assertSet('wish', 'listening');
});

it('permits only same-origin camera access in the member shell', function () {
    $this->actingAs(buMember());

    $this->get(route('bu.home'))->assertOk()
        ->assertHeader('Permissions-Policy', 'geolocation=(), camera=(self), microphone=(), interest-cohort=()');
});

it('serves photos on this site as paths, so they load under any host name', function () {
    config(['app.url' => 'https://bu-social.ddev.site', 'filesystems.disks.public.url' => 'https://bu-social.ddev.site/storage']);
    app('filesystem')->forgetDisk('public');
    $user = buMember();
    $this->actingAs($user);
    $profile = app(GetProfile::class)->forUser($user->id);

    $profile->avatar_path = 'avatars/me.png';
    expect(Avatar::url($profile, $user))->toBe('/storage/avatars/me.png');

    $profile->avatar_path = 'https://cdn.example.com/me.png';
    expect(Avatar::url($profile, $user))->toBe('https://cdn.example.com/me.png');

    config(['filesystems.disks.public.url' => 'https://media.example.com']);
    app('filesystem')->forgetDisk('public');
    $profile->avatar_path = 'avatars/me.png';
    expect(Avatar::url($profile, $user))->toBe('https://media.example.com/avatars/me.png');

    config(['filesystems.disks.public.url' => 'https://bu-social.ddev.site/storage']);
    app('filesystem')->forgetDisk('public');
    $profile->avatar_path = null;
    $user->forceFill(['profile_photo_path' => 'profile-photos/me.png']);
    expect(Avatar::url($profile, $user))->toBe('/storage/profile-photos/me.png');
});
