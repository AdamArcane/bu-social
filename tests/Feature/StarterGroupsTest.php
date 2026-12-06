<?php

use App\Filament\App\Pages\SetupAccount;
use App\Models\GroupDiscussion;
use App\Models\StarterGroupReply;
use App\Models\User;
use Coven\Social\Livewire\Discussion;
use Coven\Social\Livewire\Group;
use Coven\Social\Livewire\Groups;
use Database\Seeders\StarterGroupsSeeder;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(StarterGroupsSeeder::class);
    $this->group = Community::query()->where('slug', 'work-in-progress')->firstOrFail();
});

function onboardedMember(): User
{
    return User::factory()->create(['onboarding_completed_at' => now()]);
}

it('takes a new member from registration through their first group reply', function () {
    $url = route('coven.groups');

    $this->post(route('register'), [
        'name' => 'Rowan',
        'email' => 'rowan@example.com',
        'password' => 'CovenSocial-Test-Password-59!',
        'password_confirmation' => 'CovenSocial-Test-Password-59!',
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))->assertRedirect(route('filament.app.pages.setup-account'));

    Livewire::test(SetupAccount::class)->call('completeSetup')->assertRedirect($url);

    $this->get($url)->assertOk()->assertSee('Work in Progress');

    Livewire::test(Group::class, ['group' => 'work-in-progress'])
        ->assertSee('Join group')
        ->assertDontSee('Welcome thread')
        ->call('join')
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
    $this->get(route('coven.groups'))->assertRedirect(route('login'));
    $this->get(route('coven.groups.show', ['group' => 'work-in-progress']))->assertRedirect(route('login'));

    StarterGroupReply::query()->create([
        'community_id' => $this->group->getKey(),
        'profile_id' => $this->group->owner_profile_id,
        'body' => 'A reply visible to group members.',
    ]);

    $this->actingAs(onboardedMember());

    Livewire::test(Group::class, ['group' => 'work-in-progress'])
        ->assertSee('Join to read and share')
        ->assertDontSee('A reply visible to group members.')
        ->set('reply', 'An unauthorized reply.')
        ->call('postReply')
        ->assertNotFound();

    expect(StarterGroupReply::query()->count())->toBe(1);
});

it('keeps private starter groups out of discovery and denies direct joins', function () {
    $this->group->update(['visibility' => 'private']);
    $this->actingAs(onboardedMember());

    Livewire::test(Groups::class)
        ->assertDontSee('Work in Progress')
        ->call('join', 'work-in-progress')
        ->assertNotFound();

    $this->get(route('coven.groups.show', ['group' => 'work-in-progress']))->assertNotFound();
});

it('seeds groups once and preserves an existing owner on repeat joins', function () {
    $this->seed(StarterGroupsSeeder::class);
    $this->actingAs(User::query()->where('email', 'starter-groups@coven-social.invalid')->firstOrFail());

    Livewire::test(Groups::class)->call('join', 'work-in-progress');

    expect(Community::query()->count())->toBe(count(config('starter-groups')))
        ->and(Membership::query()->where('community_id', $this->group->getKey())->sole()->role)->toBe('owner');
});

it('hides replies from blocked profiles', function () {
    $this->actingAs($member = onboardedMember());
    $profile = app(ProfileRepository::class)->forUser($member->getKey());

    Livewire::test(Groups::class)->call('join', 'work-in-progress')
        ->assertRedirect(route('coven.groups.show', ['group' => 'work-in-progress']));

    $profile->blockedProfiles()->attach($this->group->owner_profile_id);
    StarterGroupReply::query()->create([
        'community_id' => $this->group->getKey(),
        'profile_id' => $this->group->owner_profile_id,
        'body' => 'A reply from a blocked profile.',
    ]);

    Livewire::test(Group::class, ['group' => 'work-in-progress'])
        ->assertSee('Welcome thread')
        ->assertDontSee('A reply from a blocked profile.');
});

it('lists new discussions first and lets authors edit and delete their posts', function () {
    $this->actingAs(onboardedMember());
    Livewire::test(Groups::class)->call('join', 'work-in-progress');

    foreach (['First reading', 'Second reading'] as $title) {
        Livewire::test(Group::class, ['group' => 'work-in-progress'])
            ->set('draftTitle', $title)
            ->set('draftBody', 'What did you notice about this reading?')
            ->call('startDiscussion')
            ->assertHasNoErrors();
    }

    $post = GroupDiscussion::query()->latest('id')->firstOrFail();
    Livewire::test(Group::class, ['group' => 'work-in-progress'])
        ->assertSeeInOrder(['Welcome thread', 'Second reading', 'First reading']);

    Livewire::test(Discussion::class, ['group' => 'work-in-progress', 'discussion' => (string) $post->getKey()])
        ->call('edit')
        ->assertSet('draftTitle', 'Second reading')
        ->set('draftTitle', 'Updated reading')
        ->call('save')
        ->assertSee('Updated reading')
        ->set('reply', 'A follow-up on this discussion.')
        ->call('postReply')
        ->assertSee('A follow-up on this discussion.');

    expect(StarterGroupReply::query()->sole()->group_discussion_id)->toBe($post->getKey());

    Livewire::test(Group::class, ['group' => 'work-in-progress'])
        ->assertDontSee('A follow-up on this discussion.')
        ->assertSee('1 reply');

    Livewire::test(Discussion::class, ['group' => 'work-in-progress', 'discussion' => (string) $post->getKey()])
        ->call('delete')
        ->assertRedirect(route('coven.groups.show', ['group' => 'work-in-progress']));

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
    $this->actingAs(onboardedMember());
    $parameters = ['group' => 'work-in-progress', 'discussion' => (string) $post->getKey()];

    $this->get(route('coven.groups.discussion', $parameters))->assertNotFound();
    Livewire::test(Group::class, ['group' => 'work-in-progress'])
        ->set('draftTitle', 'Outside post')
        ->set('draftBody', 'This should not be saved.')
        ->call('startDiscussion')
        ->assertNotFound();

    Livewire::test(Groups::class)->call('join', 'work-in-progress');
    Livewire::test(Groups::class)->call('join', 'small-wins');
    $this->get(route('coven.groups.discussion', [...$parameters, 'group' => 'small-wins']))->assertNotFound();
    $this->get(route('coven.groups.discussion', $parameters))->assertOk()->assertSee('Member discussion');

    Livewire::test(Discussion::class, $parameters)
        ->assertDontSee('wire:click="edit"', false)
        ->set('draftTitle', 'Changed title')
        ->set('draftBody', 'Changed post')
        ->call('save')
        ->assertNotFound();
    Livewire::test(Discussion::class, $parameters)
        ->call('delete')
        ->assertNotFound();
    expect($post->fresh()->title)->toBe('Member discussion');

    Livewire::test(Group::class, ['group' => 'work-in-progress'])
        ->call('leave')
        ->assertSee('Join group');
    $this->get(route('coven.groups.discussion', $parameters))->assertNotFound();
});

it('sends old app group links to the new pages', function () {
    $this->actingAs(onboardedMember());

    $this->get(route('filament.app.pages.starter-groups'))->assertRedirect(route('coven.groups'));
    $this->get(route('filament.app.pages.starter-groups', ['group' => 'small-wins']))
        ->assertRedirect(route('coven.groups.show', ['group' => 'small-wins']));
    $this->get(route('filament.app.pages.starter-groups', ['group' => 'small-wins', 'discussion' => '12']))
        ->assertRedirect(route('coven.groups.discussion', ['group' => 'small-wins', 'discussion' => '12']));
});

it('asks members to slow down after a burst of discussions or replies', function () {
    $this->actingAs(onboardedMember());
    Livewire::test(Groups::class)->call('join', 'work-in-progress');

    foreach (range(1, 5) as $number) {
        Livewire::test(Group::class, ['group' => 'work-in-progress'])
            ->set('draftTitle', "Check-in {$number}")
            ->set('draftBody', 'How is everyone doing today?')
            ->call('startDiscussion')
            ->assertHasNoErrors();
    }

    Livewire::test(Group::class, ['group' => 'work-in-progress'])
        ->set('draftTitle', 'One more')
        ->set('draftBody', 'Just one more thought.')
        ->call('startDiscussion')
        ->assertHasErrors(['draftBody' => 'Please wait a minute before starting another discussion.']);

    $post = GroupDiscussion::query()->latest('id')->firstOrFail();
    $discussion = Livewire::test(Discussion::class, ['group' => 'work-in-progress', 'discussion' => (string) $post->getKey()]);

    foreach (range(1, 10) as $number) {
        $discussion->set('reply', "Reply {$number}")->call('postReply')->assertHasNoErrors();
    }

    $discussion->set('reply', 'Reply 11')->call('postReply')
        ->assertHasErrors(['reply' => 'Please wait a minute before replying again.']);

    expect(GroupDiscussion::query()->count())->toBe(5)
        ->and(StarterGroupReply::query()->count())->toBe(10);
});
