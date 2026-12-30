import assert from 'node:assert/strict';
import test from 'node:test';
import registerComposer from '../../packages/bu-social/resources/js/composer.js';

const draftKey = 'bu.attachment-draft.1.new';

function mount(t, storage, wire, camera) {
    let onRestoredResult;
    let composer;
    let initialize;
    const store = {
        getItem: (key) => storage.get(key) ?? null,
        setItem: (key, value) => storage.set(key, value),
        removeItem: (key) => storage.delete(key),
    };
    const capacitor = camera && {
        isNativePlatform: () => true,
        isPluginAvailable: () => true,
        Plugins: {
            Camera: camera,
            App: {
                // The bridge the installed app injects returns a plain handle here, not a promise.
                addListener(event, callback) {
                    assert.equal(event, 'appRestoredResult');
                    onRestoredResult = callback;

                    return { remove: async () => {} };
                },
            },
        },
    };
    globalThis.window = { Capacitor: capacitor, localStorage: store, sessionStorage: store };
    t.after(() => { delete globalThis.window; });

    registerComposer({
        data(name, factory) {
            assert.equal(name, 'buComposer');
            composer = Object.assign(factory(draftKey, 5000, 1600), {
                $wire: wire,
                $el: { isConnected: true, scrollIntoView() {} },
                $refs: { body: {} },
                $nextTick(callback) { initialize = callback; },
            });
        },
    });
    composer.init();

    return { composer, initialize, deliverResult: onRestoredResult };
}

test('a native camera result attaches after the app and composer are recreated', async (t) => {
    const storage = new Map();
    const capture = mount(t, storage, { body: 'A **good** day', audience: 'circle', wish: 'listening' }, {
        getPhoto: () => new Promise(() => {}),
    });
    void capture.composer.takePhoto();
    assert.equal(JSON.parse(storage.get(draftKey)).body, 'A **good** day');

    const uploads = [];
    const restored = mount(t, storage, {
        async restoreAttachmentDraft(...args) {
            assert.deepEqual(args, ['A **good** day', 'circle', 'listening']);
            return '<p>A <strong>good</strong> day</p>';
        },
        upload(property, file, finish) {
            uploads.push([property, file]);
            finish();
        },
    }, {});
    restored.deliverResult({ pluginId: 'Share', methodName: 'share', success: true });
    restored.deliverResult({
        pluginId: 'Camera', methodName: 'getPhoto', success: true,
        data: { format: 'jpeg', base64String: 'AQID' },
    });
    await restored.initialize();
    await Promise.resolve();

    assert.equal(restored.composer.$refs.body.innerHTML, '<p>A <strong>good</strong> day</p>');
    assert.equal(uploads.length, 1);
    assert.equal(uploads[0][0], 'photo');
    assert.equal(uploads[0][1].type, 'image/jpeg');
    assert.deepEqual(new Uint8Array(await uploads[0][1].arrayBuffer()), Uint8Array.of(1, 2, 3));
    assert.equal(restored.composer.busy, false);
    assert.equal(storage.has(draftKey), false);
});

test('the browser camera uploads a frame and releases the camera without leaving the composer', async (t) => {
    const storage = new Map();
    const jpeg = new Blob([Uint8Array.of(1, 2, 3)], { type: 'image/jpeg' });
    const stop = t.mock.fn();
    const drawImage = t.mock.fn();
    const canvas = { getContext: () => ({ drawImage }), toBlob: (ready) => ready(jpeg) };
    const previousMediaDevices = Object.getOwnPropertyDescriptor(navigator, 'mediaDevices');
    Object.defineProperty(navigator, 'mediaDevices', {
        configurable: true,
        value: { getUserMedia: async () => ({ getTracks: () => [{ stop }] }) },
    });
    globalThis.matchMedia = () => ({ matches: true });
    globalThis.document = { createElement: () => canvas };
    t.after(() => {
        if (previousMediaDevices) {
            Object.defineProperty(navigator, 'mediaDevices', previousMediaDevices);
        } else {
            delete navigator.mediaDevices;
        }
        delete globalThis.matchMedia;
        delete globalThis.document;
    });

    const upload = t.mock.fn((property, file, finish) => finish());
    const { composer } = mount(t, storage, { body: 'My photo', audience: 'friends', wish: null, upload });
    const dialog = {
        open: false,
        showModal() { this.open = true; },
        close() { this.open = false; },
    };
    const preview = { videoWidth: 4000, videoHeight: 3000, async play() {} };
    Object.assign(composer.$refs, { cameraDialog: dialog, cameraPreview: preview });

    assert.equal(composer.canTakePhoto, true);
    await composer.takePhoto();
    assert.equal(dialog.open, true);
    assert.equal(composer.cameraReady, true);
    await composer.captureFrame();

    assert.equal(dialog.open, false);
    assert.equal(stop.mock.callCount(), 1);
    assert.deepEqual(drawImage.mock.calls[0].arguments, [preview, 0, 0, 1600, 1200]);
    assert.equal(upload.mock.callCount(), 1);
    const [property, file] = upload.mock.calls[0].arguments;
    assert.equal(property, 'photo');
    assert.equal(file.type, 'image/jpeg');
    assert.equal(composer.$wire.body, 'My photo');
    assert.equal(composer.busy, false);
    assert.equal(storage.has(draftKey), false);
});
