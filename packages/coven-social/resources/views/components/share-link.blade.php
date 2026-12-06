@props(['url', 'text', 'title' => null, 'label', 'compact' => false])
{{--
    Share a link through the phone's own share sheet, or copy it. Where the browser has no
    share sheet (most desktops), copying is the main action instead. Nothing is sent by us.
--}}
<div {{ $attributes }}
     wire:key="share-{{ md5($url) }}"
     x-data="{
         copied: false,
         canShare: typeof navigator.share === 'function',
         timer: null,
         async share() {
             try {
                 await navigator.share({ title: @js($title ?? $label), text: @js($text), url: @js($url) })
             } catch (error) {
                 if (error?.name !== 'AbortError') this.copy()
             }
         },
         async copy() {
             try {
                 await navigator.clipboard.writeText(@js($url))
             } catch (error) {
                 this.$refs.link?.select()
                 document.execCommand('copy')
             }
             this.copied = true
             clearTimeout(this.timer)
             this.timer = setTimeout(() => this.copied = false, 2400)
         },
     }">
    <span class="sr-only" aria-live="polite" x-text="copied ? @js(__('Link copied')) : ''"></span>

    @if ($compact)
        <div class="flex shrink-0 items-center gap-1">
            {{-- The copy fallback selects this where the clipboard API is unavailable. --}}
            <input x-ref="link" type="text" readonly value="{{ $url }}" tabindex="-1" aria-hidden="true" class="sr-only">
            <button type="button" x-show="canShare" x-cloak x-on:click="share()"
                    class="inline-flex size-10 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-calm-soft/60 hover:text-calm-text focus-visible:outline-2 focus-visible:outline-calm">
                <x-coven::icon name="share" class="size-[1.15rem]" />
                <span class="sr-only">{{ __('Share :label', ['label' => $label]) }}</span>
            </button>
            <button type="button" x-on:click="copy()"
                    class="inline-flex h-10 min-w-10 items-center justify-center gap-1.5 rounded-full px-2.5 text-sm text-ink-muted transition-colors hover:bg-calm-soft/60 hover:text-calm-text focus-visible:outline-2 focus-visible:outline-calm">
                <x-coven::icon name="copy" class="size-[1.15rem]" x-show="! copied" />
                <x-coven::icon name="check" class="size-[1.15rem] text-calm-text" x-show="copied" x-cloak />
                <span class="sr-only" x-show="! copied">{{ __('Copy :label', ['label' => $label]) }}</span>
                <span x-show="copied" x-cloak class="font-medium text-calm-text">{{ __('Copied') }}</span>
            </button>
        </div>
    @else
        <label class="sr-only" for="share-{{ md5($url) }}">{{ $label }}</label>
        <div class="flex items-center gap-1 rounded-2xl border border-line bg-canvas py-1 pr-1 pl-4 transition-colors focus-within:border-calm">
            <input id="share-{{ md5($url) }}" x-ref="link" type="text" readonly value="{{ $url }}" x-on:focus="$el.select()"
                   class="min-w-0 flex-1 truncate border-0 bg-transparent p-0 py-2 text-[0.9rem] text-ink-muted focus:ring-0 focus:outline-none">
            <button type="button" x-on:click="copy()"
                    x-bind:class="canShare ? 'text-ink hover:bg-surface-sunken/80' : 'bg-action text-on-ink hover:bg-action-hover'"
                    class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl px-3.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-calm">
                <x-coven::icon name="copy" class="size-4" x-show="! copied" />
                <x-coven::icon name="check" class="size-4" x-show="copied" x-cloak />
                <span x-text="copied ? @js(__('Copied')) : @js(__('Copy'))">{{ __('Copy') }}</span>
            </button>
        </div>

        <button type="button" x-show="canShare" x-cloak x-on:click="share()"
                class="mt-3 inline-flex h-12 w-full items-center justify-center gap-2 rounded-2xl bg-action text-[0.95rem] font-medium text-on-ink shadow-soft transition-[background-color,transform] duration-200 hover:bg-action-hover active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-calm">
            <x-coven::icon name="share" class="size-[1.15rem]" /> {{ __('Share your link') }}
        </button>
    @endif
</div>
