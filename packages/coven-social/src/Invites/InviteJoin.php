<?php

declare(strict_types=1);

namespace Coven\Social\Invites;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Someone who created their account after opening an invite link.
 *
 * @property int $id
 * @property int $invite_id
 * @property string $inviter_profile_id
 * @property int $user_id
 * @property string $profile_id
 * @property ?string $community_id
 * @property Carbon $created_at
 * @property-read Profile $inviter
 * @property-read Profile $profile
 * @property-read ?Community $community
 */
final class InviteJoin extends Model
{
    protected $table = 'coven_invite_joins';

    protected $fillable = ['invite_id', 'inviter_profile_id', 'user_id', 'profile_id', 'community_id'];

    /** @return BelongsTo<Profile, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'inviter_profile_id');
    }

    /** @return BelongsTo<Profile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /** @return BelongsTo<Community, $this> */
    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }
}
