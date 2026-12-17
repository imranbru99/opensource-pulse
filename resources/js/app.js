import './bootstrap';
import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';

window.Alpine = Alpine;
window.ApexCharts = ApexCharts;

window.pulseTheme = {
    get() {
        const stored = localStorage.getItem('pulse_theme');
        if (stored === 'dark' || stored === 'light') {
            return stored;
        }
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    },
    apply(theme) {
        document.documentElement.classList.toggle('dark', theme === 'dark');
    },
    toggle() {
        const next = this.get() === 'dark' ? 'light' : 'dark';
        localStorage.setItem('pulse_theme', next);
        this.apply(next);
        window.dispatchEvent(new CustomEvent('pulse-theme-changed', { detail: { theme: next } }));
        return next;
    },
};

window.pulseTheme.apply(window.pulseTheme.get());

window.renderPulseChart = function (el, config) {
    if (!el || !window.ApexCharts) {
        return null;
    }
    const isDark = document.documentElement.classList.contains('dark');
    const merged = {
        ...config,
        theme: { mode: isDark ? 'dark' : 'light', ...(config.theme || {}) },
        chart: {
            background: 'transparent',
            fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif',
            toolbar: { show: false },
            ...(config.chart || {}),
        },
        grid: {
            borderColor: isDark ? '#334155' : '#e2e8f0',
            ...(config.grid || {}),
        },
    };
    const chart = new window.ApexCharts(el, merged);
    chart.render();
    window.addEventListener('pulse-theme-changed', (e) => {
        const dark = e.detail.theme === 'dark';
        chart.updateOptions({
            theme: { mode: dark ? 'dark' : 'light' },
            grid: { borderColor: dark ? '#334155' : '#e2e8f0' },
        });
    });
    return chart;
};

Alpine.start();
