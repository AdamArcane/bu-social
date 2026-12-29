@php
    $user = auth()->user();
    $uid = $this->getId();
    $action = $editing ? 'update' : 'publish';
    $draftKey = 'bu.attachment-draft.'.$user->getAuthIdentifier().'.'.($editing ? $this->editing : 'new');
@endphp
<section id="compose"
         x-data="buComposer(@js($draftKey), {{ $maxLength }}, @js((int) config('bu.media.sizes.photo')))"
         x-init="if (! recovering && (@js($editing) || new URLSearchParams(location.search).has('compose'))) { $nextTick(() => focusComposer()) }"
         x-on:bu-compose.window="focusComposer()"
         x-on:bu-post-published.window="clearDraft(); shared = true; setTimeout(() => shared = false, 2600)"
         aria-label="{{ __('Share something') }}"
         class="rounded-card border border-line bg-surface p-3 shadow-soft transition-shadow duration-300 focus-within:shadow-lift sm:p-5">
    {{-- Collapsed until it is wanted: one inviting line that opens the whole composer. --}}
    {{-- Not cloaked while collapsed: the line must show even when the script stalls or never starts. --}}
    <button type="button" @if ($expanded) x-cloak @endif x-show="! open || recovering" x-on:click="focusComposer()"
            class="group flex w-full items-center gap-3 rounded-full border border-line bg-surface-sunken/50 py-2 pr-3.5 pl-2 text-left transition-colors duration-200 hover:border-calm hover:bg-calm-soft/40 focus-visible:outline-2">
        <x-bu::avatar size="sm" :name="$user->name" :url="$user->profile_photo_path ? $user->profile_photo_url : null" />
        <span class="min-w-0 flex-1 truncate text-base sm:text-[1.0625rem] text-ink-muted">{{ __('What is on your mind today?') }}</span>
        <x-bu::icon name="pen" class="size-4 shrink-0 text-calm-text transition-transform duration-200 group-hover:-rotate-12" />
    </button>

    <form wire:submit="{{ $action }}" x-cloak x-show="open && ! recovering"
          x-on:submit.capture="if (busy) { $event.preventDefault(); $event.stopImmediatePropagation() }"
          class="flex gap-3.5">
        <div class="mt-0.5 hidden shrink-0 sm:block">
            <x-bu::avatar :name="$user->name" :url="$user->profile_photo_path ? $user->profile_photo_url : null" />
        </div>

        <div class="min-w-0 flex-1">
            <x-bu::format-bar :for="$uid.'-body'" class="mb-2 border-b border-line/70 pb-1.5" />

            <x-bu::editor :id="$uid.'-body'" model="body" :value="$body" x-ref="body"
                          :label="__('What would you like to share?')" :placeholder="__('What is on your mind today?')" :max="$maxLength"
                          aria-describedby="{{ $uid }}-body-error"
                          x-image-drop="'photo'"
                          data-preview-links
                          x-on:keydown.meta.enter.prevent="if (! busy) $wire.{{ $action }}()"
                          x-on:keydown.ctrl.enter.prevent="if (! busy) $wire.{{ $action }}()"
                          class="max-h-[50vh] min-h-[3.5rem] overflow-y-auto py-1.5 text-[1.0625rem] leading-relaxed text-ink focus:outline-none" />

            {{-- Uploaded media preview. --}}
            <div wire:loading.flex wire:target="photo" class="mt-3 h-24 items-center justify-center gap-2 rounded-2xl bg-surface-sunken/60 text-sm text-ink-muted">
                <x-bu::icon name="loader" class="size-4 animate-spin" /> {{ __('Adding attachment…') }}
            </div>
            @if ($previewUrl)
                <div class="mt-3" wire:loading.remove wire:target="photo">
                    <div class="relative overflow-hidden rounded-2xl border border-line/80 bg-surface-sunken/40">
                        <img src="{{ $previewUrl }}" alt="" class="max-h-80 w-full object-contain">
                        <button type="button" wire:click="removePhoto"
                                class="absolute top-2 right-2 inline-flex size-8 items-center justify-center rounded-full bg-ink/70 text-on-ink backdrop-blur transition-colors hover:bg-ink/85"
                                aria-label="{{ __('Remove photo') }}">
                            <span aria-hidden="true" class="text-lg leading-none">&times;</span>
                        </button>
                    </div>
                </div>
            @endif
            @error('photo') <p role="alert" class="mt-2 text-sm text-warm-text">{{ $message }}</p> @enderror

            @if ($videoPreviewUrl || $uploadedVideoName)
                <div class="mt-3 overflow-hidden rounded-2xl border border-line/80 bg-surface-sunken/40" wire:loading.remove wire:target="photo">
                    @if ($videoPreviewUrl)
                        <video wire:key="upload-preview-{{ md5($videoPreviewUrl) }}" src="{{ $videoPreviewUrl }}" controls playsinline preload="auto"
                               aria-label="{{ __('Video preview') }}" class="max-h-80 w-full"></video>
                    @endif
                    <div class="flex items-center gap-2 px-3 py-1.5 text-sm text-ink-muted">
                        <x-bu::icon name="video" class="size-4 shrink-0" />
                        <span class="min-w-0 flex-1 truncate">{{ $uploadedVideoName ?? __('Attached video') }}</span>
                        <button type="button" wire:click="removePhoto" class="inline-flex size-8 shrink-0 items-center justify-center rounded-full hover:bg-surface-sunken hover:text-ink"
                                aria-label="{{ __('Remove uploaded video') }}">
                            <x-bu::icon name="x" class="size-4" />
                        </button>
                    </div>
                </div>
            @endif

            <div role="group" aria-label="{{ __('Attachments') }}" class="mt-3 flex flex-wrap items-center gap-1.5">
                <button type="button" x-on:click="chooseAttachment()" x-bind:disabled="busy" wire:loading.attr="disabled" wire:target="photo"
                        aria-label="{{ __('Attach a photo or video') }}" title="{{ __('Attach a photo or video') }}"
                        class="inline-flex size-9 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink focus-visible:outline-2 focus-visible:outline-calm disabled:opacity-50">
                    <x-bu::icon name="paperclip" class="size-[1.125rem]" />
                </button>
                <button type="button" x-cloak x-show="canTakePhoto" x-on:click="takePhoto()" x-bind:disabled="busy"
                        wire:loading.attr="disabled" wire:target="photo"
                        aria-label="{{ __('Take a photo') }}" title="{{ __('Take a photo') }}"
                        class="inline-flex size-9 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink focus-visible:outline-2 focus-visible:outline-calm disabled:opacity-50">
                    <x-bu::icon name="camera" class="size-[1.125rem]" />
                </button>
                <input type="file" x-ref="attachment" wire:model="photo" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm"
                       x-on:cancel="clearDraft()" x-on:livewire-upload-finish="clearDraft()" x-on:livewire-upload-error="clearDraft()" hidden>
                <dialog wire:ignore x-ref="cameraDialog" aria-label="{{ __('Take a photo') }}" x-on:cancel.prevent="closeCamera()"
                        class="m-auto w-[min(92vw,32rem)] rounded-card border border-line bg-surface p-4 text-ink shadow-lift backdrop:bg-ink/60">
                    <video x-ref="cameraPreview" muted playsinline class="aspect-[4/3] w-full rounded-xl bg-ink object-contain"></video>
                    <div class="mt-3 flex justify-end gap-2">
                        <button type="button" x-on:click="closeCamera()" class="rounded-full border border-line px-4 py-2 text-sm">
                            {{ __('Cancel') }}
                        </button>
                        <button type="button" x-on:click="captureFrame()" x-bind:disabled="! cameraReady"
                                class="rounded-full bg-action px-4 py-2 text-sm font-medium text-on-ink disabled:opacity-50">
                            {{ __('Take a photo') }}
                        </button>
                    </div>
                </dialog>
            </div>
            <p x-cloak x-show="attachmentError === 'camera'" role="alert" class="mt-2 text-sm text-warm-text">
                {{ __('Could not open the camera. Check your camera permissions or choose a photo to attach.') }}
            </p>
            <p x-cloak x-show="attachmentError === 'photo'" role="alert" class="mt-2 text-sm text-warm-text">
                {{ __('Could not attach the photo. Please try again.') }}
            </p>
            <p x-cloak x-show="attachmentError === 'interrupted'" role="status" class="mt-2 text-sm text-ink-muted">
                {{ __('Your draft was restored. Please choose the attachment again.') }}
            </p>
            <p x-cloak x-show="attachmentError === 'restored'" role="status" class="mt-2 text-sm text-ink-muted">
                {{ __('Your draft was restored. If the photo does not appear, take it again.') }}
            </p>

            @if ($embed || $errors->has('video.link'))
                <x-bu::video-field class="mt-2" :id="$uid.'-video'" model="video" add="addVideo" remove="removeVideo" :embed="$embed" />
            @endif

            <p wire:loading wire:target="attachExternalLink" role="status" class="mt-2 text-sm text-ink-muted">{{ __('Getting link preview…') }}</p>
            @error('externalLink')
                <p role="status" class="mt-2 text-sm text-ink-muted">{{ $message }}</p>
            @enderror

            @if ($linkPreview)
                <div class="relative mt-3">
                    <x-bu::link-preview :card="$linkPreview" :image="$linkPreviewImageUrl" />
                    <button type="button" wire:click="removeLinkPreview" aria-label="{{ __('Remove link preview') }}"
                            class="absolute top-2 right-2 inline-flex size-8 items-center justify-center rounded-full bg-surface text-ink-muted hover:text-ink focus-visible:outline-2">
                        <x-bu::icon name="x" class="size-4" />
                    </button>
                </div>
            @endif

            {{-- How to respond: optional, offered once there is something to respond to. Not for notes to yourself. --}}
            @unless ($editing)
            <x-bu::wish-picker :id="$uid.'-wish'" x-cloak x-show="(length > 0 || $wire.wish) && $wire.audience !== 'private'"
                                  x-transition:enter="transition ease-[var(--ease-calm)] duration-300" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                                  class="mt-3" />
            @endunless

            <div class="mt-3 flex flex-wrap items-center gap-x-1.5 gap-y-2 border-t border-line/70 pt-3">
                @error('body')
                    <p id="{{ $uid }}-body-error" role="alert" class="w-full rounded-xl bg-warm-soft/60 px-3 py-2 text-sm font-medium text-warm-text">{{ $message }}</p>
                @enderror

                {{-- Audience --}}
                <div x-data="{ open: false }" x-on:keydown.escape="open = false" x-on:click.outside="open = false" class="relative">
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-haspopup="listbox"
                            x-bind:class="$wire.audience === 'public' ? 'border-bu-gold/70 bg-warm-soft/60 text-warm-text' : 'border-line text-calm-text hover:border-calm hover:bg-calm-soft/60'"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-full border px-2.5 py-1.5 text-xs whitespace-nowrap font-medium transition-colors duration-200">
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

                <div class="ml-auto flex items-center gap-2 sm:gap-3">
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
                            wire:loading.attr="disabled" wire:target="{{ $action }},photo,attachExternalLink"
                            x-bind:disabled="busy || (length === 0 && ! $wire.body && ! $wire.photo && {{ ($previewUrl || $videoPreviewUrl || $embed) ? 'false' : 'true' }})"
                            class="inline-flex items-center gap-2 rounded-full bg-action px-4 py-2 text-sm sm:px-5 font-medium text-on-ink transition duration-200 hover:bg-action-hover active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-40 disabled:active:scale-100">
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
    <p x-cloak x-show="attachmentError === 'draft'" role="alert" class="mt-2 text-sm text-warm-text">
        {{ __('Could not restore your draft. Reload the page to try again.') }}
    </p>
</section>
