/**
 * Komponen grafik berbasis Chart.js.
 *
 * Chart.js dimuat secara dinamis (code-splitting) hanya pada halaman yang memiliki grafik,
 * sehingga bundle utama tetap kecil dan halaman lain terbuka lebih cepat.
 */
let chartPromise;

function loadChart() {
    chartPromise ??= import('chart.js').then(({ Chart, registerables }) => {
        Chart.register(...registerables);
        Chart.defaults.font.family = "'Inter Variable', ui-sans-serif, system-ui, sans-serif";
        Chart.defaults.color = '#64748b';

        return Chart;
    });

    return chartPromise;
}

const STATUS_COLORS = {
    present: '#10b981',
    late: '#f59e0b',
    offsite: '#0ea5e9',
    excused: '#a78bfa',
    absent: '#f43f5e',
};

/**
 * Radar Chart kesenjangan kompetensi: Target Proporsional vs Capaian Aktual (dalam %).
 *
 * @param {{labels: string[], titles: string[], expected: number[], actual: number[]}} data
 */
export function radarChart(data) {
    return {
        chart: null,
        async init() {
            const Chart = await loadChart();

            this.chart = new Chart(this.$refs.canvas, {
                type: 'radar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Target Proporsional',
                            data: data.expected,
                            borderColor: '#94a3b8',
                            backgroundColor: 'rgba(148, 163, 184, 0.12)',
                            borderDash: [6, 4],
                            borderWidth: 2,
                            pointRadius: 0,
                        },
                        {
                            label: 'Capaian Aktual',
                            data: data.actual,
                            borderColor: '#0d9488',
                            backgroundColor: 'rgba(13, 148, 136, 0.25)',
                            borderWidth: 2,
                            pointBackgroundColor: '#0d9488',
                            pointRadius: 3,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        r: {
                            min: 0,
                            max: 100,
                            ticks: { stepSize: 25, callback: (value) => `${value}%`, backdropColor: 'transparent', font: { size: 10 } },
                            pointLabels: { font: { size: 11, weight: '600' }, color: '#334155' },
                            grid: { color: '#e2e8f0' },
                            angleLines: { color: '#e2e8f0' },
                        },
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                        tooltip: {
                            callbacks: {
                                title: (items) => `${data.labels[items[0].dataIndex]} — ${data.titles[items[0].dataIndex]}`,
                                label: (ctx) => ` ${ctx.dataset.label}: ${ctx.raw}%`,
                            },
                        },
                    },
                },
            });
        },
        destroy() {
            this.chart?.destroy();
        },
    };
}

/**
 * Stacked bar tren presensi harian per status.
 *
 * @param {{labels: string[], series: Record<string, number[]>}} data
 */
export function trendChart(data) {
    const names = { present: 'Hadir', late: 'Terlambat', offsite: 'Dinas Luar', excused: 'Izin/Sakit', absent: 'Alpa' };

    return {
        chart: null,
        async init() {
            const Chart = await loadChart();

            this.chart = new Chart(this.$refs.canvas, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: Object.entries(data.series).map(([key, values]) => ({
                        label: names[key],
                        data: values,
                        backgroundColor: STATUS_COLORS[key],
                        borderRadius: 4,
                        maxBarThickness: 28,
                    })),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                    },
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
                },
            });
        },
        destroy() {
            this.chart?.destroy();
        },
    };
}

/**
 * Donut chart sederhana (mis. komposisi status presensi hari ini).
 *
 * @param {string[]} labels
 * @param {number[]} values
 */
export function donutChart(labels, values) {
    const palette = ['#10b981', '#f59e0b', '#0ea5e9', '#a78bfa', '#94a3b8', '#f43f5e'];

    return {
        chart: null,
        async init() {
            const Chart = await loadChart();

            this.chart = new Chart(this.$refs.canvas, {
                type: 'doughnut',
                data: { labels, datasets: [{ data: values, backgroundColor: palette, borderWidth: 0 }] },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: { legend: { position: 'right', labels: { usePointStyle: true, boxWidth: 8 } } },
                },
            });
        },
        destroy() {
            this.chart?.destroy();
        },
    };
}
