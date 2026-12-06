<x-filament-panels::page>
    <div class="bu-timeline">
        <section class="bu-timeline-main" aria-labelledby="timeline-heading">
            <header class="bu-timeline-intro">
                <div>
                    <h1 id="timeline-heading">Home Feed</h1>
                    <p>Latest from your groups</p>
                </div>
                @if (Route::has('bu.home'))
                    <a class="bu-button bu-button-primary" href="{{ route('bu.home', ['compose' => 1]) }}">
                        <x-filament::icon icon="heroicon-o-pencil-square" aria-hidden="true" />
                        Write a post
                    </a>
                @endif
            </header>

            <section class="bu-timeline-stream" aria-label="Group discussions">
                @forelse ($posts as $post)
                    @continue(! $post->community || ! $post->profile)
                    @php
                        $groupUrl = route('bu.groups.show', ['group' => $post->community->slug]);
                        $discussionUrl = route('bu.groups.discussion', ['group' => $post->community->slug, 'discussion' => $post->getKey()]);
                    @endphp
                    <article class="bu-timeline-post" wire:key="home-discussion-{{ $post->getKey() }}">
                        <x-bu-avatar :name="$post->profile->user?->name ?? $post->profile->handle" />
                        <div class="bu-timeline-post-content">
                            <header>
                                @include('filament.app.pages.partials.author-name', ['author' => $post->profile])
                                <time datetime="{{ $post->created_at->toAtomString() }}">{{ $post->created_at->diffForHumans() }}</time>
                            </header>
                            <h2><a href="{{ $discussionUrl }}">{{ $post->title }}</a></h2>
                            <p class="bu-post-body">{{ Str::limit($post->body, 280) }}</p>
                            <footer>
                                <a class="bu-timeline-replies" href="{{ $discussionUrl }}" aria-label="{{ 'Open discussion: '.$post->title }}">
                                    <x-filament::icon icon="heroicon-o-chat-bubble-left" aria-hidden="true" /> Discuss
                                </a>
                                <a class="bu-timeline-group" href="{{ $groupUrl }}">{{ $post->community->name }}</a>
                            </footer>
                        </div>
                    </article>
                @empty
                    <x-bu-empty-state icon="heroicon-o-chat-bubble-left-right" heading="Your group feed is quiet"
                        description="New discussions will appear here when someone posts in a group you’ve joined.">
                        <a class="bu-button bu-button-secondary" href="{{ route('bu.groups') }}">Browse groups</a>
                    </x-bu-empty-state>
                @endforelse

                {{ $posts->links() }}
            </section>
        </section>

        <aside class="bu-timeline-rail" aria-label="Your community">
            @if ($joinedGroups->isNotEmpty())
                <section class="bu-joined-groups">
                    <h2>Your groups</h2>
                    <ul>
                        @foreach ($joinedGroups as $group)
                            <li>
                                <a href="{{ route('bu.groups.show', ['group' => $group->slug]) }}">
                                    <x-bu-avatar :name="$group->name" />
                                    <span>{{ $group->name }}</span>
                                    <x-filament::icon icon="heroicon-o-chevron-right" aria-hidden="true" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($suggestedGroups->isNotEmpty())
                <section class="bu-suggested-groups">
                    <header>
                        <h2>Find a group</h2>
                        <img src="{{ asset('images/moonlit-clearing.webp') }}" width="1122" height="1402" alt="" loading="lazy">
                    </header>
                    <ul>
                        @foreach ($suggestedGroups as $group)
                            <li>
                                <a href="{{ route('bu.groups.show', ['group' => $group->slug]) }}">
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
