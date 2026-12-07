<?php

declare(strict_types=1);

namespace bu\Social\Filament\Appeals\Pages;

use bu\Social\Filament\Appeals\AppealResource;
use Filament\Resources\Pages\ListRecords;

class ListAppeals extends ListRecords
{
    protected static string $resource = AppealResource::class;
}
