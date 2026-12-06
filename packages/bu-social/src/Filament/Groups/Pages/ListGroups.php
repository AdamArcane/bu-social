<?php

declare(strict_types=1);

namespace bu\Social\Filament\Groups\Pages;

use bu\Social\Filament\Groups\GroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGroups extends ListRecords
{
    protected static string $resource = GroupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('New group'))];
    }
}
