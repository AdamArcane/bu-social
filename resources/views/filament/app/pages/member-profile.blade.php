<x-filament-panels::page>
    @php($name = $profile->user?->name ?? $profile->handle)
    <div class="coven-member-page coven-member-page-narrow">
        <div><x-filament::link :href="route('filament.app.pages.home-feed')" icon="heroicon-o-arrow-left">Home Feed</x-filament::link></div>

        <article class="coven-profile-card" aria-labelledby="profile-name">
            <div class="coven-profile-cover" aria-hidden="true"></div>
            <div class="coven-profile-details coven-card">
                <x-coven-avatar :name="$name" />
                <div class="coven-profile-heading">
                    <div class="min-w-0">
                        <h1 id="profile-name">{{ $name }}</h1>
                        <p class="coven-muted text-sm wrap-break-word">{{ '@'.$profile->handle }}</p>
                    </div>
                    @if ($isOwnProfile)
                        <x-filament::button :href="route('filament.app.pages.edit-profile')" tag="a" color="gray" icon="heroicon-o-pencil-square">Edit profile</x-filament::button>
                    @elseif ($canFollow)
                        @if ($isFollowing)
                            <x-filament::button color="gray" wire:click="unfollow" wire:loading.attr="disabled">Unfollow</x-filament::button>
                        @else
                            <x-filament::button wire:click="follow" wire:loading.attr="disabled">Follow</x-filament::button>
                        @endif
                    @endif
                </div>

                <p class="coven-post-body coven-profile-bio">{{ filled($profile->bio) ? $profile->bio : 'No bio yet.' }}</p>
            </div>
        </article>
    </div>
</x-filament-panels::page>
