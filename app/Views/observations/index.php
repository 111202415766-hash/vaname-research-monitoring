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
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <p class="text-secondary mb-0">Catatan aktual per reaktor; data tidak aktif tetap tersedia dalam histori.</p>
    <a class="btn btn-primary" href="<?= site_url('observations/create') ?>">Tambah observasi</a>
</div>

<form class="card card-body mb-3" method="get" action="<?= site_url('observations') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label for="reactor_id" class="form-label">Reaktor</label>
            <select id="reactor_id" name="reactor_id" class="form-select">
                <option value="">Semua reaktor</option>
                <?php foreach ($reactors as $reactor): ?>
                    <option value="<?= esc($reactor['id']) ?>" <?= (string) $filters['reactor_id'] === (string) $reactor['id'] ? 'selected' : '' ?>>
                        <?= esc($reactor['name']) ?><?= $reactor['code'] ? ' (' . esc($reactor['code']) . ')' : '' ?>
                    </option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-md-3">
            <label for="from" class="form-label">Tanggal dari</label>
            <input id="from" name="from" type="date" class="form-control" value="<?= esc($filters['from']) ?>">
        </div>
        <div class="col-md-3">
            <label for="to" class="form-label">Tanggal sampai</label>
            <input id="to" name="to" type="date" class="form-control" value="<?= esc($filters['to']) ?>">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-outline-primary flex-grow-1" type="submit">Filter</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('observations') ?>">Reset</a>
        </div>
    </div>
</form>

<div class="card">
    <?php if ($observations === []): ?>
        <div class="card-body py-5 text-center">
            <h2 class="h5">Belum ada observasi</h2>
            <p class="text-secondary mb-3">Catatan yang dimasukkan peneliti akan muncul di sini.</p>
            <a class="btn btn-primary" href="<?= site_url('observations/create') ?>">Tambah observasi</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Tanggal aktual</th><th>Reaktor</th><th>Berat</th><th>Panjang</th><th>Populasi</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($observations as $observation): ?>
                    <tr>
                        <td><?= esc($observation['actual_observation_date']) ?></td>
                        <td><?= esc($observation['reactor_name']) ?><?= $observation['reactor_code'] ? '<div class="small text-secondary">' . esc($observation['reactor_code']) . '</div>' : '' ?></td>
                        <td><?= $observation['average_weight'] === null ? '—' : esc($observation['average_weight']) ?><span class="small text-secondary d-block"><?= esc($methodLabels[$observation['weight_method']] ?? $observation['weight_method']) ?><?= $observation['weight_sample_count'] !== null ? ' · n=' . esc($observation['weight_sample_count']) : '' ?></span></td>
                        <td><?= $observation['average_length'] === null ? '—' : esc($observation['average_length']) ?><span class="small text-secondary d-block"><?= esc($methodLabels[$observation['length_method']] ?? $observation['length_method']) ?><?= $observation['length_sample_count'] !== null ? ' · n=' . esc($observation['length_sample_count']) : '' ?></span></td>
                        <td><?= $observation['population_value'] === null ? '—' : esc($observation['population_value']) ?><span class="small text-secondary d-block"><?= esc($populationLabels[$observation['population_status']] ?? $observation['population_status']) ?></span></td>
                        <td><?= (int) $observation['is_active'] === 1 ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Tidak aktif</span>' ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="<?= site_url('observations/' . $observation['id']) ?>">Detail</a>
                            <?php if ((int) $observation['is_active'] === 1): ?>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('observations/' . $observation['id'] . '/edit') ?>">Koreksi</a>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
