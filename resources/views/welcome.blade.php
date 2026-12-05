<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Coven Social | A community for witches and pagans</title>
    <meta name="description" content="Find people who share your interests in witchcraft, pagan traditions, and seasonal practice.">
    <style>
        :root {
            color-scheme: dark;
            --ink: #f6ead7;
            --muted: #d0bdd0;
            --night: #1e1722;
            --plum: #302138;
            --gold: #e9c68d;
            --line: #59445e;
            font-family: system-ui, sans-serif;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; color: var(--ink); background: var(--night); line-height: 1.6; }
        a { color: inherit; }
        a:focus-visible { outline: 2px solid var(--gold); outline-offset: 5px; }
        .wrap { width: min(72rem, calc(100% - 3rem)); margin-inline: auto; }
        .header { border-bottom: 1px solid var(--line); }
        .bar, nav, .actions { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
        .bar { min-height: 5rem; justify-content: space-between; padding-block: .8rem; }
        .brand { font: 1.5rem Georgia, serif; text-decoration: none; }
        .brand span { color: var(--gold); margin-inline-end: .35em; }
        nav a { text-decoration: none; }
        nav a:hover, .secondary:hover { text-decoration: underline; }
        .button { display: inline-block; padding: .7rem 1.15rem; border-radius: .35rem; background: var(--gold); color: #241728; text-decoration: none; font-weight: 700; }
        .button:hover { background: #f7dba8; }
        .hero { display: grid; grid-template-columns: 1.25fr 1fr; gap: clamp(2rem, 6vw, 5rem); align-items: center; padding-block: clamp(3rem, 8vw, 7rem); }
        h1, h2, h3 { font-family: Georgia, serif; font-weight: 400; line-height: 1.05; margin: 0; }
        h1 { font-size: clamp(2.8rem, 6.5vw, 5.5rem); letter-spacing: -.045em; max-width: 11ch; }
        h1 em { color: var(--gold); }
        .intro p { color: var(--muted); max-width: 43ch; font-size: 1.125rem; margin-block: 1.5rem; }
        .moon-map {
            display: grid;
            place-items: center;
            aspect-ratio: 1;
            border: 1px solid var(--line);
            border-radius: 50% 50% .4rem .4rem;
            background: radial-gradient(circle at 52% 48%, #563b57, var(--plum) 55%, #241a2a 85%);
        }
        .orbit {
            display: grid;
            place-items: center;
            position: relative;
            width: 70%;
            aspect-ratio: 1;
            border: 1px solid #a2847e;
            border-radius: 50%;
        }
        .orbit::before { content: ''; position: absolute; inset: 12%; border: 1px dashed #a2847e; border-radius: 50%; }
        .orbit::after { content: '✦'; position: absolute; color: var(--gold); top: 14%; right: 19%; font-size: clamp(1rem, 3vw, 2rem); }
        .moon { width: 39%; aspect-ratio: 1; border-radius: 50%; rotate: -24deg; box-shadow: inset 1.4rem -.7rem 0 var(--gold); }
        .community { padding-block: 2.7rem 3.5rem; background: #f2e6d3; color: #302138; }
        h2 { font-size: clamp(2rem, 4vw, 3rem); }
        .topics { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; margin: 1.8rem 0 0; padding: 0; list-style: none; }
        .topics li { border-top: 1px solid #ae969d; padding-top: 1rem; }
        h3 { font-size: 1.45rem; }
        .topics p { margin: .55rem 0 0; }
        @media (max-width: 42rem) {
            .hero { grid-template-columns: 1fr; }
            .moon-map { width: min(100%, 22rem); margin-inline: auto; }
            .topics { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="wrap bar">
            <a class="brand" href="{{ url('/') }}"><span aria-hidden="true">☾</span> Coven Social</a>
            <nav aria-label="Primary">
                @auth
                    <a href="{{ route('dashboard') }}">Open dashboard</a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}">Log in</a>
                    @endif
                @endauth
            </nav>
        </div>
    </header>

    <main>
        <section class="wrap hero">
            <div class="intro">
                <h1>Find your <em>circle.</em></h1>
                <p>A community for witches, pagans, and the curious. Ask questions, share what you’re learning, and meet people who share your interests.</p>
                <div class="actions">
                    @auth
                        <a class="button" href="{{ route('dashboard') }}">Go to the community</a>
                    @else
                        @if (Route::has('register'))
                            <a class="button" href="{{ route('register') }}">Create an account</a>
                        @endif
                    @endauth
                    <a class="secondary" href="#community">Explore the community</a>
                </div>
            </div>
            <div class="moon-map" aria-hidden="true">
                <div class="orbit"><div class="moon"></div></div>
            </div>
        </section>

        <section class="community" id="community">
            <div class="wrap">
                <h2>What brings you here?</h2>
                <ul class="topics">
                    <li>
                        <h3>Beginner questions</h3>
                        <p>Ask about unfamiliar terms, traditions, or tools as you find your footing.</p>
                    </li>
                    <li>
                        <h3>Tarot study</h3>
                        <p>Compare interpretations, learn new spreads, and share what you notice in a reading.</p>
                    </li>
                    <li>
                        <h3>Seasonal practice</h3>
                        <p>Talk about the observances, rituals, and traditions that mark the year for you.</p>
                    </li>
                </ul>
            </div>
        </section>
    </main>
</body>
</html>
