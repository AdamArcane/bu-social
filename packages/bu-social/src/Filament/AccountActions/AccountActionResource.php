<?php

declare(strict_types=1);

namespace bu\Social\Filament\AccountActions;

use bu\Social\Accounts\AccountAction;
use bu\Social\Safety\Moderators;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Admin > Community > Account log: every pause, closure, appeal and reopening, with who did it and why. Read only. */
class AccountActionResource extends Resource
{
    protected static ?string $model = AccountAction::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup = 'Community';

    protected static ?string $slug = 'account-log';

    protected static bool $isScopedToTenant = false;

    public static function isScopedToTenant(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return Moderators::allows(auth()->user());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('account action');
    }

    public static function getNavigationLabel(): string
    {
        return __('Account log');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['member', 'actor']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('When'))->dateTime()->sortable(),
                TextColumn::make('member.name')->label(__('Member'))->searchable(),
                TextColumn::make('action')->label(__('Action'))->badge(),
                TextColumn::make('actor.name')->label(__('By'))->placeholder(__('Automatic')),
                TextColumn::make('reason_private')->label(__('Note for the record'))->limit(80)->wrap()->placeholder('-'),
                TextColumn::make('reason_member')->label(__('Told to the member'))->limit(80)->wrap()->placeholder('-'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAccountActions::route('/')];
    }
}
