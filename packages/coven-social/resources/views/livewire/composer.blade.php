@php
    $user = auth()->user();
    $uid = $this->getId();
@endphp
<section id="compose"
         x-data="{
             length: 0,
             shared: false,
             max: {{ $maxLength }},
             resize() { const el = this.$refs.body; el.style.height = 'auto'; el.style.height = el.scrollHeight + 'px' },
             focusComposer() { this.$refs.body.focus({ preventScroll: true }); this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' }) },
         }"
         x-init="if (new URLSearchParams(location.search).has('compose')) { $nextTick(() => focusComposer()) }"
         x-on:coven-compose.window="focusComposer()"
         x-on:coven-post-published.window="shared = true; length = 0; $nextTick(() => resize()); setTimeout(() => shared = false, 2600)"
         aria-label="{{ __('Share something') }}"
         class="rounded-card border border-line bg-surface p-4 shadow-soft transition-shadow duration-300 focus-within:shadow-lift sm:p-5">
    <form wire:submit="publish" class="flex gap-3.5">
        <div class="mt-0.5 hidden shrink-0 sm:block">
            <x-coven::avatar :name="$user->name" :url="$user->profile_photo_path ? $user->profile_photo_url : null" />
        </div>

        <div class="min-w-0 flex-1">
            <label for="{{ $uid }}-body" class="sr-only">{{ __('What would you like to share?') }}</label>
            <textarea id="{{ $uid }}-body"
                      x-ref="body"
                      wire:model="body"
                      x-on:input="length = $el.value.length; resize()"
                      x-on:keydown.meta.enter.prevent="$wire.publish()"
                      x-on:keydown.ctrl.enter.prevent="$wire.publish()"
                      rows="2"
                      maxlength="{{ $maxLength }}"
                      placeholder="{{ __('What is on your mind today?') }}"
                      @error('body') aria-invalid="true" aria-describedby="{{ $uid }}-error" @enderror
                      class="block max-h-[50vh] min-h-[3.5rem] w-full resize-none border-0 bg-transparent p-0 py-1.5 text-[1.0625rem] leading-relaxed text-ink placeholder:text-ink-faint focus:ring-0 focus:outline-none"></textarea>

            @error('body')
                <p id="{{ $uid }}-error" role="alert" class="mt-1 text-sm text-warm-text">{{ $message }}</p>
            @enderror

            <div class="mt-3 flex items-center gap-2 border-t border-line/70 pt-3">
                {{-- Audience --}}
                <div x-data="{ open: false }" x-on:keydown.escape="open = false" x-on:click.outside="open = false" class="relative">
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-haspopup="listbox"
                            class="inline-flex items-center gap-1.5 rounded-full border border-line px-3 py-1.5 text-xs font-medium text-calm-text transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60">
                        @foreach ($audiences as $key => $option)
                            <span class="inline-flex items-center gap-1.5" x-show="$wire.audience === '{{ $key }}'" @if ($key !== $audience) x-cloak @endif>
                                <x-coven::icon :name="$option['icon']" class="size-3.5" /> {{ $option['label'] }}
                            </span>
                        @endforeach
                        <x-coven::icon name="chevron-down" class="size-3.5 opacity-70" />
                        <span class="sr-only">{{ __('Choose who can see this') }}</span>
                    </button>

                    <div x-cloak x-show="open"
                         x-transition:enter="transition ease-[var(--ease-calm)] duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                         role="listbox" aria-label="{{ __('Who can see this') }}"
                         class="absolute top-full left-0 z-40 mt-2 w-64 rounded-2xl border border-line bg-surface p-1.5 shadow-lift">
                        @foreach ($audiences as $key => $option)
                            <button type="button" role="option"
                                    x-bind:aria-selected="$wire.audience === '{{ $key }}'"
                                    x-on:click="$wire.audience = '{{ $key }}'; open = false"
                                    class="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left transition-colors hover:bg-surface-sunken/70"
                                    x-bind:class="$wire.audience === '{{ $key }}' && 'bg-calm-soft/60'">
                                <x-coven::icon :name="$option['icon']" class="mt-0.5 size-4 text-calm-text" />
                                <span>
                                    <span class="block text-sm font-medium text-ink">{{ $option['label'] }}</span>
                                    <span class="block text-xs text-ink-muted">{{ $option['hint'] }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <span x-cloak x-show="shared" x-transition.opacity.duration.300ms role="status" class="text-sm text-calm-text">{{ __('Shared') }}</span>

                    <span x-cloak x-show="length > max * 0.8" x-text="max - length"
                          class="text-xs tabular-nums"
                          x-bind:class="max - length < 50 ? 'text-warm-text' : 'text-ink-faint'"
                          aria-live="polite"></span>

                    <button type="submit"
                            wire:loading.attr="disabled" wire:target="publish"
                            x-bind:disabled="length === 0 && ! $wire.body"
                            class="inline-flex items-center gap-2 rounded-full bg-action px-5 py-2 text-sm font-medium text-on-ink transition duration-200 hover:bg-action-hover active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-40 disabled:active:scale-100">
                        <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="publish" />
                        {{ __('Share') }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</section>
