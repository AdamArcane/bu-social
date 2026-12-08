<?php

declare(strict_types=1);

namespace bu\Social\Filament\Promotions\Pages;

use bu\Social\Filament\Promotions\CampaignResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCampaign extends CreateRecord
{
    protected static string $resource = CampaignResource::class;
}
