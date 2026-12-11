import './bootstrap';
import './staff-login';
import './player-photo';
import './player-archive';
import './rankings-image-export';
import './app-updates';
import Chart from 'chart.js/auto';
import { createIcons, Archive, RotateCcw, LayoutDashboard, Users, Timer, Trophy, Crown, RefreshCw, ArrowUpRight, ChartNoAxesCombined, History, CalendarDays, Settings, LogOut, LogIn, Sun, Moon, Plus, Shuffle, Play, Check, MoreHorizontal, ListOrdered, MapPin, Download } from 'lucide';

const icons = { Archive, RotateCcw, LayoutDashboard, Users, Timer, Trophy, Crown, RefreshCw, ArrowUpRight, ChartNoAxesCombined, History, CalendarDays, Settings, LogOut, LogIn, Sun, Moon, Plus, Shuffle, Play, Check, MoreHorizontal, ListOrdered, MapPin, Download };
let iconFrame = null;
const drawIcons = () => {
    if (iconFrame !== null) return;
    iconFrame = requestAnimationFrame(() => {
        iconFrame = null;
        if (document.querySelector('i[data-lucide]')) {
            createIcons({ icons });
            // Lucide retains its source attribute; don't replace existing SVGs again.
            document.querySelectorAll('svg[data-lucide]').forEach(svg => svg.removeAttribute('data-lucide'));
        }
    });
};
document.addEventListener('DOMContentLoaded', drawIcons);
document.addEventListener('livewire:navigated', drawIcons);
document.addEventListener('livewire:init', () => window.Livewire.hook('morph.updated', drawIcons));
const duration = (ms) => { const s = Math.max(0, Math.floor(ms / 1000)); return [Math.floor(s / 3600), Math.floor(s / 60) % 60, s % 60].map(n => String(n).padStart(2, '0')).join(':'); };
window.visitorDate = (timezone, serverNow) => ({
    display: '', instant: '', interval: null,
    start() {
        const offset = serverNow - Date.now();
        const formatter = new Intl.DateTimeFormat('en-US', { timeZone: timezone, weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
        const tick = () => {
            const now = new Date(Date.now() + offset);
            this.display = formatter.format(now);
            this.instant = now.toISOString();
        };
        tick();
        this.interval = setInterval(tick, 60000);
    },
    destroy() { clearInterval(this.interval); },
});
window.sessionTimer = (startAt, endAt, serverNow) => ({
    display: duration(endAt - serverNow), elapsed: duration(serverNow - startAt), progress: 0, warning: '', interval: null,
    start() {
        const offset = serverNow - Date.now();
        const tick = () => { const now = Date.now() + offset; const left = Math.max(0, endAt - now); this.display = duration(left); this.elapsed = duration(now - startAt); this.progress = Math.min(100, Math.max(0, 100 * (now - startAt) / Math.max(1, endAt - startAt))); this.warning = left === 0 ? 'Session ending. Ongoing games may finish.' : left <= 300000 ? '5 minutes or less remaining.' : left <= 900000 ? '15 minutes or less remaining.' : left <= 1800000 ? '30 minutes or less remaining.' : ''; };
        tick(); this.interval = setInterval(tick, 1000);
    }, destroy() { clearInterval(this.interval); },
});
window.gameClock = (startAt, serverNow) => ({ display: duration(serverNow - startAt), interval: null, start() { const offset = serverNow - Date.now(); this.interval = setInterval(() => { this.display = duration(Date.now() + offset - startAt); }, 1000); }, destroy() { clearInterval(this.interval); } });
const applyChartTheme = (chart) => {
    const tokens = getComputedStyle(document.documentElement);
    const green = tokens.getPropertyValue('--green').trim();
    const blue = tokens.getPropertyValue('--blue').trim();
    const muted = tokens.getPropertyValue('--muted').trim();
    chart.data.datasets.forEach(dataset => {
        if (chart.config.type === 'line') dataset.borderColor = green;
        else dataset.backgroundColor = [green, blue];
    });
    chart.options.plugins.legend.labels.color = muted;
    if (chart.config.type === 'line') {
        chart.options.scales.x.ticks.color = muted;
        chart.options.scales.y.ticks.color = muted;
    }
    chart.update('none');
};
document.addEventListener('pickle-theme-changed', () => {
    document.querySelectorAll('canvas').forEach(canvas => {
        const chart = Chart.getChart(canvas);
        if (chart) applyChartTheme(chart);
    });
});
window.pickleChart = (canvas, type, data) => {
    Chart.getChart(canvas)?.destroy();
    const chart = new Chart(canvas, { type, data, options: { responsive: true, maintainAspectRatio: false, animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 200 }, plugins: { legend: { display: type === 'doughnut', labels: { color: '#94a3b8', usePointStyle: true, padding: 20 } } }, ...(type === 'line' ? { scales: { y: { beginAtZero: true, ticks: { color: '#94a3b8', precision: 0 }, grid: { color: '#33415566' } }, x: { ticks: { color: '#94a3b8', maxTicksLimit: 5 }, grid: { display: false } } } } : { cutout: '76%' }) } });
    applyChartTheme(chart);
    return chart;
};

document.dispatchEvent(new CustomEvent('pickle:app-ready'));
