<?php

declare(strict_types=1);

namespace Liberu\SocialNetwork\Feed\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Liberu\SocialNetwork\Feed\Actions\GetFollowingPosts;
use Liberu\SocialNetwork\Feed\Actions\InteractWithFollowingPost;
use Liberu\SocialNetwork\Feed\Actions\PublishFollowingPost;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

final class Entries extends Page
{
    use WithFileUploads;
    use WithPagination;

    protected string $view = 'social-network-feed-filament::pages.entries';

    protected static ?string $title = 'Following Feed';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Social Network';

    public string $body = '';

    public ?UploadedFile $photo = null;

    public string $photoAlt = '';

    #[Url(as: 'post')]
    public ?string $postId = null;

    public string $commentBody = '';

    public ?string $replyTo = null;

    public static function canAccess(): bool
    {
        return auth()->check()
            && Gate::has(['social-network.feed.view', 'social-network.publishing.create', 'social-network.social-graph.follow']);
    }

    public function publish(PublishFollowingPost $publish): void
    {
        $viewer = $this->viewer();
        Gate::authorize('social-network.feed.view', [$viewer]);
        Gate::authorize('social-network.publishing.create', [$viewer]);

        $this->body = trim($this->body);
        $this->photoAlt = trim($this->photoAlt);
        $this->validate([
            'body' => [$this->photo === null ? 'required' : 'nullable', 'string', 'max:10000'],
            'photo' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
            'photoAlt' => ['required_with:photo', 'string', 'max:500'],
        ], [], ['photoAlt' => 'alt text']);

        $publish->handle($viewer, $this->body, $this->photo, $this->photoAlt);

        $this->reset('body', 'photo', 'photoAlt');
        $this->setPage('', 'posts');
    }

    public function setLike(string $postId, bool $like): void
    {
        abort_unless(Str::isUuid($postId), 404);
        $viewer = $this->viewer();
        Gate::authorize('social-network.engagement.create', [$viewer]);
        $this->resetErrorBag('like.'.$postId);

        try {
            app(InteractWithFollowingPost::class)->like($viewer, $postId, $like);
        } catch (InvalidArgumentException $exception) {
            $this->addError('like.'.$postId, $exception->getMessage());
        }
    }

    public function submitComment(): void
    {
        abort_unless(Str::isUuid($this->postId ?? ''), 404);
        $viewer = $this->viewer();
        Gate::authorize('social-network.engagement.create', [$viewer]);
        $this->commentBody = trim($this->commentBody);
        $this->replyTo = $this->replyTo ?: null;
        $validated = $this->validate([
            'commentBody' => ['required', 'string', 'max:'.config('social-network-engagement.comment_max_length', 10000)],
            'replyTo' => ['nullable', 'uuid'],
        ]);

        try {
            app(InteractWithFollowingPost::class)->comment($viewer, $this->postId, $validated['commentBody'], $validated['replyTo']);
        } catch (InvalidArgumentException $exception) {
            $this->addError('commentBody', $exception->getMessage());

            return;
        }

        $this->reset('commentBody', 'replyTo');
        $this->resetPage('comments');
    }

    protected function getViewData(): array
    {
        $viewer = $this->viewer();

        $feed = app(GetFollowingPosts::class);
        $canInteract = Gate::allows('social-network.engagement.create', [$viewer]);
        $interact = $canInteract ? app(InteractWithFollowingPost::class) : null;
        $post = null;
        $comments = null;
        $replies = collect();

        if (filled($this->postId)) {
            abort_unless(Str::isUuid($this->postId), 404);
            $post = $feed->query($viewer)->findOrFail($this->postId);

            if ($interact !== null) {
                $comments = $interact->comments($viewer, $post->getKey())->with('actor')
                    ->latest()->orderByDesc('id')->paginate(20, pageName: 'comments');
                $replies = $interact->visibleEngagements($viewer)->where(['target_type' => 'engagement', 'kind' => 'reply'])
                    ->whereIn('target_id', $comments->getCollection()->modelKeys())->with('actor')
                    ->oldest()->orderBy('id')->get()->groupBy('target_id');
            }
        }

        $posts = $post === null ? $feed->handle($viewer) : null;
        $likes = $interact?->visibleEngagements($viewer)
            ->where(['target_type' => 'publication', 'kind' => 'reaction', 'reaction_type' => 'like'])
            ->whereIn('target_id', $post === null ? $posts->getCollection()->modelKeys() : [$post->getKey()]);

        return [
            'posts' => $posts,
            'selectedPost' => $post,
            'comments' => $comments,
            'replies' => $replies,
            'canInteract' => $canInteract,
            'likeCounts' => $likes?->clone()->selectRaw('target_id, count(*) as total')->groupBy('target_id')->pluck('total', 'target_id') ?? [],
            'likedPosts' => $likes?->where('actor_profile_id', $viewer->getKey())->pluck('target_id')->flip() ?? [],
            'canPublish' => $post === null && Gate::allows('social-network.publishing.create', [$viewer]),
        ];
    }

    private function viewer(): Profile
    {
        abort_unless(self::canAccess(), 403);

        return app(GetProfile::class)->forUser(auth()->id());
    }
}
