@props(['wish', 'name'])
{{-- Above the replies: what the writer said would help, in a sentence. --}}
<p {{ $attributes->class('flex items-start gap-2.5 rounded-2xl px-4 py-3 text-[0.95rem] leading-snug '.$wish->tint()) }}>
    <x-coven::icon :name="$wish->icon()" class="mt-0.5 size-4 shrink-0" />
    <span>{{ $wish->readerNote($name) }}</span>
</p>
