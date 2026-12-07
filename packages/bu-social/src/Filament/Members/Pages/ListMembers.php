<?php

declare(strict_types=1);

namespace bu\Social\Filament\Members\Pages;

use bu\Social\Filament\Members\MemberResource;
use Filament\Resources\Pages\ListRecords;

class ListMembers extends ListRecords
{
    protected static string $resource = MemberResource::class;
}
