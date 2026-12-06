<button {{ $attributes->merge(['type' => 'button', 'class' => 'cs-btn cs-btn--danger']) }}>
    {{ $slot }}
</button>
