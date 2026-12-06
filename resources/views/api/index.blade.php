<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display text-3xl font-medium tracking-tight text-ink">
            {{ __('API Tokens') }}
        </h2>
    </x-slot>

    <div>
        <div class="pb-10">
            @livewire('api.api-token-manager')
        </div>
    </div>
</x-app-layout>
