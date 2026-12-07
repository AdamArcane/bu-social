<?php

declare(strict_types=1);

namespace bu\Social\Notifications;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/** The browsers and phones a member has turned push on for. One row per device. */
final class PushSubscriptions
{
    private const TABLE = 'BU_push_subscriptions';

    public function store(string $profileId, string $endpoint, string $publicKey, string $authToken): void
    {
        $now = now();

        DB::table(self::TABLE)->upsert(
            [['profile_id' => $profileId, 'endpoint_hash' => hash('sha256', $endpoint), 'endpoint' => $endpoint, 'public_key' => $publicKey, 'auth_token' => $authToken, 'created_at' => $now, 'updated_at' => $now]],
            ['endpoint_hash'],
            ['profile_id', 'public_key', 'auth_token', 'updated_at'],
        );
    }

    public function any(string $profileId): bool
    {
        return DB::table(self::TABLE)->where('profile_id', $profileId)->exists();
    }

    /** @return Collection<int, stdClass> */
    public function for(string $profileId): Collection
    {
        return DB::table(self::TABLE)->where('profile_id', $profileId)->get();
    }

    /** One device, only if it is this member's. */
    public function forget(string $profileId, string $endpoint): void
    {
        DB::table(self::TABLE)->where(['profile_id' => $profileId, 'endpoint_hash' => hash('sha256', $endpoint)])->delete();
    }

    /** Every device, when the member can no longer be sent anything. */
    public function forgetAll(string $profileId): void
    {
        DB::table(self::TABLE)->where('profile_id', $profileId)->delete();
    }

    /** A push service said the device is gone for good. */
    public function forgetExpired(string $endpoint): void
    {
        DB::table(self::TABLE)->where('endpoint_hash', hash('sha256', $endpoint))->delete();
    }
}
