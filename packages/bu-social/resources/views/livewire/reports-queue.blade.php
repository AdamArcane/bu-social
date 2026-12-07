@php
    $kinds = ['post' => __('Post'), 'discussion' => __('Group discussion'), 'reply' => __('Group reply'), 'profile' => __('Profile'), 'message' => __('Message')];
    $outcomes = ['dismiss' => __('Dismissed'), 'remove' => __('Removed'), 'suspend' => __('Account paused'), 'ban' => __('Account closed')];
    $personName = fn ($profile) => $profile?->getRelation('user')?->getAttribute('name') ?: ($profile?->handle ? '@'.$profile->handle : __('Someone who has left'));
@endphp
<div>
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Reports') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">
            @if ($openCount === 0)
                {{ __('Nothing waiting. Thank you for looking after this place.') }}
            @else
                {{ trans_choice('{1} 1 report waiting|[2,*] :count reports waiting', $openCount, ['count' => $openCount]) }}@if ($urgentCount > 0), <span class="font-medium text-warm-text">{{ trans_choice('{1} 1 urgent|[2,*] :count urgent', $urgentCount, ['count' => $urgentCount]) }}</span>@endif.
            @endif
        </p>
    </div>

    <div class="space-y-3 px-3 sm:px-0">
        <nav aria-label="{{ __('Show reports') }}" class="flex items-center gap-1.5 px-1 pb-1">
            @foreach (['open' => __('Waiting'), 'closed' => __('Settled')] as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        @class([
                            'rounded-full px-3.5 py-1.5 text-sm font-medium transition-colors duration-200',
                            'bg-ink text-on-ink' => $show === $key,
                            'text-ink-muted hover:bg-surface-sunken/70 hover:text-ink' => $show !== $key,
                        ])>{{ $label }}</button>
            @endforeach
        </nav>

        @forelse ($reports as $entry)
            @php
                /** @var \bu\Social\Safety\Report $report */
                $report = $entry['model'];
                $snapshot = $report->snapshot ?? [];
                $id = $report->getKey();
            @endphp
            <article wire:key="report-{{ $id }}" id="report-{{ $id }}"
                     @class([
                         'animate-settle rounded-card border bg-surface px-4 py-4 sm:px-5',
                         'border-warm/50 shadow-soft' => $report->isUrgent() && $report->state === 'open',
                         'border-line/80' => ! ($report->isUrgent() && $report->state === 'open'),
                         'ring-2 ring-calm/40' => $focus === $id,
                     ])>
                <header class="flex flex-wrap items-center gap-2">
                    @if ($report->isUrgent())
                        <span class="inline-flex items-center gap-1 rounded-full bg-warm-soft px-2.5 py-0.5 text-xs font-medium text-warm-text">
                            <x-bu::icon name="heart" class="size-3.5" /> {{ __('Urgent') }}
                        </span>
                    @endif
                    <span class="rounded-full bg-surface-sunken px-2.5 py-0.5 text-xs font-medium text-ink-muted">{{ $kinds[$report->target_type] ?? $report->target_type }}</span>
                    <span class="text-sm font-medium text-ink">{{ $entry['reason'] }}</span>
                    <time class="ml-auto text-xs text-ink-faint" datetime="{{ $report->created_at->toIso8601String() }}" title="{{ $report->created_at->translatedFormat('l j F Y, H:i') }}">{{ $report->created_at->diffForHumans() }}</time>
                </header>

                <dl class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                    <div class="flex gap-1.5"><dt class="text-ink-muted">{{ __('About') }}</dt><dd class="truncate font-medium text-ink">{{ $personName($report->targetAuthor) }}</dd></div>
                    <div class="flex gap-1.5"><dt class="text-ink-muted">{{ __('From') }}</dt><dd class="truncate text-ink">{{ $personName($report->reporter) }}</dd></div>
                </dl>

                {{-- What was reported, as it was when reported. --}}
                <div class="mt-3 rounded-2xl border border-line/70 bg-canvas/60 px-4 py-3">
                    @if ($report->target_type === 'message')
                        <p class="text-[0.95rem] leading-relaxed whitespace-pre-line text-ink">{{ $entry['messageBody'] ?? __('This message is no longer available.') }}</p>
                    @elseif ($report->target_type === 'profile')
                        <p class="text-[0.95rem] font-medium text-ink">{{ $snapshot['name'] ?? '' }} <span class="font-normal text-ink-muted">{{ isset($snapshot['author']) ? '@'.$snapshot['author'] : '' }}</span></p>
                        @if (filled($snapshot['bio'] ?? null))
                            <p class="mt-1 text-[0.95rem] leading-relaxed text-ink">{{ $snapshot['bio'] }}</p>
                        @endif
                    @else
                        @if (filled($snapshot['title'] ?? null))
                            <p class="font-display text-[1.05rem] font-medium text-ink">{{ $snapshot['title'] }}</p>
                        @endif
                        <p class="mt-0.5 line-clamp-6 text-[0.95rem] leading-relaxed whitespace-pre-line text-ink">{{ $snapshot['body'] ?? '' }}</p>
                    @endif
                    <p class="mt-2 flex flex-wrap items-center gap-x-3 text-xs text-ink-faint">
                        @unless ($entry['exists'])
                            <span class="inline-flex items-center gap-1"><x-bu::icon name="trash" class="size-3.5" /> {{ __('No longer on the site') }}</span>
                        @endunless
                        @if ($entry['url'] && $entry['exists'])
                            <a href="{{ $entry['url'] }}" wire:navigate class="font-medium text-calm-text hover:underline hover:underline-offset-4">{{ __('Open where it was posted') }}</a>
                        @endif
                    </p>
                </div>

                @if (filled($report->details))
                    <blockquote class="mt-3 border-l-2 border-sand pl-3 text-[0.95rem] leading-relaxed text-ink-muted">“{{ $report->details }}”</blockquote>
                @endif

                @if ($report->state === 'open')
                    <div class="mt-4 space-y-3" x-data="{ takingDown: false, restricting: false }">
                        <label for="note-{{ $id }}" class="sr-only">{{ __('Private note') }}</label>
                        <input id="note-{{ $id }}" type="text" wire:model="notes.{{ $id }}" maxlength="500" placeholder="{{ __('Private note for the record (optional)') }}" class="cs-input text-sm">
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <button type="button" wire:click="decide('{{ $id }}', 'dismiss')" wire:loading.attr="disabled" class="cs-btn cs-btn--ghost">{{ __('Dismiss') }}</button>
                            @if ($report->target_type === 'post' && $entry['exists'])
                                <button type="button" x-on:click="takingDown = ! takingDown" x-bind:aria-expanded="takingDown" aria-controls="takedown-{{ $id }}" class="cs-btn cs-btn--ghost">
                                    <x-bu::icon name="trash" class="size-4" /> {{ __('Take down') }}
                                </button>
                            @elseif ($entry['canRemove'] && $entry['exists'])
                                <button type="button" wire:click="decide('{{ $id }}', 'remove')" wire:confirm="{{ __('Remove this from the site? Group discussions and replies cannot be brought back.') }}"
                                        wire:loading.attr="disabled" class="cs-btn cs-btn--ghost">
                                    <x-bu::icon name="trash" class="size-4" /> {{ __('Remove') }}
                                </button>
                            @endif
                            @if ($report->target_author_profile_id && ($report->targetAuthor?->lifecycle_state ?? 'active') === 'active')
                                <button type="button" x-on:click="restricting = ! restricting" x-bind:aria-expanded="restricting" aria-controls="restrict-{{ $id }}" class="cs-btn cs-btn--danger">
                                    <x-bu::icon name="ban" class="size-4" /> {{ __('Pause or close account') }}
                                </button>
                            @endif
                        </div>
                        @if ($report->target_author_profile_id && ($report->targetAuthor?->lifecycle_state ?? 'active') === 'active')
                            <div x-cloak x-show="restricting" x-transition.opacity.duration.200ms id="restrict-{{ $id }}" class="rounded-2xl border border-line/70 bg-canvas/60 p-4">
                                @livewire('bu::restrict-member', ['profileId' => $report->target_author_profile_id, 'reportId' => $id], key('restrict-'.$id))
                            </div>
                        @endif
                        @if ($report->target_type === 'post' && $entry['exists'])
                            <div x-cloak x-show="takingDown" x-transition.opacity.duration.200ms id="takedown-{{ $id }}" class="rounded-2xl border border-line/70 bg-canvas/60 p-4">
                                <label for="reason-{{ $id }}" class="cs-label">
                                    {{ __('A few words for the author') }} <span class="font-normal text-ink-faint">{{ __('(optional)') }}</span>
                                </label>
                                <textarea id="reason-{{ $id }}" wire:model="reasons.{{ $id }}" rows="2" maxlength="500" class="cs-input resize-none leading-relaxed"
                                          placeholder="{{ __('Kindly say what did not fit. They will see this.') }}"></textarea>
                                <p class="mt-1.5 text-xs text-ink-muted">{{ __('The post is hidden everywhere and its author is told. A record is kept.') }}</p>
                                <div class="mt-3 flex items-center justify-end gap-2">
                                    <button type="button" x-on:click="takingDown = false" class="cs-btn text-ink-muted hover:text-ink">{{ __('Cancel') }}</button>
                                    <button type="button" wire:click="decide('{{ $id }}', 'remove')" wire:loading.attr="disabled" wire:target="decide" class="cs-btn cs-btn--danger">
                                        <x-bu::icon name="trash" class="size-4" /> {{ __('Take down post') }}
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    @php($latest = $report->actions->first())
                    <p class="mt-3 text-sm text-ink-muted">
                        <span class="font-medium text-ink">{{ $outcomes[$latest?->action] ?? __('Settled') }}</span>
                        @if ($latest?->actor) {{ __('by :name', ['name' => $latest->actor->name]) }} @endif
                        @if ($latest) · {{ $latest->created_at->diffForHumans() }} @endif
                        @if ($latest?->note) <span class="block mt-1 italic">“{{ $latest->note }}”</span> @endif
                    </p>
                @endif
            </article>
        @empty
            <div class="flex flex-col items-center rounded-card border border-dashed border-line-strong/70 px-6 py-14 text-center">
                <span class="inline-flex size-14 items-center justify-center rounded-full bg-calm-soft text-calm-text">
                    <x-bu::icon name="sprout" class="size-7" />
                </span>
                <h2 class="mt-5 font-display text-xl font-medium text-ink">{{ $show === 'open' ? __('All quiet') : __('Nothing settled yet') }}</h2>
                <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">
                    {{ $show === 'open' ? __('No reports are waiting. Urgent ones are emailed to you as they arrive.') : __('Reports you dismiss or act on will be listed here.') }}
                </p>
            </div>
        @endforelse
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('Looking after people') }}</h2>
        <ul class="mt-4 space-y-2.5 text-sm leading-relaxed text-ink">
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-warm"></span>{{ __('Urgent means a member is worried about someone. If they may be in immediate danger, contact emergency services.') }}</li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-calm"></span>{{ __('Reporters are never shown to the person reported.') }}</li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-sand"></span>{{ __('Acting on one report settles every open report about the same thing.') }}</li>
        </ul>
        <a href="{{ route('bu.support') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-warm-text hover:underline hover:underline-offset-4">
            <x-bu::icon name="life-buoy" class="size-4" /> {{ __('Support resources') }}
        </a>
    </section>
</x-slot:aside>
