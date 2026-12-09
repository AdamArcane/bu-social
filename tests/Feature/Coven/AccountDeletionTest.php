<?php

use App\Actions\Jetstream\DeleteUser;
use App\Models\User;
use bu\Social\Accounts\AccountRestrictions;
use bu\Social\Accounts\BannedEmails;
use bu\Social\Accounts\Restriction;
use bu\Social\Accounts\RestrictionTerms;
use bu\Social\Messaging\Messenger;
use bu\Social\Notifications\PushSubscriptions;
use bu\Social\Support\ImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use JoelButcher\Socialstream\ConnectedAccount;
use Laravel\Jetstream\Contracts\DeletesUsers;
use Laravel\Jetstream\Http\Livewire\DeleteUserForm;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Livewire;

/** A member with a team, a profile and a profile of their own, with a post, a comment and a conversation on someone else's. */
function deletionMember(string $name, string $handle): array
{
    $user = User::factory()->withPersonalTeam()->create(['name' => $name, 'onboarding_completed_at' => now(), 'password' => bcrypt('a-good-password')]);
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => 'public']);

    return [$user, $profile->fresh()];
}

beforeEach(function () {
    Storage::fake('media-public');
    Storage::fake('media-private');
    config(['bu.media.disk' => 'media-public', 'bu.media.private_disk' => 'media-private']);
    Mail::fake();

    [$this->leaver, $this->leaverProfile] = deletionMember('Leah Leaver', 'leah');
    [$this->stayer, $this->stayerProfile] = deletionMember('Sam Stayer', 'sam');
});

/** Everything the policy promises goes: rows on the profile, files, and what no foreign key reaches. */
function leaveBehindLeahData(): array
{
    $images = app(ImageStore::class);
    $leah = test()->leaverProfile;
    $sam = test()->stayerProfile;

    $leah->update(['avatar_path' => $images->store(UploadedFile::fake()->image('a.jpg', 100, 100), 'avatars', 'avatar')]);
    $photo = $images->store(UploadedFile::fake()->image('p.jpg', 100, 100), 'following-photos', 'photo', private: true);
    $post = Publication::query()->forceCreate([
        'id' => (string) Str::uuid(), 'author_profile_id' => $leah->getKey(), 'kind' => 'post', 'audience' => 'public',
        'state' => 'published', 'body' => 'Hello', 'photo_path' => $photo, 'photo_alt' => 'A photo',
    ]);
    $samsPost = Publication::query()->forceCreate([
        'id' => (string) Str::uuid(), 'author_profile_id' => $sam->getKey(), 'kind' => 'post', 'audience' => 'public',
        'state' => 'published', 'body' => 'Sam here',
    ]);
    $comment = Engagement::query()->forceCreate([
        'id' => (string) Str::uuid(), 'actor_profile_id' => $leah->getKey(), 'target_type' => 'publication',
        'target_id' => $samsPost->getKey(), 'kind' => 'comment', 'body' => 'Nice',
    ]);

    DB::table('BU_circle_members')->insert(['owner_profile_id' => $leah->getKey(), 'member_profile_id' => $sam->getKey(), 'created_at' => now(), 'updated_at' => now()]);
    app(PushSubscriptions::class)->store((string) $leah->getKey(), 'https://push.test/leah', 'key', 'auth');
    DB::table('social_notifications')->insert([
        'id' => (string) Str::uuid(), 'profile_id' => $leah->getKey(), 'kind' => 'reaction', 'state' => 'unread', 'channel' => 'in_app', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('sessions')->insert(['id' => 'leah-session', 'user_id' => test()->leaver->getKey(), 'payload' => '', 'last_activity' => time()]);
    test()->leaver->createToken('phone');
    ConnectedAccount::query()->forceCreate(['user_id' => test()->leaver->getKey(), 'provider' => 'github', 'provider_id' => '42', 'token' => 'x']);

    test()->actingAs(test()->leaver);
    $conversation = (string) app(Messenger::class)->startWith($leah, $sam, 'Hi Sam')->conversation_id;

    return compact('photo', 'post', 'comment', 'conversation', 'samsPost');
}

it('binds the account deleter Jetstream calls', function () {
    expect(app(DeletesUsers::class))->toBeInstanceOf(DeleteUser::class);
});

it('deletes the account from the Delete Account button, with the password, and signs them out', function () {
    $this->actingAs($this->leaver);

    Livewire::test(DeleteUserForm::class)->set('password', 'wrong')->call('deleteUser')->assertHasErrors('password');
    expect(User::query()->whereKey($this->leaver->getKey())->exists())->toBeTrue();

    Livewire::test(DeleteUserForm::class)->set('password', 'a-good-password')->call('deleteUser')->assertRedirect('/');

    expect(User::query()->whereKey($this->leaver->getKey())->exists())->toBeFalse();
    expect(Auth::check())->toBeFalse();
});

it('takes the member’s data, files and teams with it, and nobody else’s', function () {
    $left = leaveBehindLeahData();
    $leahId = $this->leaverProfile->getKey();
    $avatar = $this->leaverProfile->fresh()->avatar_path;
    $stayerPhoto = app(ImageStore::class)->store(UploadedFile::fake()->image('s.jpg', 100, 100), 'following-photos', 'photo', private: true);
    $this->stayerProfile->update(['avatar_path' => $stayerPhoto]);

    $this->actingAs($this->leaver);
    Livewire::test(DeleteUserForm::class)->set('password', 'a-good-password')->call('deleteUser')->assertRedirect('/');

    expect(User::query()->whereKey($this->leaver->getKey())->exists())->toBeFalse()
        ->and(DB::table('social_profiles')->where('id', $leahId)->exists())->toBeFalse()
        ->and(Team::query()->where('user_id', $this->leaver->getKey())->exists())->toBeFalse()
        ->and(DB::table('team_user')->where('user_id', $this->leaver->getKey())->exists())->toBeFalse()
        ->and(Publication::withTrashed()->whereKey($left['post']->getKey())->exists())->toBeFalse()
        ->and(Engagement::query()->whereKey($left['comment']->getKey())->exists())->toBeFalse()
        ->and(DB::table('social_conversations')->where('id', $left['conversation'])->exists())->toBeFalse()
        ->and(DB::table('social_messages')->where('conversation_id', $left['conversation'])->exists())->toBeFalse()
        ->and(DB::table('social_conversation_members')->where('conversation_id', $left['conversation'])->exists())->toBeFalse()
        ->and(DB::table('BU_circle_members')->where('owner_profile_id', $leahId)->exists())->toBeFalse()
        ->and(app(PushSubscriptions::class)->any((string) $leahId))->toBeFalse()
        ->and(DB::table('social_notifications')->where('profile_id', $leahId)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $this->leaver->getKey())->exists())->toBeFalse()
        ->and(DB::table('personal_access_tokens')->where('tokenable_id', $this->leaver->getKey())->exists())->toBeFalse()
        ->and(DB::table('connected_accounts')->where('user_id', $this->leaver->getKey())->exists())->toBeFalse();

    Storage::disk('media-public')->assertMissing($avatar);
    Storage::disk('media-private')->assertMissing($left['photo'])->assertExists($stayerPhoto);

    expect(User::query()->whereKey($this->stayer->getKey())->exists())->toBeTrue()
        ->and(Publication::query()->whereKey($left['samsPost']->getKey())->exists())->toBeTrue()
        ->and(Team::query()->where('user_id', $this->stayer->getKey())->exists())->toBeTrue();
});

it('keeps only the closure record of a banned member: a hash of the address, never the address', function () {
    config(['app.admin_emails' => ['keeper@example.test']]);
    $keeper = User::factory()->withPersonalTeam()->create(['email' => 'keeper@example.test', 'onboarding_completed_at' => now()]);
    app(AccountRestrictions::class)->restrict($keeper, $this->leaverProfile, RestrictionTerms::make('ban', now()->addDay()->toDateString(), 'Private reason.', 'You were unkind.'));

    app(DeletesUsers::class)->delete($this->leaver->fresh());

    $record = Restriction::query()->where('user_id', $this->leaver->getKey())->sole();
    expect($record->email_hash)->toBe(BannedEmails::hash($this->leaver->email))
        ->and(json_encode($record->getAttributes()))->not->toContain($this->leaver->email);
});
