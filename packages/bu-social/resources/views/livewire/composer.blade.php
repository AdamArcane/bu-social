@php
    $user = auth()->user();
    $uid = $this->getId();
    $action = $editing ? 'update' : 'publish';
@endphp
<section id="compose"
         x-data="{
             length: {{ mb_strlen($body) }},
             shared: false,
             gif: false,
             max: {{ $maxLength }},
             focusComposer() { this.$refs.body.focus({ preventScroll: true }); this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' }) },
         }"
         x-init="if (@js($editing) || new URLSearchParams(location.search).has('compose')) { $nextTick(() => focusComposer()) }"
         x-on:bu-compose.window="focusComposer()"
         x-on:bu-post-published.window="shared = true; length = 0; setTimeout(() => shared = false, 2600)"
         aria-label="{{ __('Share something') }}"
         class="rounded-card border border-line bg-surface p-4 shadow-soft transition-shadow duration-300 focus-within:shadow-lift sm:p-5">
    <form wire:submit="{{ $action }}" class="flex gap-3.5">
        <div class="mt-0.5 hidden shrink-0 sm:block">
            <x-bu::avatar :name="$user->name" :url="$user->profile_photo_path ? $user->profile_photo_url : null" />
        </div>

        <div class="min-w-0 flex-1">
            <x-bu::editor :id="$uid.'-body'" model="body" x-ref="body"
                          :label="__('What would you like to share?')" :placeholder="__('What is on your mind today?')" :max="$maxLength"
                          x-on:input="length = $el.textContent.length"
                          x-image-drop="'photo'"
                          x-on:keydown.meta.enter.prevent="$wire.{{ $action }}()"
                          x-on:keydown.ctrl.enter.prevent="$wire.{{ $action }}()"
                          class="max-h-[50vh] min-h-[3.5rem] overflow-y-auto py-1.5 text-[1.0625rem] leading-relaxed text-ink focus:outline-none" />


            @error('body')
                <p id="{{ $uid }}-error" role="alert" class="mt-1 text-sm text-warm-text">{{ $message }}</p>
            @enderror

            <x-bu::format-bar :for="$uid.'-body'" class="mt-1.5" />

            {{-- Photo preview and its description. --}}
            <div wire:loading.flex wire:target="photo" class="mt-3 h-24 items-center justify-center gap-2 rounded-2xl bg-surface-sunken/60 text-sm text-ink-muted">
                <x-bu::icon name="loader" class="size-4 animate-spin" /> {{ __('Adding your photo…') }}
            </div>
            @if ($previewUrl)
                <div class="mt-3 space-y-2" wire:loading.remove wire:target="photo">
                    <div class="relative overflow-hidden rounded-2xl border border-line/80 bg-surface-sunken/40">
                        <img src="{{ $previewUrl }}" alt="" class="max-h-80 w-full object-contain">
                        <button type="button" wire:click="removePhoto"
                                class="absolute top-2 right-2 inline-flex size-8 items-center justify-center rounded-full bg-ink/70 text-on-ink backdrop-blur transition-colors hover:bg-ink/85"
                                aria-label="{{ __('Remove photo') }}">
                            <span aria-hidden="true" class="text-lg leading-none">&times;</span>
                        </button>
                    </div>
                    <label for="{{ $uid }}-alt" class="block text-xs font-medium text-ink-muted">{{ __('Describe the photo') }} <span class="font-normal text-ink-faint">{{ __('for people who use screen readers') }}</span></label>
                    <input id="{{ $uid }}-alt" wire:model="photoAlt" maxlength="500" placeholder="{{ __('e.g. Morning light on a mug of tea') }}"
                           @error('photoAlt') aria-invalid="true" aria-describedby="{{ $uid }}-alt-error" @enderror
                           class="w-full rounded-xl border border-line bg-canvas/50 px-3 py-2 text-sm text-ink placeholder:text-ink-faint focus:border-calm focus:ring-2 focus:ring-calm/25 focus:outline-none">
                    @error('photoAlt') <p id="{{ $uid }}-alt-error" role="alert" class="text-sm text-warm-text">{{ $message }}</p> @enderror
                </div>
            @endif
            @error('photo') <p role="alert" class="mt-2 text-sm text-warm-text">{{ $message }}</p> @enderror

            {{-- A video from YouTube or Vimeo, as a link. --}}
            <x-bu::video-field class="mt-3" :id="$uid.'-video'" model="video" add="addVideo" remove="removeVideo" :embed="$embed" />

            {{-- How to respond: optional, offered once there is something to respond to. Not for notes to yourself. --}}
            @unless ($editing)
            <x-bu::wish-picker :id="$uid.'-wish'" x-cloak x-show="(length > 0 || $wire.wish) && $wire.audience !== 'private'"
                                  x-transition:enter="transition ease-[var(--ease-calm)] duration-300" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                                  class="mt-3" />
            @endunless

            {{-- Phone keyboards offer their GIF tab only in a field that accepts images, which a textarea is not. --}}
            <div x-cloak x-show="gif" x-on:image-dropped="gif = false" class="mt-3">
                <div x-ref="gif" contenteditable="true" role="textbox" aria-label="{{ __('Pick a GIF from your keyboard') }}"
                     data-placeholder="{{ __('Tap GIF on your keyboard and pick one…') }}"
                     x-image-drop="'photo'" x-on:input="$el.replaceChildren()" x-on:blur="gif = false" x-on:keydown.escape="gif = false"
                     class="rounded-xl border border-dashed border-line-strong/70 px-3.5 py-2.5 text-sm text-ink focus:border-calm focus:outline-none empty:before:text-ink-faint empty:before:content-[attr(data-placeholder)]"></div>
            </div>

            <div class="mt-3 flex items-center gap-2 border-t border-line/70 pt-3">
                {{-- Audience --}}
                <div x-data="{ open: false }" x-on:keydown.escape="open = false" x-on:click.outside="open = false" class="relative">
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-haspopup="listbox"
                            x-bind:class="$wire.audience === 'public' ? 'border-bu-gold/70 bg-warm-soft/60 text-warm-text' : 'border-line text-calm-text hover:border-calm hover:bg-calm-soft/60'"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-colors duration-200">
                        @foreach ($audiences as $key => $option)
                            <span class="inline-flex items-center gap-1.5" x-show="$wire.audience === '{{ $key }}'" @if ($key !== $audience) x-cloak @endif>
                                <x-bu::icon :name="$option['icon']" class="size-3.5" /> {{ $option['label'] }}
                            </span>
                        @endforeach
                        <x-bu::icon name="chevron-down" class="size-3.5 opacity-70" />
                        <span class="sr-only">{{ __('Choose who can see this') }}</span>
                    </button>

                    <div x-cloak x-show="open"
                         x-transition:enter="transition ease-[var(--ease-calm)] duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                         role="listbox" aria-label="{{ __('Who can see this') }}"
                         class="absolute bottom-full left-0 z-40 mb-2 w-[min(18rem,calc(100vw-3rem))] rounded-2xl border border-line bg-surface p-1.5 shadow-lift sm:top-full sm:bottom-auto sm:mt-2 sm:mb-0">
                        @foreach ($audiences as $key => $option)
                            <button type="button" role="option"
                                    x-bind:aria-selected="$wire.audience === '{{ $key }}'"
                                    x-on:click="$wire.audience = '{{ $key }}'; open = false"
                                    class="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left transition-colors hover:bg-surface-sunken/70"
                                    x-bind:class="$wire.audience === '{{ $key }}' && 'bg-calm-soft/60'">
                                <x-bu::icon :name="$option['icon']" @class(['mt-0.5 size-4', 'text-warm-text' => $key === 'public', 'text-calm-text' => $key !== 'public']) />
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-medium text-ink">{{ $option['label'] }}</span>
                                    <span class="block text-xs text-ink-muted">{{ $option['hint'] }}</span>
                                </span>
                                <x-bu::icon name="check" class="mt-0.5 size-4 text-calm-text" x-show="$wire.audience === '{{ $key }}'" x-cloak />
                            </button>
                        @endforeach
                        @if ($privacyUrl)
                            <div class="mx-1.5 mt-1 border-t border-line/70 pt-1.5 pb-0.5">
                                <a href="{{ $privacyUrl }}" wire:navigate class="block rounded-lg px-1.5 py-1.5 text-xs text-ink-muted transition-colors hover:text-calm-text">
                                    {{ __('Change your default and your Circle') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-2.5 py-1.5 text-xs font-medium text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink focus-within:ring-2 focus-within:ring-calm/40"
                       title="{{ __('Add a photo or GIF') }}">
                    <x-bu::icon name="image" class="size-4" />
                    <span>{{ __('Photo or GIF') }}</span>
                    <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only">
                </label>

                <button type="button" x-on:mousedown.prevent x-on:click="gif = true; $nextTick(() => $refs.gif.focus())"
                        class="hidden cursor-pointer items-center gap-1.5 rounded-full px-2.5 py-1.5 text-xs font-medium text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink pointer-coarse:inline-flex"
                        title="{{ __('Add a GIF from your keyboard') }}">
                    <span aria-hidden="true" class="rounded border border-current px-1 text-[0.65rem] leading-4 font-semibold">GIF</span>
                    <span class="sr-only">{{ __('Add a GIF from your keyboard') }}</span>
                </button>

                <div class="ml-auto flex items-center gap-3">
                    @if ($editing)
                        <a href="{{ route('bu.post', ['post' => $this->editing]) }}" wire:navigate
                           class="rounded-full px-3 py-2 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">{{ __('Cancel') }}</a>
                    @endif
                    <span x-cloak x-show="shared" x-transition.opacity.duration.300ms role="status" class="text-sm text-calm-text">{{ __('Shared') }}</span>

                    <span x-cloak x-show="length > max * 0.8" x-text="max - length"
                          class="text-xs tabular-nums"
                          x-bind:class="max - length < 50 ? 'text-warm-text' : 'text-ink-faint'"
                          aria-live="polite"></span>

                    <button type="submit"
                            wire:loading.attr="disabled" wire:target="{{ $action }}"
                            x-bind:disabled="length === 0 && ! $wire.body && ! $wire.photo && {{ $previewUrl ? 'false' : 'true' }}"
                            class="inline-flex items-center gap-2 rounded-full bg-action px-5 py-2 text-sm font-medium text-on-ink transition duration-200 hover:bg-action-hover active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-40 disabled:active:scale-100">
                        <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="{{ $action }}" />
                        {{ $editing ? __('Save') : __('Share') }}
                    </button>
                </div>
            </div>

            {{-- A post anyone can read says so before it is shared. --}}
            <p x-cloak x-show="$wire.audience === 'public'" x-transition.opacity.duration.200ms
               class="mt-2.5 flex items-start gap-1.5 text-xs leading-snug text-warm-text">
                <x-bu::icon name="globe" class="mt-px size-3.5 shrink-0" />
                {{ __('Anyone with an account here can see this post on your profile.') }}
            </p>
        </div>
    </form>
</section>
