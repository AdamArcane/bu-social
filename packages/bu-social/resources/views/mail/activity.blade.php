<x-mail::message>
# {{ $line }}

<x-mail::button :url="$url">
{{ __('Take a look') }}
</x-mail::button>

{{ __('No rush. It will be there whenever you are ready.') }}

<x-mail::subcopy>
{{ __('You chose to get an email for “:kind” on :brand. You can change what we send you, or stop these emails, in your :settings.', ['kind' => $kind, 'brand' => $brand, 'settings' => '['.__('notification settings').']('.$settingsUrl.')']) }}
</x-mail::subcopy>
</x-mail::message>
