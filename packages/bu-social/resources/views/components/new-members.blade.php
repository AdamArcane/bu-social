@props(['members'])
{{-- Newcomers, so the first hello comes from someone. A link to their profile, where messaging and friending live. --}}
<section {{ $attributes->class('animate-settle rounded-card border border-warm/30 bg-warm-soft/40 p-4 sm:p-5') }} aria-labelledby="new-members-heading">
    <h2 id="new-members-heading" class="flex items-center gap-2 font-display text-lg font-medium text-ink">
        <x-bu::icon name="sprout" class="size-5 text-warm-text" />
        {{ __('New here') }}
    </h2>
    <p class="mt-0.5 text-sm text-ink-muted">{{ __('Say hello. A kind word goes a long way on someone’s first days.') }}</p>
    <ul class="mt-3 space-y-2">
        @foreach ($members as $member)
            <li wire:key="new-member-{{ $member['id'] }}" class="flex items-center gap-3 rounded-2xl bg-surface px-3 py-3 shadow-soft">
                <a href="{{ $member['url'] }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3">
                    <x-bu::avatar :name="$member['name']" :url="$member['avatar']" />
                    <span class="min-w-0 leading-tight">
                        <span class="block truncate text-[0.95rem] font-medium text-ink">{{ $member['name'] }}</span>
                        <span class="block truncate text-sm text-ink-muted">{{ '@'.$member['handle'] }}</span>
                    </span>
                </a>
                <a href="{{ $member['url'] }}" wire:navigate
                   class="inline-flex items-center gap-1.5 rounded-full border border-line-strong px-3.5 py-1.5 text-sm font-medium text-ink transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60">
                    {{ __('Say hi') }}
                    <span class="sr-only">{{ __('to :name', ['name' => $member['name']]) }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
