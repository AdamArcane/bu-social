<x-filament-panels::page>
    <section class="space-y-3">
        <h2 class="text-xl font-semibold">Create a post</h2>
        @livewire('module-social-network-publishing::composer')
    </section>
    <section class="space-y-2">
        <h2 class="text-xl font-semibold">Your publications</h2>
        @foreach (app()->call([$this, 'publications']) as $publication)
            <div>{{ $publication->title ?: str($publication->body)->limit(80) }} — {{ $publication->state }}</div>
        @endforeach
    </section>
</x-filament-panels::page>
