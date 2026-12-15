import Chart from 'chart.js/auto';

window.Chart = Chart;

/**
 * Couleurs des graphiques : la configuration envoie des noms
 * (accent, accent-soft, contrast, muted, surface, palette) que l'on traduit ici
 * d'après la couleur d'accent (<html data-accent>) et le thème clair/sombre.
 */
const probe = document.createElement('canvas').getContext('2d');

function toRgb(color) {
    probe.fillStyle = '#000';
    probe.fillStyle = color;
    const value = probe.fillStyle; // « #rrggbb » ou « rgba(r, g, b, a) »
    if (value.startsWith('#')) {
        return [1, 3, 5].map((i) => parseInt(value.slice(i, i + 2), 16));
    }
    return value.match(/[\d.]+/g).slice(0, 3).map(Number);
}

function hue([r, g, b]) {
    [r, g, b] = [r / 255, g / 255, b / 255];
    const max = Math.max(r, g, b);
    const d = max - Math.min(r, g, b);
    if (d < 0.08) return null; // gris : pas de teinte
    const h = max === r ? ((g - b) / d) % 6 : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
    return (h * 60 + 360) % 360;
}

const rgba = ([r, g, b], a) => `rgba(${r}, ${g}, ${b}, ${a})`;

// Couleurs de série bien distinctes ; celles trop proches de l'accent sont écartées.
const CATEGORICAL = ['#0ea5e9', '#22c55e', '#a855f7', '#eab308', '#f43f5e', '#14b8a6', '#f97316', '#6366f1'];

export function chartTheme() {
    const root = document.documentElement;
    const dark = root.classList.contains('dark');
    const accentRaw = getComputedStyle(root).getPropertyValue('--color-accent').trim() || '#ea580c';
    const accent = toRgb(accentRaw);
    const accentHue = hue(accent);
    const others = CATEGORICAL.filter((c) => {
        const h = hue(toRgb(c));
        return accentHue === null || Math.min(Math.abs(h - accentHue), 360 - Math.abs(h - accentHue)) > 35;
    });

    return {
        dark,
        tokens: {
            accent: rgba(accent, 1),
            'accent-soft': rgba(accent, dark ? 0.55 : 0.6),
            contrast: dark ? '#e4e4e7' : '#3f3f46',
            muted: dark ? '#52525b' : '#d4d4d8',
            surface: dark ? '#3f3f46' : '#ffffff', // fond des cartes (bordure des parts)
            palette: [rgba(accent, 1), ...others],
        },
    };
}

export function resolveChartColors(value, tokens) {
    if (typeof value === 'string' && value in tokens) return tokens[value];
    if (Array.isArray(value)) return value.map((v) => resolveChartColors(v, tokens));
    if (value && typeof value === 'object') {
        return Object.fromEntries(Object.entries(value).map(([k, v]) => [k, resolveChartColors(v, tokens)]));
    }
    return value;
}

window.TutyCharts = { chartTheme, resolveChartColors };

/*
 * Alertes du service (écran serveur et écran cuisine) : bip, vibration et
 * notification système quand la page est ouverte, même en arrière-plan.
 * Chaque bon n'est signalé qu'une fois par appareil (mémoire locale).
 */
let audioContext;

function beep(times = 2) {
    try {
        audioContext ??= new (window.AudioContext || window.webkitAudioContext)();
        for (let i = 0; i < times; i++) {
            const osc = audioContext.createOscillator();
            const gain = audioContext.createGain();
            const start = audioContext.currentTime + i * 0.28;
            osc.type = 'sine';
            osc.frequency.value = 880;
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(0.3, start + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.22);
            osc.connect(gain).connect(audioContext.destination);
            osc.start(start);
            osc.stop(start + 0.24);
        }
    } catch {}
}

function notify(title, body, tag) {
    navigator.vibrate?.([200, 100, 200]);
    if ('Notification' in window && Notification.permission === 'granted') {
        try {
            new Notification(title, { body, tag, icon: '/favicon.svg', renotify: true });
        } catch {}
    }
}

/** Renvoie les identifiants pas encore signalés sur cet appareil, et les mémorise. */
function fresh(storeKey, ids) {
    let seen = [];
    try {
        seen = JSON.parse(localStorage.getItem(storeKey) || '[]');
    } catch {}
    const news = ids.filter((id) => !seen.includes(id));
    if (news.length) {
        try {
            localStorage.setItem(storeKey, JSON.stringify([...seen, ...news].slice(-300)));
        } catch {}
    }
    return news;
}

window.TutyService = {
    beep,
    notify,
    fresh,
    canNotify: () => 'Notification' in window,
    permission: () => ('Notification' in window ? Notification.permission : 'unsupported'),
    async ask() {
        if (!('Notification' in window)) return 'unsupported';
        const result = await Notification.requestPermission();
        beep(1);
        return result;
    },
};

/*
 * Notifications push : alertes même quand l'application est fermée.
 * L'appareil s'abonne depuis l'écran cuisine ou salle ; sur un appareil partagé,
 * l'abonnement est réattribué à la personne connectée à chaque ouverture.
 */
const pushMeta = (name) => document.querySelector(`meta[name="${name}"]`)?.content || '';

function urlBase64ToUint8Array(base64) {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}

async function pushRequest(method, body) {
    const response = await fetch(pushMeta('tuty-push-url'), {
        method,
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': pushMeta('csrf-token'),
        },
        body: JSON.stringify(body),
    });
    if (!response.ok) throw new Error('push ' + response.status);
}

function subscriptionBody(subscription, context) {
    const json = subscription.toJSON();
    const encodings = window.PushManager?.supportedContentEncodings || ['aes128gcm'];
    return {
        context,
        endpoint: json.endpoint,
        keys: json.keys,
        contentEncoding: encodings.includes('aes128gcm') ? 'aes128gcm' : encodings[0],
    };
}

async function pushRegistration() {
    return navigator.serviceWorker.register(pushMeta('tuty-sw-url'), { scope: pushMeta('tuty-sw-scope') || undefined });
}

window.TutyPush = {
    supported() {
        return (
            !!pushMeta('tuty-vapid') &&
            window.isSecureContext &&
            'serviceWorker' in navigator &&
            'PushManager' in window &&
            'Notification' in window
        );
    },

    /** on | off | denied | unsupported — et resynchronise l'abonnement de cet appareil. */
    async state(context) {
        if (!this.supported()) return 'unsupported';
        if (Notification.permission === 'denied') return 'denied';
        try {
            const registration = await navigator.serviceWorker.getRegistration(pushMeta('tuty-sw-scope') || undefined);
            const subscription = await registration?.pushManager.getSubscription();
            if (!subscription || Notification.permission !== 'granted') return 'off';
            await pushRequest('POST', subscriptionBody(subscription, context));
            return 'on';
        } catch {
            return 'off';
        }
    },

    async enable(context) {
        if (!this.supported()) {
            return window.TutyService.ask();
        }
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') return permission === 'denied' ? 'denied' : 'off';
        try {
            const registration = await pushRegistration();
            await navigator.serviceWorker.ready;
            const subscription =
                (await registration.pushManager.getSubscription()) ||
                (await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(pushMeta('tuty-vapid')),
                }));
            await pushRequest('POST', subscriptionBody(subscription, context));
            beep(1);
            return 'on';
        } catch (error) {
            console.warn('Notifications push indisponibles', error);
            return 'off';
        }
    },

    async disable() {
        try {
            const registration = await navigator.serviceWorker.getRegistration(pushMeta('tuty-sw-scope') || undefined);
            const subscription = await registration?.pushManager.getSubscription();
            if (subscription) {
                await pushRequest('DELETE', { endpoint: subscription.endpoint });
                await subscription.unsubscribe();
            }
        } catch {}
        return 'off';
    },
};
