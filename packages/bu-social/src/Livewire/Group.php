<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use App\Support\StarterGroupActions;
use bu\Social\Encouragement\ReplyWish;
use bu\Social\Encouragement\ReplyWishes;
use bu\Social\Groups\GroupModeration;
use bu\Social\Safety\Moderators;
use bu\Social\Safety\Mute;
use bu\Social\Safety\Mutes;
use bu\Social\Safety\Reports;
use bu\Social\Support\GroupCover;
use bu\Social\Support\GroupStyle;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** One group: its welcome thread and discussions, and starting a new one. */
final class Group extends Component
{
    use WithFileUploads;

    private const PAGE_SIZE = 15;

    #[Locked]
    public string $group;

    public string $draftTitle = '';

    public string $draftBody = '';

    public ?string $draftWish = null;

    public string $reply = '';

    public int $limit = self::PAGE_SIZE;

    public ?UploadedFile $coverPhoto = null;

    public string $coverAlt = '';

    public bool $listedInSearch = true;

    /** discussions|requests|members|reports|settings. The last four are for moderators. */
    #[Url(as: 'tab', except: 'discussions')]
    public string $tab = 'discussions';

    /** @var array<string, string> private notes typed per report id */
    public array $notes = [];

    public function mount(string $group, StarterGroupActions $groups): void
    {
        $community = $groups->group($group);
        $this->group = $community->slug;
        $this->coverAlt = (string) $community->getAttribute('cover_alt');
        $this->listedInSearch = (bool) $community->getAttribute('listed_in_search');
    }

    public function join(StarterGroupActions $groups): void
    {
        $groups->join($this->viewer(), $this->group);
    }

    public function leave(StarterGroupActions $groups): void
    {
        $groups->leave($this->viewer(), $this->group);
    }

    public function startDiscussion(StarterGroupActions $groups, ReplyWishes $wishes): void
    {
        $this->draftTitle = trim($this->draftTitle);
        $this->draftBody = trim($this->draftBody);
        $data = $this->validate([
            'draftTitle' => ['required', 'string', 'max:120'],
            'draftBody' => ['required', 'string', 'max:5000'],
            'draftWish' => ['nullable', Rule::enum(ReplyWish::class)],
        ], [], ['draftTitle' => 'title', 'draftBody' => 'post']);

        $post = $groups->startDiscussion($this->viewer(), $this->group, ['title' => $data['draftTitle'], 'body' => $data['draftBody']]);
        $wishes->set(ReplyWishes::DISCUSSION, (string) $post->getKey(), ReplyWish::tryFromInput($data['draftWish'] ?? null));

        $this->redirectRoute('bu.groups.discussion', ['group' => $this->group, 'discussion' => $post->getKey()], navigate: true);
    }

    public function postReply(StarterGroupActions $groups): void
    {
        $this->reply = trim($this->reply);
        $data = $this->validate(['reply' => ['required', 'string', 'max:2000']]);

        $groups->reply($this->viewer(), $this->group, null, $data['reply']);

        $this->reset('reply');
    }

    public function approve(string $profileId, GroupModeration $moderation, StarterGroupActions $groups): void
    {
        $moderation->approve($this->actor(), $groups->group($this->group), $profileId);
    }

    public function decline(string $profileId, GroupModeration $moderation, StarterGroupActions $groups): void
    {
        $moderation->decline($this->actor(), $groups->group($this->group), $profileId);
    }

    public function removeMember(string $profileId, GroupModeration $moderation, StarterGroupActions $groups): void
    {
        $moderation->remove($this->actor(), $groups->group($this->group), $profileId);
    }

    public function muteMember(string $profileId, bool $muted, GroupModeration $moderation, StarterGroupActions $groups): void
    {
        $moderation->mute($this->actor(), $groups->group($this->group), $profileId, $muted);
    }

    public function removeDiscussion(string $discussionId, GroupModeration $moderation, StarterGroupActions $groups): void
    {
        $moderation->removeDiscussion($this->actor(), $groups->group($this->group), $discussionId);
    }

    public function removeReply(string $replyId, GroupModeration $moderation, StarterGroupActions $groups): void
    {
        $moderation->removeReply($this->actor(), $groups->group($this->group), $replyId);
    }

    public function decide(string $reportId, string $action, GroupModeration $moderation, StarterGroupActions $groups): void
    {
        $moderation->decide($this->actor(), $groups->group($this->group), $reportId, $action, $this->notes[$reportId] ?? null);
        unset($this->notes[$reportId]);
    }

    /** Checks the photo as soon as it is chosen, so a wrong file is explained before anyone presses Save. */
    public function updatedCoverPhoto(StarterGroupActions $groups): void
    {
        $this->validateOnly('coverPhoto', $this->coverRules($groups->group($this->group)), $this->coverMessages());
    }

    public function saveCover(GroupModeration $moderation, StarterGroupActions $groups): void
    {
        $group = $groups->group($this->group);
        $moderation->authorize($this->actor(), $group);

        $this->coverAlt = trim($this->coverAlt);
        $this->validate($this->coverRules($group), $this->coverMessages());

        $moderation->setCover($this->actor(), $group, $this->coverPhoto, $this->coverAlt);
        $this->reset('coverPhoto');
    }

    public function updatedListedInSearch(GroupModeration $moderation, StarterGroupActions $groups): void
    {
        $moderation->setListedInSearch($this->actor(), $groups->group($this->group), $this->listedInSearch);
    }

    public function removeCover(GroupModeration $moderation, StarterGroupActions $groups): void
    {
        $moderation->removeCover($this->actor(), $groups->group($this->group));
        $this->reset('coverPhoto', 'coverAlt');
        $this->resetValidation();
    }

    public function loadMore(): void
    {
        $this->limit += self::PAGE_SIZE;
    }

    #[On('bu-safety-changed')]
    public function safetyChanged(): void
    {
        // Re-rendering re-reads mutes and blocks.
    }

    public function render(StarterGroupActions $groups, ReplyWishes $wishes, GroupModeration $moderation): View
    {
        $viewer = $this->viewer();
        $group = $groups->group($this->group);
        $membership = $groups->membership($viewer, $group);
        $isMember = $membership?->status === 'active';

        $discussions = $isMember ? $groups->discussions($viewer, $group, $this->limit) : null;
        $replies = $isMember ? $groups->replies($viewer, $group, null) : collect();
        $canModerate = $moderation->canModerate($this->actor(), $group);
        $tabs = $canModerate ? ['discussions', 'requests', 'members', 'reports', 'settings'] : ['discussions'];
        $tab = in_array($this->tab, $tabs, true) ? $this->tab : 'discussions';
        $authorIds = $replies->pluck('profile_id')->merge($discussions?->getCollection()->pluck('profile_id') ?? []);

        return view('bu::livewire.group', [
            'model' => $group,
            'style' => GroupStyle::for($group->slug, $group->getAttribute('icon_path')),
            'cover' => GroupCover::visibleTo($this->actor(), $group, $isMember) ? GroupCover::url($group) : null,
            'coverDescription' => (string) $group->getAttribute('cover_alt'),
            'hasCover' => $group->getAttribute('cover_path') !== null,
            'isMember' => $isMember,
            'isPending' => $membership?->status === 'pending',
            'viewerMuted' => $isMember && $membership->getAttribute('muted_at') !== null,
            'hasOtherStatus' => $membership !== null && ! $isMember,
            'canLeave' => $isMember && $membership->role !== 'owner',
            'welcome' => $groups->welcome($group),
            'isPrivate' => $group->visibility !== 'public',
            'canModerate' => $canModerate,
            'isSiteAdmin' => Moderators::allows($this->actor()),
            'tab' => $tab,
            'pending' => $canModerate ? $moderation->pending($group) : [],
            'members' => $canModerate && $tab === 'members' ? $moderation->members($group)->where('status', 'active')->orderBy('id')->get() : collect(),
            'reports' => $moderation->canSeeReports($this->actor(), $group) && $tab === 'reports'
                ? $moderation->reports($group)->with(['reporter.user', 'targetAuthor.user', 'actions.actor'])->orderByRaw("case when state = 'open' then 0 else 1 end")->orderByRaw("case when priority = 'urgent' then 0 else 1 end")->latest()->limit(25)->get()
                : collect(),
            'openReports' => $canModerate ? $moderation->reports($group)->where('state', 'open')->count() : 0,
            'reasons' => Reports::reasons(),
            'discussions' => $discussions,
            'replies' => $replies,
            'viewableAuthors' => $groups->viewableAuthors($viewer, $authorIds),
            'viewerId' => $viewer->getKey(),
            'mutedInFeed' => app(Mutes::class)->isMuted($viewer, Mute::GROUP, (string) $group->getKey()),
            'wishes' => $discussions === null ? [] : $wishes->for(ReplyWishes::DISCUSSION, $discussions->getCollection()->modelKeys()),
        ])->layout('bu::layouts.app', ['title' => $group->name]);
    }

    /** @return array<string, list<string>> */
    private function coverRules(Community $group): array
    {
        return [
            'coverPhoto' => [$group->getAttribute('cover_path') === null ? 'required' : 'nullable', 'image', 'mimetypes:'.implode(',', GroupCover::TYPES), 'max:'.GroupCover::MAX_KILOBYTES, 'dimensions:min_width='.GroupCover::MIN_WIDTH.',max_width=8000,max_height=8000'],
            'coverAlt' => ['required', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    private function coverMessages(): array
    {
        return [
            'coverPhoto.required' => __('Choose a photo for the cover.'),
            'coverPhoto.image' => __('That file is not a photo we can show. Try a JPEG, PNG or WebP.'),
            'coverPhoto.mimetypes' => __('That file is not a photo we can show. Try a JPEG, PNG or WebP.'),
            'coverPhoto.max' => __('That file is too big. Covers can be up to 5 MB.'),
            'coverPhoto.dimensions' => __('Use a wider photo, at least :width pixels across.', ['width' => GroupCover::MIN_WIDTH]),
            'coverAlt.required' => __('Describe the photo in a few words, so everyone can enjoy it.'),
        ];
    }

    private function actor(): Authenticatable
    {
        return auth()->user();
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
