<?php
$populationLabels = [
    'MEASURED_POSITIVE' => 'Terukur — positif',
    'MEASURED_ZERO' => 'Terukur — nol',
    'NOT_MEASURED' => 'Belum diukur',
    'UNAVAILABLE' => 'Tidak tersedia',
];
$methodLabels = [
    'INDIVIDUAL' => 'Individual (rata-rata sampel)',
    'DIRECT_AVERAGE' => 'Rata-rata langsung',
    'NOT_AVAILABLE' => 'Tidak tersedia',
];
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <div class="text-secondary"><?= esc($observation['reactor_name']) ?><?= $observation['reactor_code'] ? ' · ' . esc($observation['reactor_code']) : '' ?> · <?= esc($observation['actual_observation_date']) ?></div>
    <div class="d-flex gap-2">
        <?php if ((int) $observation['is_active'] === 1): ?>
            <a class="btn btn-outline-primary" href="<?= site_url('observations/' . $observation['id'] . '/edit') ?>">Koreksi</a>
            <form method="post" action="<?= site_url('observations/' . $observation['id'] . '/deactivate') ?>" onsubmit="return confirm('Nonaktifkan observasi ini? Histori akan tetap disimpan.')">
                <?= csrf_field() ?>
                <input class="form-control form-control-sm mb-1" name="reason" maxlength="2000" aria-label="Alasan deaktivasi (opsional)" placeholder="Alasan deaktivasi (opsional)">
                <button class="btn btn-outline-danger" type="submit">Nonaktifkan</button>
            </form>
        <?php else: ?><span class="badge text-bg-secondary align-self-center">Tidak aktif</span><?php endif ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 text-secondary">Berat rata-rata</h2>
            <div class="display-6"><?= $observation['average_weight'] === null ? '—' : esc($observation['average_weight']) ?></div>
            <div class="small text-secondary"><?= esc($methodLabels[$observation['weight_method']] ?? $observation['weight_method']) ?><?= $observation['weight_sample_count'] !== null ? ' · jumlah sampel ' . esc($observation['weight_sample_count']) : '' ?></div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 text-secondary">Panjang rata-rata</h2>
            <div class="display-6"><?= $observation['average_length'] === null ? '—' : esc($observation['average_length']) ?></div>
            <div class="small text-secondary"><?= esc($methodLabels[$observation['length_method']] ?? $observation['length_method']) ?><?= $observation['length_sample_count'] !== null ? ' · jumlah sampel ' . esc($observation['length_sample_count']) : '' ?></div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 text-secondary">Populasi</h2>
            <div class="display-6"><?= $observation['population_value'] === null ? '—' : esc($observation['population_value']) ?></div>
            <div class="small text-secondary"><?= esc($populationLabels[$observation['population_status']] ?? $observation['population_status']) ?></div>
        </div></div>
    </div>
</div>

<?php if ($observation['notes'] !== null && $observation['notes'] !== ''): ?>
    <div class="card mb-3"><div class="card-body"><h2 class="h6">Catatan</h2><p class="mb-0"><?= nl2br(esc($observation['notes'])) ?></p></div></div>
<?php endif ?>

<div class="card mb-3">
    <div class="card-header bg-white fw-semibold">Sampel individual</div>
    <?php $individualSamples = array_values(array_filter($samples, static fn (array $sample): bool => $sample['individual_weight'] !== null || $sample['individual_length'] !== null)); ?>
    <?php if ($individualSamples === []): ?>
        <div class="card-body text-secondary">Tidak ada pengukuran individual untuk observasi ini.</div>
    <?php else: ?>
        <div class="table-responsive"><table class="table mb-0 align-middle">
            <thead class="table-light"><tr><th>Kode sampel</th><th>Berat individual</th><th>Panjang individual</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($individualSamples as $sample): ?>
                <tr>
                    <td><?= esc($sample['sample_code']) ?></td>
                    <td><?= $sample['individual_weight'] === null ? 'Tidak diukur' : esc($sample['individual_weight']) ?></td>
                    <td><?= $sample['individual_length'] === null ? 'Tidak diukur' : esc($sample['individual_length']) ?></td>
                    <td><?= (int) $sample['is_active'] === 1 ? 'Aktif' : 'Dinonaktifkan' ?></td>
                </tr>
            <?php endforeach ?></tbody>
        </table></div>
    <?php endif ?>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Riwayat perubahan</div>
    <?php if ($auditHistory === []): ?>
        <div class="card-body text-secondary">Belum ada catatan audit.</div>
    <?php else: ?>
        <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>Waktu</th><th>Pelaku</th><th>Target</th><th>Tindakan</th><th>Field</th><th>Sebelum</th><th>Sesudah</th><th>Alasan</th></tr></thead>
            <tbody><?php foreach ($auditHistory as $audit): ?>
                <tr>
                    <td class="text-nowrap"><?= esc($audit['occurred_at']) ?></td>
                    <td><?= esc($audit['actor_username'] ?? '—') ?></td>
                    <td><?= esc($audit['entity_type']) ?> #<?= esc($audit['entity_id']) ?></td>
                    <td><?= esc($audit['action']) ?></td>
                    <td><?= esc($audit['field_name'] ?? '—') ?></td>
                    <td class="text-break"><?= esc($audit['old_value'] ?? '—') ?></td>
                    <td class="text-break"><?= esc($audit['new_value'] ?? '—') ?></td>
                    <td><?= esc($audit['reason'] ?? '—') ?></td>
                </tr>
            <?php endforeach ?></tbody>
        </table></div>
    <?php endif ?>
</div>
