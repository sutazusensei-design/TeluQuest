import {
    Chart, LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement, PointElement,
    LinearScale, CategoryScale, Filler, Tooltip,
} from 'chart.js';

Chart.register(LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement, PointElement, LinearScale, CategoryScale, Filler, Tooltip);

Chart.defaults.font.family = "'Outfit Variable', sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = '#868b80';
Chart.defaults.plugins.tooltip.backgroundColor = '#171816';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 10;
Chart.defaults.plugins.tooltip.titleFont = { weight: '600' };
Chart.defaults.plugins.tooltip.displayColors = false;

const grid = { color: 'rgba(18,20,17,0.06)', drawTicks: false };

export function lineChart(canvas, { labels, series }) {
    const ctx = canvas.getContext('2d');
    const datasets = series.map((s, i) => {
        const fill = ctx.createLinearGradient(0, 0, 0, canvas.clientHeight || 260);
        fill.addColorStop(0, i === 0 ? 'rgba(184,240,60,0.55)' : 'rgba(15,93,108,0.18)');
        fill.addColorStop(1, 'rgba(184,240,60,0)');
        return {
            label: s.label,
            data: s.data,
            borderColor: i === 0 ? '#5cb81e' : '#0f5d6c',
            backgroundColor: fill,
            borderWidth: 2.5,
            fill: i === 0,
            tension: 0.35,
            cubicInterpolationMode: 'monotone',
            pointRadius: 0,
            pointHoverRadius: 5,
            pointHoverBackgroundColor: '#121411',
            borderDash: i === 0 ? [] : [5, 5],
        };
    });
    return new Chart(canvas, {
        type: 'line',
        data: { labels, datasets },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false }, ticks: { maxTicksLimit: 8 }, border: { display: false } },
                y: { beginAtZero: true, grid, ticks: { precision: 0, padding: 8 }, border: { display: false } },
            },
        },
    });
}

export function barChart(canvas, { labels, data, colors, horizontal = false }) {
    return new Chart(canvas, {
        type: 'bar',
        data: { labels, datasets: [{ data, backgroundColor: colors || '#b8f03c', borderRadius: 8, borderSkipped: false, maxBarThickness: 26 }] },
        options: {
            indexAxis: horizontal ? 'y' : 'x',
            maintainAspectRatio: false,
            scales: {
                x: { grid: horizontal ? grid : { display: false }, border: { display: false }, ticks: { precision: 0 } },
                y: { grid: horizontal ? { display: false } : grid, border: { display: false }, ticks: { precision: 0 } },
            },
        },
    });
}

export function doughnutChart(canvas, { labels, data, colors }) {
    return new Chart(canvas, {
        type: 'doughnut',
        data: { labels, datasets: [{ data, backgroundColor: colors, borderWidth: 3, borderColor: '#ffffff', hoverOffset: 4 }] },
        options: { maintainAspectRatio: false, cutout: '72%' },
    });
}
