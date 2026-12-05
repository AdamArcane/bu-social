<x-filament-panels::page>
    <div class="mx-auto w-full max-w-3xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">Latest from your groups</h2>
            <x-filament::link :href="route('filament.app.pages.starter-groups')" icon="heroicon-o-user-group">Browse groups</x-filament::link>
        </div>

        @forelse ($posts as $post)
            @continue(! $post->community || ! $post->profile)
            <x-filament::section wire:key="feed-post-{{ $post->getKey() }}">
                <article class="space-y-2">
                    <div class="flex flex-wrap items-baseline gap-x-2 text-sm text-gray-600 dark:text-gray-300">
                        <x-filament::link :href="route('filament.app.pages.starter-groups', ['group' => $post->community->slug])">
                            {{ $post->community->name }}
                        </x-filament::link>
                        @include('filament.app.pages.partials.author-name', ['author' => $post->profile])
                        <time datetime="{{ $post->created_at->toAtomString() }}">{{ $post->created_at->diffForHumans() }}</time>
                    </div>
                    <h3 class="text-xl font-semibold wrap-break-word">
                        <x-filament::link :href="route('filament.app.pages.starter-groups', ['group' => $post->community->slug, 'discussion' => $post->getKey()])">
                            {{ $post->title }}
                        </x-filament::link>
                    </h3>
                    <p class="whitespace-pre-wrap wrap-break-word">{{ Str::limit($post->body, 280) }}</p>
                </article>
            </x-filament::section>
        @empty
            <x-filament::section>
                <p>New discussions will appear here when someone posts in a group you’ve joined.</p>
            </x-filament::section>
        @endforelse

        {{ $posts->links() }}
    </div>
</x-filament-panels::page>
