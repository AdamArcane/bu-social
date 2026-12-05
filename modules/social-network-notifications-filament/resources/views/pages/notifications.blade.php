<x-filament-panels::page>
    <div class="coven-member-page coven-member-page-narrow mx-auto w-full max-w-3xl">
        <x-filament::section>
            <ul aria-label="{{ __('Notifications') }}">
                @forelse ($notifications as $notification)
                    <li class="coven-inbox-row flex items-start gap-3 py-3" wire:key="notification-{{ $notification->getKey() }}">
                        <span class="coven-icon-tile"><x-filament::icon icon="heroicon-o-bell" class="h-5 w-5" aria-hidden="true" /></span>
                        <div class="coven-inbox-copy min-w-0">
                            @if (Route::has('filament.app.pages.entries') && in_array($notification->kind, ['post_comment', 'comment_reply'], true) && isset($notification->payload['publication_id']))
                                <x-filament::link tag="button" wire:click="openPost('{{ $notification->getKey() }}')">
                                    {{ $notification->kind === 'post_comment' ? __('New comment on your post') : __('New reply to your comment') }}
                                </x-filament::link>
                            @else
                                <p class="wrap-break-word font-semibold">{{ Str::headline($notification->kind) }}</p>
                            @endif
                            <time class="coven-muted text-sm" datetime="{{ $notification->created_at->toAtomString() }}">{{ $notification->created_at->diffForHumans() }}</time>
                        </div>
                        <span class="coven-pill text-sm">{{ Str::headline($notification->state) }}</span>
                    </li>
                @empty
                    <li class="coven-empty flex flex-col items-center gap-2 py-5 text-center">
                        <span class="coven-icon-tile"><x-filament::icon icon="heroicon-o-bell" class="h-5 w-5" aria-hidden="true" /></span>
                        <h2 class="coven-empty-title font-semibold">{{ __('No notifications yet') }}</h2>
                        <p class="coven-muted text-sm">{{ __('New activity will appear here.') }}</p>
                    </li>
                @endforelse
            </ul>
        </x-filament::section>
    </div>
</x-filament-panels::page>
