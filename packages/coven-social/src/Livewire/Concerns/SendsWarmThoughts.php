<?php

declare(strict_types=1);

namespace Coven\Social\Livewire\Concerns;

use Coven\Social\Encouragement\ReplyWishes;
use Coven\Social\Encouragement\WarmThoughts;
use Coven\Social\Feed\MixedTimeline;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/** "Thinking of you" on a post card, for any page that lists posts. */
trait SendsWarmThoughts
{
    public function thinkingOfYou(string $postId, MixedTimeline $timeline, WarmThoughts $warmThoughts): void
    {
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());
        Gate::authorize('social-network.engagement.create', [$viewer]);

        // Only a post the viewer can see, read through the feed's own rules.
        abort_if($timeline->post($viewer, $postId) === null, 404);
        $author = Publication::query()->with('author')->findOrFail($postId)->getRelation('author');
        abort_unless($author instanceof Profile, 404);

        try {
            $warmThoughts->send($viewer, $author, ReplyWishes::POST, $postId);
        } catch (InvalidArgumentException) {
            // Refused (a block, or the hourly limit); re-rendering shows the true state.
            return;
        }

        // The button already shows "Sent"; there is nothing else on the page to update.
        $this->skipRender();
    }
}
