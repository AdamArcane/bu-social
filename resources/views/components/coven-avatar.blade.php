@props(['name'])

<span {{ $attributes->class('bu-avatar') }} aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($name, 0, 1)) }}</span>
