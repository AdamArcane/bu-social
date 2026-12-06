@if ($errors->has('socialstream'))
@elseif ($errors->any())
    <div {{ $attributes->merge(['class' => 'cs-errors', 'role' => 'alert']) }}>
        @if ($errors->count() > 1)
            <div class="cs-errors__title">{{ __('A couple of things need another look.') }}</div>
        @endif

        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
