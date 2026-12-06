<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use RuntimeException;

/** A message that could not be sent, with words that are fine to show the member as they are. */
final class MessagingRefused extends RuntimeException {}
