<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="text-secondary">
        Transaksi #<?= esc($transaction['id']) ?> · <?= esc($transaction['reactor_name']) ?>
        <?= $transaction['reactor_code'] ? ' (' . esc($transaction['reactor_code']) . ')' : '' ?>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="<?= site_url('feed') ?>">Kembali ke transaksi</a>
        <?php if ((int) $transaction['is_active'] === 1): ?>
            <a class="btn btn-outline-primary" href="<?= site_url('feed/' . $transaction['id'] . '/edit') ?>">Koreksi</a>
        <?php endif ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h2 class="h6 text-secondary">Tanggal dan waktu</h2>
        <div class="fs-5"><?= esc($transaction['feeding_date']) ?></div>
        <div class="text-secondary"><?= esc($transaction['feeding_time'] ?: 'Waktu tidak dicatat') ?></div>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h2 class="h6 text-secondary">Jumlah</h2>
        <div class="display-6"><?= esc($transaction['feed_quantity']) ?></div>
        <div class="text-secondary"><?= esc($transaction['feed_unit'] ?: 'Satuan belum tercatat') ?></div>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h2 class="h6 text-secondary">Status transaksi</h2>
        <div><?= (int) $transaction['is_active'] === 1 ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' ?></div>
        <div class="small text-secondary mt-2">Dicatat oleh <?= esc($transaction['created_by_username'] ?: 'tidak tersedia') ?></div>
        <div class="small text-secondary">Terakhir diubah oleh <?= esc($transaction['updated_by_username'] ?: 'tidak tersedia') ?></div>
    </div></div></div>
</div>

<?php if ($transaction['note'] !== null && $transaction['note'] !== ''): ?>
    <div class="card mb-3"><div class="card-body"><h2 class="h6">Catatan</h2><p class="mb-0"><?= nl2br(esc($transaction['note'])) ?></p></div></div>
<?php endif ?>

<?php if ((int) $transaction['is_active'] === 1): ?>
    <div class="card border-danger mb-3">
        <div class="card-body">
            <h2 class="h6">Nonaktifkan transaksi</h2>
            <p class="small text-secondary">Transaksi tetap tersimpan dalam histori tetapi tidak masuk rekap transaksi aktif.</p>
            <form method="post" action="<?= site_url('feed/' . $transaction['id'] . '/deactivate') ?>" onsubmit="return confirm('Nonaktifkan transaksi ini?')">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="reason">Alasan (opsional)</label>
                    <input class="form-control" id="reason" name="reason" maxlength="2000">
                </div>
                <button class="btn btn-outline-danger" type="submit">Nonaktifkan transaksi</button>
            </form>
        </div>
    </div>
<?php endif ?>

<div class="card">
    <div class="card-header bg-white fw-semibold">Riwayat audit</div>
    <?php if ($auditHistory === []): ?>
        <div class="card-body text-secondary">Belum ada catatan audit.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Waktu</th><th>Pelaku</th><th>Tindakan</th><th>Field</th><th>Sebelum</th><th>Sesudah</th><th>Alasan</th></tr></thead>
                <tbody><?php foreach ($auditHistory as $audit): ?>
                    <tr>
                        <td class="text-nowrap"><?= esc($audit['occurred_at']) ?></td>
                        <td><?= esc($audit['actor_username'] ?: '—') ?></td>
                        <td><?= esc($audit['action']) ?></td>
                        <td><?= esc($audit['field_name'] ?: '—') ?></td>
                        <td class="text-break"><?= esc($audit['old_value'] ?? '—') ?></td>
                        <td class="text-break"><?= esc($audit['new_value'] ?? '—') ?></td>
                        <td><?= esc($audit['reason'] ?: '—') ?></td>
                    </tr>
                <?php endforeach ?></tbody>
            </table>
        </div>
    <?php endif ?>
</div>
