<?php

use bu\Social\Support\Markup;

beforeEach(fn () => $this->markup = new Markup());

it('renders the small set of formatting a post can use', function () {
    $html = (string) $this->markup->html("Hello **bold** and _italic_\n\n- one\n- two\n\n1. first\n2. second\n\n> a quote\n\n## A heading");

    expect($html)
        ->toContain('<strong>bold</strong>')
        ->toContain('<em>italic</em>')
        ->toContain('<ul>')->toContain('<li>one</li>')
        ->toContain('<ol>')->toContain('<li>first</li>')
        ->toContain('<blockquote>')
        ->toContain('<h3>A heading</h3>');
});

it('draws every heading under the page headings, as h3 or h4', function () {
    $html = (string) $this->markup->html("# One\n\n## Two\n\n### Three\n\n###### Six");

    expect($html)->toContain('<h3>One</h3>')->toContain('<h3>Two</h3>')->toContain('<h4>Three</h4>')->toContain('<h4>Six</h4>')->not->toContain('<h1')->not->toContain('<h2');
});

it('keeps single newlines as line breaks, so plain-text posts read as they always did', function () {
    expect((string) $this->markup->html("first line\nsecond line\n\nnew paragraph"))
        ->toContain("<p>first line<br>\nsecond line</p>")
        ->toContain('<p>new paragraph</p>');
});

it('shows raw html as the text it was typed as', function () {
    $html = (string) $this->markup->html('<script>alert(1)</script> <b>hi</b> <img src=x onerror=alert(1)>');

    expect($html)->not->toContain('<script')->not->toContain('<b>')->not->toContain('<img')
        ->toContain('&lt;script&gt;')->toContain('&lt;b&gt;hi&lt;/b&gt;');
});

it('has no images, code, tables or rules', function () {
    $html = (string) $this->markup->html("![pic](https://example.com/a.png)\n\n`code` and\n\n```\nfenced\n```\n\n    indented\n\n| a | b |\n|---|---|\n| 1 | 2 |\n\n***");

    expect($html)->not->toContain('<img')->not->toContain('<code')->not->toContain('<pre')->not->toContain('<table')->not->toContain('<hr');
});

it('opens links in a new tab as member-written, and never links an unsafe address', function () {
    $html = (string) $this->markup->html('[a friend](https://example.com/page) [bad](javascript:alert(1)) https://bare.example.com/x');

    expect($html)
        ->toContain('href="https://example.com/page"')
        ->toContain('rel="nofollow noopener noreferrer ugc"')
        ->toContain('target="_blank"')
        ->toContain('href="https://bare.example.com/x"')
        ->not->toContain('javascript:');
});

it('reduces writing to its words for previews', function () {
    $plain = $this->markup->plain("## Big news\n\n**Bold** and _soft_ with a [link](https://example.com)\nnext line\n\n- one\n- two\n\n> quoted <b>x</b>");

    expect($plain)->toBe('Big news Bold and soft with a link next line one two quoted <b>x</b>');
});

it('gives nothing for empty writing', function () {
    expect($this->markup->plain("  \n\n "))->toBe('')->and((string) $this->markup->html(''))->toBe('');
});

it('renders the Markdown of every editor round-trip fixture as the HTML the editor is opened with', function () {
    // tests/Js/markdown.test.mjs turns the same HTML back into the same Markdown.
    $fixtures = json_decode((string) file_get_contents(__DIR__.'/../Fixtures/markdown-roundtrip.json'), true, flags: JSON_THROW_ON_ERROR);

    expect($fixtures)->not->toBeEmpty();

    foreach ($fixtures as $fixture) {
        expect((string) $this->markup->html($fixture['markdown']))->toBe($fixture['html'], $fixture['name']);
    }
});
