@props(['id', 'model', 'label', 'placeholder', 'max'])
{{-- The post editor: plain text (Markdown) in a contenteditable, bound to the Livewire property `model`. A textarea cannot take the GIFs and stickers a phone keyboard offers; this can. wire:ignore keeps Livewire from morphing away what is typed. --}}
<div {{ $attributes->class('block cursor-text break-words whitespace-pre-wrap empty:before:text-ink-faint empty:before:content-[attr(data-placeholder)]') }}
     id="{{ $id }}"
     contenteditable="plaintext-only"
     role="textbox"
     aria-multiline="true"
     aria-label="{{ $label }}"
     data-placeholder="{{ $placeholder }}"
     data-max="{{ $max }}"
     autocapitalize="sentences"
     enterkeyhint="enter"
     wire:ignore
     x-plain-editor="@js($model)"></div>
