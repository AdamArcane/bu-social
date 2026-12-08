/**
 * The editor's document as the restricted Markdown the server stores (see Markup on the server).
 *
 * The editor shows formatting, never syntax: its DOM is paragraphs, bold, italic, links, bulleted and
 * numbered lists and quotes, and this turns that DOM back into the Markdown that is saved. The server
 * turns the Markdown into the page a reader sees, so what the writer saw and what is shown are made
 * from the same words. Anything the editor cannot make is simply not looked for, and text that only
 * looks like syntax is escaped, so it stays the plain text the writer typed.
 *
 * It reads nothing but nodeType, nodeName, data, childNodes, getAttribute and textContent, so it runs
 * against a browser DOM and against the small tree the tests parse fixtures into.
 */

const BLOCK = /^(P|DIV|UL|OL|LI|BLOCKQUOTE|H[1-6])$/;
const WORD = /[\p{L}\p{N}]/u;
// Private-use characters that stand for an italic's edges until its neighbours are known.
const OPEN = '';
const CLOSE = '';

const isElement = (node) => node.nodeType === 1;
const isBlock = (node) => isElement(node) && BLOCK.test(node.nodeName);

/** `_` between two letters is not syntax, so it stays as typed (snake_case). */
const escapeText = (text) => text
    .replace(/[]/g, '')
    .replace(/[\\*[\]<]/g, '\\$&')
    .replace(/_/g, (char, offset, all) => (WORD.test(all[offset - 1] ?? '') && WORD.test(all[offset + 1] ?? '') ? char : `\\${char}`))
    .replace(/&(?=#?\w+;)/g, '\\&');

/** A line that begins like a list, a quote or a heading would become one, so its first character is escaped. */
const escapeLineStart = (line) => line
    .replace(/^(#{1,6}(?=\s|$)|>|[-+](?=[\s-]|$)|=+(?=\s*$))/, '\\$1')
    .replace(/^(\d+)([.)])(?=\s|$)/, '$1\\$2');

/** Marks go tight against the words, with any space the writer selected left outside them. */
const mark = (open, close, inner) => {
    const [, lead, core, trail] = /^(\s*)([\s\S]*?)(\s*)$/.exec(inner);

    return core ? lead + open + core + close + trail : inner;
};

const encodeUrl = (url) => url.replace(/[\s()<>]/g, (char) => `%${char.charCodeAt(0).toString(16).toUpperCase().padStart(2, '0')}`);

const link = (node) => {
    const inner = inline(node.childNodes);
    const href = node.getAttribute('href') ?? '';

    if (inner.trim() === '') {
        return inner;
    }

    // A web address written out in full is already a link wherever it is shown.
    return node.textContent === href && /^https?:\/\/\S+$/.test(href) ? href : `[${inner}](${encodeUrl(href)})`;
};

const inlineNode = (node) => {
    if (node.nodeType === 3) {
        return escapeText(node.data.replace(/[ \t\n\r\f ]+/g, ' '));
    }

    switch (isElement(node) ? node.nodeName : '') {
        case '': return '';
        case 'BR': return '\n';
        case 'STRONG':
        case 'B': return mark('**', '**', inline(node.childNodes));
        case 'EM':
        case 'I': return mark(OPEN, CLOSE, inline(node.childNodes).replace(/[]/g, ''));
        case 'A': return link(node);
        default: return inline(node.childNodes);
    }
};

const inline = (nodes) => [...nodes].map(inlineNode).join('');

/** Italic is `_`, except against a letter or digit, where only `*` is read as italic. */
const resolveItalics = (text) => text.replace(/([\s\S]*?)/g, (match, inner, offset, all) => {
    const touchesWord = WORD.test(all[offset - 1] ?? '') || WORD.test(all[offset + match.length] ?? '');
    const char = touchesWord ? '*' : '_';

    return char + inner + char;
});

/** The words of one paragraph, a line break for each <br>. Blank when there are none. */
const paragraph = (nodes) => {
    const lines = resolveItalics(inline(nodes)).split('\n').map((line) => line.trim());

    while (lines.length && lines[0] === '') {
        lines.shift();
    }

    while (lines.length && lines[lines.length - 1] === '') {
        lines.pop();
    }

    return lines.map(escapeLineStart).join('\n');
};

/** The Markdown blocks of an element's children; loose text and inline elements between blocks make a paragraph. */
const blocks = (parent) => {
    const out = [];
    let run = [];
    const flush = () => {
        const text = paragraph(run);

        if (text !== '') {
            out.push(text);
        }

        run = [];
    };

    for (const node of parent.childNodes) {
        if (isBlock(node)) {
            flush();
            out.push(...block(node));
        } else {
            run.push(node);
        }
    }

    flush();

    return out;
};

const list = (node) => {
    const ordered = node.nodeName === 'OL';
    const start = Number(node.getAttribute('start') ?? 1) || 1;
    const items = [...node.childNodes]
        .filter((child) => child.nodeName === 'LI')
        .map((item) => blocks(item).join('\n'))
        .filter((body) => body !== '')
        .map((body, index) => {
            const marker = ordered ? `${start + index}. ` : '- ';
            const indent = ' '.repeat(marker.length);

            return marker + body.split('\n').map((line, row) => (row && line ? indent + line : line)).join('\n');
        });

    return items.length ? [items.join('\n')] : [];
};

const quote = (node) => {
    const inner = blocks(node).join('\n\n');

    return inner === '' ? [] : [inner.split('\n').map((line) => (line ? `> ${line}` : '>')).join('\n')];
};

/** A heading can only come from an older post; it is kept as one, as the two sizes the page draws. */
const heading = (node) => {
    const text = paragraph(node.childNodes).replace(/\n/g, ' ');

    return text === '' ? [] : [`${Number(node.nodeName[1]) <= 3 ? '##' : '###'} ${text}`];
};

const block = (node) => {
    if (node.nodeName === 'UL' || node.nodeName === 'OL') {
        return list(node);
    }

    if (node.nodeName === 'BLOCKQUOTE') {
        return quote(node);
    }

    return /^H[1-6]$/.test(node.nodeName) ? heading(node) : blocks(node);
};

/** The Markdown of the editor, or of any element holding its paragraphs, lists and quotes. */
export const toMarkdown = (root) => blocks(root).join('\n\n');
