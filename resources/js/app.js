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
