<div>
    <div class="px-4 pt-5 sm:px-0 lg:pt-8">
        <a href="{{ route('coven.messages') }}" wire:navigate
           class="-ml-2 inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
            <x-coven::icon name="chevron-down" class="size-4 rotate-90" /> {{ __('Messages') }}
        </a>
        <h1 class="mt-3 font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Who can message you') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('Choose how a first message from each kind of person reaches you. You can change this any time.') }}</p>
    </div>

    <div class="space-y-2.5 px-3 pt-5 sm:px-0">
        @foreach ($tiers as $tier => [$label, $detail])
            <fieldset wire:key="tier-{{ $tier }}" class="rounded-card border border-line/80 bg-surface px-4 py-4 sm:flex sm:items-center sm:gap-5 sm:px-5">
                <legend class="sr-only">{{ $label }}</legend>
                <div class="min-w-0 flex-1" aria-hidden="true">
                    <p class="flex items-center gap-2 text-[1rem] font-medium text-ink">
                        {{ $label }}
                        @if ($saved === $tier)
                            <span class="inline-flex items-center gap-1 text-xs font-normal text-calm-text" wire:key="saved-{{ $tier }}-{{ $choices[$tier] }}">
                                <x-coven::icon name="shield" class="size-3.5" /> {{ __('Saved') }}
                            </span>
                        @endif
                    </p>
                    <p class="mt-0.5 text-sm leading-relaxed text-ink-muted">{{ $detail }}</p>
                </div>
                <div class="mt-3 flex w-full shrink-0 rounded-full border border-line bg-surface-sunken/60 p-1 sm:mt-0 sm:inline-flex sm:w-auto">
                    @foreach ($options as $option => $optionLabel)
                        <label @class([
                            'relative flex-1 cursor-pointer rounded-full px-3.5 py-1.5 text-center text-sm sm:flex-none transition-colors duration-200 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-calm',
                            'bg-surface font-medium text-ink shadow-soft' => $choices[$tier] === $option,
                            'text-ink-muted hover:text-ink' => $choices[$tier] !== $option,
                        ])>
                            <input type="radio" class="sr-only" name="tier-{{ $tier }}" value="{{ $option }}"
                                   @checked($choices[$tier] === $option)
                                   wire:click="choose('{{ $tier }}', '{{ $option }}')">
                            {{ $optionLabel }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach

        <dl class="grid gap-x-6 gap-y-2 px-1 pt-3 sm:px-0 text-sm leading-relaxed text-ink-muted sm:grid-cols-3">
            <div><dt class="font-medium text-ink">{{ __('Inbox') }}</dt><dd>{{ __('Their message goes straight to your conversations.') }}</dd></div>
            <div><dt class="font-medium text-ink">{{ __('Request') }}</dt><dd>{{ __('It waits in Requests until you accept or reply.') }}</dd></div>
            <div><dt class="font-medium text-ink">{{ __('Off') }}</dt><dd>{{ __('They can’t start a conversation with you.') }}</dd></div>
        </dl>

        <p class="px-1 pt-2 pb-6 text-sm leading-relaxed text-ink-muted sm:px-0">
            {{ __('Conversations you have already accepted stay open. People you have blocked can never message you, and nobody is told which setting you use.') }}
        </p>
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('A gentle default') }}</h2>
        <p class="mt-3 text-sm leading-relaxed text-ink">{{ __('Friends and your circle reach you directly. Everyone else asks first, so your inbox stays a calm place.') }}</p>
    </section>
</x-slot:aside>
