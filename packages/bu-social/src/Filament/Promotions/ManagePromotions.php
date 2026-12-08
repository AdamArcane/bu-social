<?php

declare(strict_types=1);

namespace bu\Social\Filament\Promotions;

use App\Models\User;
use bu\Social\Promotions\Hosts;
use bu\Social\Promotions\PromotionSettings;
use Closure;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Admin > Community > Promotions settings: the Discover More switch and its approved hosts. Super admins only. */
class ManagePromotions extends SettingsPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static string $settings = PromotionSettings::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Community';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'promotion-settings';

    /** Team-agnostic, like CampaignPolicy: no active team context is needed or consulted. */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public static function getNavigationLabel(): string
    {
        return __('Promotions settings');
    }

    public function getTitle(): string
    {
        return __('Promotions settings');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Discover More'))
                    ->description(__('One card in the Home sidebar and a Discover page, pointing to projects from the same family. Nothing is shown while this is off, whatever campaigns exist.'))
                    ->schema([
                        Toggle::make('enabled')->label(__('Show Discover More to members')),
                    ]),
                Section::make(__('Approved sites'))
                    ->description(__('A campaign link is saved and shown only when its host is listed here, exactly: a subdomain needs its own entry. With none listed, no campaign can be activated and none is shown.'))
                    ->schema([
                        TagsInput::make('hosts')->label(__('Hosts'))
                            ->placeholder(__('example.com'))
                            ->nestedRecursiveRules([fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (($problem = Hosts::problem((string) $value)) !== null) {
                                    $fail($problem);
                                }
                            }])
                            ->dehydrateStateUsing(fn (?array $state): array => Hosts::normalize($state ?? []))
                            ->helperText(__('Host names only, lower case, such as beautifullyuncensored.com. No https://, path or port.')),
                    ]),
            ]);
    }
}
