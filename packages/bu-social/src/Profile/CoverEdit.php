<?php

declare(strict_types=1);

namespace bu\Social\Profile;

use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** What the member did to their cover on Edit profile: a new photo or none, and where they left it. */
final readonly class CoverEdit
{
    public function __construct(
        public ?TemporaryUploadedFile $photo,
        public bool $remove,
        public float $x,
        public float $y,
        public float $zoom,
    ) {}
}
