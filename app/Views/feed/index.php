<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-secondary mb-0">Satu baris mewakili satu kejadian pemberian pakan.</p>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="<?= site_url('feed/summaries') ?>">Rekapitulasi</a>
        <a class="btn btn-primary" href="<?= site_url('feed/create') ?>">Tambah transaksi</a>
    </div>
</div>

<form class="card card-body mb-3" method="get" action="<?= site_url('feed') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-lg-3 col-md-6">
            <label for="reactor_id" class="form-label">Reaktor</label>
            <select class="form-select" id="reactor_id" name="reactor_id">
                <option value="">Semua reaktor</option>
                <?php foreach ($reactors as $reactor): ?>
                    <option value="<?= esc($reactor['id']) ?>" <?= (string) $filters['reactor_id'] === (string) $reactor['id'] ? 'selected' : '' ?>>
                        <?= esc($reactor['name']) ?><?= $reactor['code'] ? ' (' . esc($reactor['code']) . ')' : '' ?>
                    </option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-lg-2 col-md-6">
            <label for="from" class="form-label">Tanggal dari</label>
            <input class="form-control" id="from" name="from" type="date" value="<?= esc($filters['from']) ?>">
        </div>
        <div class="col-lg-2 col-md-6">
            <label for="to" class="form-label">Tanggal sampai</label>
            <input class="form-control" id="to" name="to" type="date" value="<?= esc($filters['to']) ?>">
        </div>
        <div class="col-lg-3 col-md-6">
            <label for="q" class="form-label">Pencarian</label>
            <input class="form-control" id="q" name="q" value="<?= esc($filters['q']) ?>" maxlength="100" placeholder="Reaktor, satuan, catatan, atau ID">
        </div>
        <div class="col-lg-2 d-flex gap-2">
            <button class="btn btn-outline-primary flex-grow-1" type="submit">Filter</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('feed') ?>">Reset</a>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <?php if ($transactions === []): ?>
        <div class="card-body text-center py-5">
            <h2 class="h5">Belum ada transaksi pakan</h2>
            <p class="text-secondary">Transaksi yang dicatat peneliti akan muncul di sini.</p>
            <a class="btn btn-primary" href="<?= site_url('feed/create') ?>">Tambah transaksi</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Tanggal dan waktu</th><th>Reaktor</th><th>Jumlah</th><th>Catatan</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><?= esc($transaction['feeding_date']) ?><span class="d-block small text-secondary"><?= esc($transaction['feeding_time'] ?: 'Waktu tidak dicatat') ?></span></td>
                        <td><?= esc($transaction['reactor_name']) ?><?= $transaction['reactor_code'] ? '<span class="d-block small text-secondary">' . esc($transaction['reactor_code']) . '</span>' : '' ?></td>
                        <td class="text-nowrap"><?= esc($transaction['feed_quantity']) ?> <?= esc($transaction['feed_unit'] ?: 'Satuan belum tercatat') ?></td>
                        <td><?= $transaction['note'] ? esc(mb_strimwidth($transaction['note'], 0, 100, '…')) : '—' ?></td>
                        <td><?= (int) $transaction['is_active'] === 1 ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' ?></td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="<?= site_url('feed/' . $transaction['id']) ?>">Detail</a>
                            <?php if ((int) $transaction['is_active'] === 1): ?>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('feed/' . $transaction['id'] . '/edit') ?>">Koreksi</a>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <div class="card-body border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="small text-secondary">Menampilkan <?= count($transactions) ?> transaksi pada halaman ini.</span>
            <?= $pager->links() ?>
        </div>
    <?php endif ?>
</div>
