<?php

declare(strict_types=1);

namespace Coven\Social\Feed;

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

    public function handle(Recipients $recipients): void
    {
        $publication = Publication::query()->find($this->publicationId);

        // Deleted, unpublished or made private before the job ran.
        if ($publication === null || $publication->state !== 'published' || $publication->audience === 'private') {
            return;
        }

        $visibleAt = $publication->published_at ?? now();
        $chunk = max(1, (int) config('coven.feed.fan_out_chunk', 500));

        $recipients->of($this->authorProfileId)->orderBy('profile_id')->chunk($chunk, function ($rows) use ($publication, $visibleAt): void {
            $now = now();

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
                ])->all(),
                ['viewer_profile_id', 'item_type', 'item_id'],
                ['visible_at', 'updated_at'],
            );
        });
    }
}
