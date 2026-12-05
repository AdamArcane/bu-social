<x-filament-panels::page>
    <div class="coven-member-surface w-full max-w-3xl space-y-5">
        <x-filament::link :href="route('filament.app.pages.home-feed')" icon="heroicon-o-arrow-left">Home Feed</x-filament::link>

        <x-filament::section>
            <div class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-2xl font-semibold wrap-break-word">{{ $profile->user?->name ?? $profile->handle }}</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-300">{{ '@'.$profile->handle }}</p>
                    </div>
                    @if ($isOwnProfile)
                        <x-filament::button :href="route('filament.app.pages.edit-profile')" tag="a" color="gray">Edit profile</x-filament::button>
                    @endif
                </div>

                <p class="whitespace-pre-wrap wrap-break-word">{{ filled($profile->bio) ? $profile->bio : 'No bio yet.' }}</p>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
