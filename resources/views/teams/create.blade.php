<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display text-3xl font-medium tracking-tight text-ink">
            {{ __('Create Team') }}
        </h2>
    </x-slot>

    <div>
        <div class="pb-10">
            @livewire('teams.create-team-form')
        </div>
    </div>
</x-app-layout>
