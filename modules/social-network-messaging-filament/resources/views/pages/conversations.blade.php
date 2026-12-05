<x-filament-panels::page>
    <div class="coven-member-page coven-member-page-narrow mx-auto w-full max-w-3xl">
        <x-filament::section>
            <ul aria-label="{{ __('Conversations') }}">
                @forelse ($conversations as $conversation)
                    <li class="coven-inbox-row flex items-start gap-3 py-3" wire:key="conversation-{{ $conversation->getKey() }}">
                        <span class="coven-icon-tile"><x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="h-5 w-5" aria-hidden="true" /></span>
                        <div class="coven-inbox-copy min-w-0">
                            <p class="wrap-break-word font-semibold" title="{{ $conversation->getKey() }}">{{ $conversation->title ?: __('Untitled conversation') }}</p>
                            <time class="coven-muted text-sm" datetime="{{ $conversation->updated_at->toAtomString() }}">{{ $conversation->updated_at->diffForHumans() }}</time>
                        </div>
                        <span class="coven-pill text-sm">{{ Str::headline($conversation->state) }}</span>
                    </li>
                @empty
                    <li class="coven-empty flex flex-col items-center gap-2 py-5 text-center">
                        <span class="coven-icon-tile"><x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="h-5 w-5" aria-hidden="true" /></span>
                        <h2 class="coven-empty-title font-semibold">{{ __('No conversations yet') }}</h2>
                        <p class="coven-muted text-sm">{{ __('Your conversations will appear here.') }}</p>
                    </li>
                @endforelse
            </ul>
        </x-filament::section>
    </div>
</x-filament-panels::page>
