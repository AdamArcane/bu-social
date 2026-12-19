import registerEditor from './editor.js';
import registerComposer from './composer.js';
import reactions from './reactions.js';

/**
 * Live updates for the bu shell.
 *
 * The server's word is final: a websocket nudge only says "something changed for you", and the
 * page then asks the server, which applies the usual permission, block and mute rules. Polling is
 * the baseline and always works; while the websocket is connected it slows to a safety net.
 *
 * Nothing here pings, pops up or makes sound. Checks only run while the tab is visible.
 */
// The installed app. Chrome and Edge offer install once, early, so the offer is kept here until the
// account menu asks for it. Safari has no such event; the menu explains Add to Home Screen instead.
let installOffer = null;

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installOffer = event;
    window.dispatchEvent(new CustomEvent('bu-install-changed'));
});

window.addEventListener('appinstalled', () => {
    installOffer = null;
    window.dispatchEvent(new CustomEvent('bu-install-changed'));
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }));
}

function urlBase64ToBytes(value) {
    const padded = (value + '='.repeat((4 - (value.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');

    return Uint8Array.from(atob(padded), (character) => character.charCodeAt(0));
}

const state = {
    config: null,
    echo: null,
    connecting: false,
    connected: false,
};

function readConfig() {
    const meta = document.querySelector('meta[name="bu-live"]');

    if (!meta) {
        return null;
    }

    try {
        return JSON.parse(meta.content);
    } catch {
        return null;
    }
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function isOn() {
    return Boolean(state.config?.enabled);
}

function store() {
    return window.Alpine?.store('buLive');
}

function publishState() {
    const live = store();

    if (live) {
        live.available = Boolean(state.config);
        live.enabled = isOn();
        live.connected = state.connected;
    }

    window.dispatchEvent(new CustomEvent('bu-live-state', { detail: { enabled: isOn(), connected: state.connected } }));
}

function setConnected(connected) {
    if (state.connected !== connected) {
        state.connected = connected;
        publishState();
    }
}

async function connect() {
    const socket = state.config?.socket;

    if (!isOn() || !socket || state.echo || state.connecting) {
        return;
    }

    state.connecting = true;

    try {
        // Loaded only when a websocket is configured, so polling-only sites never download it.
        const [{ default: Echo }, { default: Pusher }] = await Promise.all([import('laravel-echo'), import('pusher-js')]);

        // Switched off, or a different member, while the client was loading.
        if (!isOn() || state.config?.socket?.channel !== socket.channel) {
            return;
        }

        window.Pusher = Pusher;

        const secure = window.location.protocol === 'https:';
        const port = Number(window.location.port) || (secure ? 443 : 80);

        state.echo = new Echo({
            broadcaster: 'reverb',
            key: socket.key,
            wsHost: window.location.hostname,
            wsPort: port,
            wssPort: port,
            wsPath: socket.path,
            forceTLS: secure,
            enabledTransports: ['ws', 'wss'],
            authEndpoint: socket.authUrl,
            auth: { headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' } },
        });

        state.echo.connector.pusher.connection.bind('state_change', ({ current }) => setConnected(current === 'connected'));
        state.echo.private(socket.channel).listen('.nudge', (payload) => {
            window.dispatchEvent(new CustomEvent('bu-nudge', { detail: payload ?? {} }));
        });
    } catch {
        // No websocket: polling carries on as if it was never configured.
        state.echo = null;
        setConnected(false);
    } finally {
        state.connecting = false;
    }
}

function disconnect() {
    state.echo?.disconnect();
    state.echo = null;
    setConnected(false);
}

/**
 * Runs `task.run` every `task.every` seconds while the tab is visible and live updates are on,
 * at once (after a short, jittered pause that folds bursts together) when a matching nudge
 * arrives, and when the member comes back to a tab that has been hidden a while.
 */
function schedule(task) {
    let timer = null;
    let pending = null;
    let lastRun = Date.now();

    const interval = () => 1000 * (state.connected ? (state.config?.poll?.connected ?? 300) : task.every);

    const run = () => {
        lastRun = Date.now();

        try {
            const result = task.run();
            result?.catch?.(() => {});
        } catch {
            // A failed check is simply tried again next time.
        }
    };

    const arm = () => {
        clearTimeout(timer);

        if (isOn()) {
            timer = setTimeout(() => {
                if (!document.hidden) {
                    run();
                }
                arm();
            }, interval());
        }
    };

    const onNudge = (event) => {
        if (!isOn() || !task.types.includes(event.detail?.type) || (task.subject && event.detail?.id !== task.subject)) {
            return;
        }

        clearTimeout(pending);
        pending = setTimeout(() => {
            if (!document.hidden) {
                run();
                arm();
            }
        }, 600 + Math.random() * 900);
    };

    const onVisible = () => {
        if (!document.hidden && isOn() && Date.now() - lastRun > Math.min(30_000, interval())) {
            run();
            arm();
        }
    };

    window.addEventListener('bu-nudge', onNudge);
    window.addEventListener('bu-live-state', arm);
    document.addEventListener('visibilitychange', onVisible);
    arm();

    return () => {
        clearTimeout(timer);
        clearTimeout(pending);
        window.removeEventListener('bu-nudge', onNudge);
        window.removeEventListener('bu-live-state', arm);
        document.removeEventListener('visibilitychange', onVisible);
    };
}

async function refreshCounts() {
    if (!state.config?.countsUrl) {
        return;
    }

    const response = await fetch(state.config.countsUrl, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });

    if (response.ok) {
        Object.assign(window.Alpine.store('buCounts'), await response.json());
    }
}

async function setEnabled(enabled) {
    const response = await fetch(state.config.preferenceUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        credentials: 'same-origin',
        body: JSON.stringify({ enabled }),
    });

    if (!response.ok) {
        return false;
    }

    state.config.enabled = enabled;

    if (enabled) {
        connect();
        refreshCounts().catch(() => {});
    } else {
        disconnect();
    }

    publishState();

    return true;
}

function reducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

let countsTask = null;

function boot() {
    const previous = state.config;
    state.config = readConfig();

    // Signed out, or a different member in this tab: start over.
    if (previous?.socket?.channel !== state.config?.socket?.channel) {
        disconnect();
    }

    if (isOn()) {
        connect();
    } else {
        disconnect();
    }

    if (state.config && !countsTask) {
        countsTask = schedule({
            types: ['notifications', 'messages', 'conversation'],
            every: state.config.poll?.notifications ?? 60,
            run: refreshCounts,
        });
    }

    publishState();
}

function register(Alpine) {
    registerEditor(Alpine);
    registerComposer(Alpine);
    Alpine.store('buCounts', {});
    Alpine.store('buLive', { available: false, enabled: false, connected: false, busy: false });

    /**
     * For a Livewire component that should stay current, e.g.
     * x-data="buLive(['feed'], 90, 'checkForNew')". A subject limits nudges to one item,
     * e.g. one conversation.
     */
    Alpine.data('buLive', (types, every, method, subject = null) => ({
        init() {
            this.stopLive = schedule({ types, every, subject, run: () => this.$wire[method]() });
        },
        destroy() {
            this.stopLive?.();
        },
    }));

    /** The Live updates switch on Edit profile. */
    Alpine.data('buLiveSwitch', () => ({
        async toggle() {
            const live = Alpine.store('buLive');

            if (live.busy || !state.config) {
                return;
            }

            live.busy = true;

            try {
                await setEnabled(!live.enabled);
            } catch {
                // Left as it was; the switch shows the true state.
            } finally {
                live.busy = false;
            }
        },
    }));

    /** "Install the app" row in the account menu. Hidden when already installed or not possible. */
    Alpine.data('buInstall', () => {
        const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
        const ios = /iPad|iPhone|iPod/.test(navigator.userAgent) && !standalone;

        return {
            offered: installOffer !== null,
            ios,
            hint: false,
            sync() {
                this.offered = installOffer !== null;
            },
            async install() {
                if (!installOffer) {
                    this.hint = !this.hint;

                    return;
                }

                installOffer.prompt();
                await installOffer.userChoice;
                installOffer = null;
                this.sync();
            },
        };
    });

    /** Back to the top of the feed after showing new posts, gently unless motion is reduced. */
    // Push for this one device. The browser asks permission itself; the server only hears about it afterwards.
    Alpine.data('buPush', (publicKey) => ({
        state: 'checking',
        async init() {
            if (!('serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window)) {
                this.state = 'unsupported';

                return;
            }

            if (Notification.permission === 'denied') {
                this.state = 'denied';

                return;
            }

            const registration = await navigator.serviceWorker.ready;
            this.state = (await registration.pushManager.getSubscription()) ? 'on' : 'off';
        },
        async enable() {
            this.state = 'checking';

            if ((await Notification.requestPermission()) === 'granted') {
                const registration = await navigator.serviceWorker.ready;
                const subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToBytes(publicKey) });
                await this.$wire.subscribePush(subscription.toJSON());
            }

            await this.init();
        },
        async disable() {
            this.state = 'checking';

            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.getSubscription();
            await this.$wire.forgetPush(subscription.endpoint);
            await subscription.unsubscribe();

            await this.init();
        },
    }));

    /**
     * A video from another site. The player is only made when the member presses play, so nothing
     * is requested from the platform before that. Its attributes are set before its address is.
     */
    Alpine.data('buVideo', (src, title) => ({
        play() {
            const frame = document.createElement('iframe');

            frame.title = title;
            frame.className = 'absolute inset-0 size-full border-0';
            frame.allow = 'autoplay; fullscreen; picture-in-picture';
            frame.allowFullscreen = true;
            frame.referrerPolicy = 'strict-origin-when-cross-origin';
            frame.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation allow-popups allow-popups-to-escape-sandbox');
            frame.src = src;

            this.$el.replaceChildren(frame);
            frame.focus();
        },
    }));

    Alpine.data('buReactions', reactions);

    Alpine.data('buFeedTop', () => ({
        toTop() {
            window.scrollTo({ top: 0, behavior: reducedMotion() ? 'auto' : 'smooth' });
            this.$refs.feedStart?.focus({ preventScroll: true });
        },
    }));
}

if (window.Alpine) {
    register(window.Alpine);
    boot();
} else {
    document.addEventListener('alpine:init', () => {
        register(window.Alpine);
        boot();
    });
}

// wire:navigate keeps this script alive between pages; pick up a changed member or setting.
document.addEventListener('livewire:navigated', boot);
