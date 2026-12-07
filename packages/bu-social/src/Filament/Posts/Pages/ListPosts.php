<?php

declare(strict_types=1);

namespace bu\Social\Filament\Posts\Pages;

use bu\Social\Filament\Posts\PostResource;
use Filament\Resources\Pages\ListRecords;

class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;
}
