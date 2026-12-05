<?php

namespace App\Filament\App\Pages;

use App\Models\GroupDiscussion;
use App\Models\StarterGroupReply;
use App\Support\MemberProfileAccess;
use App\Support\StarterGroupAccess;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Liberu\SocialNetwork\Communities\Actions\JoinCommunity;
use Liberu\SocialNetwork\Communities\Actions\LeaveCommunity;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

final class StarterGroups extends Page
{
    use WithPagination;

    protected string $view = 'filament.app.pages.starter-groups';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Discover';

    #[Url]
    public string $group = '';

    #[Url]
    public string $discussion = '';

    public string $reply = '';

    public string $draftTitle = '';

    public string $draftBody = '';

    public bool $editing = false;

    public function getHeading(): ?string
    {
        return null;
    }

    public function join(string $slug, JoinCommunity $join): void
    {
        $profile = $this->memberProfile();

        DB::transaction(function () use ($slug, $join, $profile): void {
            $group = StarterGroupAccess::groups()->where('slug', $slug)->lockForUpdate()->firstOrFail();

            if (! StarterGroupAccess::memberships($profile)->where('community_id', $group->getKey())->exists()) {
                $join->handle($profile, $group);
            }
        });

        $this->redirect(self::getUrl(['group' => $slug], panel: 'app'));
    }

    public function leave(LeaveCommunity $leave): void
    {
        $profile = $this->memberProfile();

        DB::transaction(function () use ($leave, $profile): void {
            [$group, $membership] = $this->lockMembership($profile);
            abort_if($membership->role === 'owner', 403);
            $leave->handle($profile, $group);
        });

        $this->redirect(self::getUrl(['group' => $this->group], panel: 'app'));
    }

    public function createDiscussion(): void
    {
        $profile = $this->memberProfile();
        $data = $this->validateDiscussion();

        $post = DB::transaction(function () use ($profile, $data): GroupDiscussion {
            [$group] = $this->lockMembership($profile);

            $post = RateLimiter::attempt('group-discussions:'.$profile->getKey(), 5, fn () => GroupDiscussion::query()->create([
                'community_id' => $group->getKey(),
                'profile_id' => $profile->getKey(),
                ...$data,
            ]));

            if (! $post instanceof GroupDiscussion) {
                throw ValidationException::withMessages(['draftBody' => 'Please wait a minute before starting another discussion.']);
            }

            return $post;
        });

        $this->redirect(self::getUrl(['group' => $this->group, 'discussion' => $post->getKey()], panel: 'app'));
    }

    public function editDiscussion(): void
    {
        $profile = $this->memberProfile();

        DB::transaction(function () use ($profile): void {
            [$group] = $this->lockMembership($profile);
            $post = $this->ownedDiscussion($group, $profile);
            $this->draftTitle = $post->title;
            $this->draftBody = $post->body;
            $this->editing = true;
        });
    }

    public function cancelEdit(): void
    {
        $this->reset('editing', 'draftTitle', 'draftBody');
        $this->resetValidation('draftTitle');
        $this->resetValidation('draftBody');
    }

    public function updateDiscussion(): void
    {
        $profile = $this->memberProfile();
        $data = $this->validateDiscussion();

        DB::transaction(function () use ($profile, $data): void {
            [$group] = $this->lockMembership($profile);
            $this->ownedDiscussion($group, $profile)->update($data);
        });

        $this->cancelEdit();
    }

    public function deleteDiscussion(): void
    {
        $profile = $this->memberProfile();

        DB::transaction(function () use ($profile): void {
            [$group] = $this->lockMembership($profile);
            $this->ownedDiscussion($group, $profile)->delete();
        });

        $this->redirect(self::getUrl(['group' => $this->group], panel: 'app'));
    }

    public function postReply(): void
    {
        $profile = $this->memberProfile();
        $this->reply = trim($this->reply);
        $data = $this->validate(['reply' => ['required', 'string', 'max:2000']]);

        DB::transaction(function () use ($profile, $data): void {
            [$group] = $this->lockMembership($profile);
            $post = $this->discussion === '' ? null : $this->findDiscussion($group, $profile);

            if (! RateLimiter::attempt('starter-group-replies:'.$profile->getKey(), 10, fn () => StarterGroupReply::query()->create([
                'community_id' => $group->getKey(),
                'profile_id' => $profile->getKey(),
                'group_discussion_id' => $post?->getKey(),
                'body' => $data['reply'],
            ]))) {
                throw ValidationException::withMessages(['reply' => 'Please wait a minute before replying again.']);
            }
        });

        $this->reset('reply');
    }

    protected function getViewData(): array
    {
        $profile = $this->memberProfile();
        $groups = StarterGroupAccess::groups()->orderBy('name')->get();
        $memberships = StarterGroupAccess::memberships($profile)->whereIn('community_id', $groups->modelKeys())->get()->keyBy('community_id');
        $statuses = $memberships->pluck('status', 'community_id');
        $selected = $this->group === '' ? null : $groups->firstWhere('slug', $this->group);
        abort_if($this->group !== '' && $selected === null, 404);

        $membership = $selected === null ? null : $memberships->get($selected->getKey());
        $isMember = $membership?->status === 'active';
        abort_if($this->discussion !== '' && ! $isMember, 404);

        $post = $this->discussion === '' ? null : $this->findDiscussion($selected, $profile);
        $discussions = $isMember && $post === null
            ? StarterGroupAccess::visibleAuthors(GroupDiscussion::query()->where('community_id', $selected->getKey()), $profile)
                ->with('profile.user')->latest('id')->paginate(15)
            : null;

        $replies = $isMember
            ? StarterGroupAccess::visibleAuthors(StarterGroupReply::query()->where('community_id', $selected->getKey()), $profile)
                ->where('group_discussion_id', $post?->getKey())
                ->with('profile.user')
                ->latest('id')
                ->limit(50)
                ->get()
                ->reverse()
            : collect();

        $authorIds = $replies->pluck('profile_id')
            ->merge($discussions?->pluck('profile_id') ?? [])
            ->when($post !== null, fn ($ids) => $ids->push($post->profile_id));
        $viewableAuthors = MemberProfileAccess::visibleProfiles($profile)
            ->whereKey($authorIds->unique()->all())->pluck('id', 'id');

        return [
            'groups' => $groups,
            'viewableAuthors' => $viewableAuthors,
            'statuses' => $statuses,
            'selected' => $selected,
            'isMember' => $isMember,
            'canLeave' => $isMember && $membership->role !== 'owner',
            'post' => $post,
            'ownsPost' => $post?->profile_id === $profile->getKey(),
            'discussions' => $discussions,
            'welcome' => $selected === null ? null : config('starter-groups.'.$selected->slug.'.welcome'),
            'replies' => $replies,
        ];
    }

    /** @return array{title: string, body: string} */
    private function validateDiscussion(): array
    {
        $this->draftTitle = trim($this->draftTitle);
        $this->draftBody = trim($this->draftBody);

        $data = $this->validate([
            'draftTitle' => ['required', 'string', 'max:120'],
            'draftBody' => ['required', 'string', 'max:5000'],
        ]);

        return ['title' => $data['draftTitle'], 'body' => $data['draftBody']];
    }

    /** @return array{Community, Membership} */
    private function lockMembership(Profile $profile): array
    {
        $group = StarterGroupAccess::groups()->where('slug', $this->group)->lockForUpdate()->firstOrFail();
        $membership = StarterGroupAccess::memberships($profile)->where('community_id', $group->getKey())
            ->where('status', 'active')->lockForUpdate()->firstOrFail();

        return [$group, $membership];
    }

    private function findDiscussion(Community $group, Profile $profile): GroupDiscussion
    {
        abort_unless(ctype_digit($this->discussion), 404);

        return StarterGroupAccess::visibleAuthors(GroupDiscussion::query()->where('community_id', $group->getKey()), $profile)
            ->with('profile.user')->findOrFail($this->discussion);
    }

    private function ownedDiscussion(Community $group, Profile $profile): GroupDiscussion
    {
        abort_unless(ctype_digit($this->discussion), 404);

        return GroupDiscussion::query()->where('community_id', $group->getKey())
            ->where('profile_id', $profile->getKey())->findOrFail($this->discussion);
    }

    private function memberProfile(): Profile
    {
        abort_unless(auth()->check(), 403);

        return app(GetProfile::class)->forUser(auth()->id());
    }
}
