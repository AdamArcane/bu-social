@props(['submit'])

<section {{ $attributes->merge(['class' => 'space-y-4']) }}>
    <x-section-title>
        <x-slot name="title">{{ $title }}</x-slot>
        <x-slot name="description">{{ $description }}</x-slot>
    </x-section-title>

    <form wire:submit="{{ $submit }}" class="overflow-hidden rounded-card border border-line bg-surface shadow-soft">
        <div class="grid grid-cols-6 gap-5 p-5 sm:p-6 [&_.sm\:col-span-4]:col-span-6">
            {{ $form }}
        </div>

        @isset($actions)
            <div class="flex items-center justify-end gap-3 border-t border-line/70 bg-surface-sunken/40 px-5 py-3.5 sm:px-6">
                {{ $actions }}
            </div>
        @endisset
    </form>
</section>
