<?php

namespace App\Filament\App\Pages;

use App\Support\MemberProfileAccess;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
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

    public function search(): void
    {
        $this->query = trim($this->query);
        $this->resetPage();
    }

    protected function getViewData(): array
    {
        abort_unless(auth()->check(), 403);

        $query = trim($this->query);
        $handleOnly = str_starts_with($query, '@');
        $term = $handleOnly ? substr($query, 1) : $query;

        if ($term === '' || Str::length($term) > 100) {
            return ['members' => null, 'queryTooLong' => Str::length($term) > 100];
        }

        $viewer = app(GetProfile::class)->forUser(auth()->id());
        $pattern = '%'.strtr(Str::lower($term), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $members = MemberProfileAccess::visibleProfiles($viewer)
            ->where(function (Builder $profiles) use ($pattern, $handleOnly): void {
                $profiles->whereRaw("lower(handle) like ? escape '!'", [$pattern]);

                if (! $handleOnly) {
                    $profiles->orWhereHas('user', fn (Builder $users) => $users->whereRaw("lower(name) like ? escape '!'", [$pattern]));
                }
            })
            ->with('user')->orderBy('handle')->simplePaginate(15);

        return ['members' => $members, 'queryTooLong' => false];
    }
}
