<?php

declare(strict_types=1);

namespace Coven\Social\Invites;

use RuntimeException;

/** An invite action the member is not allowed to take. The message is safe to show them. */
final class InviteRefused extends RuntimeException {}
