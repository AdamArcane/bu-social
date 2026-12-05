<x-filament-panels::page>
    <div class="coven-timeline">
        <section class="coven-timeline-main" aria-labelledby="timeline-heading">
            <header class="coven-timeline-intro">
                <div>
                    <h1 id="timeline-heading">Home Feed</h1>
                    <p>Latest from your groups</p>
                </div>
                @if (Route::has('filament.app.pages.entries') && \Liberu\SocialNetwork\Feed\Filament\Pages\Entries::canAccess())
                    <a class="coven-button coven-button-primary" href="{{ route('filament.app.pages.entries') }}#feed-post-body">
                        <x-filament::icon icon="heroicon-o-pencil-square" aria-hidden="true" />
                        Write a post
                    </a>
                @endif
            </header>

            <section class="coven-timeline-stream" aria-label="Group discussions">
                @forelse ($posts as $post)
                    @continue(! $post->community || ! $post->profile)
                    @php
                        $groupUrl = route('filament.app.pages.starter-groups', ['group' => $post->community->slug]);
                        $discussionUrl = route('filament.app.pages.starter-groups', ['group' => $post->community->slug, 'discussion' => $post->getKey()]);
                    @endphp
                    <article class="coven-timeline-post" wire:key="home-discussion-{{ $post->getKey() }}">
                        <x-coven-avatar :name="$post->profile->user?->name ?? $post->profile->handle" />
                        <div class="coven-timeline-post-content">
                            <header>
                                @include('filament.app.pages.partials.author-name', ['author' => $post->profile])
                                <time datetime="{{ $post->created_at->toAtomString() }}">{{ $post->created_at->diffForHumans() }}</time>
                            </header>
                            <h2><a href="{{ $discussionUrl }}">{{ $post->title }}</a></h2>
                            <p class="coven-post-body">{{ Str::limit($post->body, 280) }}</p>
                            <footer>
                                <a class="coven-timeline-replies" href="{{ $discussionUrl }}" aria-label="{{ 'Open discussion: '.$post->title }}">
                                    <x-filament::icon icon="heroicon-o-chat-bubble-left" aria-hidden="true" /> Discuss
                                </a>
                                <a class="coven-timeline-group" href="{{ $groupUrl }}">{{ $post->community->name }}</a>
                            </footer>
                        </div>
                    </article>
                @empty
                    <x-coven-empty-state icon="heroicon-o-chat-bubble-left-right" heading="Your group feed is quiet"
                        description="New discussions will appear here when someone posts in a group you’ve joined.">
                        <a class="coven-button coven-button-secondary" href="{{ route('filament.app.pages.starter-groups') }}">Browse groups</a>
                    </x-coven-empty-state>
                @endforelse

                {{ $posts->links() }}
            </section>
        </section>

        <aside class="coven-timeline-rail" aria-label="Your community">
            @if ($joinedGroups->isNotEmpty())
                <section class="coven-joined-groups">
                    <h2>Your groups</h2>
                    <ul>
                        @foreach ($joinedGroups as $group)
                            <li>
                                <a href="{{ route('filament.app.pages.starter-groups', ['group' => $group->slug]) }}">
                                    <x-coven-avatar :name="$group->name" />
                                    <span>{{ $group->name }}</span>
                                    <x-filament::icon icon="heroicon-o-chevron-right" aria-hidden="true" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($suggestedGroups->isNotEmpty())
                <section class="coven-suggested-groups">
                    <header>
                        <h2>Find a group</h2>
                        <img src="{{ asset('images/moonlit-clearing.webp') }}" width="1122" height="1402" alt="" loading="lazy">
                    </header>
                    <ul>
                        @foreach ($suggestedGroups as $group)
                            <li>
                                <a href="{{ route('filament.app.pages.starter-groups', ['group' => $group->slug]) }}">
                                    <span>{{ $group->name }}</span>
                                    <small>{{ $group->description }}</small>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
    </div>
</x-filament-panels::page>
