<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display text-3xl font-medium tracking-tight text-ink">
            {{ __('Team Settings') }}
        </h2>
    </x-slot>

    <div>
        <div class="pb-10">
            @livewire('teams.update-team-name-form', ['team' => $team])

            @livewire('teams.team-member-manager', ['team' => $team])

            @if (Gate::check('delete', $team) && ! $team->personal_team)
                <x-section-border />

                <div class="">
                    @livewire('teams.delete-team-form', ['team' => $team])
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
