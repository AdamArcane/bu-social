<x-filament-panels::page>
    @if ($selected)
        <div class="coven-member-page coven-member-page-narrow">
            <div><x-filament::link :href="$this->getUrl(panel: 'app')" icon="heroicon-o-arrow-left">All starter groups</x-filament::link></div>

            <header class="coven-group-masthead coven-group-art" data-group="{{ $selected->slug }}">
                <div>
                    <h1>{{ $selected->name }}</h1>
                    <p>{{ $selected->description }}</p>
                </div>
                @if ($canLeave)
                    <x-filament::button color="gray" wire:click="leave"
                        wire:confirm="Leave this group? You can join again at any time.">
                        Leave group
                    </x-filament::button>
                @elseif (! $isMember && ! $statuses->has($selected->getKey()))
                    <x-filament::button color="gray" wire:click="join('{{ $selected->slug }}')">Join group</x-filament::button>
                @endif
            </header>

            @if ($isMember)
                <div class="coven-group-detail">
                    @if ($post)
                        <div class="mt-5 space-y-4">
                            <x-filament::link :href="$this->getUrl(['group' => $selected->slug], panel: 'app')" icon="heroicon-o-arrow-left">
                                Back to group discussions
                            </x-filament::link>

                            @if ($editing && $ownsPost)
                                @include('filament.app.pages.partials.discussion-form', ['action' => 'updateDiscussion', 'submitLabel' => 'Save changes'])
                            @else
                                <article class="space-y-2">
                                    <h2 class="text-2xl font-semibold">{{ $post->title }}</h2>
                                    <p class="text-sm">@include('filament.app.pages.partials.author-name', ['author' => $post->profile])</p>
                                    <p class="coven-post-body">{{ $post->body }}</p>
                                    @if ($ownsPost)
                                        <div class="flex flex-wrap gap-2">
                                            <x-filament::button color="gray" size="sm" wire:click="editDiscussion">Edit post</x-filament::button>
                                            <x-filament::button color="danger" size="sm" wire:click="deleteDiscussion"
                                                wire:confirm="Delete this discussion and all its replies?">
                                                Delete post
                                            </x-filament::button>
                                        </div>
                                    @endif
                                </article>
                            @endif

                            @include('filament.app.pages.partials.group-replies')
                        </div>
                    @else
                        <details class="coven-pinned-thread mt-5">
                            <summary class="cursor-pointer font-semibold">Welcome thread <span class="coven-pill ms-2">Pinned</span></summary>
                            <div class="mt-4 space-y-4">
                                <p>{{ $welcome }}</p>
                                @include('filament.app.pages.partials.group-replies')
                            </div>
                        </details>

                        <div class="mt-6 space-y-4">
                            <h2 class="text-xl font-semibold">Start a discussion</h2>
                            @include('filament.app.pages.partials.discussion-form', ['action' => 'createDiscussion', 'submitLabel' => 'Post discussion'])
                        </div>

                        <div class="mt-6 space-y-4">
                            <h2 class="text-xl font-semibold">Group discussions</h2>
                            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse ($discussions as $item)
                                    <li class="py-3" wire:key="post-{{ $item->getKey() }}">
                                        <x-filament::link :href="$this->getUrl(['group' => $selected->slug, 'discussion' => $item->getKey()], panel: 'app')">
                                            {{ $item->title }}
                                        </x-filament::link>
                                        <p class="text-sm">@include('filament.app.pages.partials.author-name', ['author' => $item->profile]) · {{ $item->created_at->diffForHumans() }}</p>
                                    </li>
                                @empty
                                    <li class="coven-muted">Be the first to start a discussion.</li>
                                @endforelse
                            </ul>
                            {{ $discussions->links() }}
                        </div>
                    @endif
                </div>
            @elseif ($statuses->has($selected->getKey()))
                <p class="coven-muted">Discussions are available to active group members.</p>
            @endif
        </div>
    @else
        <section class="coven-member-page" aria-label="Browse starter groups">
            <header class="coven-timeline-intro">
                <div>
                    <h1>Starter Groups</h1>
                    <p>Find a topic you’re curious about and join the conversation.</p>
                </div>
            </header>
            <div class="coven-group-grid">
                @forelse ($groups as $group)
                    @php
                        $joined = $statuses->get($group->getKey()) === 'active';
                        $icon = match ($group->slug) {
                            'small-wins' => 'heroicon-o-sparkles',
                            'the-making-table', 'work-in-progress' => 'heroicon-o-pencil-square',
                            'outside-for-a-minute' => 'heroicon-o-sun',
                            'after-hours' => 'heroicon-o-moon',
                            default => 'heroicon-o-user-group',
                        };
                    @endphp
                    <article class="coven-group-card" wire:key="starter-group-{{ $group->getKey() }}">
                        <header class="coven-group-art" data-group="{{ $group->slug }}">
                            <x-filament::icon :icon="$icon" aria-hidden="true" />
                        </header>
                        <div class="coven-group-card-content">
                            <h2>{{ $group->name }}</h2>
                            <p class="coven-muted">{{ $group->description }}</p>
                            <a class="coven-button coven-button-secondary" href="{{ $this->getUrl(['group' => $group->slug], panel: 'app') }}"
                                aria-label="{{ ($joined ? 'Open group: ' : 'View group: ') . $group->name }}">
                                {{ $joined ? 'Open group' : 'View group' }}
                            </a>
                        </div>
                    </article>
                @empty
                    <x-coven-empty-state class="coven-card" icon="heroicon-o-user-group" heading="Starter groups aren’t available yet."
                        description="Check back when new groups are open." />
                @endforelse
            </div>
        </section>
    @endif
</x-filament-panels::page>
