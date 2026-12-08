import assert from 'node:assert/strict';
import { afterEach, beforeEach, mock, test } from 'node:test';
import reactionPicker, { HOVER_CLOSE, HOVER_OPEN, LONG_PRESS } from '../../packages/bu-social/resources/js/reactions.js';

let picker;
let sent;

const picked = (mine = '') => {
    sent = [];
    picker = reactionPicker();
    picker.$root = { dataset: { post: 'p1', default: 'like', mine }, contains: (node) => node === 'inside' };
    picker.$wire = { react: (...args) => sent.push(args) };
    picker.$refs = { picker: { style: {}, getBoundingClientRect: () => ({ left: 20, right: 300 }) }, trigger: { focus: mock.fn() } };
    picker.$nextTick = (callback) => callback();
    globalThis.window = { innerWidth: 390 };
};

beforeEach(() => {
    mock.timers.enable({ apis: ['setTimeout'] });
    picked();
});

afterEach(() => mock.timers.reset());

const touch = { pointerType: 'touch', clientX: 10, clientY: 10 };
const mouse = { pointerType: 'mouse' };

test('a plain press likes, and a press on an existing reaction takes it back', () => {
    picker.click();
    assert.deepEqual(sent, [['p1', 'like']]);

    picked('hug');
    picker.click();
    assert.deepEqual(sent, [['p1', null]]);
});

test('hovering with a mouse opens the row after a pause and closes it after a grace period', () => {
    picker.pointerEnter(mouse);
    mock.timers.tick(HOVER_OPEN - 1);
    assert.equal(picker.open, false);
    mock.timers.tick(1);
    assert.equal(picker.open, true);

    picker.pointerLeave(mouse);
    mock.timers.tick(HOVER_CLOSE);
    assert.equal(picker.open, false);
});

test('passing over a touch screen never opens it by hover', () => {
    picker.pointerEnter(touch);
    mock.timers.tick(HOVER_OPEN * 2);
    assert.equal(picker.open, false);
});

test('a long press opens the row and the click that ends it is swallowed', () => {
    picker.pressStart(touch);
    mock.timers.tick(LONG_PRESS);
    assert.equal(picker.open, true);

    picker.pressEnd();
    picker.click();
    assert.deepEqual(sent, []);

    picker.click();
    assert.deepEqual(sent, [['p1', 'like']]);
});

test('a short press, or one that slides away, is just a tap', () => {
    picker.pressStart(touch);
    mock.timers.tick(LONG_PRESS - 1);
    picker.pressEnd();
    mock.timers.tick(LONG_PRESS);
    assert.equal(picker.open, false);

    picker.pressStart(touch);
    picker.pressMove({ clientX: 40, clientY: 10 });
    mock.timers.tick(LONG_PRESS);
    assert.equal(picker.open, false);
});

test('a cancelled long press leaves nothing to swallow', () => {
    picker.pressStart(touch);
    mock.timers.tick(LONG_PRESS);
    picker.pressCancel();
    picker.click();
    assert.deepEqual(sent, [['p1', 'like']]);
});

test('choosing closes the row, sets that reaction, and choosing your own takes it back', () => {
    picker.show();
    picker.choose('hug');
    assert.equal(picker.open, false);
    assert.deepEqual(sent, [['p1', 'hug']]);

    picked('hug');
    picker.choose('hug');
    assert.deepEqual(sent, [['p1', null]]);
});

test('the row slides back on screen at either edge', () => {
    picker.show();
    assert.equal(picker.$refs.picker.style.translate, '0px');

    picker.$refs.picker.getBoundingClientRect = () => ({ left: 100, right: 420 });
    picker.keepOnScreen();
    assert.equal(picker.$refs.picker.style.translate, '-38px');

    picker.$refs.picker.getBoundingClientRect = () => ({ left: -30, right: 250 });
    picker.keepOnScreen();
    assert.equal(picker.$refs.picker.style.translate, '38px');
});

test('escape closes an open row and returns focus; focus leaving the control closes it', () => {
    picker.escape();
    assert.equal(picker.$refs.trigger.focus.mock.callCount(), 0);

    picker.show();
    picker.escape();
    assert.equal(picker.open, false);
    assert.equal(picker.$refs.trigger.focus.mock.callCount(), 1);

    picker.show();
    picker.focusOut({ relatedTarget: 'inside' });
    assert.equal(picker.open, true);
    picker.focusOut({ relatedTarget: 'outside' });
    assert.equal(picker.open, false);
});
