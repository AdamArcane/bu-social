<x-filament-panels::page>
    <div class="coven-member-page coven-member-page-narrow">
        <form wire:submit="search" role="search" aria-label="Find members" class="coven-card space-y-3">
            <label for="member-query" class="block font-medium">Display name or handle</label>
            <div class="flex flex-wrap items-center gap-2">
                <div class="min-w-32 flex-1">
                    <x-filament::input.wrapper :valid="! $queryTooLong" prefix-icon="heroicon-o-magnifying-glass">
                        <x-filament::input id="member-query" type="search" wire:model="query" maxlength="101"
                            placeholder="Search people" :aria-invalid="$queryTooLong ? 'true' : 'false'"
                            :aria-describedby="$queryTooLong ? 'member-query-error' : null" />
                    </x-filament::input.wrapper>
                </div>
                <x-filament::button type="submit">Search</x-filament::button>
            </div>
            @if ($queryTooLong)
                <p id="member-query-error" role="alert" class="text-sm text-danger-600 dark:text-danger-400">Enter 100 characters or fewer.</p>
            @endif
        </form>

        @if ($members !== null)
            @if ($members->isEmpty())
                <x-coven-empty-state class="coven-card" role="status" icon="heroicon-o-magnifying-glass" heading="No matching members found."
                    description="Try another name or handle." />
            @else
                <section class="coven-card" aria-labelledby="member-results">
                    <h2 id="member-results" class="coven-section-title">Search results</h2>
                    <ul aria-labelledby="member-results">
                        @foreach ($members as $member)
                            @php($name = $member->user?->name ?? $member->handle)
                            <li class="coven-person" wire:key="member-{{ $member->getKey() }}">
                                <x-coven-avatar :name="$name" />
                                <div class="coven-person-copy">
                                    <x-filament::link :href="route('filament.app.pages.member-profile', ['profileId' => $member->getKey()])">
                                        {{ $name }}
                                    </x-filament::link>
                                    <small>{{ '@'.$member->handle }}</small>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    {{ $members->links() }}
                </section>
            @endif
        @endif
    </div>
</x-filament-panels::page>
