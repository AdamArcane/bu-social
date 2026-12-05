<?php

use App\Filament\App\Pages\SetupAccount;
use App\Filament\App\Pages\StarterGroups;
use App\Models\GroupDiscussion;
use App\Models\StarterGroupReply;
use App\Models\User;
use Database\Seeders\StarterGroupsSeeder;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(StarterGroupsSeeder::class);
    $this->group = Community::query()->where('slug', 'work-in-progress')->firstOrFail();
});

it('takes a new member from registration through their first group reply', function () {
    $url = route('filament.app.pages.starter-groups');

    $this->post(route('register'), [
        'name' => 'Rowan',
        'email' => 'rowan@example.com',
        'password' => 'CovenSocial-Test-Password-59!',
        'password_confirmation' => 'CovenSocial-Test-Password-59!',
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))->assertRedirect(route('filament.app.pages.setup-account'));

    Livewire::test(SetupAccount::class)->call('completeSetup')->assertRedirect($url);

    $this->get($url)->assertOk()->assertSee('Work in Progress');

    Livewire::withQueryParams(['group' => 'work-in-progress'])->test(StarterGroups::class)
        ->assertSee('Join group')
        ->assertDontSee('Welcome thread')
        ->call('join', 'work-in-progress')
        ->assertRedirect(route('filament.app.pages.starter-groups', ['group' => 'work-in-progress']));

    Livewire::withQueryParams(['group' => 'work-in-progress'])->test(StarterGroups::class)
        ->assertSee('Welcome thread')
        ->set('reply', '  ')
        ->call('postReply')
        ->assertHasErrors('reply')
        ->set('reply', 'I finally took my lunch break outside.')
        ->call('postReply')
        ->assertHasNoErrors()
        ->assertSee('I finally took my lunch break outside.')
        ->assertSee('Rowan');

    expect(StarterGroupReply::query()->sole()->community_id)->toBe($this->group->getKey());
});

it('requires sign-in and keeps member replies out of nonmembers’ view', function () {
    $this->get(route('filament.app.pages.starter-groups'))->assertRedirect(route('login'));

    StarterGroupReply::query()->create([
        'community_id' => $this->group->getKey(),
        'profile_id' => $this->group->owner_profile_id,
        'body' => 'A reply visible to group members.',
    ]);

    $this->actingAs(User::factory()->create());

    Livewire::withQueryParams(['group' => 'work-in-progress'])->test(StarterGroups::class)
        ->assertDontSee('A reply visible to group members.')
        ->set('reply', 'An unauthorized reply.')
        ->call('postReply')
        ->assertNotFound();

    expect(StarterGroupReply::query()->count())->toBe(1);
});

it('keeps private starter groups out of discovery and denies direct joins', function () {
    $this->group->update(['visibility' => 'private']);
    $this->actingAs(User::factory()->create());

    Livewire::test(StarterGroups::class)
        ->assertDontSee('Work in Progress')
        ->call('join', 'work-in-progress')
        ->assertNotFound();
});

it('seeds groups once and preserves an existing owner on repeat joins', function () {
    $this->seed(StarterGroupsSeeder::class);
    $this->actingAs(User::query()->where('email', 'starter-groups@coven-social.invalid')->firstOrFail());

    Livewire::test(StarterGroups::class)->call('join', 'work-in-progress');

    expect(Community::query()->count())->toBe(count(config('starter-groups')))
        ->and(Membership::query()->where('community_id', $this->group->getKey())->sole()->role)->toBe('owner');
});

it('hides replies from blocked profiles', function () {
    $this->actingAs($member = User::factory()->create());
    $profile = app(ProfileRepository::class)->forUser($member->getKey());

    Livewire::test(StarterGroups::class)->call('join', 'work-in-progress');

    $profile->blockedProfiles()->attach($this->group->owner_profile_id);
    StarterGroupReply::query()->create([
        'community_id' => $this->group->getKey(),
        'profile_id' => $this->group->owner_profile_id,
        'body' => 'A reply from a blocked profile.',
    ]);

    Livewire::withQueryParams(['group' => 'work-in-progress'])->test(StarterGroups::class)
        ->assertSee('Welcome thread')
        ->assertDontSee('A reply from a blocked profile.');
});

it('lists new discussions first and lets authors edit and delete their posts', function () {
    $this->actingAs(User::factory()->create());
    Livewire::test(StarterGroups::class)->call('join', 'work-in-progress');

    foreach (['First reading', 'Second reading'] as $title) {
        Livewire::withQueryParams(['group' => 'work-in-progress'])->test(StarterGroups::class)
            ->set('draftTitle', $title)
            ->set('draftBody', 'What did you notice about this reading?')
            ->call('createDiscussion')
            ->assertHasNoErrors();
    }

    $post = GroupDiscussion::query()->latest('id')->firstOrFail();
    Livewire::withQueryParams(['group' => 'work-in-progress'])->test(StarterGroups::class)
        ->assertSeeInOrder(['Welcome thread', 'Second reading', 'First reading']);

    Livewire::withQueryParams(['group' => 'work-in-progress', 'discussion' => (string) $post->getKey()])
        ->test(StarterGroups::class)
        ->call('editDiscussion')
        ->assertSet('draftTitle', 'Second reading')
        ->set('draftTitle', 'Updated reading')
        ->call('updateDiscussion')
        ->assertSee('Updated reading')
        ->set('reply', 'A follow-up on this discussion.')
        ->call('postReply')
        ->assertSee('A follow-up on this discussion.');

    expect(StarterGroupReply::query()->sole()->group_discussion_id)->toBe($post->getKey());

    Livewire::withQueryParams(['group' => 'work-in-progress'])->test(StarterGroups::class)
        ->assertDontSee('A follow-up on this discussion.');

    Livewire::withQueryParams(['group' => 'work-in-progress', 'discussion' => (string) $post->getKey()])
        ->test(StarterGroups::class)
        ->call('deleteDiscussion')
        ->assertRedirect(route('filament.app.pages.starter-groups', ['group' => 'work-in-progress']));

    expect(GroupDiscussion::query()->find($post->getKey()))->toBeNull()
        ->and(StarterGroupReply::query()->count())->toBe(0);
});

it('checks membership, group, and authorship for direct discussion access and changes', function () {
    $post = GroupDiscussion::query()->create([
        'community_id' => $this->group->getKey(),
        'profile_id' => $this->group->owner_profile_id,
        'title' => 'Member discussion',
        'body' => 'A discussion for members.',
    ]);
    $this->actingAs(User::factory()->create());
    $parameters = ['group' => 'work-in-progress', 'discussion' => (string) $post->getKey()];

    $this->get(route('filament.app.pages.starter-groups', $parameters))->assertNotFound();
    Livewire::withQueryParams(['group' => 'work-in-progress'])->test(StarterGroups::class)
        ->set('draftTitle', 'Outside post')
        ->set('draftBody', 'This should not be saved.')
        ->call('createDiscussion')
        ->assertNotFound();

    Livewire::test(StarterGroups::class)->call('join', 'work-in-progress');
    Livewire::test(StarterGroups::class)->call('join', 'small-wins');
    $this->get(route('filament.app.pages.starter-groups', [...$parameters, 'group' => 'small-wins']))->assertNotFound();
    $this->get(route('filament.app.pages.starter-groups', $parameters))->assertOk()->assertSee('Member discussion');

    Livewire::withQueryParams($parameters)->test(StarterGroups::class)
        ->assertDontSee('Edit post')
        ->set('draftTitle', 'Changed title')
        ->set('draftBody', 'Changed post')
        ->call('updateDiscussion')
        ->assertNotFound();
    Livewire::withQueryParams($parameters)->test(StarterGroups::class)
        ->call('deleteDiscussion')
        ->assertNotFound();
    expect($post->fresh()->title)->toBe('Member discussion');

    Livewire::withQueryParams($parameters)->test(StarterGroups::class)
        ->call('leave')
        ->assertRedirect(route('filament.app.pages.starter-groups', ['group' => 'work-in-progress']));
    $this->get(route('filament.app.pages.starter-groups', $parameters))->assertNotFound();
});
