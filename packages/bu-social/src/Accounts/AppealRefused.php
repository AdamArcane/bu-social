<?php

declare(strict_types=1);

namespace bu\Social\Accounts;

use RuntimeException;

/** An appeal that cannot be taken, with a sentence the member can be shown. */
final class AppealRefused extends RuntimeException {}
