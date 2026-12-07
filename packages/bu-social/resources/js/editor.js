import { CATEGORY_ICON, EMOJI } from './emoji.js';

/**
 * The post editor and the formatting bar over it.
 *
 * Posts are stored as a small, fixed set of Markdown (see Markup on the server). The editor is a
 * contenteditable="plaintext-only" element rather than a textarea, because phone keyboards only offer
 * their GIF and sticker pickers in a field that accepts images, and a textarea never does. Its
 * textContent is the Markdown source, exactly what the textarea's value was, and the caret is a pair of
 * offsets into that text. The bar only ever types that syntax into it, it never holds a document of its
 * own. Text goes in through execCommand, which is what keeps the browser's own undo working; it also
 * fires the input event, so the Livewire property and the composer's counter see every change.
 */

const RECENT_KEY = 'bu.emoji.recent';
const RECENT_MAX = 16;
const COLUMNS = 8;

const LINE_KINDS = {
    heading: { marker: /^#{1,6} /, prefix: () => '## ' },
    quote: { marker: /^> ?/, prefix: () => '> ' },
    bullet: { marker: /^[-*+] /, prefix: () => '- ' },
    numbered: { marker: /^\d+\. /, prefix: (n) => `${n}. ` },
};

/** The characters of the editor before a point in it. */
const offsetOf = (field, node, offset) => {
    const range = document.createRange();
    range.setStart(field, 0);
    range.setEnd(node, offset);

    return range.toString().length;
};

/** The point (a text node and an offset in it) that is `offset` characters into the editor. */
const pointAt = (field, offset) => {
    const walker = document.createTreeWalker(field, NodeFilter.SHOW_TEXT);
    let remaining = offset;

    for (let node = walker.nextNode(); node; node = walker.nextNode()) {
        if (remaining <= node.length) {
            return [node, remaining];
        }

        remaining -= node.length;
    }

    return [field, field.childNodes.length];
};

/** The selection as [start, end] offsets into the text; the end of the text when it is not in the editor. */
const selectionOf = (field) => {
    const selection = getSelection();
    const end = field.textContent.length;

    if (!selection.rangeCount || !field.contains(selection.anchorNode) || !field.contains(selection.focusNode)) {
        return [end, end];
    }

    const range = selection.getRangeAt(0);

    return [offsetOf(field, range.startContainer, range.startOffset), offsetOf(field, range.endContainer, range.endOffset)];
};

const select = (field, start, end) => {
    const range = document.createRange();
    range.setStart(...pointAt(field, start));
    range.setEnd(...pointAt(field, end));
    getSelection().removeAllRanges();
    getSelection().addRange(range);
};

/**
 * Replace the selection with text as one edit. In a plaintext-only element insertText turns a newline
 * into a block, so a text of several lines goes in with a line break between its lines.
 */
const type = (text) => {
    if (text === '') {
        return document.execCommand('delete');
    }

    text.split('\n').forEach((line, index) => {
        if (index) {
            document.execCommand('insertLineBreak');
        }

        if (line) {
            document.execCommand('insertText', false, line);
        }
    });
};

export default function registerEditor(Alpine) {
    /**
     * x-plain-editor="'body'": a contenteditable="plaintext-only" element that holds the Markdown of the
     * Livewire property of that name, as wire:model did for the textarea. The property is set as the
     * writer types (deferred, so it is sent with the next action) and the text follows the property when
     * the server changes it, such as being emptied once the post is shared. Text pasted in is plain, and
     * data-max stops the writer going past the length the server allows.
     */
    Alpine.directive('plain-editor', (el, { expression }, { evaluate, effect, cleanup }) => {
        const property = evaluate(expression);
        const wire = evaluate('$wire');
        const max = Number(el.dataset.max);

        // Emptying the editor leaves a stray <br>, which would keep :empty, and so the placeholder, from matching.
        const push = () => {
            if (el.textContent === '') {
                el.replaceChildren();
            }

            wire[property] = el.textContent;
        };
        const onInput = (event) => {
            // An IME is still composing: its half-written text is not the post yet.
            if (!event.isComposing) {
                push();
            }
        };
        const onBeforeInput = (event) => {
            if (!event.inputType.startsWith('insert') || event.isComposing) {
                return;
            }

            const [start, end] = selectionOf(el);
            const room = max - el.textContent.length + (end - start);
            const incoming = event.data ?? event.dataTransfer?.getData('text/plain') ?? '\n';

            if (incoming.length > room) {
                event.preventDefault();

                if (event.inputType === 'insertFromPaste') {
                    type(incoming.slice(0, room));
                }
            }
        };

        el.addEventListener('input', onInput);
        el.addEventListener('compositionend', push);
        el.addEventListener('beforeinput', onBeforeInput);
        cleanup(() => {
            el.removeEventListener('input', onInput);
            el.removeEventListener('compositionend', push);
            el.removeEventListener('beforeinput', onBeforeInput);
        });

        effect(() => {
            const value = wire[property] ?? '';

            if (value !== el.textContent) {
                el.textContent = value;
            }
        });
    });

    /**
     * x-image-drop="'photo'": an image pasted or dropped on this element goes to the Livewire upload
     * property of that name, the same path as the file picker, so it gets the same validation, limits
     * and preview. Keyboard GIF pickers (Gboard and the like) hand their GIF over as a pasted file.
     * Anything that is not an image, such as pasted text, is left alone.
     */
    Alpine.directive('image-drop', (el, { expression }, { evaluate, cleanup }) => {
        const property = evaluate(expression);
        const imageIn = (event) => [...(event.clipboardData ?? event.dataTransfer).files].find((file) => file.type.startsWith('image/'));
        const attach = (event) => {
            const image = imageIn(event);

            if (image) {
                event.preventDefault();
                evaluate('$wire').upload(property, image);
                el.dispatchEvent(new CustomEvent('image-dropped', { bubbles: true }));
            }
        };
        const allowDrop = (event) => {
            if ([...event.dataTransfer.items].some((item) => item.type.startsWith('image/'))) {
                event.preventDefault();
            }
        };

        el.addEventListener('paste', attach);
        el.addEventListener('drop', attach);
        el.addEventListener('dragover', allowDrop);
        cleanup(() => {
            el.removeEventListener('paste', attach);
            el.removeEventListener('drop', attach);
            el.removeEventListener('dragover', allowDrop);
        });
    });

    Alpine.data('buFormatBar', (fieldId) => ({
        field: null,
        mod: /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘' : 'Ctrl',
        open: false,
        dropUp: false,
        category: 'smileys',
        recent: [],
        caret: [0, 0],
        keydown: null,

        init() {
            this.field = document.getElementById(fieldId);

            if (!this.field) {
                throw new Error(`The formatting bar needs an editor with id "${fieldId}".`);
            }

            this.recent = JSON.parse(localStorage.getItem(RECENT_KEY) ?? '[]');
            this.category = this.recent.length ? 'recent' : 'smileys';
            this.keydown = (event) => this.onKeydown(event);
            this.field.addEventListener('keydown', this.keydown);
        },

        destroy() {
            this.field?.removeEventListener('keydown', this.keydown);
        },

        tip(label, key) {
            return key ? `${label} (${this.mod}+${key})` : label;
        },

        // Text ----------------------------------------------------------------

        /** The text and the selection, in the terms a textarea gave: the selection is a pair of offsets into the text. */
        state() {
            const [selectionStart, selectionEnd] = selectionOf(this.field);

            return { selectionStart, selectionEnd, value: this.field.textContent };
        },

        /** Replace a range and select another, as one undoable edit. */
        edit(start, end, text, selectStart, selectEnd) {
            const field = this.field;
            field.focus();
            select(field, start, end);
            type(text);
            select(field, selectStart, selectEnd);
        },

        /** Bold and italic: wrap the selection, or unwrap it when it is already wrapped. */
        wrap(mark, placeholder) {
            const { selectionStart: start, selectionEnd: end, value } = this.state();
            const selected = value.slice(start, end);

            if (start !== end && value.slice(start - mark.length, start) === mark && value.slice(end, end + mark.length) === mark) {
                return this.edit(start - mark.length, end + mark.length, selected, start - mark.length, end - mark.length);
            }

            const text = selected || placeholder;
            this.edit(start, end, mark + text + mark, start + mark.length, start + mark.length + text.length);
        },

        /** Headings, quotes and lists: the same prefix on every line touched, or taken off when all have it. */
        lines(kind) {
            const { marker, prefix } = LINE_KINDS[kind];
            const { selectionStart: start, selectionEnd: end, value } = this.state();
            const from = start === 0 ? 0 : value.lastIndexOf('\n', start - 1) + 1;
            const last = end > start && value[end - 1] === '\n' ? end - 1 : end;
            const next = value.indexOf('\n', last);
            const to = next === -1 ? value.length : next;
            const lines = value.slice(from, to).split('\n');
            // Blank lines between items are left alone, but a lone blank line is where the writer is.
            const several = lines.length > 1;
            const targets = several ? lines.filter((line) => line.trim() !== '') : lines;
            const allMarked = targets.length > 0 && targets.every((line) => marker.test(line));

            let number = 0;
            const result = lines.map((line) => {
                if (several && line.trim() === '') {
                    return line;
                }

                if (allMarked) {
                    return line.replace(marker, '');
                }

                number += 1;

                return prefix(number) + (kind === 'heading' ? line.replace(marker, '') : line);
            }).join('\n');

            // A caret keeps its place in the text; a selection stays selected.
            const caret = start === end ? Math.max(from, start + result.length - (to - from)) : null;
            this.edit(from, to, result, caret ?? from, caret ?? from + result.length);
        },

        link() {
            const { selectionStart: start, selectionEnd: end, value } = this.state();
            const selected = value.slice(start, end);

            if (/^https?:\/\/\S+$/.test(selected)) {
                return this.edit(start, end, `[link](${selected})`, start + 1, start + 5);
            }

            const text = selected || 'link';
            this.edit(start, end, `[${text}](https://)`, start + text.length + 3, start + text.length + 11);
        },

        run(action) {
            const actions = {
                bold: () => this.wrap('**', 'bold'),
                italic: () => this.wrap('_', 'italic'),
                link: () => this.link(),
            };

            (actions[action] ?? (() => this.lines(action)))();
        },

        onKeydown(event) {
            if (event.isComposing) {
                return;
            }

            if (event.ctrlKey || event.metaKey) {
                const action = { b: 'bold', i: 'italic', k: 'link' }[event.key.toLowerCase()];

                if (action && !event.shiftKey && !event.altKey) {
                    event.preventDefault();
                    this.run(action);
                }

                return;
            }

            if (event.key === 'Enter' && !event.shiftKey && !event.altKey) {
                this.continueList(event);
            }
        },

        /** Enter in a list or quote starts the next item; Enter on an empty item ends the list. */
        continueList(event) {
            const { selectionStart: start, selectionEnd: end, value } = this.state();

            if (start !== end) {
                return;
            }

            const from = value.lastIndexOf('\n', start - 1) + 1;
            const match = /^(\s*)([-*+]|\d+\.|>) (.*)$/.exec(value.slice(from, start));

            if (!match) {
                return;
            }

            event.preventDefault();

            if (match[3] === '') {
                return this.edit(from, start, '', from, from);
            }

            const marker = /^\d+\.$/.test(match[2]) ? `${parseInt(match[2], 10) + 1}.` : match[2];
            const text = `\n${match[1]}${marker} `;
            this.edit(start, end, text, start + text.length, start + text.length);
        },

        // Emoji ---------------------------------------------------------------

        get tabs() {
            return [...(this.recent.length ? ['recent'] : []), ...Object.keys(EMOJI)];
        },

        get glyphs() {
            return this.category === 'recent' ? this.recent : EMOJI[this.category];
        },

        tabIcon(key) {
            return key === 'recent' ? '🕘' : CATEGORY_ICON[key];
        },

        toggleEmoji() {
            if (this.open) {
                return this.closeEmoji();
            }

            this.caret = selectionOf(this.field);

            // Open upward when the room below (the visible area, so not under a phone keyboard) is short.
            const below = (window.visualViewport?.height ?? window.innerHeight) - this.$root.getBoundingClientRect().bottom;
            this.dropUp = below < 320 && this.$root.getBoundingClientRect().top > 320;
            this.open = true;
            this.$nextTick(() => this.$refs.grid.querySelector('button')?.focus());
        },

        closeEmoji() {
            this.open = false;
            this.$refs.emojiButton.focus();
        },

        pick(glyph) {
            this.edit(this.caret[0], this.caret[1], glyph, this.caret[0] + glyph.length, this.caret[0] + glyph.length);
            this.recent = [glyph, ...this.recent.filter((item) => item !== glyph)].slice(0, RECENT_MAX);
            localStorage.setItem(RECENT_KEY, JSON.stringify(this.recent));
            this.open = false;
        },

        /** Arrow keys move through the grid the way the grid is drawn. */
        moveInGrid(event) {
            const keys = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -COLUMNS, ArrowDown: COLUMNS };
            const buttons = [...this.$refs.grid.querySelectorAll('button')];
            const index = buttons.indexOf(document.activeElement);

            if (!(event.key in keys) || index === -1) {
                return;
            }

            event.preventDefault();
            buttons[Math.min(buttons.length - 1, Math.max(0, index + keys[event.key]))].focus();
        },
    }));
}
