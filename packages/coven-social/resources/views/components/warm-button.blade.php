@props(['sent' => false, 'name', 'action'])
{{--
    "Thinking of you": private to the person it is for, never counted, sent once.
    `action` is the Livewire call to make, for example $wire.thinkingOfYou('…').
--}}
<button type="button"
        x-data="{ sent: @js((bool) $sent) }"
        x-on:click="if (! sent) { sent = true; {{ $action }} }"
        x-bind:aria-pressed="sent ? 'true' : 'false'"
        x-bind:class="sent ? 'text-calm-text cursor-default' : 'hover:bg-calm-soft/60 hover:text-ink'"
        title="{{ __('Let :name know you are thinking of them. Only they will see it.', ['name' => $name]) }}"
        {{ $attributes->class(['group inline-flex items-center gap-1.5 rounded-full px-2.5 py-1.5 text-sm text-ink-muted transition-colors duration-200', 'text-calm-text' => $sent]) }}>
    <x-coven::icon name="hand-heart" class="size-[1.1rem] transition-transform duration-300 group-active:scale-90" />
    <span x-show="! sent" @if ($sent) x-cloak @endif>{{ __('Thinking of you') }}</span>
    <span x-show="sent" @if (! $sent) x-cloak @endif class="inline-flex items-center gap-1">{{ __('Sent') }}<x-coven::icon name="check" class="size-3.5" /></span>
    <span class="sr-only" role="status" x-text="sent ? @js(__(':name will know you are thinking of them.', ['name' => $name])) : ''"></span>
</button>
