<?php

declare(strict_types=1);

namespace bu\Social\Filament\Posts;

use bu\Social\Feed\PostRemoval;
use bu\Social\Feed\PostRemovals;
use bu\Social\Safety\Moderators;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Liberu\SocialNetwork\Publishing\Models\Publication;

/** Admin > Community > Posts: read what members posted, and take a post down. */
class PostResource extends Resource
{
    protected static ?string $model = Publication::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Community';

    protected static ?string $slug = 'posts';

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
        return __('post');
    }

    public static function getNavigationLabel(): string
    {
        return __('Posts');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('kind', 'post')->with('author.user')->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('author.handle')->label(__('Author'))->searchable()->formatStateUsing(fn (string $state): string => '@'.$state)
                    ->description(fn (Publication $record): ?string => $record->author?->user?->getAttribute('name')),
                TextColumn::make('body')->label(__('Post'))->limit(90)->wrap()->searchable()
                    ->description(fn (Publication $record): ?string => $record->photo_path ? __('Includes a photo') : null),
                TextColumn::make('audience')->label(__('Shown to'))->badge(),
                TextColumn::make('published_at')->label(__('Posted'))->since()->sortable(),
                TextColumn::make('deleted_at')->label(__('Status'))->badge()
                    ->state(fn (Publication $record): string => static::status($record))
                    ->color(fn (Publication $record): string => $record->trashed() ? 'danger' : 'success'),
            ])
            ->filters([TrashedFilter::make()->label(__('Removed'))])
            ->recordActions([
                Action::make('takeDown')->label(__('Take down'))->icon('heroicon-o-eye-slash')->color('danger')
                    ->visible(fn (Publication $record): bool => ! $record->trashed())
                    ->modalHeading(__('Take this post down?'))
                    ->modalDescription(__('It is hidden everywhere at once and its author is told. A record is kept.'))
                    ->modalSubmitActionLabel(__('Take down'))
                    ->schema([
                        Textarea::make('reason')->label(__('A few words for the author'))->rows(2)->maxLength(500)
                            ->helperText(__('Optional. Kindly say what did not fit. They will see this.')),
                    ])
                    ->action(fn (Publication $record, array $data) => app(PostRemovals::class)->takeDown(auth()->user(), $record, $data['reason'] ?? null)),
            ])
            ->defaultSort('published_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPosts::route('/')];
    }

    private static function status(Publication $post): string
    {
        if (! $post->trashed()) {
            return __('Live');
        }

        $removal = PostRemoval::query()->where('publication_id', $post->getKey())->latest('id')->first();

        return match ($removal?->removed_by) {
            PostRemoval::AUTHOR => __('Deleted by author'),
            PostRemoval::ADMIN => __('Taken down'),
            default => __('Removed'),
        };
    }
}
