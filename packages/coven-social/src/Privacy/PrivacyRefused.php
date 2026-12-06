<?php

declare(strict_types=1);

namespace Coven\Social\Privacy;

use RuntimeException;

/** A privacy action that cannot happen, with a message that can be shown as is. */
final class PrivacyRefused extends RuntimeException {}
