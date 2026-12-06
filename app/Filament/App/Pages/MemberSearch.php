<?php

namespace App\Filament\App\Pages;

use Filament\Pages\Page;
use Livewire\Attributes\Url;

/** People search lives in the Coven shell. This page only keeps old /app/member-search links working. */
final class MemberSearch extends Page
{
    protected static ?string $title = 'Find Members';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static string|\UnitEnum|null $navigationGroup = 'Discover';

    protected string $view = 'filament.app.pages.redirecting';

    #[Url(as: 'q')]
    public string $query = '';

    public function mount(): void
    {
        $query = trim($this->query);

        $this->redirectRoute('coven.people', $query === '' ? [] : ['q' => $query]);
    }
}
