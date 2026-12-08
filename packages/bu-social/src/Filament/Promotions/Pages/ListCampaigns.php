<?php

declare(strict_types=1);

namespace bu\Social\Filament\Promotions\Pages;

use bu\Social\Filament\Promotions\CampaignResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampaigns extends ListRecords
{
    protected static string $resource = CampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('New campaign'))];
    }
}
