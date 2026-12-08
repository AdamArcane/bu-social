<?php

declare(strict_types=1);

namespace bu\Social\Filament\Groups;

use bu\Social\Safety\Moderators;
use bu\Social\Support\GroupCover;
use bu\Social\Support\GroupIcon;
use bu\Social\Support\ImageStore;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** Admin > Community > Groups: create, edit, archive and restore groups, and look after their members. */
class GroupResource extends Resource
{
    protected static ?string $model = Community::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Community';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'groups';

    protected static bool $isScopedToTenant = false;

    public static function isScopedToTenant(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return Moderators::allows(auth()->user());
    }

    public static function getModelLabel(): string
    {
        return __('group');
    }

    public static function getNavigationLabel(): string
    {
        return __('Groups');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('About the group'))->schema([
                TextInput::make('name')->label(__('Name'))->required()->maxLength(80),
                Textarea::make('description')->label(__('Description'))->rows(3)->maxLength(300)
                    ->helperText(__('Shown on the groups page and at the top of the group.')),
                Textarea::make('welcome')->label(__('Welcome thread prompt'))->rows(2)->maxLength(300)
                    ->helperText(__('The question pinned at the top of the group. Leave empty to use the default, if there is one.')),
            ]),
            Section::make(__('Icon'))->schema([
                FileUpload::make('icon_path')->label(__('Group icon'))
                    ->disk(GroupIcon::disk())->directory(GroupIcon::DIRECTORY)->visibility('public')
                    ->image()->acceptedFileTypes(GroupIcon::TYPES)->maxSize(GroupIcon::MAX_KILOBYTES)
                    ->imageEditor()->imageEditorAspectRatios(['1:1'])
                    ->imageCropAspectRatio('1:1')->imageResizeMode('cover')
                    ->imageResizeTargetWidth('256')->imageResizeTargetHeight('256')
                    ->helperText(__('Optional. A square picture, PNG, JPG, WebP or GIF, up to 1 MB. It is cropped to a square and shown on the group card and page. Leave empty to use the standard icon.')),
            ]),
            Section::make(__('Cover photo'))->schema([
                FileUpload::make('cover_path')->label(__('Cover photo'))
                    ->disk(ImageStore::diskName(private: true))->directory(GroupCover::DIRECTORY)->visibility('private')
                    ->image()->acceptedFileTypes(GroupCover::TYPES)->maxSize(GroupCover::MAX_KILOBYTES)
                    ->rules(['dimensions:min_width='.GroupCover::MIN_WIDTH])
                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => GroupCover::store($file))
                    ->live()
                    ->helperText(__('Optional. A wide photo, JPEG, PNG or WebP, at least 900 pixels across and up to 5 MB. It is cropped to a 3 by 1 band across the top of the group, and only members see it in a private group.')),
                TextInput::make('cover_alt')->label(__('Describe the cover photo'))->maxLength(500)
                    ->visible(fn (Get $get): bool => filled($get('cover_path')))
                    ->required(fn (Get $get): bool => filled($get('cover_path')))
                    ->helperText(__('A few words for people who use screen readers.')),
            ]),
            Section::make(__('Who can join'))->schema([
                Radio::make('visibility')->label(__('Visibility'))->required()->default('public')
                    ->options(['public' => __('Public: anyone signed in can join straight away'), 'private' => __('Private: people request to join and a moderator approves')])
                    ->helperText(__('Either way, only active members can read what is said. Changing a public group to private does not remove current members.')),
                Toggle::make('listed_in_search')->label(__('Show in search'))->default(true)
                    ->helperText(__('Public groups only. When off, only members find the group by searching. Private groups never appear in search for non-members.')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('icon_path')->label('')->disk(GroupIcon::disk())->square()->imageSize(40),
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable()->description(fn (Community $record): ?string => $record->description),
                TextColumn::make('visibility')->label(__('Visibility'))->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'public' ? __('Public') : __('Private'))
                    ->color(fn (string $state): string => $state === 'public' ? 'success' : 'warning'),
                TextColumn::make('members')->label(__('Members'))->state(fn (Community $record): int => Membership::query()->where('community_id', $record->getKey())->where('status', 'active')->count()),
                TextColumn::make('requests')->label(__('Requests'))->badge()->color('warning')
                    ->state(fn (Community $record): int => Membership::query()->where('community_id', $record->getKey())->where('status', 'pending')->count()),
                TextColumn::make('deleted_at')->label(__('Status'))->badge()
                    ->state(fn (Community $record): string => $record->trashed() ? __('Archived') : __('Open'))
                    ->color(fn (string $state): string => $state === __('Archived') ? 'danger' : 'success'),
            ])
            ->filters([TrashedFilter::make()->label(__('Archived'))])
            ->recordActions([
                Action::make('members')->label(__('Members'))->icon('heroicon-o-users')
                    ->url(fn (Community $record): string => static::getUrl('members', ['record' => $record])),
                EditAction::make(),
                Action::make('archive')->label(__('Archive'))->icon('heroicon-o-archive-box')->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription(__('Archive this group? It disappears from the app and its invite links stop working. Nothing is deleted and you can restore it.'))
                    ->visible(fn (Community $record): bool => ! $record->trashed())
                    ->action(fn (Community $record) => $record->delete()),
                Action::make('restore')->label(__('Restore'))->icon('heroicon-o-arrow-uturn-left')->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Community $record): bool => $record->trashed())
                    ->action(fn (Community $record) => $record->restore()),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGroups::route('/'),
            'create' => Pages\CreateGroup::route('/create'),
            'edit' => Pages\EditGroup::route('/{record}/edit'),
            'members' => Pages\GroupMembers::route('/{record}/members'),
        ];
    }
}
