{{-- The optional "about you" details, each with its own audience. Inside the Edit profile form. --}}
@php
    $fields = \bu\Social\Profile\AboutField::class;
@endphp
<div class="mt-8 border-t border-line/70 pt-7">
    <h2 class="font-display text-xl font-medium text-ink">{{ __('About you') }}</h2>
    <p class="mt-1 max-w-prose text-sm leading-relaxed text-ink-muted">{{ __('All optional, and you choose who sees each one. Only people who can see your profile can see these.') }}</p>

    <div class="mt-6 space-y-7">
        {{-- Pronouns --}}
        <div>
            <div class="mb-1.5 flex items-center justify-between gap-3">
                <label for="about-pronouns" class="cs-label !mb-0">{{ $fields::Pronouns->label() }}</label>
                <x-bu::audience-select field="pronouns" :label="$fields::Pronouns->label()" :levels="$aboutLevels" />
            </div>
            <input id="about-pronouns" type="text" wire:model="about.pronouns" maxlength="{{ \bu\Social\Profile\ProfileAbout::PRONOUNS_LIMIT }}"
                   placeholder="{{ __('she/her, he/him, they/them, or your own') }}" @error('about.pronouns') aria-invalid="true" @enderror class="cs-input">
            @error('about.pronouns') <p class="cs-error mt-1" role="alert">{{ $message }}</p> @enderror
        </div>

        {{-- Two choices: one pill each, tap again to clear --}}
        @foreach ([['reason', $fields::Reason], ['seeking', $fields::Seeking]] as [$property, $field])
            <fieldset>
                <div class="mb-1.5 flex items-center justify-between gap-3">
                    <legend class="cs-label !mb-0">{{ $field->label() }}</legend>
                    <x-bu::audience-select :field="$property" :label="$field->label()" :levels="$aboutLevels" />
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($aboutChoices[$property] as $key => $choice)
                        <label class="cursor-pointer rounded-full border border-line bg-surface px-3.5 py-2 text-sm text-ink-muted transition-[border-color,background-color,color] duration-200 hover:border-line-strong has-[:checked]:border-calm has-[:checked]:bg-calm-soft has-[:checked]:text-calm-text has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-calm/40">
                            <input type="radio" name="about-{{ $property }}" value="{{ $key }}" wire:model="about.{{ $property }}" class="sr-only">
                            {{ $choice }}
                        </label>
                    @endforeach
                    @if ($about->{$property} !== '')
                        <button type="button" wire:click="$set('about.{{ $property }}', '')" class="rounded-full px-3 py-2 text-sm text-ink-faint transition-colors hover:bg-surface-sunken/70 hover:text-ink">{{ __('Clear') }}</button>
                    @endif
                </div>
                @error('about.'.$property) <p class="cs-error mt-1" role="alert">{{ $message }}</p> @enderror
            </fieldset>
        @endforeach

        {{-- Location: whatever the member is comfortable with --}}
        <div>
            <div class="mb-1.5 flex items-center justify-between gap-3">
                <label for="about-location" class="cs-label !mb-0">{{ $fields::Location->label() }}</label>
                <x-bu::audience-select field="location" :label="$fields::Location->label()" :levels="$aboutLevels" />
            </div>
            <input id="about-location" type="text" wire:model="about.location" maxlength="{{ \bu\Social\Profile\ProfileAbout::LOCATION_LIMIT }}" autocomplete="off"
                   placeholder="{{ __('A state, a country, a town: as much or as little as you like') }}"
                   @error('about.location') aria-invalid="true" @enderror class="cs-input">
            @error('about.location') <p class="cs-error mt-1" role="alert">{{ $message }}</p> @enderror
        </div>

        {{-- Interests: type, press enter or comma --}}
        <div x-data="{
                draft: '',
                list() { return $wire.about.interests; },
                add() {
                    const tag = this.draft.replace(/,/g, ' ').replace(/\s+/g, ' ').trim();
                    this.draft = '';
                    if (! tag || this.list().length >= {{ $interestsMax }} || this.list().some((t) => t.toLowerCase() === tag.toLowerCase())) { return; }
                    $wire.$set('about.interests', [...this.list(), tag], false);
                },
                remove(index) { $wire.$set('about.interests', this.list().filter((_, n) => n !== index), false); },
             }">
            <div class="mb-1.5 flex items-center justify-between gap-3">
                <label for="about-interests" class="cs-label !mb-0">{{ $fields::Interests->label() }}</label>
                <x-bu::audience-select field="interests" :label="$fields::Interests->label()" :levels="$aboutLevels" />
            </div>
            <div class="cs-input flex flex-wrap items-center gap-2 !py-2 focus-within:border-calm-text focus-within:shadow-[0_0_0_3px_color-mix(in_srgb,var(--color-calm)_24%,transparent)]">
                <template x-for="(tag, index) in list()" :key="tag">
                    <span class="inline-flex items-center gap-1 rounded-full bg-calm-soft py-1 pr-1 pl-3 text-sm text-calm-text">
                        <span x-text="tag"></span>
                        <button type="button" x-on:click="remove(index)" class="inline-flex size-5 items-center justify-center rounded-full transition-colors hover:bg-calm/20" x-bind:aria-label="@js(__('Remove')) + ' ' + tag">
                            <x-bu::icon name="x" class="size-3" />
                        </button>
                    </span>
                </template>
                <input id="about-interests" type="text" x-model="draft" maxlength="{{ \bu\Social\Profile\ProfileAbout::INTEREST_LIMIT }}"
                       x-on:keydown.enter.prevent="add()" x-on:keydown.comma.prevent="add()" x-on:blur="add()"
                       x-on:keydown.backspace="if (draft === '' && list().length) { remove(list().length - 1) }"
                       x-bind:disabled="list().length >= {{ $interestsMax }}"
                       placeholder="{{ __('Gardening, tarot, long walks…') }}" aria-describedby="about-interests-hint"
                       class="min-w-32 flex-1 border-0 bg-transparent p-1 text-[0.9375rem] text-ink placeholder:text-ink-faint focus:ring-0 focus:outline-none disabled:cursor-not-allowed">
            </div>
            <p id="about-interests-hint" class="mt-1 text-xs text-ink-faint">{{ __('Add :min to :max, pressing enter after each. Leave empty to share none.', ['min' => config('bu.profile.interests_min'), 'max' => $interestsMax]) }}</p>
            @error('about.interests') <p class="cs-error mt-1" role="alert">{{ $message }}</p> @enderror
            @error('about.interests.*') <p class="cs-error mt-1" role="alert">{{ $message }}</p> @enderror
        </div>

        {{-- Say hi: one fixed question --}}
        <div x-data="{ left: {{ \bu\Social\Profile\ProfileAbout::SAY_HI_LIMIT - mb_strlen($about->sayHi) }} }">
            <div class="mb-1.5 flex items-center justify-between gap-3">
                <label for="about-say-hi" class="cs-label !mb-0">{{ $fields::SayHi->label() }}</label>
                <x-bu::audience-select field="sayHi" :label="$fields::SayHi->label()" :levels="$aboutLevels" />
            </div>
            <p class="mb-2 text-sm leading-relaxed text-ink-muted">{{ $aboutQuestion }}</p>
            <textarea id="about-say-hi" wire:model="about.sayHi" rows="2" maxlength="{{ \bu\Social\Profile\ProfileAbout::SAY_HI_LIMIT }}"
                      x-on:input="left = {{ \bu\Social\Profile\ProfileAbout::SAY_HI_LIMIT }} - $el.value.length"
                      placeholder="{{ __('A few words is plenty.') }}" @error('about.sayHi') aria-invalid="true" @enderror class="cs-input resize-none leading-relaxed"></textarea>
            <p class="mt-1 text-right text-xs text-ink-faint tabular-nums" aria-hidden="true" x-text="left" x-bind:class="left < 20 && 'text-warm-text'"></p>
            @error('about.sayHi') <p class="cs-error" role="alert">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
