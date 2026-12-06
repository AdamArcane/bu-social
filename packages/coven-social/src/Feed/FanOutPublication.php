<?php

declare(strict_types=1);

namespace Coven\Social\Feed;

use Coven\Social\Live\Nudger;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Feed\Events\FeedEntryAdded;
use Liberu\SocialNetwork\Feed\Models\FeedEntry;
use Liberu\SocialNetwork\Publishing\Events\PublicationPublished;

/**
 * Puts a newly published post into feeds. Upstream publishes the event but nothing
 * listens to it, so without this every home feed stays empty.
 *
 * The author's own entry is written synchronously, so their post is on screen the
 * moment they share it; followers are fanned out on the queue. Followers who have the
 * app open are nudged straight away, so their "new posts" pill does not wait for the queue.
 */
final readonly class FanOutPublication
{
    public const ITEM_TYPE = 'publication';

    public function __construct(private Recipients $recipients, private Nudger $nudger) {}

    public function handle(PublicationPublished $event): void
    {
        $publication = $event->publication;
        $authorProfileId = (string) $publication->author_profile_id;

        $entry = FeedEntry::query()->updateOrCreate(
            ['viewer_profile_id' => $authorProfileId, 'item_type' => self::ITEM_TYPE, 'item_id' => $publication->getKey()],
            ['id' => (string) Str::uuid(), 'rank' => 0, 'visible_at' => $publication->published_at ?? now()],
        );
        event(new FeedEntryAdded($entry));

        if ($publication->audience !== 'private') {
            FanOutToFollowers::dispatch((string) $publication->getKey(), $authorProfileId);

            if (Nudger::websocketConfigured()) {
                $this->nudger->send($this->recipients->of($authorProfileId)->pluck('profile_id'), Nudger::FEED);
            }
        }
    }
}
