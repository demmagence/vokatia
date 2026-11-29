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
        Chart.defaults.color = '#52605c';

        return Chart;
    });

    return chartPromise;
}

const STATUS_COLORS = {
    present: '#0b7a6c',
    late: '#d97706',
    offsite: '#0284c7',
    excused: '#7c3aed',
    absent: '#e11d48',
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
                            borderColor: '#52605c',
                            backgroundColor: 'rgba(82, 96, 92, 0.1)',
                            borderDash: [6, 4],
                            borderWidth: 2,
                            pointRadius: 0,
                        },
                        {
                            label: 'Capaian Aktual',
                            data: data.actual,
                            borderColor: '#0b7a6c',
                            backgroundColor: 'rgba(11, 122, 108, 0.24)',
                            borderWidth: 2,
                            pointBackgroundColor: '#0b7a6c',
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
                            pointLabels: { font: { size: 11, weight: '600' }, color: '#0f1d1b' },
                            grid: { color: '#e2e6e0' },
                            angleLines: { color: '#e2e6e0' },
                        },
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                        tooltip: {
                            callbacks: {
                                title: (items) => `${data.labels[items[0].dataIndex]}: ${data.titles[items[0].dataIndex]}`,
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
    const palette = ['#0b7a6c', '#d97706', '#0284c7', '#7c3aed', '#64748b', '#e11d48'];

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
