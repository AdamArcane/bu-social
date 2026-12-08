<?php

declare(strict_types=1);

namespace bu\Social\Promotions;

use InvalidArgumentException;

/** A campaign link that is not an approved address. The message says what to change. */
final class InvalidDestination extends InvalidArgumentException {}
