/**
 * The reaction control on a post. A plain press reacts with the default (the first reaction in the
 * config) or, if the member already has one, takes it back. Hovering with a mouse, or holding a
 * finger down, opens the full set as a row of emoji to pick from.
 *
 * The member's current reaction is read from the component's root element on every use (`$root`: `$el` is whichever child fired the event), never kept here: Livewire
 * re-renders the post and Alpine keeps its state across that, so a copy would go stale.
 */
export const HOVER_OPEN = 450;
export const HOVER_CLOSE = 250;
export const LONG_PRESS = 400;
const MOVE_TOLERANCE = 10;
const EDGE = 8;

export default () => ({
    open: false,
    timer: null,
    press: null,
    suppressClick: false,

    get postId() {
        return this.$root.dataset.post;
    },

    get defaultKey() {
        return this.$root.dataset.default;
    },

    get mine() {
        return this.$root.dataset.mine || null;
    },

    after(delay, callback) {
        clearTimeout(this.timer);
        this.timer = setTimeout(callback, delay);
    },

    pointerEnter(event) {
        if (event.pointerType === 'mouse') {
            this.after(HOVER_OPEN, () => this.show());
        }
    },

    pointerLeave(event) {
        if (event.pointerType === 'mouse') {
            this.after(HOVER_CLOSE, () => this.hide());
        }
    },

    pressStart(event) {
        if (event.pointerType === 'mouse') {
            return;
        }

        this.suppressClick = false;
        this.press = { x: event.clientX, y: event.clientY };
        this.after(LONG_PRESS, () => {
            this.suppressClick = true;
            this.show();
        });
    },

    pressMove(event) {
        if (this.press && Math.hypot(event.clientX - this.press.x, event.clientY - this.press.y) > MOVE_TOLERANCE) {
            this.pressEnd();
        }
    },

    pressEnd() {
        this.press = null;
        clearTimeout(this.timer);
    },

    /** No click follows a cancelled press, so nothing is left to swallow. */
    pressCancel() {
        this.pressEnd();
        this.suppressClick = false;
    },

    click() {
        if (this.suppressClick) {
            this.suppressClick = false;

            return;
        }

        this.hide();
        this.submit(this.mine === null ? this.defaultKey : null);
    },

    choose(key) {
        this.hide();
        this.submit(key === this.mine ? null : key);
    },

    submit(key) {
        this.$wire.react(this.postId, key);
    },

    buttons() {
        return [...this.$refs.picker.querySelectorAll('button')];
    },

    show() {
        clearTimeout(this.timer);
        this.open = true;
        this.$nextTick(() => this.keepOnScreen());
    },

    hide() {
        clearTimeout(this.timer);
        this.open = false;
    },

    /** Slide the row sideways, never past the edge of the screen. */
    keepOnScreen() {
        const picker = this.$refs.picker;

        picker.style.translate = '0px';

        const box = picker.getBoundingClientRect();
        const shift = box.right > window.innerWidth - EDGE
            ? window.innerWidth - EDGE - box.right
            : Math.max(0, EDGE - box.left);

        picker.style.translate = `${shift}px`;
    },

    /** From the keyboard: arrows open the row and land on the current reaction. */
    openWithKeys() {
        this.show();
        this.$nextTick(() => {
            const buttons = this.buttons();

            (buttons.find((button) => button.dataset.key === this.mine) ?? buttons[0]).focus();
        });
    },

    move(step) {
        const buttons = this.buttons();
        const at = buttons.indexOf(document.activeElement);

        buttons[(at + step + buttons.length) % buttons.length].focus();
    },

    focusEdge(last) {
        const buttons = this.buttons();

        buttons[last ? buttons.length - 1 : 0].focus();
    },

    escape() {
        if (this.open) {
            this.hide();
            this.$refs.trigger.focus();
        }
    },

    focusOut(event) {
        if (!this.$root.contains(event.relatedTarget)) {
            this.hide();
        }
    },
});
