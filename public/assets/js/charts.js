/**
 * Draws every chart of the page with Chart.js.
 *
 * A chart is declared in a view with a <canvas>:
 *   <canvas data-chart="stacked-days" data-source='{"labels": [...], "datasets": [...]}'></canvas>
 *
 * Supported data-chart values:
 *   stacked-days        vertical stacked bars, one dataset per severity
 *   stacked-horizontal  horizontal stacked bars (errors per component)
 *   bars                single series of vertical bars, colour from data-color
 */
(function () {
    'use strict';

    if (typeof Chart === 'undefined') {
        return;
    }

    // Severity colours, consistent with the badges in app.css.
    // Warning and info are lighter than their text colour so stacked bars stay readable.
    const SEVERITY_COLORS = {
        critical: '#B3123A',
        error: '#D9622B',
        warning: '#E0B44C',
        info: '#8DB3DE',
        debug: '#B9C1C9',
    };

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#5E6875';
    Chart.defaults.borderColor = '#E4E8EC';
    Chart.defaults.animation = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 400 };

    const tooltip = {
        backgroundColor: '#18212B',
        padding: 10,
        cornerRadius: 3,
        titleFont: { weight: '600' },
        boxPadding: 4,
    };

    function stackedDays(canvas, source) {
        return new Chart(canvas, {
            type: 'bar',
            data: {
                labels: source.labels,
                datasets: source.datasets.map(function (dataset) {
                    return {
                        label: dataset.label,
                        data: dataset.data,
                        backgroundColor: SEVERITY_COLORS[dataset.key],
                        borderWidth: 0,
                        borderRadius: 2,
                        maxBarThickness: 34,
                    };
                }),
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: tooltip },
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, border: { display: false } },
                },
            },
        });
    }

    function stackedHorizontal(canvas, source) {
        const chart = stackedDays(canvas, source);
        chart.options.indexAxis = 'y';
        chart.options.scales = {
            x: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, border: { display: false } },
            y: { stacked: true, grid: { display: false } },
        };
        chart.update();
        return chart;
    }

    function bars(canvas, source) {
        const color = SEVERITY_COLORS[canvas.dataset.color] || '#0E6B5C';
        return new Chart(canvas, {
            type: 'bar',
            data: {
                labels: source.labels,
                datasets: [{ label: 'Erreurs', data: source.data, backgroundColor: color, borderRadius: 2, maxBarThickness: 28 }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: tooltip },
                scales: {
                    x: { grid: { display: false }, ticks: { autoSkip: true, maxRotation: 0 } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, border: { display: false } },
                },
            },
        });
    }

    const builders = {
        'stacked-days': stackedDays,
        'stacked-horizontal': stackedHorizontal,
        'bars': bars,
    };

    function drawAll() {
        document.querySelectorAll('canvas[data-chart]').forEach(function (canvas) {
            const build = builders[canvas.dataset.chart];
            if (!build) {
                return;
            }
            try {
                build(canvas, JSON.parse(canvas.dataset.source));
            } catch (error) {
                console.error('LogWatch: chart could not be drawn', error);
            }
        });
    }

    // Wait for the web fonts: Chart.js measures label widths when it draws.
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(drawAll);
    } else {
        drawAll();
    }

    // Charts must fit the paper width when the report is printed.
    window.addEventListener('beforeprint', function () {
        Object.values(Chart.instances).forEach(function (chart) { chart.resize(); });
    });
})();
