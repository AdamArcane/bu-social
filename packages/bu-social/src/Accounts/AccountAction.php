<?php

declare(strict_types=1);

namespace bu\Social\Accounts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the audit log: who did what to whose account, and the reasons they gave.
 *
 * @property int $id
 * @property ?int $restriction_id
 * @property int $user_id
 * @property ?int $actor_user_id
 * @property string $action suspend|ban|lift|expire|appeal|uphold
 * @property ?string $reason_private
 * @property ?string $reason_member
 */
final class AccountAction extends Model
{
    public const SUSPEND = 'suspend';

    public const BAN = 'ban';

    public const LIFT = 'lift';

    public const EXPIRE = 'expire';

    public const APPEAL = 'appeal';

    public const UPHOLD = 'uphold';

    protected $table = 'BU_account_actions';

    protected $guarded = [];

    /** @return BelongsTo<Model, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo((string) config('auth.providers.users.model'), 'user_id');
    }

    /** @return BelongsTo<Model, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo((string) config('auth.providers.users.model'), 'actor_user_id');
    }
}
