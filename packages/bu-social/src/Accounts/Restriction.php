<?php

declare(strict_types=1);

namespace bu\Social\Accounts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * A member's account paused until a date (a suspension) or closed (a ban). While $ended_at is empty it
 * is in force: the member cannot sign in and everything they posted is hidden. It is never deleted
 * when it ends, so what happened stays on record.
 *
 * @property int $id
 * @property int $user_id
 * @property string $profile_id
 * @property string $kind suspension|ban
 * @property string $reason_private only moderators read this
 * @property string $reason_member what the member is told
 * @property ?Carbon $ends_at
 * @property ?string $email_hash
 * @property ?int $actor_user_id
 * @property ?Carbon $ended_at
 * @property ?string $ended_how lifted|expired
 * @property ?int $ended_by_user_id
 */
final class Restriction extends Model
{
    public const SUSPENSION = 'suspension';

    public const BAN = 'ban';

    protected $table = 'BU_account_restrictions';

    protected $guarded = [];

    /** @return BelongsTo<Model, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo((string) config('auth.providers.users.model'), 'user_id');
    }

    /** @return BelongsTo<Profile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_id');
    }

    /** @return HasMany<Appeal, $this> */
    public function appeals(): HasMany
    {
        return $this->hasMany(Appeal::class)->latest('id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeInForce(Builder $query): Builder
    {
        return $query->whereNull('ended_at');
    }

    public function isBan(): bool
    {
        return $this->kind === self::BAN;
    }

    public function inForce(): bool
    {
        return $this->ended_at === null;
    }

    protected function casts(): array
    {
        return ['ends_at' => 'datetime', 'ended_at' => 'datetime'];
    }
}
