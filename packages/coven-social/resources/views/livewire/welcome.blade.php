@php
    $labels = [1 => __('Hello'), 2 => __('How it works'), 3 => __('Groups'), 4 => __('People')];
@endphp
{{-- A new step starts at the top, with focus on its content for keyboard and screen-reader users. --}}
<div x-data x-init="$wire.timezone = Intl.DateTimeFormat().resolvedOptions().timeZone ?? ''"
     x-on:welcome-step.window="$nextTick(() => {
         const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
         window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
         document.getElementById('welcome-step')?.focus({ preventScroll: true });
     })">
    {{-- Progress: four quiet segments, the current one named. --}}
    <nav aria-label="{{ __('Welcome steps') }}" class="mb-8 sm:mb-10">
        <p class="sr-only" aria-live="polite">{{ __('Step :step of :total: :label', ['step' => $step, 'total' => $steps, 'label' => $labels[$step]]) }}</p>
        <ol class="grid grid-cols-4 gap-2" aria-hidden="true">
            @foreach ($labels as $number => $label)
                <li class="min-w-0">
                    <span @class([
                        'block h-1 rounded-full transition-colors duration-500',
                        'bg-ink' => $number <= $step,
                        'bg-line-strong/50' => $number > $step,
                    ])></span>
                    <span @class([
                        'mt-2 block truncate text-xs transition-colors duration-300',
                        'font-medium text-ink' => $number === $step,
                        'text-ink-muted' => $number < $step,
                        'text-ink-faint' => $number > $step,
                    ])>{{ $label }}</span>
                </li>
            @endforeach
        </ol>
    </nav>

    <div id="welcome-step" tabindex="-1" wire:key="welcome-step-{{ $step }}" class="animate-settle focus:outline-none">
        @if ($step === 1)
            {{-- 1. Hello --}}
            <header>
                @if ($inviter)
                    <p class="inline-flex items-center gap-2.5 rounded-full border border-line/80 bg-surface py-1 pr-3.5 pl-1 text-sm text-ink shadow-soft">
                        <x-coven::avatar :name="$inviter['name']" :url="$inviter['avatar']" size="sm" />
                        <span>{{ __(':name invited you. Welcome to :brand.', ['name' => $inviter['firstName'], 'brand' => $brand]) }}</span>
                    </p>
                @else
                    <p class="text-sm font-medium text-calm-text">{{ __('Welcome to :brand', ['brand' => $brand]) }}</p>
                @endif
                <h1 class="mt-2 font-display text-[2rem] leading-[1.15] font-medium tracking-[-0.02em] text-ink sm:text-[2.4rem]">{{ __('We are glad you found your way here.') }}</h1>
                <p class="mt-3 max-w-lg text-[1.02rem] leading-relaxed text-ink-muted">{{ __('First, how would you like to be known? You can change any of this later.') }}</p>
            </header>

            <form wire:submit="saveHello" class="mt-8 rounded-card border border-line bg-surface p-5 shadow-soft sm:p-7">
                <div class="flex items-center gap-4">
                    <div class="relative shrink-0">
                        @if ($photo && $photo->isPreviewable())
                            <img src="{{ $photo->temporaryUrl() }}" alt="" class="size-20 rounded-full object-cover ring-1 ring-line">
                        @elseif ($currentAvatar)
                            <img src="{{ $currentAvatar }}" alt="" class="size-20 rounded-full object-cover ring-1 ring-line">
                        @else
                            <span class="inline-flex size-20 items-center justify-center rounded-full bg-calm-soft font-display text-2xl font-medium text-calm-text" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr(trim($name) !== '' ? $name : '?', 0, 1)) }}
                            </span>
                        @endif
                        <span wire:loading.flex wire:target="photo" class="absolute inset-0 items-center justify-center rounded-full bg-surface/80">
                            <x-coven::icon name="loader" class="size-5 animate-spin text-ink-muted" />
                        </span>
                    </div>
                    <div class="min-w-0">
                        <label for="welcome-photo" class="cs-btn cs-btn--ghost cursor-pointer">
                            <x-coven::icon name="camera" class="size-4" />
                            {{ $photo || $currentAvatar ? __('Change photo') : __('Add a photo') }}
                        </label>
                        <input id="welcome-photo" type="file" wire:model="photo" accept="image/*" class="sr-only">
                        @if ($photo)
                            <button type="button" wire:click="removePhoto" class="ml-1 text-sm text-ink-muted underline-offset-4 hover:text-ink hover:underline">{{ __('Remove') }}</button>
                        @endif
                        <p class="mt-1.5 text-xs text-ink-faint">{{ __('Optional. A face, a pet, a favourite place: whatever feels like you.') }}</p>
                        @error('photo') <p class="cs-error mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="welcome-name" class="cs-label">{{ __('Your name') }}</label>
                        <input id="welcome-name" type="text" wire:model="name" autocomplete="name" maxlength="80" required class="cs-input">
                        @error('name') <p class="cs-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="welcome-handle" class="cs-label">{{ __('Handle') }}</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-ink-faint" aria-hidden="true">@</span>
                            <input id="welcome-handle" type="text" wire:model="handle" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="33" required
                                   aria-describedby="welcome-handle-hint" class="cs-input pl-8">
                        </div>
                        @error('handle')
                            <p class="cs-error mt-1">{{ $message }}</p>
                        @else
                            <p id="welcome-handle-hint" class="mt-1 text-xs text-ink-faint">{{ __('How people find and mention you.') }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-5">
                    <label for="welcome-bio" class="cs-label">{{ __('A line about you') }} <span class="font-normal text-ink-faint">{{ __('(optional)') }}</span></label>
                    <textarea id="welcome-bio" wire:model="bio" rows="2" maxlength="280"
                              placeholder="{{ __('What brings you here, or what you love doing.') }}"
                              class="cs-input resize-none leading-relaxed"></textarea>
                    @error('bio') <p class="cs-error mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mt-7 flex justify-end">
                    <button type="submit" class="cs-btn cs-btn--primary" wire:loading.attr="disabled" wire:target="saveHello,photo">
                        <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="saveHello" />
                        {{ __('Continue') }} <x-coven::icon name="arrow-right" class="size-4" wire:loading.remove wire:target="saveHello" />
                    </button>
                </div>
            </form>

        @elseif ($step === 2)
            {{-- 2. How this place works --}}
            <header>
                <h1 class="font-display text-[2rem] leading-[1.15] font-medium tracking-[-0.02em] text-ink sm:text-[2.4rem]">{{ __('How this place works') }}</h1>
                <p class="mt-3 max-w-lg text-[1.02rem] leading-relaxed text-ink-muted">{{ __(':brand is built to feel different from the rest of the internet. Here is what that means.', ['brand' => $brand]) }}</p>
            </header>

            @php
                $principles = [
                    ['icon' => 'home', 'tint' => 'bg-calm-soft text-calm-text', 'title' => __('Nothing is ranked'), 'body' => __('Your feed is simply newest first. No algorithm decides what you see, and nothing is built to keep you scrolling.')],
                    ['icon' => 'heart', 'tint' => 'bg-warm-soft text-warm-text', 'title' => __('Kindness first'), 'body' => __('Encourage, listen, disagree gently. Likes are a way of saying thank you, not a scoreboard.')],
                    ['icon' => 'users', 'tint' => 'bg-surface-sunken text-ink-muted', 'title' => __('Small rooms, real talk'), 'body' => __('Groups are where the conversations happen. Join a few that feel right, and leave quietly whenever you like.')],
                    ['icon' => 'shield', 'tint' => 'bg-calm-soft text-calm-text', 'title' => __('You decide what you see'), 'body' => __('You can mute or block anyone, and report anything that worries you. Nobody is told.')],
                ];
            @endphp
            <ul class="mt-8 grid gap-3 sm:grid-cols-2">
                @foreach ($principles as $principle)
                    <li class="rounded-card border border-line/80 bg-surface p-5">
                        <span class="inline-flex size-10 items-center justify-center rounded-2xl {{ $principle['tint'] }}">
                            <x-coven::icon :name="$principle['icon']" class="size-5" />
                        </span>
                        <h2 class="mt-3.5 font-display text-lg font-medium text-ink">{{ $principle['title'] }}</h2>
                        <p class="mt-1 text-[0.95rem] leading-relaxed text-ink-muted">{{ $principle['body'] }}</p>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4 flex items-start gap-3 rounded-card border border-warm/25 bg-warm-soft/50 p-5">
                <x-coven::icon name="life-buoy" class="mt-0.5 size-5 text-warm-text" />
                <p class="text-[0.95rem] leading-relaxed text-ink">
                    {{ __('This is a caring community, not a crisis service, and it is not watched around the clock. If you ever need help right away,') }}
                    <a href="{{ route('coven.support') }}" target="_blank" class="font-medium text-warm-text underline underline-offset-4">{{ __('support is here') }}</a>.
                </p>
            </div>

            <form wire:submit="acceptGuidelines" class="mt-8">
                <label class="flex cursor-pointer items-start gap-3 rounded-card border border-line bg-surface p-5 shadow-soft transition-colors has-[:checked]:border-calm/50 has-[:checked]:bg-calm-soft/30">
                    <input type="checkbox" wire:model="agreed" class="cs-check mt-0.5">
                    <span class="text-[0.95rem] leading-relaxed text-ink">
                        {{ __('I have read the') }}
                        <a href="{{ route('coven.guidelines') }}" target="_blank" class="font-medium text-calm-text underline underline-offset-4">{{ __('community guidelines') }}</a>
                        {{ __('and will do my part to keep this a kind place.') }}
                    </span>
                </label>
                @error('agreed') <p class="cs-error mt-2 px-1">{{ $message }}</p> @enderror

                <div class="mt-7 flex items-center justify-between">
                    <button type="button" wire:click="back" class="cs-btn text-ink-muted hover:text-ink">
                        <x-coven::icon name="arrow-left" class="size-4" /> {{ __('Back') }}
                    </button>
                    <button type="submit" class="cs-btn cs-btn--primary" wire:loading.attr="disabled" wire:target="acceptGuidelines">
                        {{ __('Continue') }} <x-coven::icon name="arrow-right" class="size-4" />
                    </button>
                </div>
            </form>

        @elseif ($step === 3)
            {{-- 3. Find your groups --}}
            <header>
                <h1 class="font-display text-[2rem] leading-[1.15] font-medium tracking-[-0.02em] text-ink sm:text-[2.4rem]">{{ __('Find a few rooms to settle into') }}</h1>
                <p class="mt-3 max-w-lg text-[1.02rem] leading-relaxed text-ink-muted">{{ __('Their conversations will show up on your home page. Pick as many or as few as you like.') }}</p>
            </header>

            @php($joinedCount = $groups->where('joined', true)->count())
            <ul class="mt-8 grid gap-3 sm:grid-cols-2">
                @forelse ($groups as $group)
                    <li wire:key="welcome-group-{{ $group['slug'] }}">
                        <button type="button" wire:click="toggleGroup('{{ $group['slug'] }}')" wire:loading.attr="aria-busy" wire:target="toggleGroup('{{ $group['slug'] }}')"
                                aria-pressed="{{ $group['joined'] ? 'true' : 'false' }}" @disabled($group['pending'])
                                @class([
                                    'group relative flex h-full w-full flex-col rounded-card border p-4 text-left transition-[border-color,background-color,box-shadow] duration-300 sm:p-5',
                                    'border-calm/60 bg-calm-soft/40 shadow-soft' => $group['joined'],
                                    'border-line/80 bg-surface hover:border-line-strong hover:shadow-soft' => ! $group['joined'],
                                ])>
                            <span class="flex items-start gap-3.5">
                                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl {{ $group['style']['tint'] }}">
                                    <x-coven::icon :name="$group['style']['icon']" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    @if ($group['invited'])
                                        <span class="mb-1 inline-flex items-center gap-1 rounded-full bg-surface px-2 py-0.5 text-[0.68rem] font-medium tracking-wide text-calm-text uppercase ring-1 ring-calm/30">
                                            <x-coven::icon name="user-plus" class="size-3" /> {{ __(':name invited you', ['name' => $inviter['firstName'] ?? __('Someone')]) }}
                                        </span>
                                    @endif
                                    <span class="block font-display text-lg leading-snug font-medium text-ink">{{ $group['name'] }}</span>
                                    <span class="mt-1 block text-sm leading-relaxed text-ink-muted">{{ $group['description'] }}</span>
                                </span>
                                <span @class([
                                    'inline-flex size-7 shrink-0 items-center justify-center rounded-full border transition-all duration-300',
                                    'border-calm-text bg-calm-text text-on-ink' => $group['joined'],
                                    'border-line-strong text-transparent group-hover:border-calm' => ! $group['joined'],
                                ])>
                                    <x-coven::icon name="check" class="size-4" wire:loading.remove wire:target="toggleGroup('{{ $group['slug'] }}')" />
                                    <x-coven::icon name="loader" class="size-4 animate-spin text-ink-muted" wire:loading wire:target="toggleGroup('{{ $group['slug'] }}')" />
                                </span>
                            </span>
                            <span class="sr-only">{{ $group['joined'] ? __('Joined') : ($group['pending'] ? __('Request pending') : __('Not joined')) }}</span>
                        </button>
                    </li>
                @empty
                    <li class="rounded-card border border-dashed border-line-strong/70 px-6 py-12 text-center text-ink-muted sm:col-span-2">
                        {{ __('Groups are still being set up. You can find them later under Groups.') }}
                    </li>
                @endforelse
            </ul>

            <div class="sticky bottom-0 -mx-4 mt-6 flex items-center justify-between gap-3 bg-gradient-to-t from-canvas via-canvas to-canvas/0 px-4 pt-6 pb-[max(1rem,env(safe-area-inset-bottom))] sm:static sm:mx-0 sm:bg-none sm:px-0 sm:pt-2">
                <button type="button" wire:click="back" class="cs-btn text-ink-muted hover:text-ink">
                    <x-coven::icon name="arrow-left" class="size-4" /> {{ __('Back') }}
                </button>
                <div class="flex items-center gap-3">
                    <span class="hidden text-sm text-ink-muted sm:inline" aria-live="polite">{{ trans_choice('{0} None chosen yet|{1} 1 group chosen|[2,*] :count groups chosen', $joinedCount, ['count' => $joinedCount]) }}</span>
                    <button type="button" wire:click="continueFromGroups" class="cs-btn cs-btn--primary">
                        {{ $joinedCount === 0 ? __('Skip for now') : __('Continue') }} <x-coven::icon name="arrow-right" class="size-4" />
                    </button>
                </div>
            </div>

        @else
            {{-- 4. A few people --}}
            <header>
                <h1 class="font-display text-[2rem] leading-[1.15] font-medium tracking-[-0.02em] text-ink sm:text-[2.4rem]">{{ __('A few people you might like') }}</h1>
                <p class="mt-3 max-w-lg text-[1.02rem] leading-relaxed text-ink-muted">{{ __('Follow anyone whose posts you would like to see. They are not asked to follow you back.') }}</p>
            </header>

            @if ($inviter)
                {{-- The person who invited them: offered, never assumed. Nothing is sent until they tap. --}}
                <section aria-labelledby="welcome-inviter" class="mt-8 overflow-hidden rounded-card border border-calm/30 bg-surface shadow-soft">
                    <div class="flex items-center gap-4 bg-gradient-to-br from-calm-soft/70 to-surface px-5 pt-5 pb-4 sm:px-6">
                        <x-coven::avatar :name="$inviter['name']" :url="$inviter['avatar']" size="lg" />
                        <div class="min-w-0">
                            <h2 id="welcome-inviter" class="truncate font-display text-xl leading-snug font-medium text-ink">{{ $inviter['name'] }}</h2>
                            <p class="text-sm text-ink-muted">
                                {{ $inviter['group'] ? __('Invited you to :group', ['group' => $inviter['group']]) : __('Invited you here') }}
                            </p>
                        </div>
                    </div>
                    <div class="px-5 pt-3 pb-5 sm:px-6">
                        <p class="text-[0.95rem] leading-relaxed text-ink-muted">{{ __('Want to stay close to :name? Choose either, both, or neither. Nothing happens unless you tap.', ['name' => $inviter['firstName']]) }}</p>

                        <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                            @switch($inviter['friendship'])
                                @case('friends')
                                    <span class="inline-flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-calm-soft px-4 text-sm font-medium text-calm-text">
                                        <x-coven::icon name="user-check" class="size-4" /> {{ __('You are friends') }}
                                    </span>
                                    @break
                                @case('requested')
                                    <span class="inline-flex min-h-12 items-center justify-center gap-2 rounded-2xl border border-line-strong px-4 text-sm font-medium text-ink" role="status">
                                        <x-coven::icon name="check" class="size-4 text-calm-text" /> {{ __('Friend request sent') }}
                                    </span>
                                    @break
                                @default
                                    <button type="button" wire:click="befriendInviter" wire:loading.attr="disabled" wire:target="befriendInviter"
                                            class="inline-flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-action px-4 text-sm font-medium text-on-ink transition-colors hover:bg-action-hover disabled:opacity-60">
                                        <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="befriendInviter" />
                                        <x-coven::icon name="user-plus" class="size-4" wire:loading.remove wire:target="befriendInviter" />
                                        {{ $inviter['friendship'] === 'incoming' ? __('Accept :name as a friend', ['name' => $inviter['firstName']]) : __('Add :name as a friend', ['name' => $inviter['firstName']]) }}
                                    </button>
                            @endswitch

                            <button type="button" wire:click="toggleInviterCircle" wire:loading.attr="disabled" wire:target="toggleInviterCircle" @disabled($inviter['circleFull'])
                                    aria-pressed="{{ $inviter['inCircle'] ? 'true' : 'false' }}"
                                    @class([
                                        'inline-flex min-h-12 items-center justify-center gap-2 rounded-2xl border px-4 text-sm font-medium transition-colors disabled:opacity-60',
                                        'border-calm/50 bg-calm-soft/50 text-calm-text' => $inviter['inCircle'],
                                        'border-line-strong text-ink hover:border-calm hover:bg-calm-soft/40' => ! $inviter['inCircle'],
                                    ])>
                                <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="toggleInviterCircle" />
                                <x-coven::icon :name="$inviter['inCircle'] ? 'check' : 'circle-dot'" class="size-4" wire:loading.remove wire:target="toggleInviterCircle" />
                                {{ $inviter['inCircle'] ? __('In your Circle') : __('Add to my Circle') }}
                            </button>
                        </div>

                        @error('inviter')
                            <p class="mt-3 text-sm text-warm-text" role="alert">{{ $message }}</p>
                        @enderror
                        <p class="mt-3 text-xs leading-relaxed text-ink-faint">
                            {{ __('A friend request waits for :name to accept. Your Circle is private: nobody is told they are in it.', ['name' => $inviter['firstName']]) }}
                        </p>
                    </div>
                </section>
            @endif

            @if ($people->isEmpty() && $inviter)
                {{-- With nobody else to suggest, the inviter card says enough. --}}
            @elseif ($people->isEmpty())
                <div class="mt-8 flex flex-col items-center rounded-card border border-dashed border-line-strong/70 px-6 py-12 text-center">
                    <span class="inline-flex size-14 items-center justify-center rounded-full bg-calm-soft text-calm-text">
                        <x-coven::icon name="sprout" class="size-7" />
                    </span>
                    <h2 class="mt-5 font-display text-xl font-medium text-ink">{{ __('You are one of the first here') }}</h2>
                    <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">{{ __('There is nobody to suggest just yet. Say hello in a group and people will find you.') }}</p>
                </div>
            @else
                <ul class="mt-8 divide-y divide-line/70 overflow-hidden rounded-card border border-line bg-surface shadow-soft">
                    @foreach ($people as $person)
                        <li wire:key="welcome-person-{{ $person['id'] }}" class="flex items-center gap-3.5 px-4 py-4 sm:px-5">
                            <x-coven::avatar :name="$person['name']" :url="$person['avatar']" size="lg" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium text-ink">{{ $person['name'] }}</p>
                                <p class="truncate text-sm text-ink-muted">
                                    {{ '@'.$person['handle'] }}
                                    @if ($person['sharedGroups'] > 0)
                                        <span aria-hidden="true">·</span>
                                        <span class="text-calm-text">{{ trans_choice('{1} In one of your groups|[2,*] In :count of your groups', $person['sharedGroups'], ['count' => $person['sharedGroups']]) }}</span>
                                    @endif
                                </p>
                                @if ($person['bio'])
                                    <p class="mt-1 line-clamp-2 text-sm leading-relaxed text-ink">{{ $person['bio'] }}</p>
                                @endif
                            </div>
                            <button type="button" wire:click="toggleFollow('{{ $person['id'] }}')" wire:loading.attr="disabled" wire:target="toggleFollow('{{ $person['id'] }}')"
                                    aria-pressed="{{ $person['following'] ? 'true' : 'false' }}"
                                    aria-label="{{ $person['following'] ? __('Unfollow :name', ['name' => $person['name']]) : __('Follow :name', ['name' => $person['name']]) }}"
                                    @class([
                                        'cs-btn shrink-0 min-w-[6.5rem]',
                                        'cs-btn--ghost' => $person['following'],
                                        'cs-btn--primary' => ! $person['following'],
                                    ])>
                                @if ($person['following'])
                                    <x-coven::icon name="check" class="size-4 text-calm-text" /> {{ __('Following') }}
                                @else
                                    {{ __('Follow') }}
                                @endif
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-8 flex items-center justify-between">
                <button type="button" wire:click="back" class="cs-btn text-ink-muted hover:text-ink">
                    <x-coven::icon name="arrow-left" class="size-4" /> {{ __('Back') }}
                </button>
                <button type="button" wire:click="finish" class="cs-btn cs-btn--primary" wire:loading.attr="disabled" wire:target="finish">
                    <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="finish" />
                    {{ __('Take me home') }} <x-coven::icon name="arrow-right" class="size-4" wire:loading.remove wire:target="finish" />
                </button>
            </div>
        @endif
    </div>
</div>

<x-slot:headerAction>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="rounded-full px-3 py-1.5 text-sm text-ink-muted transition-colors hover:bg-surface/70 hover:text-ink">{{ __('Sign out') }}</button>
    </form>
</x-slot:headerAction>
