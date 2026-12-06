@auth
    <header class="bu-community-header">
        <div class="bu-community-bar">
            <a class="bu-community-brand" href="{{ route('bu.home') }}" aria-label="{{ __(':brand home', ['brand' => config('bu.brand.name')]) }}">
                <x-bu-brand />
            </a>

            @include('filament.app.partials.community-navigation')

            <div class="bu-community-actions">
                @include('filament.app.partials.topbar-actions')

                <details class="bu-directory" x-data x-on:keydown.escape="$el.open = false; $refs.trigger.focus()" x-on:click.outside="$el.open = false">
                    <summary x-ref="trigger" aria-label="More destinations" title="More destinations">
                        <x-filament::icon icon="heroicon-o-squares-2x2" aria-hidden="true" />
                    </summary>
                    <nav aria-label="More destinations" class="bu-directory-menu">
                        @foreach (filament()->getNavigation() as $group)
                            @if (filled($group->getLabel()))
                                <p>{{ $group->getLabel() }}</p>
                            @endif
                            <ul>
                                @foreach ($group->getItems() as $item)
                                    <li>
                                        @if ($item->getUrl())
                                            <a href="{{ $item->getUrl() }}" @if($item->isActive()) aria-current="page" @endif
                                                @if($item->shouldOpenUrlInNewTab()) target="_blank" rel="noopener" @endif>
                                                {{ $item->getLabel() }}
                                            </a>
                                        @endif
                                        @foreach ($item->getChildItems() as $child)
                                            @if ($child->getUrl())
                                                <a href="{{ $child->getUrl() }}" @if($child->isActive()) aria-current="page" @endif
                                                    @if($child->shouldOpenUrlInNewTab()) target="_blank" rel="noopener" @endif>
                                                    {{ $child->getLabel() }}
                                                </a>
                                            @endif
                                        @endforeach
                                    </li>
                                @endforeach
                            </ul>
                        @endforeach
                    </nav>
                </details>

                <details class="bu-directory bu-account" x-data x-on:keydown.escape="$el.open = false; $refs.trigger.focus()" x-on:click.outside="$el.open = false">
                    <summary x-ref="trigger" aria-label="Account menu" title="Account menu">
                        <img src="{{ filament()->getUserAvatarUrl(auth()->user()) }}" alt="" width="36" height="36">
                    </summary>
                    <div class="bu-directory-menu">
                        <p>{{ auth()->user()->name }}</p>
                        @if (Route::has('profile.show'))
                            <a href="{{ route('profile.show') }}">Account settings</a>
                        @endif
                        @if (Route::has('api-tokens.index'))
                            <a href="{{ route('api-tokens.index') }}">API tokens</a>
                        @endif
                        @if (filament()->hasDarkMode() && ! filament()->hasDarkModeForced())
                            <x-filament-panels::theme-switcher />
                        @endif
                        <form method="POST" action="{{ filament()->getLogoutUrl() }}">
                            @csrf
                            <button type="submit">Log out</button>
                        </form>
                    </div>
                </details>
            </div>
        </div>
    </header>
@endauth
