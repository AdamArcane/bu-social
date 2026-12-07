<?php

declare(strict_types=1);

namespace bu\Social\Filament\Appeals;

use bu\Social\Accounts\Appeal;
use bu\Social\Accounts\Appeals;
use bu\Social\Safety\Moderators;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Admin > Community > Appeals: members asking us to look again. Every answer is written, and emailed. */
class AppealResource extends Resource
{
    protected static ?string $model = Appeal::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|\UnitEnum|null $navigationGroup = 'Community';

    protected static ?string $slug = 'appeals';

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
        return __('appeal');
    }

    public static function getNavigationLabel(): string
    {
        return __('Appeals');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['member', 'restriction']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member.name')->label(__('Member'))->searchable()
                    ->description(fn (Appeal $record): string => $record->restriction->isBan() ? __('Closed') : __('Paused')),
                TextColumn::make('restriction.reason_member')->label(__('What we told them'))->limit(70)->wrap(),
                TextColumn::make('message')->label(__('Their appeal'))->limit(120)->wrap()->searchable(),
                TextColumn::make('state')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Appeal::OPEN => __('Waiting'),
                        Appeal::LIFTED => __('Lifted'),
                        default => __('Upheld'),
                    })
                    ->color(fn (string $state): string => $state === Appeal::OPEN ? 'warning' : 'gray'),
                TextColumn::make('created_at')->label(__('Sent'))->since()->sortable(),
            ])
            ->filters([SelectFilter::make('state')->label(__('Status'))->default(Appeal::OPEN)
                ->options([Appeal::OPEN => __('Waiting'), Appeal::LIFTED => __('Lifted'), Appeal::UPHELD => __('Upheld')])])
            ->recordActions([
                static::decision('lift', Appeal::LIFTED, __('Lift'), 'heroicon-o-arrow-uturn-left', 'success', __('Open this account again?'), __('They can sign in straight away. Your reply is emailed to them.')),
                static::decision('uphold', Appeal::UPHELD, __('Uphold'), 'heroicon-o-hand-raised', 'gray', __('Keep this account restricted?'), __('It stays as it is. Your reply is emailed to them, so please be kind.')),
            ])
            ->defaultSort('created_at', 'asc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAppeals::route('/')];
    }

    private static function decision(string $name, string $outcome, string $label, string $icon, string $color, string $heading, string $description): Action
    {
        return Action::make($name)->label($label)->icon($icon)->color($color)
            ->visible(fn (Appeal $record): bool => $record->isOpen())
            ->modalHeading($heading)->modalDescription($description)->modalSubmitActionLabel($label)
            ->schema([
                Textarea::make('reply')->label(__('Your reply to them'))->rows(4)->required()->maxLength(Appeals::MAX_LENGTH)
                    ->helperText(__('A person wrote to us, so please answer as one. They will read exactly this.')),
            ])
            ->action(fn (Appeal $record, array $data) => app(Appeals::class)->decide(auth()->user(), $record, $outcome, $data['reply']));
    }
}
