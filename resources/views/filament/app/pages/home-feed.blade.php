<x-filament-panels::page>
    <div class="coven-feed">
        <header class="coven-feed-hero">
            <span class="coven-feed-moon" aria-hidden="true">☾</span>
            <h1>Home Feed</h1>
            <p>Catch up on conversations in your groups.</p>
        </header>

        <div class="coven-feed-columns">
            <aside class="coven-feed-actions" aria-labelledby="coven-discover-heading">
                <h2 id="coven-discover-heading">Find your circle</h2>
                <x-filament::link :href="route('filament.app.pages.starter-groups')" icon="heroicon-o-user-group">Browse groups</x-filament::link>
                <x-filament::link :href="route('filament.app.pages.member-search')" icon="heroicon-o-magnifying-glass">Find members</x-filament::link>
            </aside>

            <section class="coven-feed-stream" aria-labelledby="coven-feed-heading">
                <h2 id="coven-feed-heading" class="coven-feed-title">Latest from your groups</h2>

                @forelse ($posts as $post)
                    @continue(! $post->community || ! $post->profile)
                    <article class="coven-feed-card coven-feed-post" wire:key="feed-post-{{ $post->getKey() }}">
                        <div class="coven-feed-meta">
                            <x-filament::link class="coven-feed-group" :href="route('filament.app.pages.starter-groups', ['group' => $post->community->slug])">
                                {{ $post->community->name }}
                            </x-filament::link>
                            @include('filament.app.pages.partials.author-name', ['author' => $post->profile])
                            <time datetime="{{ $post->created_at->toAtomString() }}">{{ $post->created_at->diffForHumans() }}</time>
                        </div>
                        <h3>
                            <a href="{{ route('filament.app.pages.starter-groups', ['group' => $post->community->slug, 'discussion' => $post->getKey()]) }}">
                                {{ $post->title }}
                            </a>
                        </h3>
                        <p class="coven-feed-excerpt">{{ Str::limit($post->body, 280) }}</p>
                    </article>
                @empty
                    <div class="coven-feed-card coven-feed-empty">
                        <p>New discussions will appear here when someone posts in a group you’ve joined.</p>
                    </div>
                @endforelse

                {{ $posts->links() }}
            </section>
        </div>
    </div>
</x-filament-panels::page>
