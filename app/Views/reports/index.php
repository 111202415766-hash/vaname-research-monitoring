<?php
$query = http_build_query(array_filter($filters, static fn (string $value): bool => $value !== ''));
$pdfUrl = site_url('reports/pdf') . ($query === '' ? '' : '?' . $query);
$xlsxUrl = site_url('reports/xlsx') . ($query === '' ? '' : '?' . $query);
$research = $report['research'] ?? null;
$methodLabel = static fn (?string $method): string => match ($method) {
    'INDIVIDUAL' => 'Individual',
    'DIRECT_AVERAGE' => 'Rata-rata langsung',
    'NOT_AVAILABLE' => 'Tidak tersedia',
    default => 'Tidak tercatat',
};
$populationLabel = static fn (?string $status): string => match ($status) {
    'MEASURED_POSITIVE' => 'Terukur',
    'MEASURED_ZERO' => 'Terukur (0)',
    'NOT_MEASURED' => 'Belum diukur',
    'UNAVAILABLE' => 'Tidak tersedia',
    default => 'Status tidak tercatat',
};
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1">Pratinjau Laporan</h2>
        <p class="text-secondary mb-0">Data bersumber dari catatan penelitian yang tersimpan. Nilai kosong tetap ditampilkan sebagai tidak tersedia.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-danger" href="<?= esc($pdfUrl) ?>">Unduh PDF</a>
        <a class="btn btn-success" href="<?= esc($xlsxUrl) ?>">Unduh Excel (.xlsx)</a>
    </div>
</div>

<form class="card card-body mb-4" method="get" action="<?= site_url('reports') ?>">
    <div class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="reactor_id">Reaktor</label>
            <select class="form-select" id="reactor_id" name="reactor_id">
                <option value="">Semua reaktor</option>
                <?php foreach ($reactors as $reactor): ?>
                    <option value="<?= esc($reactor['id']) ?>" <?= $filters['reactor_id'] === (string) $reactor['id'] ? 'selected' : '' ?>>
                        <?= esc($reactor['name']) ?><?= $reactor['code'] ? ' (' . esc($reactor['code']) . ')' : '' ?>
                    </option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="from">Tanggal dari</label>
            <input class="form-control" type="date" id="from" name="from" value="<?= esc($filters['from']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="to">Tanggal sampai</label>
            <input class="form-control" type="date" id="to" name="to" value="<?= esc($filters['to']) ?>">
        </div>
        <div class="col-md-2 d-grid">
            <button class="btn btn-primary" type="submit">Terapkan</button>
        </div>
    </div>
</form>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Observasi', $report['summary']['observation_total'], $report['summary']['observation_active'] . ' aktif'],
        ['Sampel', $report['summary']['sample_total'], $report['summary']['sample_active'] . ' aktif'],
        ['Transaksi pakan', $report['summary']['feed_total'], $report['summary']['feed_active'] . ' aktif'],
    ] as [$label, $total, $active]): ?>
        <div class="col-sm-4">
            <div class="card h-100"><div class="card-body">
                <div class="text-secondary"><?= esc($label) ?></div>
                <div class="display-6"><?= esc($total) ?></div>
                <div class="small text-secondary"><?= esc($active) ?></div>
            </div></div>
        </div>
    <?php endforeach ?>
</div>

<section class="card mb-4">
    <div class="card-header fw-semibold">Identitas Penelitian</div>
    <div class="card-body">
        <?php if ($research): ?>
            <h3 class="h5"><?= esc($research['title'] ?: 'Judul belum dicatat') ?></h3>
            <dl class="row mb-0">
                <dt class="col-sm-3">Tanggal mulai</dt><dd class="col-sm-9"><?= esc($research['start_date'] ?: 'Belum dicatat') ?></dd>
                <dt class="col-sm-3">Deskripsi</dt><dd class="col-sm-9"><?= nl2br(esc($research['description'] ?: 'Belum dicatat')) ?></dd>
            </dl>
        <?php else: ?>
            <p class="text-secondary mb-0">Identitas penelitian belum tersedia.</p>
        <?php endif ?>
    </div>
</section>

<section class="card mb-4">
    <div class="card-header fw-semibold">Daftar Reaktor</div>
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead><tr><th>Nama</th><th>Kode</th><th>Status</th><th>Deskripsi</th></tr></thead>
            <tbody>
            <?php if ($report['reactors'] === []): ?>
                <tr><td class="text-secondary text-center py-4" colspan="4">Tidak ada reaktor pada filter ini.</td></tr>
            <?php else: foreach ($report['reactors'] as $reactor): ?>
                <tr>
                    <td><?= esc($reactor['name']) ?></td><td><?= esc($reactor['code'] ?: '—') ?></td>
                    <td><?= (int) $reactor['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></td>
                    <td><?= esc($reactor['description'] ?: '—') ?></td>
                </tr>
            <?php endforeach; endif ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card mb-4">
    <div class="card-header fw-semibold">Data Observasi</div>
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead><tr><th>Tanggal</th><th>Reaktor</th><th>Populasi</th><th>Berat rata-rata</th><th>Panjang rata-rata</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($report['observations'] === []): ?>
                <tr><td class="text-secondary text-center py-4" colspan="6">Belum ada data observasi untuk filter ini.</td></tr>
            <?php else: foreach ($report['observations'] as $observation): ?>
                <tr>
                    <td><?= esc($observation['actual_observation_date']) ?></td>
                    <td><?= esc($observation['reactor_name']) ?></td>
                    <td><?= esc($populationLabel($observation['population_status'])) ?><?= $observation['population_value'] !== null ? ': ' . esc($observation['population_value']) : '' ?></td>
                    <td><?= $observation['average_weight'] !== null ? esc($observation['average_weight']) : 'NULL' ?> <span class="text-secondary small">(<?= esc($methodLabel($observation['weight_method'])) ?>; n=<?= esc($observation['weight_sample_count'] ?? '—') ?>)</span></td>
                    <td><?= $observation['average_length'] !== null ? esc($observation['average_length']) : 'NULL' ?> <span class="text-secondary small">(<?= esc($methodLabel($observation['length_method'])) ?>; n=<?= esc($observation['length_sample_count'] ?? '—') ?>)</span></td>
                    <td><?= (int) $observation['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></td>
                </tr>
            <?php endforeach; endif ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card mb-4">
    <div class="card-header fw-semibold">Data Sampel Individual</div>
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead><tr><th>Tanggal observasi</th><th>Reaktor</th><th>Observasi</th><th>Identitas sampel</th><th>Berat</th><th>Panjang</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($report['samples'] === []): ?>
                <tr><td class="text-secondary text-center py-4" colspan="7">Tidak ada record sampel individual untuk filter ini.</td></tr>
            <?php else: foreach ($report['samples'] as $sample): ?>
                <tr>
                    <td><?= esc($sample['actual_observation_date']) ?></td><td><?= esc($sample['reactor_name']) ?></td>
                    <td>#<?= esc($sample['observation_id']) ?></td><td><?= esc($sample['sample_code']) ?></td>
                    <td><?= $sample['individual_weight'] !== null ? esc($sample['individual_weight']) : 'NULL' ?></td>
                    <td><?= $sample['individual_length'] !== null ? esc($sample['individual_length']) : 'NULL' ?></td>
                    <td><?= (int) $sample['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></td>
                </tr>
            <?php endforeach; endif ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card mb-4">
    <div class="card-header fw-semibold">Riwayat Pemberian Pakan</div>
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead><tr><th>Tanggal</th><th>Waktu</th><th>Reaktor</th><th>Jumlah</th><th>Satuan</th><th>Catatan</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($report['feeds'] === []): ?>
                <tr><td class="text-secondary text-center py-4" colspan="7">Belum ada transaksi pakan untuk filter ini.</td></tr>
            <?php else: foreach ($report['feeds'] as $feed): ?>
                <tr>
                    <td><?= esc($feed['feeding_date']) ?></td><td><?= esc($feed['feeding_time'] ?: '—') ?></td>
                    <td><?= esc($feed['reactor_name']) ?></td><td><?= esc($feed['feed_quantity']) ?></td>
                    <td><?= esc($feed['feed_unit'] ?: 'Tidak dicatat') ?></td><td><?= esc($feed['note'] ?: '—') ?></td>
                    <td><?= (int) $feed['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></td>
                </tr>
            <?php endforeach; endif ?>
            </tbody>
        </table>
    </div>
</section>

<div class="row g-4">
    <?php foreach (['daily_feed' => 'Rekap Pakan Harian', 'weekly_feed' => 'Rekap Pakan Mingguan (Kalender ISO, Senin–Minggu)'] as $key => $title): ?>
        <section class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold"><?= esc($title) ?></div>
                <div class="table-responsive"><table class="table table-sm table-striped mb-0">
                    <thead><tr><th>Periode</th><th>Reaktor</th><th>Transaksi</th><th>Total</th><th>Satuan</th></tr></thead>
                    <tbody>
                    <?php if ($report[$key] === []): ?>
                        <tr><td class="text-secondary text-center py-4" colspan="5">Tidak ada transaksi aktif untuk direkap.</td></tr>
                    <?php else: foreach ($report[$key] as $row): ?>
                        <tr>
                            <td><?= $key === 'daily_feed' ? esc($row['period_date']) : esc($row['week_start'] . ' – ' . $row['week_end']) ?></td>
                            <td><?= esc($row['reactor_name']) ?></td><td><?= esc($row['transaction_count']) ?></td>
                            <td><?= esc($row['total_quantity']) ?></td><td><?= esc($row['feed_unit'] ?: 'Tidak dicatat') ?></td>
                        </tr>
                    <?php endforeach; endif ?>
                    </tbody>
                </table></div>
            </div>
        </section>
    <?php endforeach ?>
</div>
