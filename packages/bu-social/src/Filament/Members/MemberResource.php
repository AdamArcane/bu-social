<?php

declare(strict_types=1);

namespace bu\Social\Filament\Members;

use bu\Social\Accounts\AccountRestrictions;
use bu\Social\Accounts\Restriction;
use bu\Social\Accounts\RestrictionTerms;
use bu\Social\Safety\Moderators;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Password;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/** Admin > Community > Members: who is here, and pausing, closing or reopening an account. */
class MemberResource extends Resource
{
    protected static ?string $model = Profile::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Community';

    protected static ?string $slug = 'members';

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
        return __('member');
    }

    public static function getNavigationLabel(): string
    {
        return __('Members');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label(__('Member'))->searchable()
                    ->description(fn (Profile $record): string => '@'.$record->handle),
                TextColumn::make('user.email')->label(__('Email'))->searchable(),
                TextColumn::make('lifecycle_state')->label(__('Status'))->badge()
                    ->state(fn (Profile $record): string => static::status($record))
                    ->color(fn (Profile $record): string => $record->lifecycle_state === 'active' ? 'success' : 'danger'),
                TextColumn::make('created_at')->label(__('Joined'))->since()->sortable(),
            ])
            ->recordActions([
                Action::make('sendPasswordReset')->label(__('Send password reset'))->icon('heroicon-o-key')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Profile $record): string => __('Send :name a password reset link?', ['name' => $record->user?->getAttribute('name')]))
                    ->modalDescription(fn (Profile $record): string => __('We will email a reset link to :email. Their current password keeps working until they choose a new one.', ['email' => $record->user?->getAttribute('email')]))
                    ->modalSubmitActionLabel(__('Send link'))
                    ->action(fn (Profile $record) => static::sendPasswordReset($record)),
                Action::make('restrict')->label(__('Pause or close'))->icon('heroicon-o-no-symbol')->color('danger')
                    ->visible(fn (Profile $record): bool => $record->lifecycle_state === 'active' && ! Moderators::allows($record->user))
                    ->modalHeading(fn (Profile $record): string => __('Pause or close :name’s account?', ['name' => $record->user?->getAttribute('name')]))
                    ->modalDescription(__('They are signed out everywhere and told by email, with a link to appeal. Nothing they posted is deleted.'))
                    ->modalSubmitActionLabel(__('Confirm'))
                    ->schema([
                        Radio::make('kind')->label(__('What would you like to do?'))->required()->default(Restriction::SUSPENSION)->live()
                            ->options([Restriction::SUSPENSION => __('Pause until a date'), Restriction::BAN => __('Close the account')]),
                        DatePicker::make('endsOn')->label(__('Their account opens again on'))->native(false)->minDate(now()->addDay())->default(now()->addDays(7))
                            ->visible(fn ($get): bool => $get('kind') === Restriction::SUSPENSION)->required(fn ($get): bool => $get('kind') === Restriction::SUSPENSION),
                        Textarea::make('memberReason')->label(__('What you will tell them'))->rows(3)->required()->maxLength(RestrictionTerms::MEMBER_MAX)
                            ->helperText(__('They will read this. Kindly say what did not fit.')),
                        Textarea::make('privateReason')->label(__('A note for the record'))->rows(2)->required()->maxLength(RestrictionTerms::PRIVATE_MAX)
                            ->helperText(__('Only moderators will read this.')),
                    ])
                    ->action(fn (Profile $record, array $data) => app(AccountRestrictions::class)->restrict(
                        auth()->user(),
                        $record,
                        RestrictionTerms::make($data['kind'], $data['endsOn'] ?? null, $data['privateReason'], $data['memberReason']),
                    )),
                Action::make('lift')->label(__('Lift'))->icon('heroicon-o-arrow-uturn-left')->color('success')
                    ->visible(fn (Profile $record): bool => $record->lifecycle_state !== 'active')
                    ->requiresConfirmation()
                    ->modalHeading(__('Open this account again?'))
                    ->modalDescription(__('They can sign in straight away, their posts come back, and they are told by email.'))
                    ->action(fn (Profile $record) => app(AccountRestrictions::class)->lift(
                        auth()->user(),
                        app(AccountRestrictions::class)->inForceFor((int) $record->user_id) ?? abort(404),
                    )),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMembers::route('/')];
    }

    private static function sendPasswordReset(Profile $profile): void
    {
        $status = Password::sendResetLink(['email' => $profile->user->getAttribute('email')]);

        $status === Password::RESET_LINK_SENT
            ? Notification::make()->success()->title(__('Password reset link sent'))->send()
            : Notification::make()->danger()->title(__('The reset link was not sent'))->body(__($status))->send();
    }

    private static function status(Profile $profile): string
    {
        $restriction = $profile->lifecycle_state === 'active' ? null : app(AccountRestrictions::class)->inForceFor((int) $profile->user_id);

        return match (true) {
            $profile->lifecycle_state === 'active' => __('Active'),
            $restriction?->isBan() => __('Closed'),
            $restriction?->ends_at !== null => __('Paused until :date', ['date' => $restriction->ends_at->isoFormat('LL')]),
            default => __('Paused'),
        };
    }
}
