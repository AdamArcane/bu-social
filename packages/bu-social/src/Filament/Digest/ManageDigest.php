<?php

declare(strict_types=1);

namespace bu\Social\Filament\Digest;

use App\Models\User;
use bu\Social\Digest\DigestNotConfigured;
use bu\Social\Digest\DigestSender;
use bu\Social\Digest\DigestSettings;
use bu\Social\Digest\Frequency;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;

/** Admin > Community > Digest settings: the digest's switch, rhythm, sections and Postmark. Super admins only. */
class ManageDigest extends SettingsPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string $settings = DigestSettings::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Community';

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'digest-settings';

    /** Team-agnostic, like ManagePromotions: no active team context is needed or consulted. */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public static function getNavigationLabel(): string
    {
        return __('Digest settings');
    }

    public function getTitle(): string
    {
        return __('Digest settings');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTest')
                ->label(__('Send test to me'))
                ->icon('heroicon-o-paper-airplane')
                ->requiresConfirmation()
                ->modalDescription(__('Sends the digest, as you would receive it, to your own address only, using the settings as last saved. Members get nothing.'))
                ->action(function (): void {
                    $recipient = app(GetProfile::class)->forUser((int) auth()->id());

                    try {
                        app(DigestSender::class)->send($recipient, now()->toImmutable(), always: true);
                    } catch (DigestNotConfigured $incomplete) {
                        Notification::make()->danger()->title(__('The test was not sent'))->body($incomplete->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title(__('Test sent'))->body(__('Check the inbox of :email.', ['email' => auth()->user()->email]))->send();
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $token = app(DigestSettings::class)->postmark_token;

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Digest email'))
                    ->description(__('A short, kind round-up emailed to members who have not opted out. Nothing is sent to members while this is off, whatever else is set here. “Send test to me” works either way.'))
                    ->schema([
                        Toggle::make('enabled')->label(__('Send the digest to members')),
                        Select::make('frequency')->label(__('How often'))->required()->native(false)
                            ->options(collect(Frequency::cases())->mapWithKeys(fn (Frequency $frequency): array => [$frequency->value => $frequency->label()])->all())
                            ->helperText(__('Monthly goes out on the first Monday of the month, weekly on every Monday, both at 9 AM where each member is.')),
                    ]),
                Section::make(__('What it includes'))
                    ->schema([
                        Toggle::make('show_posts')->label(__('Posts from their Circle and friends')),
                        Toggle::make('show_new_members')->label(__('New members')),
                        Toggle::make('show_groups')->label(__('Their active groups')),
                    ]),
                Section::make(__('Postmark'))
                    ->description(__('The digest is sent through its own Postmark server and message stream, kept apart from the app’s other email.'))
                    ->schema([
                        TextInput::make('postmark_token')->label(__('Server API token'))
                            ->password()->revealable(false)->autocomplete('off')
                            ->placeholder($token ? '•••• '.substr($token, -4) : null)
                            ->helperText(__('Stored encrypted and never shown again. Leave empty to keep the saved token.')),
                        TextInput::make('from_address')->label(__('From address'))->email()->maxLength(190)
                            ->helperText(__('Must be a sender signature or domain verified in Postmark.')),
                        TextInput::make('from_name')->label(__('From name'))->maxLength(80),
                        TextInput::make('message_stream')->label(__('Message stream'))->required()->maxLength(80)
                            ->helperText(__('Postmark’s broadcast stream is the right one for a digest.')),
                    ]),
            ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        unset($data['postmark_token']);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (blank($data['postmark_token'] ?? null)) {
            unset($data['postmark_token']);
        }

        return $data;
    }
}
