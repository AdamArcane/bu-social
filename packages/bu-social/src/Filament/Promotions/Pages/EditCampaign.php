<?php

declare(strict_types=1);

namespace bu\Social\Filament\Promotions\Pages;

use bu\Social\Filament\Promotions\CampaignResource;
use bu\Social\Promotions\CampaignImage;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCampaign extends EditRecord
{
    protected static string $resource = CampaignResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $previous = $record->getAttribute('image_path');
        $record->forceFill([...$data, 'image_alt' => blank($data['image_path'] ?? null) ? null : $data['image_alt']])->save();

        if ($previous !== $record->getAttribute('image_path')) {
            CampaignImage::forget($previous);
        }

        return $record;
    }
}
