<?php
$methodLabels = [
    'INDIVIDUAL' => 'Individual (rata-rata sampel)',
    'DIRECT_AVERAGE' => 'Rata-rata langsung',
    'NOT_AVAILABLE' => 'Tidak tersedia',
];
$populationLabels = [
    'MEASURED_POSITIVE' => 'Terukur — positif',
    'MEASURED_ZERO' => 'Terukur — nol',
    'NOT_MEASURED' => 'Belum diukur',
    'UNAVAILABLE' => 'Tidak tersedia',
];
?>
<form class="card card-body mb-4" method="get" action="<?= site_url('analytics') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="reactor_id">Reaktor</label>
            <select class="form-select" id="reactor_id" name="reactor_id">
                <option value="">Semua reaktor</option>
                <?php foreach ($reactors as $reactor): ?>
                    <option value="<?= esc($reactor['id']) ?>" <?= (string) $filters['reactor_id'] === (string) $reactor['id'] ? 'selected' : '' ?>>
                        <?= esc($reactor['name']) ?><?= $reactor['code'] ? ' (' . esc($reactor['code']) . ')' : '' ?><?= (int) $reactor['is_active'] === 0 ? ' — nonaktif' : '' ?>
                    </option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="from">Tanggal dari</label>
            <input class="form-control" id="from" name="from" type="date" value="<?= esc($filters['from']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="to">Tanggal sampai</label>
            <input class="form-control" id="to" name="to" type="date" value="<?= esc($filters['to']) ?>">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary flex-grow-1">Terapkan</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('analytics') ?>">Reset</a>
        </div>
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-secondary small">Observasi aktif pada filter</div>
            <div class="fs-2 fw-semibold"><?= esc($observationCount) ?></div>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-secondary small">Transaksi pakan aktif pada filter</div>
            <div class="fs-2 fw-semibold"><?= esc($feedTransactionCount) ?></div>
        </div></div>
    </div>
</div>

<div class="alert alert-info">
    Grafik hanya memakai record aktif dan nilai yang tersimpan. Unit berat/panjang belum tercatat sebagai metadata; tidak ada konversi unit. Nilai kosong, belum diukur, dan tidak tersedia tidak dianggap nol.
</div>

<div class="row g-3 mb-4">
    <?php foreach ([$weightChart, $lengthChart] as $chartIndex => $chart): ?>
        <div class="col-xl-6">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold"><?= esc($chart['title']) ?> per tanggal dan reaktor</div>
                <div class="card-body">
                    <?php if (!$chart['hasMeasuredValue']): ?>
                        <div class="text-center text-secondary py-5">
                            Belum ada nilai <?= esc(mb_strtolower($chart['title'])) ?> terukur pada rentang ini.
                            Record dengan nilai NULL tidak ditampilkan sebagai nol.
                        </div>
                    <?php else: ?>
                        <div style="height: 320px"><canvas id="observation-chart-<?= $chartIndex ?>" role="img" aria-label="Grafik <?= esc($chart['title']) ?> per reaktor"></canvas></div>
                    <?php endif ?>
                </div>
            </section>
        </div>
    <?php endforeach ?>
</div>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Populasi berdasarkan observasi</div>
    <div class="card-body">
        <?php if (!$populationChart['hasMeasuredValue']): ?>
            <div class="text-center text-secondary py-5">Belum ada populasi terukur pada rentang ini. Status belum diukur dan tidak tersedia tidak diplot sebagai nol.</div>
        <?php else: ?>
            <div style="height: 320px"><canvas id="population-chart" role="img" aria-label="Grafik populasi per reaktor"></canvas></div>
        <?php endif ?>
    </div>
</section>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['title' => 'Jumlah pakan harian per satuan', 'charts' => $dailyFeedCharts, 'id' => 'daily-feed', 'empty' => 'Belum ada transaksi pakan aktif pada rentang ini.'],
        ['title' => 'Jumlah pakan mingguan kalender per satuan', 'charts' => $weeklyFeedCharts, 'id' => 'weekly-feed', 'empty' => 'Belum ada transaksi pakan aktif untuk rekap mingguan pada rentang ini.'],
    ] as $section): ?>
        <div class="col-xl-6">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold"><?= esc($section['title']) ?></div>
                <div class="card-body">
                    <?php if ($section['charts'] === []): ?>
                        <div class="text-center text-secondary py-5"><?= esc($section['empty']) ?></div>
                    <?php else: ?>
                        <?php foreach ($section['charts'] as $index => $chart): ?>
                            <div class="<?= $index > 0 ? 'border-top pt-3 mt-3' : '' ?>">
                                <h3 class="h6"><?= esc($chart['unit'] !== '' ? $chart['unit'] : 'Satuan belum tercatat') ?></h3>
                                <div style="height: 280px"><canvas id="<?= esc($section['id'] . '-' . $index) ?>" role="img" aria-label="<?= esc($section['title'] . ' ' . ($chart['unit'] ?: 'satuan belum tercatat')) ?>"></canvas></div>
                            </div>
                        <?php endforeach ?>
                    <?php endif ?>
                </div>
            </section>
        </div>
    <?php endforeach ?>
</div>
<p class="small text-secondary mb-4">Rekap mingguan menggunakan kalender ISO Senin–Minggu, bukan minggu penelitian. Satuan berbeda dipisahkan; tidak ada konversi.</p>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Perbandingan reaktor dari observasi terbaru pada filter</div>
    <?php if ($reactorComparison === []): ?>
        <div class="card-body text-center text-secondary py-4">Belum ada observasi aktif untuk dibandingkan.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Reaktor</th><th>Observasi aktif</th><th>Tanggal terbaru</th><th>Berat rata-rata</th><th>Panjang rata-rata</th><th>Populasi</th></tr></thead>
                <tbody><?php foreach ($reactorComparison as $comparison): $latest = $comparison['latest']; ?>
                    <tr>
                        <td><?= esc($comparison['reactor_name']) ?><?= $comparison['reactor_code'] ? ' (' . esc($comparison['reactor_code']) . ')' : '' ?></td>
                        <td><?= esc($comparison['observation_count']) ?></td>
                        <td><?= esc($latest['actual_observation_date']) ?></td>
                        <td><?= $latest['average_weight'] === null || $latest['weight_method'] === 'NOT_AVAILABLE' ? '—' : esc($latest['average_weight']) ?><span class="d-block small text-secondary"><?= esc($methodLabels[$latest['weight_method']] ?? $latest['weight_method']) ?></span></td>
                        <td><?= $latest['average_length'] === null || $latest['length_method'] === 'NOT_AVAILABLE' ? '—' : esc($latest['average_length']) ?><span class="d-block small text-secondary"><?= esc($methodLabels[$latest['length_method']] ?? $latest['length_method']) ?></span></td>
                        <td><?= $latest['population_value'] === null ? '—' : esc($latest['population_value']) ?><span class="d-block small text-secondary"><?= esc($populationLabels[$latest['population_status']] ?? $latest['population_status']) ?></span></td>
                    </tr>
                <?php endforeach ?></tbody>
            </table>
        </div>
    <?php endif ?>
</section>

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Catatan observasi pada filter</div>
    <?php if ($observationRows === []): ?>
        <div class="card-body text-center text-secondary py-4">Belum ada observasi aktif pada filter.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Tanggal</th><th>Reaktor</th><th>Berat</th><th>Panjang</th><th>Populasi</th></tr></thead>
                <tbody><?php foreach ($observationRows as $observation): ?>
                    <tr>
                        <td><?= esc($observation['actual_observation_date']) ?> <span class="small text-secondary">#<?= esc($observation['id']) ?></span></td>
                        <td><?= esc($observation['reactor_name']) ?></td>
                        <td><?= $observation['average_weight'] === null || $observation['weight_method'] === 'NOT_AVAILABLE' ? '—' : esc($observation['average_weight']) ?><span class="d-block small text-secondary"><?= esc($methodLabels[$observation['weight_method']] ?? $observation['weight_method']) ?></span></td>
                        <td><?= $observation['average_length'] === null || $observation['length_method'] === 'NOT_AVAILABLE' ? '—' : esc($observation['average_length']) ?><span class="d-block small text-secondary"><?= esc($methodLabels[$observation['length_method']] ?? $observation['length_method']) ?></span></td>
                        <td><?= $observation['population_value'] === null ? '—' : esc($observation['population_value']) ?><span class="d-block small text-secondary"><?= esc($populationLabels[$observation['population_status']] ?? $observation['population_status']) ?></span></td>
                    </tr>
                <?php endforeach ?></tbody>
            </table>
        </div>
    <?php endif ?>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(() => {
    const weightChart = <?= json_encode($weightChart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const lengthChart = <?= json_encode($lengthChart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const populationChart = <?= json_encode($populationChart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const dailyFeedCharts = <?= json_encode($dailyFeedCharts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const weeklyFeedCharts = <?= json_encode($weeklyFeedCharts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const methodLabels = {
        INDIVIDUAL: 'Individual (rata-rata sampel)',
        DIRECT_AVERAGE: 'Rata-rata langsung',
        NOT_AVAILABLE: 'Tidak tersedia'
    };
    const populationLabels = {
        MEASURED_POSITIVE: 'Terukur — positif',
        MEASURED_ZERO: 'Terukur — nol',
        NOT_MEASURED: 'Belum diukur',
        UNAVAILABLE: 'Tidak tersedia'
    };

    if (!window.Chart) return;

    function observationOptions(yTitle) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'nearest', intersect: false },
            scales: {
                x: {
                    type: 'linear',
                    title: { display: true, text: 'Tanggal observasi aktual' },
                    ticks: { callback: (value) => new Date(Number(value)).toISOString().slice(0, 10), maxTicksLimit: 8 }
                },
                y: { title: { display: true, text: yTitle } }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        title: (items) => items[0] && items[0].raw.date ? `${items[0].raw.date} · Observasi #${items[0].raw.observation_id}` : '',
                        label: (context) => {
                            const raw = context.raw;
                            const method = methodLabels[raw.method] || populationLabels[raw.status] || '';
                            return `${context.dataset.label}: ${raw.y}${method ? ` · ${method}` : ''}`;
                        }
                    }
                }
            }
        };
    }

    function drawObservationChart(id, chart, yTitle) {
        const canvas = document.getElementById(id);
        if (canvas && chart.hasMeasuredValue) {
            new Chart(canvas, { type: 'scatter', data: { datasets: chart.datasets }, options: observationOptions(yTitle) });
        }
    }

    drawObservationChart('observation-chart-0', weightChart, 'Berat rata-rata (unit belum dikonfirmasi)');
    drawObservationChart('observation-chart-1', lengthChart, 'Panjang rata-rata (unit belum dikonfirmasi)');
    drawObservationChart('population-chart', populationChart, 'Populasi tercatat');

    function drawFeedCharts(prefix, charts) {
        charts.forEach((chart, index) => {
            const canvas = document.getElementById(`${prefix}-${index}`);
            if (!canvas) return;
            new Chart(canvas, {
                type: 'bar',
                data: { labels: chart.labels, datasets: chart.datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { title: { display: true, text: 'Tanggal/periode kalender' } },
                        y: { beginAtZero: true, title: { display: true, text: `Jumlah pakan (${chart.unit || 'satuan belum tercatat'})` } }
                    }
                }
            });
        });
    }
    drawFeedCharts('daily-feed', dailyFeedCharts);
    drawFeedCharts('weekly-feed', weeklyFeedCharts);
})();
</script>
