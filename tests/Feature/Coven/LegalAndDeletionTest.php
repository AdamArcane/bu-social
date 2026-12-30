<?php

use App\Models\User;
use bu\Social\Support\ImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Media\Models\MediaAsset;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Publishing\Models\Publication;

it('shows the Terms and Privacy Policy to anyone, with the contact address', function () {
    foreach (['bu.terms' => 'Terms of Service', 'bu.privacy-policy' => 'Privacy Policy'] as $route => $title) {
        $this->get(route($route))
            ->assertOk()
            ->assertSee($title)
            ->assertSee('mailto:contact@beusocial.com', false)
            ->assertSee('Last updated');
    }
});

it('shows the child safety standards to anyone, without signing in', function () {
    $this->get('/child-safety')
        ->assertOk()
        ->assertSee('Child safety standards')
        ->assertSee('zero tolerance')
        ->assertSee('mailto:contact@beusocial.com', false);
});

it('removes the avatar, cover and post photos of a deleted member, and nobody else’s', function () {
    Storage::fake('media-public');
    Storage::fake('media-private');
    config(['bu.media.disk' => 'media-public', 'bu.media.private_disk' => 'media-private']);
    $images = app(ImageStore::class);

    $leaving = User::factory()->withPersonalTeam()->create(['onboarding_completed_at' => now()]);
    $staying = User::factory()->withPersonalTeam()->create(['onboarding_completed_at' => now()]);
    $leavingProfile = app(ProfileRepository::class)->forUser($leaving->getKey());
    $stayingProfile = app(ProfileRepository::class)->forUser($staying->getKey());

    $leavingProfile->update(['avatar_path' => $images->store(UploadedFile::fake()->image('a.jpg', 100, 100), 'avatars', 'avatar')]);
    $stayingProfile->update(['avatar_path' => $images->store(UploadedFile::fake()->image('b.jpg', 100, 100), 'avatars', 'avatar')]);
    $leavingProfile->update(['attributes' => ['cover_path' => $images->store(UploadedFile::fake()->image('c.jpg', 900, 300), 'covers', 'cover')]]);
    $stayingProfile->update(['attributes' => ['cover_path' => $images->store(UploadedFile::fake()->image('d.jpg', 900, 300), 'covers', 'cover')]]);

    $post = fn ($profile, string $photo) => Publication::query()->forceCreate([
        'id' => (string) Str::uuid(), 'author_profile_id' => $profile->getKey(), 'kind' => 'post', 'audience' => 'public',
        'state' => 'draft', 'photo_path' => $photo, 'photo_alt' => 'A photo',
    ]);
    $kept = $images->store(UploadedFile::fake()->image('k.jpg', 100, 100), 'following-photos', 'photo', private: true);
    $gone = $images->store(UploadedFile::fake()->image('g.jpg', 100, 100), 'following-photos', 'photo', private: true);
    $removedEarlier = $images->store(UploadedFile::fake()->image('r.jpg', 100, 100), 'following-photos', 'photo', private: true);
    $post($stayingProfile, $kept);
    $post($leavingProfile, $gone);
    $post($leavingProfile, $removedEarlier)->delete();

    $leaving->delete();

    Storage::disk('media-public')->assertMissing($leavingProfile->avatar_path);
    Storage::disk('media-public')->assertExists($stayingProfile->avatar_path);
    Storage::disk('media-public')->assertMissing($leavingProfile->attributes['cover_path']);
    Storage::disk('media-public')->assertExists($stayingProfile->attributes['cover_path']);
    Storage::disk('media-private')->assertMissing($gone);
    Storage::disk('media-private')->assertMissing($removedEarlier);
    Storage::disk('media-private')->assertExists($kept);
    expect(Publication::withTrashed()->where('author_profile_id', $leavingProfile->getKey())->count())->toBe(0);
});

it('removes the uploaded videos of a deleted member, and nobody else’s', function () {
    Storage::fake('media-private');
    config(['bu.media.private_disk' => 'media-private']);

    $leaving = User::factory()->withPersonalTeam()->create(['onboarding_completed_at' => now()]);
    $staying = User::factory()->withPersonalTeam()->create(['onboarding_completed_at' => now()]);
    $leavingProfile = app(ProfileRepository::class)->forUser($leaving->getKey());
    $stayingProfile = app(ProfileRepository::class)->forUser($staying->getKey());

    $video = function ($profile, string $path): string {
        Storage::disk('media-private')->put($path, 'video');
        $asset = MediaAsset::query()->forceCreate([
            'id' => (string) Str::uuid(), 'owner_profile_id' => $profile->getKey(), 'type' => 'video', 'disk' => 'media-private',
            'path' => $path, 'mime_type' => 'video/mp4', 'state' => 'ready',
        ]);
        Publication::query()->forceCreate([
            'id' => (string) Str::uuid(), 'author_profile_id' => $profile->getKey(), 'kind' => 'post', 'audience' => 'public',
            'state' => 'draft', 'video_asset_id' => $asset->getKey(),
        ]);

        return $path;
    };
    $kept = $video($stayingProfile, 'post-videos/kept.mp4');
    $gone = $video($leavingProfile, 'post-videos/gone.mp4');

    $leaving->delete();

    Storage::disk('media-private')->assertMissing($gone)->assertExists($kept);
});

it('leaves a linked avatar address alone', function () {
    Storage::fake('media-public');
    Storage::fake('media-private');
    config(['bu.media.disk' => 'media-public', 'bu.media.private_disk' => 'media-private']);
    $member = User::factory()->withPersonalTeam()->create(['onboarding_completed_at' => now()]);
    app(ProfileRepository::class)->forUser($member->getKey())->update(['avatar_path' => 'https://example.test/a.png']);

    expect(fn () => $member->delete())->not->toThrow(Throwable::class);
});
