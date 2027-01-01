{{-- Graphiques animés. Variables : $chart (labels, revenue, orders), $statusCounts, $categoryChart, $spend --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    var css = getComputedStyle(document.body);
    var v = function (n, d) { return (css.getPropertyValue(n).trim() || d); };
    var accent = v('--accent', '#7c3aed'), accent2 = v('--accent-2', '#d946ef'), muted = v('--muted', '#888'), border = v('--border', '#ddd'), surface = v('--surface', '#fff'), text = v('--text', '#111');
    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif"; Chart.defaults.color = muted;
    Chart.defaults.animation = { duration: 1300, easing: 'easeOutQuart' };
    var fmt = function (n) { return new Intl.NumberFormat('fr-FR').format(Math.round(n)); };
    var compact = function (n) { return n >= 1e6 ? (n / 1e6).toFixed(1).replace('.0', '') + ' M' : (n >= 1e3 ? Math.round(n / 1e3) + ' k' : n); };
    var tip = { backgroundColor: surface, titleColor: text, bodyColor: text, borderColor: border, borderWidth: 1, padding: 12, cornerRadius: 12, boxPadding: 6, usePointStyle: true };
    function grad(ctx, color, a1, a2) { var g = ctx.createLinearGradient(0, 0, 0, 320); g.addColorStop(0, color + a1); g.addColorStop(1, color + a2); return g; }
    function ready(el) { var sk = el.closest('.skeleton'); if (sk) { sk.classList.remove('skeleton'); } }

    var rev = document.getElementById('revChart');
    if (rev) {
        var labels = @json($chart['labels'] ?? []), revenue = @json($chart['revenue'] ?? []), orders = @json($chart['orders'] ?? []);
        var ctx = rev.getContext('2d');
        new Chart(rev, {
            data: { labels: labels, datasets: [
                { type: 'line', label: "Chiffre d'affaires", data: revenue, yAxisID: 'y', borderColor: accent, backgroundColor: grad(ctx, accent, '55', '00'), fill: true, tension: .42, borderWidth: 3, pointRadius: 0, pointHoverRadius: 7, pointHoverBackgroundColor: '#fff', pointHoverBorderColor: accent, pointHoverBorderWidth: 3, order: 1 },
                { type: 'bar', label: 'Commandes', data: orders, yAxisID: 'y1', backgroundColor: accent2 + '66', hoverBackgroundColor: accent2, borderRadius: 7, maxBarThickness: 16, order: 2 }
            ] },
            options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: { legend: { align: 'end', labels: { usePointStyle: true, boxWidth: 8, font: { weight: '700' } } }, tooltip: Object.assign({}, tip, { callbacks: { label: function (c) { return ' ' + c.dataset.label + ' : ' + (c.datasetIndex === 0 ? fmt(c.parsed.y) + ' FCFA' : c.parsed.y); } } }) },
                scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } }, y: { beginAtZero: true, grid: { color: border }, border: { display: false }, ticks: { callback: compact } }, y1: { beginAtZero: true, position: 'right', grid: { display: false }, border: { display: false }, ticks: { precision: 0 }, suggestedMax: Math.max.apply(null, orders.concat([4])) * 3 } } }
        }); ready(rev);
    }

    var st = document.getElementById('statusChart');
    if (st) {
        var names = @json(collect(\App\Models\Order::STATUSES)->values()), keys = @json(collect(\App\Models\Order::STATUSES)->keys()), counts = @json($statusCounts ?? []);
        var colors = { pending: '#f59e0b', confirmed: '#3b82f6', assigned: '#8b5cf6', delivering: '#06b6d4', delivered: '#10b981', cancelled: '#ef4444', problem: '#f97316' };
        var data = keys.map(function (k) { return counts[k] || 0; }), total = data.reduce(function (a, b) { return a + b; }, 0);
        new Chart(st, {
            type: 'doughnut',
            data: { labels: names, datasets: [{ data: data, backgroundColor: keys.map(function (k) { return colors[k]; }), borderWidth: 3, borderColor: surface, hoverOffset: 10 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '72%', plugins: { legend: { display: false }, tooltip: tip } },
            plugins: [{ id: 'center', afterDraw: function (c) { var a = c.chartArea, x = (a.left + a.right) / 2, y = (a.top + a.bottom) / 2, g = c.ctx; g.save(); g.textAlign = 'center'; g.fillStyle = text; g.font = '800 28px "Plus Jakarta Sans"'; g.fillText(total, x, y + 4); g.fillStyle = muted; g.font = '700 11px "Plus Jakarta Sans"'; g.fillText('COMMANDES', x, y + 24); g.restore(); } }]
        }); ready(st);
        var lg = document.getElementById('statusLegend');
        if (lg) { lg.innerHTML = keys.filter(function (k) { return counts[k]; }).map(function (k) { return '<span><i style="background:' + colors[k] + '"></i>' + names[keys.indexOf(k)] + ' · ' + counts[k] + '</span>'; }).join(''); }
    }

    var cat = document.getElementById('catChart');
    if (cat) {
        var cl = @json($categoryChart['labels'] ?? []), cv = @json($categoryChart['values'] ?? []);
        new Chart(cat, {
            type: 'bar',
            data: { labels: cl, datasets: [{ data: cv, backgroundColor: [accent, accent2, '#10b981', '#f59e0b', '#06b6d4', '#ef4444'], borderRadius: 10, borderSkipped: false, maxBarThickness: 26 }] },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: Object.assign({}, tip, { callbacks: { label: function (c) { return ' ' + fmt(c.parsed.x) + ' FCFA'; } } }) },
                scales: { x: { beginAtZero: true, grid: { color: border }, border: { display: false }, ticks: { callback: compact } }, y: { grid: { display: false }, border: { display: false } } } }
        }); ready(cat);
    }

    var sp = document.getElementById('spendChart');
    if (sp) {
        var sl = @json($spend['labels'] ?? []), sv = @json($spend['values'] ?? []);
        new Chart(sp, {
            type: 'bar',
            data: { labels: sl, datasets: [{ data: sv, backgroundColor: sv.map(function (_, i) { return i === sv.length - 1 ? accent : accent + '55'; }), hoverBackgroundColor: accent, borderRadius: 12, borderSkipped: false, maxBarThickness: 38 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: Object.assign({}, tip, { callbacks: { label: function (c) { return ' ' + fmt(c.parsed.y) + ' FCFA'; } } }) },
                scales: { x: { grid: { display: false }, border: { display: false } }, y: { beginAtZero: true, grid: { color: border }, border: { display: false }, ticks: { callback: compact } } } }
        }); ready(sp);
    }
})();
</script>
