{{-- A password field with a show/hide toggle. The toggle stays hidden until script runs. --}}
@props(['id'])

<div class="cs-password">
    <input type="password" id="{{ $id }}" {!! $attributes->merge(['class' => 'cs-input']) !!}>
    <button type="button" class="cs-reveal" data-reveal aria-controls="{{ $id }}" aria-pressed="false"
            aria-label="{{ __('Show password') }}" data-show="{{ __('Show') }}" data-hide="{{ __('Hide') }}" hidden>{{ __('Show') }}</button>
</div>
