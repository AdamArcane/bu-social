<?php

declare(strict_types=1);

namespace bu\Social\Console;

use bu\Social\Accounts\AccountRestrictions;
use Illuminate\Console\Command;

/** Forgets suspensions that ended long ago, as the Privacy Policy says. Bans are kept, so they keep holding. */
final class PruneRestrictions extends Command
{
    protected $signature = 'bu:prune-restrictions';

    protected $description = 'Delete suspension records, with their appeals, twelve months after the suspension ended';

    public function handle(AccountRestrictions $restrictions): int
    {
        $this->components->info(trans_choice('{0} No old suspension records.|{1} Deleted 1 old suspension record.|[2,*] Deleted :count old suspension records.', $restrictions->forgetOld()));

        return self::SUCCESS;
    }
}
