import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

const BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
window.bnDigits = (v) => (document.documentElement.dataset.bnDigits === '1' ? String(v).replace(/\d/g, (d) => BN[d]) : String(v));

// ---------- user font scale (A- A A+) and dark mode, remembered in this browser ----------
const root = document.documentElement;
const applyScale = (s) => root.style.setProperty('--scale', s);
let scale = parseFloat(localStorage.getItem('erp_scale') || '1');
applyScale(scale);
window.fontScale = (dir) => {
    scale = dir === 0 ? 1 : Math.min(1.3, Math.max(0.85, +(scale + dir * 0.05).toFixed(2)));
    localStorage.setItem('erp_scale', scale);
    applyScale(scale);
};
window.toggleDark = () => {
    const on = !root.classList.contains('dark');
    root.classList.toggle('dark', on);
    localStorage.setItem('erp_dark', on ? '1' : '0');
    document.dispatchEvent(new CustomEvent('themechange'));
};

// ---------- subtle page transitions ----------
document.addEventListener('click', (e) => {
    const a = e.target.closest('a');
    if (!a || a.target === '_blank' || a.hasAttribute('download') || a.dataset.noTransition !== undefined) return;
    const href = a.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('javascript') || e.ctrlKey || e.metaKey || e.shiftKey) return;
    if (a.origin !== location.origin) return;
    document.body.classList.add('page-leave');
});
window.addEventListener('pageshow', () => document.body.classList.remove('page-leave'));

// ---------- skeleton loading: swap placeholders once the page is ready ----------
window.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-skeleton]').forEach((el) => el.remove());
    document.querySelectorAll('[data-after-load]').forEach((el) => el.classList.remove('hidden'));
});

// ---------- charts ----------
window.erpChart = (el, config) => {
    const css = getComputedStyle(document.documentElement);
    const text = css.getPropertyValue('--c-text').trim() || '#333';
    Chart.defaults.color = text;
    Chart.defaults.font.family = css.getPropertyValue('--f-body') || 'sans-serif';
    Chart.defaults.borderColor = 'rgba(127,127,127,.15)';
    config.options = config.options || {};
    config.options.maintainAspectRatio = false;
    config.options.plugins = config.options.plugins || {};
    config.options.plugins.tooltip = config.options.plugins.tooltip || {};
    config.options.plugins.tooltip.callbacks = {
        label: (ctx) => `${ctx.dataset.label ? ctx.dataset.label + ': ' : ''}${window.bnDigits(ctx.formattedValue)}`,
    };
    config.options.scales = config.options.scales || {};
    Object.values(config.options.scales).forEach((s) => {
        s.ticks = s.ticks || {};
        const orig = s.ticks.callback;
        s.ticks.callback = function (v, i, t) {
            const label = orig ? orig.call(this, v, i, t) : this.getLabelForValue(v);
            return window.bnDigits(label);
        };
    });
    return new Chart(el, config);
};

// ---------- dominant colour from an uploaded logo (for "theme from logo") ----------
window.paletteFromImage = (file) => new Promise((resolve) => {
    const img = new Image();
    img.onload = () => {
        const c = document.createElement('canvas');
        const w = (c.width = 64), h = (c.height = 64);
        const ctx = c.getContext('2d');
        ctx.drawImage(img, 0, 0, w, h);
        const data = ctx.getImageData(0, 0, w, h).data;
        const buckets = {};
        for (let i = 0; i < data.length; i += 4) {
            const [r, g, b, a] = [data[i], data[i + 1], data[i + 2], data[i + 3]];
            if (a < 128) continue;
            const max = Math.max(r, g, b), min = Math.min(r, g, b);
            if (max > 235 && min > 235) continue; // near white
            if (max < 25) continue; // near black
            if (max - min < 25) continue; // greys
            const key = [r >> 4, g >> 4, b >> 4].join(',');
            buckets[key] = (buckets[key] || 0) + 1 + (max - min) / 64;
        }
        const sorted = Object.entries(buckets).sort((a, b) => b[1] - a[1]);
        const toHex = (k) => '#' + k.split(',').map((x) => ((+x << 4) + 8).toString(16).padStart(2, '0')).join('');
        const dist = (a, b) => a.split(',').reduce((s, v, i) => s + Math.abs(v - b.split(',')[i]), 0);
        const primary = sorted[0] ? sorted[0][0] : null;
        const accent = sorted.find(([k]) => primary && dist(k, primary) > 9);
        resolve({ primary: primary ? toHex(primary) : null, accent: accent ? toHex(accent[0]) : null });
    };
    img.src = URL.createObjectURL(file);
});

Alpine.plugin(collapse);
Alpine.start();
