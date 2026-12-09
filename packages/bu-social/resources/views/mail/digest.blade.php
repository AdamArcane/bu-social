<x-mail::message>
<span style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ __('bu::digest.preheader') }}</span>

# {{ __('bu::digest.greeting', ['name' => $name]) }}

{{ __('bu::digest.intro', ['period' => $period]) }}

@if ($digest->posts !== null)
## {{ __('bu::digest.posts.title') }}

@if ($digest->posts === [])
{{ __('bu::digest.posts.empty', ['period' => $period]) }}
@else
{{ __('bu::digest.posts.intro') }}

@foreach ($digest->posts as $post)
<x-mail::panel>
**{{ $post['author'] }}**<br>
{{ $post['excerpt'] }}
</x-mail::panel>

@endforeach
@endif

@endif
@if ($digest->newMembers !== null)
## {{ __('bu::digest.new_members.title') }}

@if ($digest->newMembers === [])
{{ __('bu::digest.new_members.empty', ['period' => $period]) }}
@else
{{ __('bu::digest.new_members.intro') }}

@foreach ($digest->newMembers as $member)
- {{ $member }}
@endforeach
@endif

@endif
@if ($digest->groups !== null)
## {{ __('bu::digest.groups.title') }}

@if ($digest->groups === [])
{{ __('bu::digest.groups.empty', ['period' => $period]) }}
@else
{{ __('bu::digest.groups.intro') }}

@foreach ($digest->groups as $group)
- {{ $group }}
@endforeach
@endif

@endif
<x-mail::button :url="$homeUrl">
{{ __('bu::digest.cta') }}
</x-mail::button>

{{ __('bu::digest.sign_off') }}<br>
{{ __('bu::digest.sign_off_name', ['brand' => $brand]) }}

<x-mail::subcopy>
{{ __('bu::digest.footer', ['brand' => $brand, 'period' => $period, 'unsubscribe' => '['.__('bu::digest.unsubscribe_link').']('.$unsubscribeUrl.')']) }}
</x-mail::subcopy>
</x-mail::message>
