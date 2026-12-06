<?php

declare(strict_types=1);

namespace Coven\Social\Safety;

use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Muting is one-way and silent: the muted person or group simply stops appearing in your
 * Home feed. They are not told, and they can still see you.
 */
final class Mutes
{
    public function muteProfile(Profile $viewer, Profile $target): void
    {
        abort_if($viewer->is($target), 422);
        $this->mute($viewer, Mute::PROFILE, (string) $target->getKey());
    }

    public function muteGroup(Profile $viewer, string $communityId): void
    {
        $this->mute($viewer, Mute::GROUP, $communityId);
    }

    public function unmute(Profile $viewer, string $type, string $id): void
    {
        Mute::query()->where(['profile_id' => $viewer->getKey(), 'mutable_type' => $type, 'mutable_id' => $id])->delete();
    }

    public function isMuted(Profile $viewer, string $type, string $id): bool
    {
        return Mute::query()->where(['profile_id' => $viewer->getKey(), 'mutable_type' => $type, 'mutable_id' => $id])->exists();
    }

    /** @return list<string> */
    public function profileIds(Profile $viewer): array
    {
        return $this->ids($viewer, Mute::PROFILE);
    }

    /** @return list<string> */
    public function groupIds(Profile $viewer): array
    {
        return $this->ids($viewer, Mute::GROUP);
    }

    private function mute(Profile $viewer, string $type, string $id): void
    {
        Mute::query()->firstOrCreate(['profile_id' => $viewer->getKey(), 'mutable_type' => $type, 'mutable_id' => $id]);
    }

    /** @return list<string> */
    private function ids(Profile $viewer, string $type): array
    {
        return Mute::query()->where(['profile_id' => $viewer->getKey(), 'mutable_type' => $type])
            ->pluck('mutable_id')->map(fn (mixed $id): string => (string) $id)->all();
    }
}
