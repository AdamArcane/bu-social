import { CATEGORY_ICON, EMOJI } from './emoji.js';
import { toMarkdown } from './markdown.js';

/**
 * The post editor and the formatting bar over it.
 *
 * Posts are stored as a small, fixed set of Markdown (see Markup on the server), but a writer never
 * sees it. The editor is a contenteditable that shows the formatting itself: paragraphs, bold, italic,
 * links, bulleted and numbered lists and quotes. The browser does the editing, through execCommand,
 * which is what keeps its own undo working, and every change is turned back into Markdown (markdown.js)
 * and set on the Livewire property. The server renders the saved Markdown into the editor when it
 * opens, and renders it again for readers, so a saved post looks as it did while it was written.
 * It is contenteditable rather than a textarea because phone keyboards only offer their GIF and
 * sticker pickers in a field that accepts images, and a textarea never does.
 */

const RECENT_KEY = 'bu.emoji.recent';
const RECENT_MAX = 16;
const COLUMNS = 8;

const exec = (command, value) => document.execCommand(command, false, value);

const rangeIn = (field) => {
    const selection = getSelection();

    return selection.rangeCount && field.contains(selection.anchorNode) ? selection.getRangeAt(0) : null;
};

const elementAt = (node) => (node.nodeType === 3 ? node.parentElement : node);

const select = (node, start, end) => {
    const range = document.createRange();
    range.setStart(node, start);
    range.setEnd(node, end);
    getSelection().removeAllRanges();
    getSelection().addRange(range);
};

/** An empty editor has no paragraph for the browser to continue, so the first edit gets one to start in. */
const ensureParagraph = (field) => {
    if (field.firstChild !== null) {
        return;
    }

    const paragraph = document.createElement('div');
    paragraph.append(document.createElement('br'));
    field.append(paragraph);
    select(paragraph, 0, 0);
};

/** Plain text into the document: a blank line starts a paragraph, a single newline is a line break. */
const insertPlain = (text) => {
    text.replace(/\r\n?/g, '\n').split(/\n{2,}/).forEach((paragraph, index) => {
        if (index) {
            exec('insertParagraph');
        }

        paragraph.split('\n').forEach((line, row) => {
            if (row) {
                exec('insertLineBreak');
            }

            if (line) {
                exec('insertText', line);
            }
        });
    });
};

/** A quote is the block the caret is in, wrapped; in a quote already, it is unwrapped. */
const toggleQuote = (field) => {
    const range = rangeIn(field);

    if (range && elementAt(range.startContainer).closest('blockquote')) {
        exec('outdent');
    } else {
        exec('formatBlock', 'blockquote');
    }
};

/** What typing at the start of a line turns into, the way Markdown would have been written. */
const BLOCK_RULES = [
    [/^[-*+]\s$/, () => exec('insertUnorderedList')],
    [/^1\.\s$/, () => exec('insertOrderedList')],
    [/^>\s$/, (field) => toggleQuote(field)],
];

const BOLD = /(^|[^*])\*\*([^*\s](?:[^*]*[^*\s])?)\*\*$/;
const ITALIC = /(^|[^*])\*([^*\s](?:[^*]*[^*\s])?)\*$/;

/** "- ", "1. " and "> " at the very start of a line become a list or a quote. */
const applyBlockRule = (field, node, offset) => {
    const parent = node.parentNode;
    const previous = node.previousSibling;
    const startsParagraph = (previous === null || /^(UL|OL|BLOCKQUOTE|P|DIV|BR)$/.test(previous.nodeName)) && (parent === field || /^(P|DIV)$/.test(parent.nodeName)) && !parent.closest('li, blockquote');
    const rule = startsParagraph && BLOCK_RULES.find(([pattern]) => pattern.test(node.data.slice(0, offset)));

    if (rule) {
        select(node, 0, offset);
        exec('delete');
        rule[1](field);
    }
};

/** Closing a **bold** or *italic* pair swaps the asterisks for the formatting, and typing carries on plain. */
const applyInlineRule = (node, offset) => {
    const before = node.data.slice(0, offset);
    const [match, command] = [[BOLD, 'bold'], [ITALIC, 'italic']].map(([pattern, name]) => [pattern.exec(before), name]).find(([found]) => found) ?? [];

    if (!match) {
        return;
    }

    select(node, match.index + match[1].length, offset);
    exec('insertText', match[2]);

    const { anchorNode, anchorOffset } = getSelection();
    select(anchorNode, anchorOffset - match[2].length, anchorOffset);
    exec(command);
    getSelection().collapseToEnd();

    if (document.queryCommandState(command)) {
        exec(command);
    }
};

export default function registerEditor(Alpine) {
    exec('defaultParagraphSeparator', 'div');

    /**
     * x-rich-editor="'body'": a contenteditable that shows the Markdown of the Livewire property of
     * that name as formatting, and writes the Markdown back as the writer types (deferred, so it is
     * sent with the next action). It opens with the server's rendering of the property, and is emptied
     * when the server empties the property, such as once the post is shared. Whatever is pasted or
     * dropped goes in as plain text, so markup cannot reach the page, and data-max stops the writer
     * going past the length the server allows.
     */
    Alpine.directive('rich-editor', (el, { expression }, { evaluate, effect, cleanup }) => {
        const property = evaluate(expression);
        const wire = evaluate('$wire');
        const max = Number(el.dataset.max);
        let applyingRule = false;

        const push = () => {
            // Emptying the editor leaves a stray <br>, which would keep :empty, and so the placeholder, from matching.
            if (el.textContent === '' && !el.querySelector('li, blockquote')) {
                el.replaceChildren();
            }

            wire[property] = toMarkdown(el);
            el.dispatchEvent(new CustomEvent('editor-changed'));
        };
        const room = () => max - wire[property].length + (rangeIn(el)?.toString().length ?? 0);
        const applyRules = () => {
            const selection = getSelection();
            const node = selection.anchorNode;

            if (applyingRule || !selection.isCollapsed || node?.nodeType !== 3 || !el.contains(node)) {
                return;
            }

            const typed = node.data[selection.anchorOffset - 1];
            applyingRule = true;

            if (typed === '*') {
                applyInlineRule(node, selection.anchorOffset);
            } else if (/\s/.test(typed ?? '')) {
                applyBlockRule(el, node, selection.anchorOffset);
            }

            applyingRule = false;
        };
        const onInput = (event) => {
            // An IME is still composing: its half-written text is not the post yet.
            if (!event.isComposing) {
                applyRules();
                push();
            }
        };
        const onCompositionEnd = () => {
            applyRules();
            push();
        };
        const onBeforeInput = (event) => {
            ensureParagraph(el);

            if (event.isComposing) {
                return;
            }

            // Pasted and dropped content arrives as a data transfer: only its text goes in.
            if (event.dataTransfer) {
                event.preventDefault();
                insertPlain(event.dataTransfer.getData('text/plain').slice(0, Math.max(0, room())));
            } else if (event.inputType === 'insertText' && event.data.length > room()) {
                event.preventDefault();
            }
        };
        const onPaste = (event) => {
            const clipboard = event.clipboardData;
            if (event.defaultPrevented || !clipboard || clipboard.files.length) {
                return;
            }

            event.preventDefault();
            ensureParagraph(el);

            const text = clipboard.getData('text/plain');
            const available = Math.max(0, room());
            insertPlain(text.slice(0, available));
            push();

            const url = text.trim();
            if (el.hasAttribute('data-preview-links') && text.length <= available
                && url.length <= 2048 && /^https?:\/\/[^\s]+$/i.test(url)) {
                wire.attachExternalLink(url);
            }
        };

        const onKeydown = (event) => {
            if (event.key !== 'Enter' || event.shiftKey || event.altKey || event.isComposing) {
                return;
            }

            // Enter on an empty line of a quote leaves the quote, as it does for a list.
            const range = rangeIn(el);
            const quote = range?.collapsed && elementAt(range.startContainer).closest('blockquote');

            if (quote && elementAt(range.startContainer).closest('p, div, blockquote').textContent === '') {
                event.preventDefault();
                exec('outdent');
            }
        };

        el.addEventListener('input', onInput);
        el.addEventListener('compositionend', onCompositionEnd);
        el.addEventListener('beforeinput', onBeforeInput);
        el.addEventListener('paste', onPaste);
        el.addEventListener('keydown', onKeydown);
        cleanup(() => {
            el.removeEventListener('input', onInput);
            el.removeEventListener('compositionend', onCompositionEnd);
            el.removeEventListener('beforeinput', onBeforeInput);
            el.removeEventListener('paste', onPaste);
            el.removeEventListener('keydown', onKeydown);
        });

        effect(() => {
            if (wire[property] === '' && toMarkdown(el) !== '') {
                el.replaceChildren();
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
        active: {},
        range: null,
        linkOpen: false,
        linkExists: false,
        linkInvalid: false,
        url: '',
        open: false,
        dropUp: false,
        category: 'smileys',
        recent: [],
        touch: null,
        focused: false,
        docked: false,
        dockedHeight: 0,
        keyboardHeight: 0,
        listeners: [],

        init() {
            this.field = document.getElementById(fieldId);

            if (!this.field) {
                throw new Error(`The formatting bar needs an editor with id "${fieldId}".`);
            }

            this.recent = JSON.parse(localStorage.getItem(RECENT_KEY) ?? '[]');
            this.category = this.recent.length ? 'recent' : 'smileys';
            this.touch = matchMedia('(pointer: coarse)');

            const viewport = window.visualViewport;
            this.listeners = [
                [this.field, 'keydown', (event) => this.onKeydown(event)],
                [document, 'selectionchange', () => this.refresh()],
                [document, 'focusin', (event) => this.focus(event.target)],
                [document, 'focusout', (event) => this.focus(event.relatedTarget)],
                [viewport, 'resize', () => this.dock()],
                [viewport, 'scroll', () => this.dock()],
            ];
            this.listeners.forEach(([target, name, handler]) => target.addEventListener(name, handler));
        },

        destroy() {
            this.listeners.forEach(([target, name, handler]) => target.removeEventListener(name, handler));
        },

        tip(label, key) {
            return key ? `${label} (${this.mod}+${key})` : label;
        },

        // Docking -------------------------------------------------------------

        /** The bar is "in use" while focus is in the editor or in the bar itself. */
        focus(target) {
            this.focused = !!target && (this.field.contains(target) || this.$root.contains(target));
            this.dock();
        },

        /**
         * On a phone the keyboard covers the bottom of the page, and the bar over the text can be
         * scrolled out of sight. While the writer is typing it is docked to the bottom of what is
         * still visible, just above the keyboard; the visual viewport says where that is.
         */
        dock() {
            const dock = this.focused && this.touch.matches;

            if (dock && !this.docked) {
                this.dockedHeight = this.$refs.bar.offsetHeight;
            }

            this.docked = dock;
            this.keyboardHeight = Math.max(0, window.innerHeight - visualViewport.height - visualViewport.offsetTop);
        },

        // Formatting ----------------------------------------------------------

        /** Which formats the caret is in, for the buttons that show it. */
        refresh() {
            const range = rangeIn(this.field);

            if (!range) {
                return;
            }

            const element = elementAt(range.startContainer);
            this.active = {
                bold: document.queryCommandState('bold'),
                italic: document.queryCommandState('italic'),
                bullet: document.queryCommandState('insertUnorderedList'),
                numbered: document.queryCommandState('insertOrderedList'),
                quote: !!element.closest('blockquote'),
                link: !!element.closest('a'),
            };
        },

        run(action) {
            this.field.focus();
            ensureParagraph(this.field);

            const actions = {
                bold: () => exec('bold'),
                italic: () => exec('italic'),
                bullet: () => exec('insertUnorderedList'),
                numbered: () => exec('insertOrderedList'),
                quote: () => toggleQuote(this.field),
                link: () => this.openLink(),
            };

            actions[action]();
            this.refresh();
        },

        onKeydown(event) {
            if (event.isComposing || !(event.ctrlKey || event.metaKey) || event.shiftKey || event.altKey) {
                return;
            }

            const action = { b: 'bold', i: 'italic', k: 'link' }[event.key.toLowerCase()];

            if (action) {
                event.preventDefault();
                this.run(action);
            }
        },

        // Links ---------------------------------------------------------------

        /** The selection as it was in the editor, which is lost while the address is typed. */
        keepRange() {
            this.range = rangeIn(this.field)?.cloneRange() ?? this.range;
        },

        restoreRange() {
            this.field.focus();

            if (!this.range) {
                this.range = document.createRange();
                this.range.selectNodeContents(this.field);
                this.range.collapse(false);
            }

            getSelection().removeAllRanges();
            getSelection().addRange(this.range);
        },

        /** A link asks for its address; a caret in an existing link edits that link as a whole. */
        openLink() {
            this.keepRange();

            const anchor = this.range && elementAt(this.range.startContainer).closest('a');

            if (anchor) {
                this.range = document.createRange();
                this.range.selectNodeContents(anchor);
            }

            this.linkExists = !!anchor;
            this.url = anchor?.getAttribute('href') ?? '';
            this.linkInvalid = false;
            this.linkOpen = true;
            this.$nextTick(() => this.$refs.url.focus());
        },

        closeLink() {
            this.linkOpen = false;
            this.restoreRange();
        },

        applyLink() {
            const typed = this.url.trim();
            const href = /^[a-z][a-z\d+.-]*:/i.test(typed) ? typed : `https://${typed}`;

            this.linkInvalid = !/^https?:\/\/[^\s/$.?#]\S*$/i.test(href);

            if (this.linkInvalid) {
                return;
            }

            this.linkOpen = false;
            this.restoreRange();

            // With nothing selected, the address is the text of the link.
            if (this.range.collapsed) {
                exec('insertText', href);
                const { anchorNode, anchorOffset } = getSelection();
                select(anchorNode, anchorOffset - href.length, anchorOffset);
            }

            exec('createLink', href);
            getSelection().collapseToEnd();
            this.refresh();
        },

        removeLink() {
            this.linkOpen = false;
            this.restoreRange();
            exec('unlink');
            this.refresh();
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

            this.keepRange();

            // Open upward when the room below (the visible area, so not under a phone keyboard) is short.
            const bar = this.$refs.bar.getBoundingClientRect();
            const below = visualViewport.offsetTop + visualViewport.height - bar.bottom;
            this.dropUp = below < 320 && bar.top > 320;
            this.open = true;
            this.$nextTick(() => this.$refs.grid.querySelector('button')?.focus());
        },

        closeEmoji() {
            this.open = false;
            this.$refs.emojiButton.focus();
        },

        pick(glyph) {
            this.restoreRange();
            exec('insertText', glyph);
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
