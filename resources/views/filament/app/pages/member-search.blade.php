<x-filament-panels::page>
    <div class="coven-member-surface w-full max-w-3xl space-y-5">
        <form wire:submit="search" role="search" aria-label="Find members" class="space-y-2">
            <label for="member-query" class="block font-medium">Display name or handle</label>
            <div class="flex flex-wrap items-center gap-2">
                <div class="min-w-0 flex-1">
                    <x-filament::input.wrapper :valid="! $queryTooLong">
                        <x-filament::input id="member-query" type="search" wire:model="query" maxlength="101" />
                    </x-filament::input.wrapper>
                </div>
                <x-filament::button type="submit">Search</x-filament::button>
            </div>
            @if ($queryTooLong)
                <p role="alert" class="text-sm text-danger-600">Enter 100 characters or fewer.</p>
            @endif
        </form>

        @if ($members !== null)
            <div role="status" aria-live="polite">
                @if ($members->isEmpty())
                    <p>No matching members found.</p>
                @else
                    <ul aria-label="Search results" class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($members as $member)
                            <li class="py-3" wire:key="member-{{ $member->getKey() }}">
                                <x-filament::link :href="route('filament.app.pages.member-profile', ['profileId' => $member->getKey()])">
                                    {{ $member->user?->name ?? $member->handle }}
                                </x-filament::link>
                                <p class="text-sm text-gray-600 dark:text-gray-300">{{ '@'.$member->handle }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{ $members->links() }}
        @endif
    </div>
</x-filament-panels::page>
