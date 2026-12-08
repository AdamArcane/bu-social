import { readFileSync } from 'node:fs';
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { toMarkdown } from '../../packages/bu-social/resources/js/markdown.js';
import { parse } from './dom.mjs';

const markdownOf = (html) => toMarkdown(parse(html));

const fixtures = JSON.parse(readFileSync(new URL('../Fixtures/markdown-roundtrip.json', import.meta.url)));

// The same fixtures are checked in PHP (MarkupTest): there the Markdown renders to exactly this HTML,
// here the HTML is turned back into exactly this Markdown, so a post survives being opened and saved.
for (const { name, markdown, html } of fixtures) {
    test(`round trip: ${name}`, () => {
        assert.equal(markdownOf(html), markdown);
    });
}

// The shapes a browser's own editing leaves behind, which the server never renders.
const edited = {
    'text typed straight into the editor': ['hello there', 'hello there'],
    'text, then a paragraph': ['one<p>two</p>', 'one\n\ntwo'],
    'divs for paragraphs': ['<div>one</div><div>two</div>', 'one\n\ntwo'],
    'b and i for bold and italic': ['<b>bold</b> and <i>italic</i>', '**bold** and _italic_'],
    'non-breaking spaces': ['a&nbsp;&nbsp;b', 'a b'],
    'a stray <br> closing a paragraph': ['<p>one<br></p>', 'one'],
    'empty paragraphs': ['<p>one</p><p><br></p><p><br></p><p>two</p>', 'one\n\ntwo'],
    'an empty editor': ['<p><br></p>', ''],
    'an empty list': ['<ul><li><br></li></ul>', ''],
    'a quote written in a bare block': ['<blockquote>quoted</blockquote>', '> quoted'],
    'spaces inside bold move outside it': ['a <b>bold </b>b', 'a **bold** b'],
    'bold with nothing in it': ['a<b> </b>b', 'a b'],
    'a link with a different text': ['<a href="https://example.com/a_b">here</a>', '[here](https://example.com/a_b)'],
    'a link address with brackets': ['<a href="https://example.com/a(b)">here</a>', '[here](https://example.com/a%28b%29)'],
    'a link with nothing in it': ['<a href="https://example.com"></a>', ''],
    'a bare address that is also its text': ['<a href="https://example.com/a_b">https://example.com/a_b</a>', 'https://example.com/a_b'],
    'a double line break': ['<p>one<br><br>two</p>', 'one\n\ntwo'],
    'a list with an empty item': ['<ul><li>one</li><li><br></li><li>two</li></ul>', '- one\n- two'],
    'a list followed by a paragraph': ['<ul><li>one</li></ul><p>after</p>', '- one\n\nafter'],
    'a list item with a line break': ['<ul><li>one<br>more</li></ul>', '- one\n  more'],
    'markdown that was pasted as text': ['**not bold** and `code` and # tag', '\\*\\*not bold\\*\\* and `code` and # tag'],
    'a hashtag is not a heading': ['<p>#tag</p>', '#tag'],
    'a rule written as dashes': ['<p>one<br>---</p>', 'one\n\\---'],
};

for (const [name, [html, markdown]] of Object.entries(edited)) {
    test(`editing: ${name}`, () => {
        assert.equal(markdownOf(html), markdown);
    });
}

test('italic is _ unless it touches a letter', () => {
    assert.equal(markdownOf('<p>a <em>b</em>.</p>'), 'a _b_.');
    assert.equal(markdownOf('<p>a<em>b</em> c</p>'), 'a*b* c');
    assert.equal(markdownOf('<p><strong>a</strong><em>b</em></p>'), '**a**_b_');
});
