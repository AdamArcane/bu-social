<div>
    <div class="flex items-end justify-between gap-4 px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <div>
            <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Edit profile') }}</h1>
            <p class="mt-1 max-w-prose text-sm leading-relaxed text-ink-muted">{{ __('How you appear to everyone here. Changes show up straight away.') }}</p>
        </div>
        @if ($profileUrl)
            <a href="{{ $profileUrl }}" wire:navigate class="shrink-0 rounded-full px-3 py-2 text-sm font-medium text-calm-text transition-colors hover:bg-calm-soft/60">
                {{ __('View profile') }}
            </a>
        @endif
    </div>

    <div class="space-y-4 px-3 pb-10 sm:px-0">
        <form wire:submit="save" class="overflow-hidden rounded-card border border-line/80 bg-surface shadow-soft" novalidate>
            <div class="p-5 sm:p-7">
                {{-- Cover photo --}}
                <div class="mb-7"
                     x-data="{
                         x: $wire.$entangle('coverX'), y: $wire.$entangle('coverY'), zoom: $wire.$entangle('coverZoom'), pointer: null,
                         get position() { return `--cover-x: ${this.x}%; --cover-y: ${this.y}%; --cover-zoom: ${this.zoom}`; },
                         limit(value) { return Math.min(100, Math.max(0, Math.round(value * 100) / 100)); },
                         // How far the photo overhangs the band on each axis: the room it has to move in.
                         room() {
                             const band = this.$refs.band, photo = band.querySelector('img');
                             const fit = Math.max(band.clientWidth / photo.naturalWidth, band.clientHeight / photo.naturalHeight) * this.zoom;
                             return [photo.naturalWidth * fit - band.clientWidth, photo.naturalHeight * fit - band.clientHeight];
                         },
                         // Dragging moves the photo with the pointer; the position is where its centre sits, so it runs the other way.
                         move(dx, dy) {
                             const [roomX, roomY] = this.room();
                             if (roomX > 0.5) this.x = this.limit(this.x - dx / roomX * 100);
                             if (roomY > 0.5) this.y = this.limit(this.y - dy / roomY * 100);
                         },
                         down(event) { this.pointer = { x: event.clientX, y: event.clientY }; this.$refs.band.setPointerCapture(event.pointerId); },
                         drag(event) {
                             if (! this.pointer) return;
                             this.move(event.clientX - this.pointer.x, event.clientY - this.pointer.y);
                             this.pointer = { x: event.clientX, y: event.clientY };
                         },
                         nudge(dx, dy) { const [roomX, roomY] = this.room(); this.move(dx * roomX / 50, dy * roomY / 50); },
                     }">
                    <div class="relative overflow-hidden rounded-2xl ring-1 ring-line">
                        @if ($coverUrl)
                            <x-bu::profile-cover :url="$coverUrl" :x="$coverX" :y="$coverY" :zoom="$coverZoom"
                                x-ref="band" x-bind:style="position" tabindex="0" role="group"
                                aria-label="{{ __('Cover photo position') }}" aria-describedby="cover-hint"
                                x-on:pointerdown="down($event)" x-on:pointermove="drag($event)" x-on:pointerup="pointer = null" x-on:pointercancel="pointer = null"
                                x-on:keydown.arrow-left.prevent="nudge(-1, 0)" x-on:keydown.arrow-right.prevent="nudge(1, 0)"
                                x-on:keydown.arrow-up.prevent="nudge(0, -1)" x-on:keydown.arrow-down.prevent="nudge(0, 1)"
                                class="cursor-grab touch-none outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-calm active:cursor-grabbing" />
                        @else
                            <div class="h-24 bg-gradient-to-br from-calm-soft via-canvas to-warm-soft sm:h-28" aria-hidden="true"></div>
                        @endif
                        <span wire:loading.flex wire:target="coverPhoto" class="absolute inset-0 items-center justify-center bg-surface/80">
                            <x-bu::icon name="loader" class="size-5 animate-spin text-ink-muted" />
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-1">
                        <label for="profile-cover" class="cs-btn cs-btn--ghost cursor-pointer focus-within:ring-2 focus-within:ring-calm/40">
                            <x-bu::icon name="camera" class="size-4" />
                            {{ $coverUrl ? __('Change cover') : __('Add a cover photo') }}
                            <input id="profile-cover" type="file" wire:model="coverPhoto" accept="image/*" class="sr-only">
                        </label>
                        @if ($coverUrl)
                            <button type="button" wire:click="clearCover" class="rounded-full px-3 py-2 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                                {{ $coverPhoto ? __('Undo') : __('Remove') }}
                            </button>
                        @endif
                    </div>

                    @if ($coverUrl)
                        <div class="mt-2 flex flex-wrap items-center gap-x-5 gap-y-2">
                            <p id="cover-hint" class="text-xs text-ink-faint">{{ __('Drag to move it, or use the arrow keys.') }}</p>
                            <label class="ml-auto flex items-center gap-3 text-sm text-ink-muted">
                                {{ __('Zoom') }}
                                <input type="range" min="1" max="3" step="0.05" x-model.number="zoom" class="w-28 accent-calm sm:w-36">
                                <span class="w-11 text-right tabular-nums" x-text="Math.round(zoom * 100) + '%'">{{ round($coverZoom * 100) }}%</span>
                            </label>
                        </div>
                    @else
                        <p class="mt-1.5 text-xs text-ink-faint">{{ __('A wide photo shows best. JPG, PNG or WebP, at least 600 pixels across, up to 5 MB.') }}</p>
                    @endif
                    @error('coverPhoto') <p class="cs-error mt-1" role="alert">{{ $message }}</p> @enderror
                    @if ($errors->hasAny(['coverX', 'coverY', 'coverZoom']))
                        <p class="cs-error mt-1" role="alert">{{ $errors->first('coverX') ?: $errors->first('coverY') ?: $errors->first('coverZoom') }}</p>
                    @endif
                </div>

                {{-- Photo --}}
                <div class="flex items-center gap-4 sm:gap-5">
                    <div class="relative shrink-0">
                        @if ($photo && $photo->isPreviewable())
                            <img src="{{ $photo->temporaryUrl() }}" alt="{{ __('Your new photo') }}" class="size-20 rounded-full object-cover ring-1 ring-line sm:size-24">
                        @elseif ($currentAvatar)
                            <img src="{{ $currentAvatar }}" alt="{{ __('Your photo') }}" class="size-20 rounded-full object-cover ring-1 ring-line sm:size-24">
                        @else
                            <span class="inline-flex size-20 items-center justify-center rounded-full bg-calm-soft font-display text-2xl font-medium text-calm-text sm:size-24" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr(trim($name) !== '' ? $name : '?', 0, 1)) }}
                            </span>
                        @endif
                        <span wire:loading.flex wire:target="photo" class="absolute inset-0 items-center justify-center rounded-full bg-surface/80">
                            <x-bu::icon name="loader" class="size-5 animate-spin text-ink-muted" />
                        </span>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1">
                            <label for="profile-photo" class="cs-btn cs-btn--ghost cursor-pointer focus-within:ring-2 focus-within:ring-calm/40">
                                <x-bu::icon name="camera" class="size-4" />
                                {{ $hasPhoto ? __('Change photo') : __('Add a photo') }}
                                <input id="profile-photo" type="file" wire:model="photo" accept="image/*" class="sr-only">
                            </label>
                            @if ($hasPhoto)
                                <button type="button" wire:click="clearPhoto" class="rounded-full px-3 py-2 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                                    {{ $photo ? __('Undo') : __('Remove') }}
                                </button>
                            @endif
                        </div>
                        <p class="mt-1.5 text-xs text-ink-faint">{{ __('A face, a pet, a favourite place. JPG or PNG, up to 4 MB.') }}</p>
                        @error('photo') <p class="cs-error mt-1" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-7 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="profile-name" class="cs-label">{{ __('Name') }}</label>
                        <input id="profile-name" type="text" wire:model="name" autocomplete="name" maxlength="80" required
                               @error('name') aria-invalid="true" aria-describedby="profile-name-error" @enderror class="cs-input">
                        @error('name') <p id="profile-name-error" class="cs-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="profile-handle" class="cs-label">{{ __('Handle') }}</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-ink-faint" aria-hidden="true">@</span>
                            <input id="profile-handle" type="text" wire:model="handle" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="33" required
                                   aria-describedby="profile-handle-hint" @error('handle') aria-invalid="true" @enderror class="cs-input pl-8">
                        </div>
                        @error('handle')
                            <p id="profile-handle-hint" class="cs-error mt-1">{{ $message }}</p>
                        @else
                            <p id="profile-handle-hint" class="mt-1 text-xs text-ink-faint">{{ __('Your profile link. Changing it changes the link.') }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-5" x-data="{ left: {{ $bioLimit - mb_strlen($bio) }} }">
                    <div class="flex items-baseline justify-between gap-3">
                        <label for="profile-bio" class="cs-label">{{ __('A line about you') }} <span class="font-normal text-ink-faint">{{ __('(optional)') }}</span></label>
                        <span class="text-xs text-ink-faint tabular-nums" aria-hidden="true" x-text="left" x-bind:class="left < 20 && 'text-warm-text'">{{ $bioLimit - mb_strlen($bio) }}</span>
                    </div>
                    <textarea id="profile-bio" wire:model="bio" rows="3" maxlength="{{ $bioLimit }}" x-on:input="left = {{ $bioLimit }} - $el.value.length"
                              placeholder="{{ __('What brings you here, or what you love doing.') }}"
                              @error('bio') aria-invalid="true" @enderror
                              class="cs-input resize-none leading-relaxed"></textarea>
                    @error('bio') <p class="cs-error mt-1">{{ $message }}</p> @enderror
                </div>

                @include('bu::livewire.edit-profile-about')
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-line/70 bg-surface-sunken/40 px-5 py-3.5 sm:px-7">
                <p class="mr-auto text-sm" role="status" aria-live="polite">
                    <span wire:dirty wire:target="name,handle,bio,about,coverX,coverY,coverZoom" class="text-ink-muted">{{ __('Unsaved changes') }}</span>
                    @if ($saved)
                        <span wire:dirty.remove wire:target="name,handle,bio,about,coverX,coverY,coverZoom" class="inline-flex items-center gap-1.5 text-calm-text">
                            <x-bu::icon name="check" class="size-4" /> {{ __('Saved') }}
                        </span>
                    @endif
                </p>
                <button type="submit" class="cs-btn cs-btn--primary" wire:loading.attr="disabled" wire:target="save,photo">
                    <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="save" />
                    {{ __('Save changes') }}
                </button>
            </div>
        </form>

        <div class="rounded-card border border-line/80 bg-surface px-5 py-2 shadow-soft sm:px-7">
            <x-bu::switch id="digest" model="digest" :label="__('bu::digest.setting.label')" :hint="__('bu::digest.setting.hint', ['period' => $digestPeriod])" />
        </div>
    </div>
</div>
