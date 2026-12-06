<?php

declare(strict_types=1);

namespace Coven\Social\Invites;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * An invite link. Without a community it is the member's personal link; with one, it also
 * brings the newcomer into that group.
 *
 * @property int $id
 * @property string $profile_id
 * @property ?string $community_id
 * @property string $code
 * @property ?Carbon $revoked_at
 * @property-read Profile $profile
 * @property-read ?Community $community
 */
final class Invite extends Model
{
    protected $table = 'coven_invites';

    protected $fillable = ['profile_id', 'community_id', 'code', 'revoked_at'];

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

    protected function casts(): array
    {
        return ['revoked_at' => 'datetime'];
    }
}
