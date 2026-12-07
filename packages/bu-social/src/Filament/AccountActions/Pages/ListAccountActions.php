<?php

declare(strict_types=1);

namespace bu\Social\Filament\AccountActions\Pages;

use bu\Social\Filament\AccountActions\AccountActionResource;
use Filament\Resources\Pages\ListRecords;

class ListAccountActions extends ListRecords
{
    protected static string $resource = AccountActionResource::class;
}
