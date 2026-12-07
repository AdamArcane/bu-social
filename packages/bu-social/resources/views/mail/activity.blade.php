<x-mail::message>
# {{ $line }}

@if (filled($detail))
<x-mail::panel>
{{ $detail }}
</x-mail::panel>

@endif
<x-mail::button :url="$url">
{{ $cta }}
</x-mail::button>

@unless ($mandatory)
{{ __('No rush. It will be there whenever you are ready.') }}
@endunless

<x-mail::subcopy>
@if ($mandatory)
{{ __('This is a notice about your account on :brand, so we send it whatever your notification settings say.', ['brand' => $brand]) }}
@else
{{ __('You chose to get an email for “:kind” on :brand. You can change what we send you, or stop these emails, in your :settings.', ['kind' => $kind, 'brand' => $brand, 'settings' => '['.__('notification settings').']('.$settingsUrl.')']) }}
@endif
</x-mail::subcopy>
</x-mail::message>
