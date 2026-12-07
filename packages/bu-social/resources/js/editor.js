import { CATEGORY_ICON, EMOJI } from './emoji.js';

/**
 * The formatting bar over a post textarea.
 *
 * Posts are stored as a small, fixed set of Markdown (see Markup on the server): the bar only ever
 * types that syntax into the textarea, it never holds a document of its own. Text goes in through
 * execCommand("insertText"), which is what keeps the browser's own undo working; it also fires the
 * input event, so wire:model and the composer's counter see every change.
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

export default function registerEditor(Alpine) {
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
                throw new Error(`The formatting bar needs a textarea with id "${fieldId}".`);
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

        /** Replace a range and select another, as one undoable edit. */
        edit(start, end, text, selectStart, selectEnd) {
            const field = this.field;
            field.focus();
            field.setSelectionRange(start, end);
            document.execCommand(text === '' ? 'delete' : 'insertText', false, text);
            field.setSelectionRange(selectStart, selectEnd);
        },

        /** Bold and italic: wrap the selection, or unwrap it when it is already wrapped. */
        wrap(mark, placeholder) {
            const { selectionStart: start, selectionEnd: end, value } = this.field;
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
            const { selectionStart: start, selectionEnd: end, value } = this.field;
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
            const { selectionStart: start, selectionEnd: end, value } = this.field;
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
            const { selectionStart: start, selectionEnd: end, value } = this.field;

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

            this.caret = [this.field.selectionStart, this.field.selectionEnd];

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
