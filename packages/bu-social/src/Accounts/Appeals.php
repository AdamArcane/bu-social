<?php

declare(strict_types=1);

namespace bu\Social\Accounts;

use bu\Social\Safety\Moderators;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Asking a person to look again. A member has one appeal open at a time, however it was sent; a
 * moderator answers it in writing, and that answer is emailed to the member either way.
 */
final readonly class Appeals
{
    public const MAX_LENGTH = 2000;

    public function __construct(private AccountRestrictions $restrictions, private RestrictionNotices $notices) {}

    public function submit(Restriction $restriction, string $message): Appeal
    {
        $message = trim($message);
        abort_if($message === '' || mb_strlen($message) > self::MAX_LENGTH, 422);

        return DB::transaction(function () use ($restriction, $message): Appeal {
            $locked = Restriction::query()->whereKey($restriction->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($locked->inForce(), 409);

            if (Appeal::query()->where('user_id', $locked->user_id)->where('state', Appeal::OPEN)->exists()) {
                throw new AppealRefused(__('We already have your appeal. A person will read it, and you will get an answer by email.'));
            }

            $appeal = Appeal::query()->create(['restriction_id' => $locked->id, 'user_id' => $locked->user_id, 'message' => $message]);

            AccountAction::query()->create([
                'restriction_id' => $locked->id,
                'user_id' => $locked->user_id,
                'actor_user_id' => $locked->user_id,
                'action' => AccountAction::APPEAL,
                'reason_member' => $message,
            ]);

            return $appeal;
        });
    }

    /** $outcome is Appeal::LIFTED (the restriction ends) or Appeal::UPHELD (it stands). $reply is required. */
    public function decide(Authenticatable $moderator, Appeal $appeal, string $outcome, string $reply): void
    {
        abort_unless(Moderators::allows($moderator), 403);
        abort_unless(in_array($outcome, [Appeal::LIFTED, Appeal::UPHELD], true), 422);
        $reply = trim($reply);
        abort_if($reply === '' || mb_strlen($reply) > self::MAX_LENGTH, 422);

        DB::transaction(function () use ($moderator, $appeal, $outcome, $reply): void {
            $locked = Appeal::query()->whereKey($appeal->getKey())->lockForUpdate()->with('restriction')->firstOrFail();
            abort_unless($locked->isOpen(), 409);

            $locked->update(['state' => $outcome, 'reply' => $reply, 'decided_by_user_id' => $moderator->getAuthIdentifier(), 'decided_at' => now()]);

            if ($outcome === Appeal::LIFTED) {
                $this->restrictions->lift($moderator, $locked->restriction, $reply);

                return;
            }

            AccountAction::query()->create([
                'restriction_id' => $locked->restriction_id,
                'user_id' => $locked->user_id,
                'actor_user_id' => $moderator->getAuthIdentifier(),
                'action' => AccountAction::UPHOLD,
                'reason_member' => $reply,
            ]);
            $this->notices->appealUpheld($locked->restriction, $reply);
        });
    }
}
