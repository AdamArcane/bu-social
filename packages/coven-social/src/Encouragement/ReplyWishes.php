<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement;

use Coven\Social\Encouragement\Models\ReplyWishTag;

/** Reads and writes how a writer would like people to respond to a post or discussion. */
final class ReplyWishes
{
    public const POST = 'post';

    public const DISCUSSION = 'discussion';

    public function set(string $type, string $id, ?ReplyWish $wish): void
    {
        if ($wish === null) {
            ReplyWishTag::query()->where(['subject_type' => $type, 'subject_id' => $id])->delete();

            return;
        }

        ReplyWishTag::query()->updateOrCreate(['subject_type' => $type, 'subject_id' => $id], ['wish' => $wish]);
    }

    public function of(string $type, string $id): ?ReplyWish
    {
        return $this->for($type, [$id])[$id] ?? null;
    }

    /**
     * @param  list<string|int>  $ids
     * @return array<string, ReplyWish>
     */
    public function for(string $type, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return ReplyWishTag::query()->where('subject_type', $type)
            ->whereIn('subject_id', array_map('strval', $ids))
            ->get(['subject_id', 'wish'])
            ->mapWithKeys(fn (ReplyWishTag $tag): array => [$tag->subject_id => $tag->wish])
            ->all();
    }

    public function forget(string $type, string $id): void
    {
        ReplyWishTag::query()->where(['subject_type' => $type, 'subject_id' => $id])->delete();
    }
}
