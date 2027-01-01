<?php
$isEdit = $transaction !== null;
$selectedReactor = old('reactor_id', $transaction['reactor_id'] ?? '');
$feedDate = old('feeding_date', $transaction['feeding_date'] ?? date('Y-m-d'));
$feedTime = old('feeding_time', isset($transaction['feeding_time']) ? substr($transaction['feeding_time'], 0, 8) : '');
?>
<?php if ($reactors === []): ?>
    <div class="alert alert-warning">Belum ada reaktor aktif. Tambahkan atau aktifkan reaktor sebelum mencatat pemberian pakan.</div>
<?php endif ?>
<form method="post" action="<?= esc($action) ?>">
    <?= csrf_field() ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Data kejadian pemberian pakan</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="reactor_id">Reaktor <span class="text-danger">*</span></label>
                    <select class="form-select" id="reactor_id" name="reactor_id" required>
                        <option value="">Pilih reaktor</option>
                        <?php foreach ($reactors as $reactor): ?>
                            <option value="<?= esc($reactor['id']) ?>" <?= (string) $selectedReactor === (string) $reactor['id'] ? 'selected' : '' ?>>
                                <?= esc($reactor['name']) ?><?= $reactor['code'] ? ' (' . esc($reactor['code']) . ')' : '' ?>
                            </option>
                        <?php endforeach ?>
                        <?php if ($isEdit && !in_array((int) $transaction['reactor_id'], array_map(static fn ($r) => (int) $r['id'], $reactors), true)): ?>
                            <option value="<?= esc($transaction['reactor_id']) ?>" selected><?= esc($transaction['reactor_name']) ?> (reaktor nonaktif — tetap pada transaksi)</option>
                        <?php endif ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="feeding_date">Tanggal pemberian <span class="text-danger">*</span></label>
                    <input class="form-control" id="feeding_date" name="feeding_date" type="date" required value="<?= esc($feedDate) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="feeding_time">Waktu pemberian (opsional)</label>
                    <input class="form-control" id="feeding_time" name="feeding_time" type="time" step="1" value="<?= esc($feedTime) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="feed_quantity">Jumlah pakan <span class="text-danger">*</span></label>
                    <input class="form-control" id="feed_quantity" name="feed_quantity" type="number" min="0.0001" step="0.0001" required value="<?= esc(old('feed_quantity', $transaction['feed_quantity'] ?? '')) ?>">
                    <div class="form-text">Kolom database saat ini menerima maksimal 4 angka desimal; presisi penelitian masih perlu dikonfirmasi.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="feed_unit">Satuan pakan <span class="text-danger">*</span></label>
                    <?php if ($allowedUnits !== []): ?>
                        <select class="form-select" id="feed_unit" name="feed_unit" required>
                            <option value="">Pilih satuan</option>
                            <?php foreach ($allowedUnits as $unit): ?>
                                <option value="<?= esc($unit) ?>" <?= old('feed_unit', $transaction['feed_unit'] ?? '') === $unit ? 'selected' : '' ?>><?= esc($unit) ?></option>
                            <?php endforeach ?>
                        </select>
                        <div class="form-text">Daftar satuan dikonfigurasi pada <code>app/Config/Feed.php</code>; rekap tetap memisahkan satuan dan tidak mengonversi.</div>
                    <?php else: ?>
                        <input class="form-control" id="feed_unit" name="feed_unit" maxlength="50" required value="<?= esc(old('feed_unit', $transaction['feed_unit'] ?? '')) ?>" placeholder="Masukkan satuan yang digunakan">
                        <div class="form-text">Satuan penelitian belum dikukuhkan. Gunakan ejaan yang sama; rekap memisahkan satuan dan tidak mengonversi. Daftar tetap dapat dikunci lewat <code>app/Config/Feed.php</code>.</div>
                    <?php endif ?>
                </div>
                <div class="col-12">
                    <label class="form-label" for="note">Catatan</label>
                    <textarea class="form-control" id="note" name="note" rows="3" maxlength="5000"><?= esc(old('note', $transaction['note'] ?? '')) ?></textarea>
                </div>
                <?php if ($isEdit): ?>
                    <div class="col-12">
                        <label class="form-label" for="correction_reason">Alasan koreksi (opsional)</label>
                        <textarea class="form-control" id="correction_reason" name="correction_reason" rows="2" maxlength="2000"><?= esc(old('correction_reason')) ?></textarea>
                    </div>
                <?php endif ?>
            </div>
            <div class="alert alert-info small mt-3 mb-0">Satu transaksi adalah satu kejadian pemberian pakan. Catat kejadian berikutnya sebagai transaksi terpisah.</div>
        </div>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit" <?= $reactors === [] ? 'disabled' : '' ?>><?= $isEdit ? 'Simpan koreksi' : 'Simpan transaksi' ?></button>
        <a class="btn btn-outline-secondary" href="<?= $isEdit ? site_url('feed/' . $transaction['id']) : site_url('feed') ?>">Batal</a>
    </div>
</form>
