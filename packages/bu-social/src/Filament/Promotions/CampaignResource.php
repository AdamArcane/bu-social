<?php

declare(strict_types=1);

namespace bu\Social\Filament\Promotions;

use bu\Social\Promotions\Campaign;
use bu\Social\Promotions\CampaignImage;
use bu\Social\Promotions\Destination;
use bu\Social\Support\ImageStore;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** Admin > Community > Promotions: the Discover More campaigns. Super admins only, enforced by CampaignPolicy. */
class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|\UnitEnum|null $navigationGroup = 'Community';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'promotions';

    protected static bool $isScopedToTenant = false;

    public static function isScopedToTenant(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('campaign');
    }

    public static function getNavigationLabel(): string
    {
        return __('Promotions');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('What members see'))->schema([
                TextInput::make('title')->label(__('Title'))->required()->maxLength(60),
                Textarea::make('description')->label(__('Description'))->required()->rows(3)->maxLength(160)
                    ->helperText(__('One or two short sentences.')),
                TextInput::make('cta_label')->label(__('Button'))->required()->maxLength(28)
                    ->helperText(__('Say what happens next, such as “Listen to the podcast”.')),
                FileUpload::make('image_path')->label(__('Artwork'))
                    ->disk(ImageStore::diskName())->directory(CampaignImage::DIRECTORY)->visibility('public')
                    ->image()->acceptedFileTypes(CampaignImage::TYPES)->maxSize(CampaignImage::MAX_KILOBYTES)
                    ->rules(['dimensions:min_width='.CampaignImage::MIN_WIDTH.',max_width='.CampaignImage::MAX_EDGE.',max_height='.CampaignImage::MAX_EDGE])
                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => CampaignImage::store($file))
                    ->live()
                    ->helperText(__('Optional. Artwork you have the right to use, JPEG, PNG or WebP, at least :min pixels wide and no more than :max on any side, up to 3 MB. It is cropped to 16 by 9 and kept on our own storage.', ['min' => CampaignImage::MIN_WIDTH, 'max' => CampaignImage::MAX_EDGE])),
                TextInput::make('image_alt')->label(__('Describe the artwork'))->maxLength(200)
                    ->visible(fn (Get $get): bool => filled($get('image_path')))
                    ->required(fn (Get $get): bool => filled($get('image_path')))
                    ->helperText(__('A few words for people who use screen readers.')),
            ]),
            Section::make(__('Where it goes'))->schema([
                TextInput::make('destination_url')->label(__('Link'))->required()->maxLength(500)
                    ->rules([fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (($problem = Destination::problem((string) $value)) !== null) {
                            $fail($problem);
                        }
                    }])
                    ->helperText(__('Must be https and on an approved site. Analytics tags are added for you.')),
            ]),
            Section::make(__('Internal'))->schema([
                TextInput::make('name')->label(__('Name'))->required()->maxLength(80)->unique(ignoreRecord: true)
                    ->helperText(__('Only you see this. It becomes the campaign tag in analytics, so keep it unique and stable.')),
            ]),
            Section::make(__('When'))->schema([
                DateTimePicker::make('starts_at')->label(__('Starts'))->seconds(false)->timezone('UTC')
                    ->helperText(__('UTC. Shown from this moment. Leave empty to start as soon as it is active.')),
                DateTimePicker::make('ends_at')->label(__('Ends'))->seconds(false)->timezone('UTC')->after('starts_at')
                    ->helperText(__('UTC. Hidden from this moment. Leave empty for no end.')),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')->label('')->disk(ImageStore::diskName())->imageHeight(40),
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable()->description(fn (Campaign $record): string => $record->title),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->state(fn (Campaign $record): string => $record->status()->label())
                    ->color(fn (Campaign $record): string => $record->status()->color()),
                TextColumn::make('starts_at')->label(__('Starts'))->dateTime('j M Y, H:i', 'UTC')->placeholder(__('Any time')),
                TextColumn::make('ends_at')->label(__('Ends'))->dateTime('j M Y, H:i', 'UTC')->placeholder(__('Never')),
                TextColumn::make('destination_url')->label(__('Link'))->limit(36)->placeholder(__('Not set')),
            ])
            ->recordActions([
                Action::make('preview')->label(__('Preview'))->icon('heroicon-o-eye')->authorize('view')
                    ->url(fn (Campaign $record): string => route('bu.discover.preview', ['campaign' => $record]))->openUrlInNewTab(),
                EditAction::make(),
                Action::make('activate')->label(__('Activate'))->icon('heroicon-o-play')->color('success')->authorize('update')
                    ->visible(fn (Campaign $record): bool => ! $record->is_active)
                    ->requiresConfirmation()
                    ->modalDescription(__('Members see it from its start time until its end time, once the feature is switched on.'))
                    ->action(function (Campaign $record): void {
                        $problem = Destination::problem((string) $record->destination_url);

                        if ($problem !== null) {
                            Notification::make()->title(__('Not activated'))->body($problem)->danger()->send();

                            return;
                        }

                        $record->update(['is_active' => true]);
                    }),
                Action::make('pause')->label(__('Pause'))->icon('heroicon-o-pause')->color('gray')->authorize('update')
                    ->visible(fn (Campaign $record): bool => $record->is_active)
                    ->action(fn (Campaign $record) => $record->update(['is_active' => false])),
                DeleteAction::make()->after(fn (Campaign $record) => CampaignImage::forget($record->image_path)),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCampaigns::route('/'),
            'create' => Pages\CreateCampaign::route('/create'),
            'edit' => Pages\EditCampaign::route('/{record}/edit'),
        ];
    }
}
