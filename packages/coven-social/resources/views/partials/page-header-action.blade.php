@auth
    <a href="{{ route('coven.home') }}" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm text-ink-muted transition-colors hover:bg-surface/70 hover:text-ink">
        <x-coven::icon name="arrow-left" class="size-4" /> {{ __('Back to :brand', ['brand' => config('coven.brand.name')]) }}
    </a>
@else
    @if (Route::has('login'))
        <a href="{{ route('login') }}" class="rounded-full px-3 py-1.5 text-sm text-ink-muted transition-colors hover:bg-surface/70 hover:text-ink">{{ __('Sign in') }}</a>
    @endif
@endauth
