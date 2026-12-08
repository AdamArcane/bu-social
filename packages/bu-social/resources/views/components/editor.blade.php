@props(['id', 'model', 'label', 'placeholder', 'max', 'value' => ''])
{{-- The post editor: the member's writing shown as formatting, never as Markdown, in a contenteditable bound to the Livewire property `model`. It opens with the server's rendering of `value`, the property's Markdown. A textarea cannot take the GIFs and stickers a phone keyboard offers; this can. wire:ignore keeps Livewire from morphing away what is typed. --}}
<div {{ $attributes->class('bu-prose block cursor-text empty:before:text-ink-faint empty:before:content-[attr(data-placeholder)]') }}
     id="{{ $id }}"
     contenteditable="true"
     role="textbox"
     aria-multiline="true"
     aria-label="{{ $label }}"
     data-placeholder="{{ $placeholder }}"
     data-max="{{ $max }}"
     autocapitalize="sentences"
     enterkeyhint="enter"
     wire:ignore
     x-rich-editor="@js($model)">{{ app(\bu\Social\Support\Markup::class)->html($value) }}</div>
