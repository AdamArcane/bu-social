<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Embeds\Embed;
use bu\Social\Encouragement\ReplyWish;
use bu\Social\Encouragement\ReplyWishes;
use bu\Social\Feed\Edits;
use bu\Social\Feed\MixedTimeline;
use bu\Social\Feed\PostInteractions;
use bu\Social\Feed\PostView;
use bu\Social\Livewire\Concerns\SendsWarmThoughts;
use bu\Social\Livewire\Forms\VideoField;
use bu\Social\Privacy\Directory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Liberu\SocialNetwork\Feed\Actions\InteractWithFollowingPost;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** One post on its own page, with its comments and their replies. */
final class Post extends Component
{
    use SendsWarmThoughts;

    #[Locked]
    public string $post;

    public string $reply = '';

    public ?string $replyTo = null;

    /** The comment or reply being edited in place, and its words so far. */
    #[Locked]
    public ?string $editingComment = null;

    public string $editBody = '';

    /** A video on the reply being written, and on the comment being edited. */
    public VideoField $replyVideo;

    public VideoField $editVideo;

    public function mount(string $post): void
    {
        abort_unless(Str::isUuid($post), 404);
        $this->post = $post;
        abort_if($this->view() === null, 404);
    }

    public function react(string $postId, ?string $reaction, PostInteractions $interact): void
    {
        abort_unless($postId === $this->post, 404);

        try {
            $interact->react($this->viewer(), $postId, $reaction);
        } catch (ModelNotFoundException) {
            abort(404);
        } catch (InvalidArgumentException) {
            // Refused; re-rendering shows the true state again.
        }
    }

    /** The author changes how they would like people to respond. Choosing the current wish clears it. */
    public function setWish(string $wish, ReplyWishes $wishes): void
    {
        $post = $this->view() ?? abort(404);
        abort_unless($post->isOwn && $post->audience !== 'private', 403);
        $choice = ReplyWish::tryFrom($wish) ?? abort(422);

        $wishes->set(ReplyWishes::POST, $this->post, $post->wish === $choice ? null : $choice);
    }

    public function replyToComment(string $commentId): void
    {
        abort_unless(Str::isUuid($commentId), 404);
        $this->replyTo = $commentId;
        $this->resetValidation('reply');
        $this->dispatch('bu-reply-focus');
    }

    public function cancelReplyTo(): void
    {
        $this->replyTo = null;
    }

    public function startEditing(string $commentId, Edits $edits): void
    {
        abort_unless(Str::isUuid($commentId), 404);

        $comment = $edits->ownComment($this->viewer(), $this->post, $commentId);
        $this->editBody = (string) $comment->body;
        $this->editVideo->load(Embed::fromModel($comment));
        $this->editingComment = $commentId;
        $this->resetValidation('editBody');
    }

    public function cancelEditing(): void
    {
        $this->reset('editingComment', 'editBody');
        $this->editVideo->load(null);
    }

    public function addReplyVideo(): void
    {
        $this->replyVideo->add();
    }

    public function removeReplyVideo(): void
    {
        $this->replyVideo->load(null);
    }

    public function addEditVideo(): void
    {
        $this->editVideo->add();
    }

    public function removeEditVideo(): void
    {
        $this->editVideo->load(null);
    }

    /** Saves quietly: no one is notified that a comment changed. */
    public function saveEdit(Edits $edits): void
    {
        $commentId = $this->editingComment ?? abort(404);
        $this->editBody = trim($this->editBody);
        $data = $this->validate(['editBody' => ['required', 'string', 'max:'.$this->commentLimit()]], [], ['editBody' => 'comment']);

        $edits->comment($this->viewer(), $this->post, $commentId, $data['editBody'], $this->editVideo->embed());
        $this->cancelEditing();
    }

    public function postReply(PostInteractions $interact): void
    {
        $viewer = $this->viewer();
        Gate::authorize('social-network.engagement.create', [$viewer]);

        $this->reply = trim($this->reply);
        $this->replyTo = $this->replyTo ?: null;
        $data = $this->validate([
            'reply' => ['required', 'string', 'max:'.$this->commentLimit()],
            'replyTo' => ['nullable', 'uuid'],
        ], [], ['reply' => 'comment']);

        try {
            $interact->comment($viewer, $this->post, $data['reply'], $data['replyTo'], $this->replyVideo->embed());
        } catch (ModelNotFoundException) {
            abort(404);
        } catch (InvalidArgumentException $exception) {
            $this->addError('reply', $exception->getMessage());

            return;
        }

        $this->reset('reply', 'replyTo');
        $this->replyVideo->load(null);
    }

    /** A block ends the follow that made this post visible; go home rather than show a 404. */
    #[On('bu-safety-changed')]
    public function safetyChanged(): void
    {
        if ($this->view() === null) {
            $this->redirectRoute('bu.home', navigate: true);
        }
    }

    public function render(InteractWithFollowingPost $interact): View
    {
        $viewer = $this->viewer();
        $post = $this->view() ?? abort(404);

        $comments = $interact->comments($viewer, $this->post)->with('actor.user')->oldest()->oldest('id')->get();
        $replies = $comments->isEmpty() ? collect() : $interact->visibleEngagements($viewer)
            ->where(['kind' => 'reply', 'target_type' => 'engagement'])
            ->whereIn('target_id', $comments->modelKeys())
            ->with('actor.user')->oldest()->oldest('id')->get()->groupBy('target_id');

        $people = $comments->pluck('actor_profile_id')->merge($replies->flatten()->pluck('actor_profile_id'))->unique();
        $replyingTo = $this->replyTo === null ? null : $comments->firstWhere('id', $this->replyTo);

        return view('bu::livewire.post', [
            'item' => $post,
            'comments' => $comments,
            'replies' => $replies,
            'total' => $comments->count() + $replies->flatten()->count(),
            'viewableAuthors' => $this->viewable($viewer, $people),
            'viewerId' => $viewer->getKey(),
            'canReact' => Gate::allows('social-network.engagement.create', [$viewer]),
            'canComment' => Gate::allows('social-network.engagement.create', [$viewer]),
            'replyingTo' => $replyingTo,
            'wishes' => ReplyWish::cases(),
            'replyEmbed' => $this->replyVideo->embed(),
            'editEmbed' => $this->editVideo->embed(),
        ])->layout('bu::layouts.app', ['title' => $post->authorName]);
    }

    private function commentLimit(): int
    {
        return min(2000, (int) config('social-network-engagement.comment_max_length', 10000));
    }

    private function view(): ?PostView
    {
        return app(MixedTimeline::class)->post($this->viewer(), $this->post);
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }

    /** @return Collection<string, string> */
    private function viewable(Profile $viewer, Collection $profileIds): Collection
    {
        return $profileIds->isEmpty() ? collect() : app(Directory::class)->findable($viewer)->whereKey($profileIds->all())->pluck('id', 'id');
    }
}
