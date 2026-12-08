{{-- Empty when there is nothing to show: `contents` keeps an empty root from leaving a gap in the sidebar. --}}
<div class="contents">
    @if ($campaign)
        <x-bu::discover-card :campaign="$campaign" />
    @endif
</div>
