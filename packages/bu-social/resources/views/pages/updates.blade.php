@php
    use bu\Social\Releases\Releases;

    $brand = (string) config('bu.brand.name');
    $releases = app(Releases::class);
@endphp
<x-bu::public-page icon="sparkles" :title="__('Updates')" :heading="__('What’s new')"
                   :intro="__('Changes to :brand, newest first.', ['brand' => $brand])">
    <ol class="mt-10 space-y-4">
        @foreach ($releases->previous()->prepend($releases->current()) as $release)
            <li>
                <section class="rounded-card border border-line bg-surface p-5 shadow-soft sm:p-7" aria-labelledby="release-{{ $release->version }}">
                    <p class="text-sm text-ink-faint">
                        <time datetime="{{ $release->date->toDateString() }}">{{ $release->date->isoFormat('LL') }}</time>
                        <span aria-hidden="true">·</span> <span class="tabular-nums">v{{ $release->version }}</span>
                    </p>
                    <h2 id="release-{{ $release->version }}" class="mt-1 font-display text-xl leading-snug font-medium text-ink">{{ $release->title }}</h2>
                    <x-bu::prose :text="$release->notes" class="mt-3 text-[0.95rem] leading-relaxed text-ink-muted [&_strong]:text-ink" />
                </section>
            </li>
        @endforeach
    </ol>
</x-bu::public-page>
