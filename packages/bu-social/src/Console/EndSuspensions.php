<?php

declare(strict_types=1);

namespace bu\Social\Console;

use bu\Social\Accounts\AccountRestrictions;
use Illuminate\Console\Command;

/** Opens the accounts of members whose suspension has run its course, and tells them. */
final class EndSuspensions extends Command
{
    protected $signature = 'bu:end-suspensions';

    protected $description = 'End suspensions whose end date has passed';

    public function handle(AccountRestrictions $restrictions): int
    {
        $this->components->info(trans_choice('{0} No suspensions have ended.|{1} Ended 1 suspension.|[2,*] Ended :count suspensions.', $restrictions->endDue()));

        return self::SUCCESS;
    }
}
