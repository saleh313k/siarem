/* Dashboard charts (Chart.js). Data comes from the JSON block rendered by PHP. */
(function () {
    'use strict';
    const node = document.getElementById('dashboard-data');
    if (!node || typeof Chart === 'undefined') return;
    const data = JSON.parse(node.textContent);
    const fa = (n) => Number(n).toLocaleString('fa-IR');

    Chart.defaults.font.family = "'Vazirmatn', Tahoma, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#3C2F2F';
    Chart.defaults.plugins.legend.rtl = true;
    Chart.defaults.plugins.legend.textDirection = 'rtl';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.tooltip.rtl = true;
    Chart.defaults.plugins.tooltip.textDirection = 'rtl';
    Chart.defaults.plugins.tooltip.callbacks.label = (c) => ' ' + (c.label ? c.label + ': ' : '') + fa(c.parsed.y ?? c.parsed);

    const PALETTE = ['#276351', '#D4B483', '#E3B23C', '#5a9482', '#a8764b', '#8fb7a8', '#c9a227', '#6b5d5d'];
    const rtlAxes = {
        x: { reverse: true, grid: { display: false } },                       // first category on the right
        y: { position: 'right', beginAtZero: true, ticks: { precision: 0, callback: (v) => fa(v) }, grid: { color: '#eee7d8' } },
    };
    const make = (id, cfg) => { const el = document.getElementById(id); if (el) new Chart(el, cfg); };
    const empty = (vals) => !vals.some((v) => v > 0);

    make('chartStages', {
        type: 'bar',
        data: { labels: data.stages.labels, datasets: [{ data: data.stages.values, backgroundColor: ['#8fb7a8', '#5a9482', '#E3B23C', '#D4B483', '#276351'], borderRadius: 8 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: rtlAxes },
    });

    make('chartSources', {
        type: 'doughnut',
        data: { labels: data.sources.labels, datasets: [{ data: data.sources.values, backgroundColor: PALETTE, borderWidth: 2, borderColor: '#fff' }] },
        options: { maintainAspectRatio: false, cutout: '58%', plugins: { legend: { position: 'right' } } },
    });

    make('chartMonthly', {
        type: 'line',
        data: { labels: data.monthly.labels, datasets: [{ label: 'سرنخ جدید', data: data.monthly.values, borderColor: '#276351', backgroundColor: 'rgba(39,99,81,.12)', fill: true, tension: .35, pointRadius: 4, pointBackgroundColor: '#E3B23C' }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: rtlAxes },
    });

    make('chartWonLost', {
        type: 'doughnut',
        data: { labels: data.wonLost.labels, datasets: [{ data: empty(data.wonLost.values) ? [1, 0] : data.wonLost.values, backgroundColor: ['#198754', '#dc3545'], borderWidth: 2, borderColor: '#fff' }] },
        options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } },
    });
})();
