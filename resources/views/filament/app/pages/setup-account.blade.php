<x-filament-panels::page>
    <div class="coven-member-page coven-member-page-narrow">
        <div class="coven-card">
            <h2 class="text-2xl font-semibold tracking-tight wrap-break-word">{{ __('Get ready to join :brand', ['brand' => config('coven.brand.name')]) }}</h2>
            <p class="coven-muted mt-2 text-sm">Finish setting up your account, then choose a starter group and introduce yourself in its welcome thread.</p>
        </div>

        <form wire:submit="completeSetup" class="space-y-6">
            {{ $this->form }}

            @if ($providerStatus !== [])
                <section class="coven-card" aria-labelledby="connections-heading">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 id="connections-heading" class="font-semibold">Connections checklist</h3>
                            <p class="mt-1 text-sm coven-muted">Connect a provider for faster sign-in.</p>
                        </div>
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium dark:bg-gray-800">{{ count(array_filter($providerStatus, fn (array $provider): bool => $provider['connected'])) }}/{{ count($providerStatus) }} connected</span>
                    </div>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($providerStatus as $provider)
                            @if ($provider['configured'] && Route::has('oauth.redirect'))
                                <a href="{{ route('oauth.redirect', ['provider' => $provider['id']]) }}" class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 text-sm transition hover:border-primary-500 hover:bg-primary-50 dark:border-gray-700 dark:hover:bg-primary-950/30" wire:key="provider-{{ $provider['id'] }}">
                                    <span class="font-medium">{{ $provider['label'] }}</span>
                                    @if ($provider['connected'])
                                        <span class="text-xs font-medium text-success-600">Connected</span>
                                    @else
                                        <span class="text-xs text-gray-500">Connect</span>
                                    @endif
                                </a>
                            @else
                                <div class="flex items-center justify-between rounded-lg border border-dashed border-gray-200 px-4 py-3 text-sm dark:border-gray-700" wire:key="provider-{{ $provider['id'] }}">
                                    <span class="font-medium">{{ $provider['label'] }}</span>
                                    <span class="text-xs text-gray-500">Admin setup needed</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    <p class="mt-4 text-xs coven-muted">
                        You can connect providers later from Account &amp; Team.
                    </p>
                </section>
            @endif

            <section class="coven-card" aria-labelledby="api-heading">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 id="api-heading" class="font-semibold">API access</h3>
                        <p class="mt-1 text-sm coven-muted">Personal API tokens are optional. Create one only when you need to connect your own tools, and use the shortest practical lifetime.</p>
                    </div>
                    <span class="rounded-full bg-success-50 px-2.5 py-1 text-xs font-medium text-success-700 dark:bg-success-950/30 dark:text-success-300">Available</span>
                </div>
                @if (Route::has('api-tokens.index'))
                    <a href="{{ route('api-tokens.index') }}" class="mt-3 inline-flex text-sm font-medium text-primary-600 hover:underline">Manage personal API tokens</a>
                @else
                    <p class="mt-3 text-xs coven-muted">No token management screen is enabled for this installation. API access remains available to configured integrations.</p>
                @endif
            </section>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm coven-muted">Next, choose a starter group.</p>
                <x-filament::button type="submit" icon="heroicon-o-check">Finish setup</x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
