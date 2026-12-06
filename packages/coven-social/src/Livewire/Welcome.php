<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\StarterGroupActions;
use Coven\Social\Encouragement\People;
use Coven\Social\Invites\InviteJoin;
use Coven\Social\Invites\Invites;
use Coven\Social\Onboarding\MemberOnboarding;
use Coven\Social\Onboarding\PeopleSuggestions;
use Coven\Social\Privacy\Circle;
use Coven\Social\Privacy\Friendships;
use Coven\Social\Privacy\PrivacyRefused;
use Coven\Social\Profile\ProfileDetails;
use Coven\Social\Support\Avatar;
use Coven\Social\Support\GroupStyle;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Liberu\SocialNetwork\SocialGraph\Actions\RemoveFollow;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The welcome flow at /welcome: hello, how this place works, groups, people.
 *
 * Every step saves as it goes, so leaving half way and coming back resumes where the
 * member stopped. Finishing sets `users.onboarding_completed_at`, the flag the shell's
 * EnsureOnboarded middleware reads.
 */
final class Welcome extends Component
{
    use WithFileUploads;

    public const STEPS = 4;

    #[Locked]
    public int $step = 1;

    public string $name = '';

    public string $handle = '';

    public string $bio = '';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    public bool $agreed = false;

    /** The browser's IANA timezone, filled in silently on load. */
    public string $timezone = '';

    /** @var array<string, int> suggested profile id => groups shared, fixed so a follow does not reshuffle the list */
    #[Locked]
    public array $suggested = [];

    public function mount(): void
    {
        $user = auth()->user();

        // The flow is for first arrivals; anyone who has finished it goes home.
        if ($user->getAttribute('onboarding_completed_at') !== null) {
            $this->redirectRoute('coven.home', navigate: true);

            return;
        }

        $profile = $this->viewer();
        $state = MemberOnboarding::for((int) $user->getAuthIdentifier());

        // Arrived through an invite link: note it, tell the inviter quietly, join a group link's group.
        app(Invites::class)->claim($user, $profile, session()->driver());

        $this->step = max(1, min(self::STEPS, $state->current_step));
        $this->name = (string) $user->getAttribute('name');
        $this->handle = $this->suggestedHandle($profile, (string) $user->getAttribute('name'));
        $this->bio = is_string($profile->bio) ? $profile->bio : '';
        $this->agreed = $state->hasAcceptedCurrentGuidelines();

        if ($this->step === self::STEPS) {
            $this->suggestPeople();
        }
    }

    public function saveHello(ProfileDetails $details): void
    {
        $this->name = trim($this->name);
        $this->handle = ProfileDetails::normalHandle($this->handle);
        $this->bio = trim($this->bio);
        $profile = $this->viewer();

        $this->validate($details->rules($profile), $details->messages());

        $details->save($profile, auth()->user(), $this->name, $this->handle, $this->bio, $this->photo instanceof TemporaryUploadedFile ? $this->photo : null);

        $this->photo = null;
        $this->advanceTo(2);
    }

    public function removePhoto(): void
    {
        $this->photo = null;
    }

    public function acceptGuidelines(): void
    {
        $this->validate(['agreed' => ['accepted']], ['agreed.accepted' => __('Please read and agree to the guidelines to continue.')]);

        $this->state()->update([
            'guidelines_version' => (string) config('coven.guidelines.version'),
            'guidelines_accepted_at' => now(),
        ]);

        $this->advanceTo(3);
    }

    public function toggleGroup(string $slug, StarterGroupActions $groups): void
    {
        $viewer = $this->viewer();
        $group = $groups->group($slug);
        $membership = $groups->membership($viewer, $group);

        if ($membership?->getAttribute('status') === 'active') {
            // Owners stay; leaving is refused for them, quietly.
            if ($membership->getAttribute('role') !== 'owner') {
                $groups->leave($viewer, $slug);
            }

            return;
        }

        if ($membership === null) {
            $groups->join($viewer, $slug);
        }
    }

    public function continueFromGroups(): void
    {
        $this->suggestPeople();
        $this->advanceTo(4);
    }

    public function toggleFollow(string $profileId, CreateRelationship $create, RemoveFollow $remove): void
    {
        abort_unless(array_key_exists($profileId, $this->suggested), 404);

        $viewer = $this->viewer();
        $target = Profile::query()->findOrFail($profileId);

        if ($this->follows($viewer, $target)) {
            $remove->handle($viewer, $target);

            return;
        }

        abort_unless(Gate::allows('social-network.social-graph.follow', [$viewer, $target]), 403);
        $create->follow($viewer, $target);
    }

    /** One tap from the welcome flow: ask the person who invited you to be friends. */
    public function befriendInviter(Friendships $friendships): void
    {
        $inviter = $this->inviter();

        try {
            $friendships->request($this->viewer(), $inviter);
        } catch (PrivacyRefused $refused) {
            $this->addError('inviter', $refused->getMessage());
        }
    }

    /** Put the person who invited you in your Circle, or take them out again. They are not told. */
    public function toggleInviterCircle(Circle $circle): void
    {
        $inviter = $this->inviter();
        $viewer = $this->viewer();

        try {
            $circle->includes($viewer, $inviter) ? $circle->remove($viewer, $inviter) : $circle->add($viewer, $inviter);
        } catch (PrivacyRefused $refused) {
            $this->addError('inviter', $refused->getMessage());
        }
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
        $this->dispatch('welcome-step');

        if ($this->step === self::STEPS) {
            $this->suggestPeople();
        }
    }

    public function finish(): void
    {
        $user = auth()->user();
        $attributes = ['onboarding_completed_at' => now()];

        if ($this->timezone !== '' && in_array($this->timezone, timezone_identifiers_list(), true) && blank($user->getAttribute('timezone'))) {
            $attributes['timezone'] = $this->timezone;
        }

        $user->forceFill($attributes)->save();
        $this->state()->update(['current_step' => self::STEPS]);

        // Someone who came through a group link lands in that group, if they are still in it.
        $group = app(Invites::class)->arrivalOf($this->viewer())?->community;

        if ($group !== null && app(StarterGroupActions::class)->membership($this->viewer(), $group)?->getAttribute('status') === 'active') {
            $this->redirectRoute('coven.groups.show', ['group' => $group->getAttribute('slug')], navigate: true);

            return;
        }

        $this->redirectRoute('coven.home', navigate: true);
    }

    public function render(StarterGroupActions $groups): View
    {
        $viewer = $this->viewer();
        $arrival = app(Invites::class)->arrivalOf($viewer);
        $data = ['steps' => self::STEPS, 'brand' => config('coven.brand.name'), 'inviter' => $this->inviterCard($viewer, $arrival)];

        if ($this->step === 1) {
            $data['currentAvatar'] = Avatar::url($viewer, auth()->user());
        }

        if ($this->step === 3) {
            $all = $groups->groups();
            $statuses = $groups->memberships($viewer, $all)->map->status;
            $data['groups'] = $all->map(fn (Community $group): array => [
                'slug' => $group->slug,
                'name' => $group->name,
                'description' => $group->description,
                'joined' => $statuses->get($group->getKey()) === 'active',
                'pending' => $statuses->get($group->getKey()) === 'pending',
                'style' => GroupStyle::for($group->slug, $group->getAttribute('icon_path')),
                'invited' => $arrival?->community_id !== null && (string) $arrival->community_id === (string) $group->getKey(),
            ])->sortByDesc('invited')->values();
        }

        if ($this->step === 4) {
            $following = Relationship::query()
                ->where('source_profile_id', $viewer->getKey())
                ->whereIn('target_profile_id', array_keys($this->suggested))
                ->where('relationship_type', 'follow')
                ->whereIn('status', ['pending', 'accepted'])
                ->pluck('target_profile_id')
                ->map(fn ($id): string => (string) $id)
                ->all();

            $order = array_flip(array_keys($this->suggested));
            $data['people'] = Profile::query()->whereKey(array_keys($this->suggested))->whereKeyNot((string) $arrival?->inviter_profile_id)->with('user')->get()
                ->sortBy(fn (Profile $profile): int => $order[(string) $profile->getKey()] ?? PHP_INT_MAX)
                ->values()
                ->map(fn (Profile $profile): array => [
                    'id' => (string) $profile->getKey(),
                    'name' => $profile->user?->getAttribute('name') ?: $profile->handle,
                    'handle' => $profile->handle,
                    'bio' => is_string($profile->bio) && trim($profile->bio) !== '' ? Str::limit(trim($profile->bio), 110) : null,
                    'avatar' => Avatar::url($profile, $profile->user),
                    'sharedGroups' => $this->suggested[(string) $profile->getKey()] ?? 0,
                    'following' => in_array((string) $profile->getKey(), $following, true),
                ]);
        }

        return view('coven::livewire.welcome', $data)
            ->layout('coven::layouts.focus', ['title' => __('Welcome')]);
    }

    /**
     * The person whose link brought this newcomer here, and where the two of them stand.
     *
     * @return array{name: string, firstName: string, avatar: ?string, handle: string, friendship: string, inCircle: bool, circleFull: bool, group: ?string}|null
     */
    private function inviterCard(Profile $viewer, ?InviteJoin $arrival): ?array
    {
        if ($arrival === null) {
            return null;
        }

        $inviter = $arrival->inviter;
        $name = People::name($inviter);
        $circle = app(Circle::class);
        $inCircle = $circle->includes($viewer, $inviter);

        return [
            'name' => $name,
            'firstName' => str_starts_with($name, '@') ? $name : (explode(' ', $name)[0] ?: $name),
            'avatar' => Avatar::url($inviter, $inviter->user),
            'handle' => (string) $inviter->handle,
            'friendship' => app(Friendships::class)->status($viewer, $inviter),
            'inCircle' => $inCircle,
            'circleFull' => ! $inCircle && $circle->count($viewer) >= Circle::limit(),
            'group' => $arrival->community?->getAttribute('name'),
        ];
    }

    private function inviter(): Profile
    {
        $arrival = app(Invites::class)->arrivalOf($this->viewer());
        abort_if($arrival === null, 404);

        return $arrival->inviter;
    }

    /**
     * Registration gives every profile a placeholder handle ("user-12") that the handle rules
     * reject, so offer one made from the member's name instead, free and valid.
     */
    private function suggestedHandle(Profile $profile, string $name): string
    {
        $current = (string) $profile->handle;

        if (preg_match('/^[a-z0-9_]{3,32}$/', $current) === 1 && preg_match('/^user[-_]\d+$/', $current) !== 1) {
            return $current;
        }

        $base = trim((string) preg_replace('/[^a-z0-9]+/', '_', Str::lower(Str::ascii($name))), '_');
        $base = Str::limit($base !== '' ? $base : 'friend', 26, '');
        $base = str_pad($base, 3, '_');
        $candidate = $base;

        for ($suffix = 2; Profile::query()->whereKeyNot($profile->getKey())->where('handle', $candidate)->exists(); $suffix++) {
            $candidate = $base.$suffix;
        }

        return $candidate;
    }

    private function suggestPeople(): void
    {
        if ($this->suggested !== []) {
            return;
        }

        $this->suggested = app(PeopleSuggestions::class)
            ->for($this->viewer(), (int) config('coven.onboarding.people_suggestions', 6))
            ->mapWithKeys(fn (Profile $profile): array => [(string) $profile->getKey() => (int) $profile->getAttribute('shared_groups')])
            ->all();
    }

    private function advanceTo(int $step): void
    {
        $this->step = $step;
        $this->dispatch('welcome-step');
        $state = $this->state();

        if ($state->current_step < $step) {
            $state->update(['current_step' => $step]);
        }
    }

    private function follows(Profile $source, Profile $target): bool
    {
        return Relationship::query()->where([
            'source_profile_id' => $source->getKey(),
            'target_profile_id' => $target->getKey(),
            'relationship_type' => 'follow',
        ])->whereIn('status', ['pending', 'accepted'])->exists();
    }

    private function state(): MemberOnboarding
    {
        return MemberOnboarding::for((int) auth()->id());
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
