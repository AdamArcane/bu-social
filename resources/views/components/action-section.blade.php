<section {{ $attributes->merge(['class' => 'space-y-4']) }}>
    <x-section-title>
        <x-slot name="title">{{ $title }}</x-slot>
        <x-slot name="description">{{ $description }}</x-slot>
    </x-section-title>

    <div class="rounded-card border border-line bg-surface p-5 text-ink shadow-soft sm:p-6">
        {{ $content }}
    </div>
</section>
