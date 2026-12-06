<?php

declare(strict_types=1);

namespace bu\Social\Filament\Groups\Pages;

use bu\Social\Filament\Groups\GroupResource;
use bu\Social\Support\GroupIcon;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditGroup extends EditRecord
{
    protected static string $resource = GroupResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $previous = $record->getAttribute('icon_path');
        $record->forceFill($data)->save();

        if ($previous !== $record->getAttribute('icon_path')) {
            GroupIcon::forget($previous);
        }

        return $record;
    }
}
