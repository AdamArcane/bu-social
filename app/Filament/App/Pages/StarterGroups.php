<?php

namespace App\Filament\App\Pages;

use Filament\Pages\Page;
use Livewire\Attributes\Url;

/**
 * Groups now live in the Coven shell (/groups). This page only keeps old links, such
 * as /app/starter-groups?group=small-wins&discussion=12, working. The rules for
 * joining, discussions and replies are in App\Support\StarterGroupActions.
 */
final class StarterGroups extends Page
{
    protected string $view = 'filament.app.pages.starter-groups';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Discover';

    #[Url]
    public string $group = '';

    #[Url]
    public string $discussion = '';

    public function mount(): void
    {
        abort_unless(auth()->check(), 403);

        if ($this->group === '') {
            $this->redirectRoute('coven.groups');
        } elseif ($this->discussion === '') {
            $this->redirectRoute('coven.groups.show', ['group' => $this->group]);
        } else {
            $this->redirectRoute('coven.groups.discussion', ['group' => $this->group, 'discussion' => $this->discussion]);
        }
    }
}
