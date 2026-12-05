@auth
    <nav class="coven-topbar-actions" aria-label="Messages and notifications">
        @if (Route::has('filament.app.pages.conversations') && \Liberu\SocialNetwork\Messaging\Filament\Pages\Conversations::canAccess())
            <a href="{{ route('filament.app.pages.conversations') }}" aria-label="Conversations" title="Conversations">
                <x-filament::icon icon="heroicon-o-chat-bubble-left-right" aria-hidden="true" />
            </a>
        @endif
        @if (Route::has('filament.app.pages.notifications') && \Liberu\SocialNetwork\Notifications\Filament\Pages\Notifications::canAccess())
            <a href="{{ route('filament.app.pages.notifications') }}" aria-label="Notifications" title="Notifications">
                <x-filament::icon icon="heroicon-o-bell" aria-hidden="true" />
            </a>
        @endif
    </nav>
@endauth
