<?php

namespace App\Filament\App\Pages;

use App\Support\MemberDirectory;
use Filament\Pages\Page;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

final class MemberSearch extends Page
{
    use WithPagination;

    protected static ?string $title = 'Find Members';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static string|\UnitEnum|null $navigationGroup = 'Discover';

    protected string $view = 'filament.app.pages.member-search';

    #[Url(as: 'q')]
    public string $query = '';

    /** People search now lives in the Coven shell; old links keep working. */
    public function mount(): void
    {
        $query = trim($this->query);

        $this->redirectRoute('coven.people', $query === '' ? [] : ['q' => $query]);
    }

    public function search(): void
    {
        $this->query = trim($this->query);
        $this->resetPage();
    }

    protected function getViewData(): array
    {
        abort_unless(auth()->check(), 403);

        $viewer = app(GetProfile::class)->forUser(auth()->id());

        return [
            'members' => MemberDirectory::search($viewer, $this->query),
            'queryTooLong' => MemberDirectory::isTooLong($this->query),
        ];
    }
}
