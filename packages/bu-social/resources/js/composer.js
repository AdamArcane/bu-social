const draftLifetime = 30 * 60 * 1000;

export default function registerComposer(Alpine) {
    const capacitor = window.Capacitor;
    const native = capacitor?.isNativePlatform?.() ?? false;
    const camera = native && capacitor.isPluginAvailable('Camera') ? capacitor.Plugins.Camera : null;
    let restoredPhoto;
    let receiveRestoredPhoto;

    // Android can recreate the WebView before Alpine mounts the composer.
    if (camera && capacitor.isPluginAvailable('App')) {
        // The app's injected bridge returns a plain handle, so there is no promise to chain on.
        Promise.resolve(capacitor.Plugins.App.addListener('appRestoredResult', (result) => {
            if (result.pluginId === 'Camera' && result.methodName === 'getPhoto') {
                restoredPhoto = result;
                receiveRestoredPhoto?.();
            }
        })).catch(() => {});
    }

    Alpine.data('buComposer', (draftKey, max, photoSize) => ({
        max,
        shared: false,
        busy: false,
        recovering: false,
        cameraReady: false,
        cameraRequest: null,
        attachmentError: null,
        canTakePhoto: Boolean(camera || (!native && navigator.mediaDevices?.getUserMedia && matchMedia('(pointer: coarse)').matches)),

        get open() { return this.$wire.expanded },
        get length() { return this.$wire.body.length },

        init() {
            const draft = this.readDraft();
            if (!draft) {
                return;
            }

            this.recovering = this.busy = true;
            this.$nextTick(async () => {
                if (!this.$el.isConnected) {
                    return;
                }

                try {
                    const html = await this.$wire.restoreAttachmentDraft(draft.body, draft.audience, draft.wish);
                    if (typeof html !== 'string') {
                        throw new Error('Draft unavailable');
                    }
                    this.$refs.body.innerHTML = html;
                    this.$el.scrollIntoView({ block: 'nearest' });
                } catch {
                    this.attachmentError = 'draft';
                    this.recovering = this.busy = false;
                    return;
                }

                this.recovering = this.busy = false;
                if (draft.source === 'camera' && camera) {
                    this.attachmentError = 'restored';
                    receiveRestoredPhoto = () => this.resumeCamera();
                    this.resumeCamera();
                } else {
                    this.attachmentError = 'interrupted';
                    this.clearDraft();
                }
            });
        },

        destroy() {
            receiveRestoredPhoto = undefined;
            this.stopCamera();
        },

        focusComposer() {
            this.$wire.expanded = true;
            this.$nextTick(() => {
                this.$refs.body.focus({ preventScroll: true });
                this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        },

        get draftStorage() {
            // The native WebView's tab session can be lost when Android recreates it.
            return native ? window.localStorage : window.sessionStorage;
        },

        readDraft() {
            try {
                const draft = JSON.parse(this.draftStorage.getItem(draftKey));
                if (draft?.expires > Date.now()) {
                    return draft;
                }
                this.clearDraft();
            } catch {
                // Camera and file selection still work with storage disabled.
            }
            return null;
        },

        saveDraft(source) {
            const { body, audience, wish } = this.$wire;
            try {
                this.draftStorage.setItem(draftKey, JSON.stringify({
                    source, body, audience, wish, expires: Date.now() + draftLifetime,
                }));
            } catch {
                // Camera and file selection still work with storage disabled.
            }
        },

        clearDraft() {
            receiveRestoredPhoto = undefined;
            restoredPhoto = undefined;
            try {
                this.draftStorage.removeItem(draftKey);
            } catch {
                // Storage can be unavailable.
            }
        },

        chooseAttachment() {
            this.attachmentError = null;
            this.clearDraft();
            this.saveDraft('picker');
            this.$refs.attachment.click();
        },

        async takePhoto() {
            this.attachmentError = null;
            if (!camera) {
                this.saveDraft('browser-camera');
                await this.openCamera();
                return;
            }

            this.clearDraft();
            this.saveDraft('camera');
            this.busy = true;
            try {
                const photo = await camera.getPhoto({
                    source: 'CAMERA', resultType: 'base64', quality: 85, correctOrientation: true,
                    width: photoSize, height: photoSize,
                });
                if (this.$el.isConnected) {
                    await this.uploadNativePhoto(photo);
                }
            } catch (error) {
                if (!/cancel/i.test(error?.message ?? '')) {
                    this.attachmentError = 'photo';
                }
            } finally {
                if (this.$el.isConnected) {
                    this.clearDraft();
                }
                this.busy = false;
            }
        },

        async resumeCamera() {
            if (!restoredPhoto || !this.$el.isConnected) {
                return;
            }

            const result = restoredPhoto;
            restoredPhoto = undefined;
            receiveRestoredPhoto = undefined;
            this.attachmentError = null;
            this.busy = true;
            try {
                if (result.success) {
                    await this.uploadNativePhoto(result.data);
                } else if (!/cancel/i.test(result.error?.message ?? '')) {
                    this.attachmentError = 'photo';
                }
            } catch {
                this.attachmentError = 'photo';
            } finally {
                if (this.$el.isConnected) {
                    this.clearDraft();
                }
                this.busy = false;
            }
        },

        uploadNativePhoto(photo) {
            const format = photo.format === 'png' ? 'png' : 'jpeg';
            const bytes = Uint8Array.from(atob(photo.base64String), (byte) => byte.charCodeAt(0));
            if (!bytes.length) {
                throw new Error('Empty camera photo');
            }
            return this.uploadPhoto(new File([bytes], `camera.${format}`, { type: `image/${format}` }));
        },

        async openCamera() {
            const dialog = this.$refs.cameraDialog;
            const preview = this.$refs.cameraPreview;
            const request = this.cameraRequest = Symbol('camera request');
            this.busy = true;
            dialog.showModal();
            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    audio: false,
                });
                if (this.cameraRequest !== request) {
                    stream.getTracks().forEach((track) => track.stop());
                    return;
                }
                preview.srcObject = stream;
                await preview.play();
                if (this.cameraRequest === request) {
                    this.cameraReady = true;
                }
            } catch {
                if (this.cameraRequest === request) {
                    this.attachmentError = 'camera';
                    this.closeCamera();
                }
            }
        },

        stopCamera() {
            const preview = this.$refs.cameraPreview;
            if (preview?.srcObject) {
                preview.srcObject.getTracks().forEach((track) => track.stop());
                preview.srcObject = null;
            }
            this.cameraReady = false;
            this.cameraRequest = null;
        },

        closeCamera() {
            this.stopCamera();
            this.$refs.cameraDialog.close();
            this.clearDraft();
            this.busy = false;
        },

        async captureFrame() {
            const request = this.cameraRequest;
            this.cameraReady = false;
            try {
                const preview = this.$refs.cameraPreview;
                const canvas = document.createElement('canvas');
                const scale = Math.min(1, photoSize / Math.max(preview.videoWidth, preview.videoHeight));
                canvas.width = Math.round(preview.videoWidth * scale);
                canvas.height = Math.round(preview.videoHeight * scale);
                canvas.getContext('2d').drawImage(preview, 0, 0, canvas.width, canvas.height);
                const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
                if (this.cameraRequest !== request) {
                    return;
                }
                this.stopCamera();
                this.$refs.cameraDialog.close();
                if (!blob) {
                    throw new Error('Empty camera frame');
                }
                await this.uploadPhoto(new File([blob], 'camera.jpeg', { type: 'image/jpeg' }));
            } catch {
                this.attachmentError = 'photo';
                this.closeCamera();
            }
            if (this.$el.isConnected) {
                this.clearDraft();
                this.busy = false;
            }
        },

        uploadPhoto(file) {
            return new Promise((resolve, reject) => {
                this.$wire.upload('photo', file, resolve, reject, undefined, reject);
            });
        },
    }));
}
