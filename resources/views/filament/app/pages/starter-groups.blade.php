<x-filament-panels::page>
    @if ($selected)
        <div class="coven-member-surface space-y-6">
            <x-filament::link :href="$this->getUrl(panel: 'app')" icon="heroicon-o-arrow-left">All starter groups</x-filament::link>

            <x-filament::section :heading="$selected->name">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p>{{ $selected->description }}</p>
                    @if ($canLeave)
                        <x-filament::button color="gray" size="sm" wire:click="leave"
                            wire:confirm="Leave this group? You can join again at any time.">
                            Leave group
                        </x-filament::button>
                    @endif
                </div>

                @if ($isMember)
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
                                    <p class="whitespace-pre-wrap wrap-break-word">{{ $post->body }}</p>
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
                        <details class="mt-5 rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                            <summary class="cursor-pointer font-semibold">Welcome thread <span class="ms-2 text-sm font-normal">Pinned</span></summary>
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
                                    <li>Be the first to start a discussion.</li>
                                @endforelse
                            </ul>
                            {{ $discussions->links() }}
                        </div>
                    @endif

                @elseif ($statuses->has($selected->getKey()))
                    <p class="mt-4">Discussions are available to active group members.</p>
                @else
                    <x-filament::button class="mt-4" wire:click="join('{{ $selected->slug }}')">Join group</x-filament::button>
                @endif
            </x-filament::section>
        </div>
    @else
        <p>Pick a group that interests you, then stop by its welcome thread to say hello.</p>
        <div class="coven-member-surface grid gap-4 md:grid-cols-3">
            @forelse ($groups as $group)
                <x-filament::section :heading="$group->name">
                    <p>{{ $group->description }}</p>
                    <x-filament::link class="mt-4" :href="$this->getUrl(['group' => $group->slug], panel: 'app')">
                        {{ $statuses->get($group->getKey()) === 'active' ? 'Open group' : 'View group' }}
                    </x-filament::link>
                </x-filament::section>
            @empty
                <p>Starter groups aren’t available yet.</p>
            @endforelse
        </div>
    @endif
</x-filament-panels::page>
