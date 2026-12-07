<?php

declare(strict_types=1);

namespace bu\Social\Accounts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member asking a moderator to look again. One is open at a time, and it ends with the member told,
 * in writing, whether the restriction was lifted or stands.
 *
 * @property int $id
 * @property int $restriction_id
 * @property int $user_id
 * @property string $message
 * @property string $state open|lifted|upheld
 * @property ?string $reply
 * @property ?int $decided_by_user_id
 * @property ?Carbon $decided_at
 */
final class Appeal extends Model
{
    public const OPEN = 'open';

    public const LIFTED = 'lifted';

    public const UPHELD = 'upheld';

    protected $table = 'BU_appeals';

    protected $guarded = [];

    /** @return BelongsTo<Restriction, $this> */
    public function restriction(): BelongsTo
    {
        return $this->belongsTo(Restriction::class);
    }

    /** @return BelongsTo<Model, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo((string) config('auth.providers.users.model'), 'user_id');
    }

    public function isOpen(): bool
    {
        return $this->state === self::OPEN;
    }

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }
}
