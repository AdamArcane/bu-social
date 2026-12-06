<?php

declare(strict_types=1);

namespace Coven\Social\Feed;

use Coven\Social\Privacy\Closeness;
use Coven\Social\Privacy\Level;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Feed\Models\FeedEntry;
use Liberu\SocialNetwork\Publishing\Models\Publication;

final class FanOutToFollowers implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(public string $publicationId, public string $authorProfileId) {}

    public function handle(Recipients $recipients, Closeness $closeness): void
    {
        $publication = Publication::query()->find($this->publicationId);
        $level = Level::read($publication?->audience);

        // Deleted, unpublished or made "only me" before the job ran.
        if ($publication === null || $publication->state !== 'published' || $level === Level::OnlyMe) {
            return;
        }

        // Followers outside the post's level do not get it. Null means every follower may.
        $audience = $closeness->audience($this->authorProfileId, $level);
        $allowed = $audience === null ? null : array_flip($audience);

        $visibleAt = $publication->published_at ?? now();
        $chunk = max(1, (int) config('coven.feed.fan_out_chunk', 500));

        $recipients->of($this->authorProfileId)->orderBy('profile_id')->chunk($chunk, function ($rows) use ($publication, $visibleAt, $allowed): void {
            $now = now();
            $rows = $allowed === null ? $rows : $rows->filter(fn (object $row): bool => isset($allowed[(string) $row->profile_id]));

            if ($rows->isEmpty()) {
                return;
            }

            FeedEntry::query()->upsert(
                $rows->map(fn (object $row): array => [
                    'id' => (string) Str::uuid(),
                    'viewer_profile_id' => $row->profile_id,
                    'item_type' => FanOutPublication::ITEM_TYPE,
                    'item_id' => $publication->getKey(),
                    'rank' => 0,
                    'visible_at' => $visibleAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->values()->all(),
                ['viewer_profile_id', 'item_type', 'item_id'],
                ['visible_at', 'updated_at'],
            );
        });
    }
}
