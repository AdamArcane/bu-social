<x-filament-panels::page>
    <div class="coven-feed coven-feed-narrow coven-following mx-auto flex w-full max-w-2xl flex-col gap-4">
        @if ($selectedPost)
            <x-filament::link :href="route('filament.app.pages.entries')" icon="heroicon-o-arrow-left">{{ __('Back to Following') }}</x-filament::link>
        @endif

        @if ($canPublish)
            <x-filament::section>
                <form wire:submit="publish" class="coven-feed-composer flex flex-col gap-3">
                    <label for="feed-post-body" class="text-base font-semibold">{{ __('Write a post') }}</label>
                    <x-filament::input.wrapper :valid="! $errors->has('body')">
                        <textarea
                            id="feed-post-body"
                            wire:model="body"
                            rows="3"
                            maxlength="10000"
                            aria-required="{{ $photo === null ? 'true' : 'false' }}"
                            aria-invalid="{{ $errors->has('body') ? 'true' : 'false' }}"
                            @error('body') aria-describedby="feed-post-error" @enderror
                            placeholder="{{ __('Share something with your followers…') }}"
                            class="block w-full rounded-lg border-0 bg-transparent px-3 py-2 text-sm focus:ring-0"
                        ></textarea>
                    </x-filament::input.wrapper>
                    @error('body')
                        <p id="feed-post-error" class="text-sm text-danger-600 dark:text-danger-400" role="alert">{{ $message }}</p>
                    @enderror
                    <label for="feed-post-photo" class="text-sm font-semibold">{{ __('Photo') }}</label>
                    <input id="feed-post-photo" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="text-sm" />
                    @error('photo')
                        <p class="text-sm text-danger-600" role="alert">{{ $message }}</p>
                    @enderror
                    @if ($photo)
                        <label for="feed-post-alt" class="text-sm font-semibold">{{ __('Alt text') }}</label>
                        <input id="feed-post-alt" type="text" wire:model="photoAlt" maxlength="500" required
                            placeholder="{{ __('Describe what is in the photo') }}" class="rounded-lg border border-gray-500 bg-transparent p-2 text-sm" />
                        @error('photoAlt')
                            <p class="text-sm text-danger-600" role="alert">{{ $message }}</p>
                        @enderror
                    @endif
                    <footer class="flex flex-wrap items-center justify-between gap-2">
                        <span class="coven-composer-audience inline-flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                            <x-filament::icon icon="heroicon-o-user-group" class="h-4 w-4" aria-hidden="true" />
                            {{ __('Followers') }}
                        </span>
                        <x-filament::button type="submit" icon="heroicon-o-paper-airplane" wire:loading.attr="disabled" wire:target="photo,publish">{{ __('Post') }}</x-filament::button>
                    </footer>
                </form>
            </x-filament::section>
        @endif

        <section class="coven-following-stream" aria-label="{{ __('Following posts') }}">
            @forelse (($selectedPost ? [$selectedPost] : $posts) as $post)
                <article class="coven-feed-post" wire:key="feed-post-{{ $post->getKey() }}">
                    <header class="coven-post-header flex items-center gap-3">
                        <span class="coven-avatar flex h-10 w-10 items-center justify-center rounded-full bg-primary-50 font-semibold text-primary-700 dark:bg-primary-950 dark:text-primary-300" aria-hidden="true">{{ Str::upper(Str::substr($post->author->handle, 0, 1)) }}</span>
                        <div class="coven-post-author grid">
                            @if (Route::has('filament.app.pages.member-profile'))
                                <x-filament::link :href="route('filament.app.pages.member-profile', ['profileId' => $post->author->getKey()])">{{ '@' . $post->author->handle }}</x-filament::link>
                            @else
                                <span class="font-semibold">{{ '@' . $post->author->handle }}</span>
                            @endif
                            <time datetime="{{ $post->published_at->toIso8601String() }}" title="{{ $post->published_at->toDayDateTimeString() }}" class="text-sm text-gray-500 dark:text-gray-400">
                                {{ $post->published_at->diffForHumans() }}
                            </time>
                        </div>
                    </header>
                    @if (filled($post->body))
                        <p class="coven-post-body mt-3 whitespace-pre-wrap wrap-break-word">{{ $post->body }}</p>
                    @endif
                    @if ($post->photo_path)
                        <img src="{{ route('filament.app.following.photo', ['postId' => $post->getKey()]) }}"
                            alt="{{ $post->photo_alt }}" loading="lazy" decoding="async"
                            class="coven-post-photo" />
                    @endif
                    @if ($canInteract)
                        @php($liked = isset($likedPosts[$post->getKey()]))
                        <footer class="mt-3 flex flex-wrap items-center gap-3">
                            <x-filament::button size="sm" :color="$liked ? 'primary' : 'gray'" icon="heroicon-o-heart"
                                aria-pressed="{{ $liked ? 'true' : 'false' }}"
                                wire:click="setLike('{{ $post->getKey() }}', {{ $liked ? 'false' : 'true' }})" wire:loading.attr="disabled">
                                {{ __('Like') }} · {{ $likeCounts[$post->getKey()] ?? 0 }}
                            </x-filament::button>
                            @unless ($selectedPost)
                                <x-filament::link :href="route('filament.app.pages.entries', ['post' => $post->getKey()])" icon="heroicon-o-chat-bubble-left">{{ __('Comments') }}</x-filament::link>
                            @endunless
                        </footer>
                        @error('like.'.$post->getKey())
                            <p role="alert" class="mt-2 text-sm text-danger-600">{{ $message }}</p>
                        @enderror
                    @endif
                </article>
            @empty
                <x-filament::section>
                    <div class="coven-empty flex flex-col items-center gap-2 py-5 text-center">
                        <span class="coven-icon-tile"><x-filament::icon icon="heroicon-o-rectangle-stack" class="h-5 w-5" aria-hidden="true" /></span>
                        <h2 class="coven-empty-title font-semibold">{{ __('No posts yet') }}</h2>
                        <p class="coven-muted text-sm text-gray-500 dark:text-gray-400">{{ __('Posts from you and the people you follow will appear here.') }}</p>
                        @if (Route::has('filament.app.pages.member-search'))
                            <x-filament::button :href="route('filament.app.pages.member-search')" tag="a" color="gray">{{ __('Find people') }}</x-filament::button>
                        @endif
                    </div>
                </x-filament::section>
            @endforelse
        </section>

        @if ($comments !== null)
            @include('social-network-feed-filament::pages.partials.comments')
        @endif

        @if ($posts?->hasPages())
            <x-filament::pagination :paginator="$posts" />
        @endif
    </div>
</x-filament-panels::page>
