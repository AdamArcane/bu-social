<?php

declare(strict_types=1);

namespace Coven\Social\Filament;

use Coven\Social\Donations\DonationSettings;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Admin > Settings > Donations: where "Support BU Social" sends members. */
class ManageDonations extends SettingsPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-heart';

    protected static string $settings = DonationSettings::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $slug = 'donations';

    public static function getNavigationLabel(): string
    {
        return __('Donations');
    }

    public function getTitle(): string
    {
        return __('Donations');
    }

    public function form(Schema $schema): Schema
    {
        $brand = config('coven.brand.name');

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Donation links'))
                    ->description(__('Where “Support :brand” sends members. Leave a field empty to use the default from the app’s configuration.', ['brand' => $brand]))
                    ->schema([
                        TextInput::make('url')
                            ->label(__('One-time donation link'))
                            ->url()
                            ->rules(['url:http,https'])
                            ->maxLength(500)
                            ->placeholder((string) config('coven.donations.url') ?: 'https://donate.stripe.com/…')
                            ->helperText(__('A Stripe payment link, Ko-fi or similar. Opens in a new tab.')),
                        TextInput::make('monthly_url')
                            ->label(__('Monthly donation link'))
                            ->url()
                            ->rules(['url:http,https'])
                            ->maxLength(500)
                            ->placeholder((string) config('coven.donations.monthly_url') ?: 'https://buy.stripe.com/…')
                            ->helperText(__('Optional. Shown as a second button beside the one-time link.')),
                    ]),
                Section::make(__('Running costs'))
                    ->schema([
                        TextInput::make('monthly_cost')
                            ->label(__('What it costs to run'))
                            ->maxLength(80)
                            ->placeholder(__('about $40 a month'))
                            ->helperText(__('Optional. Shown as “Running :brand costs …”. Only enter a figure you can stand behind.', ['brand' => $brand])),
                    ]),
            ]);
    }
}
