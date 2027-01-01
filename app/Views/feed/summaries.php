<div class="alert alert-info">
    Rekap hanya menghitung transaksi aktif. Rekap mingguan memakai kalender ISO Senin–Minggu; ini bukan definisi minggu penelitian. Total dengan satuan berbeda ditampilkan terpisah tanpa konversi.
</div>

<form class="card card-body mb-4" method="get" action="<?= site_url('feed/summaries') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="reactor_id">Reaktor</label>
            <select class="form-select" id="reactor_id" name="reactor_id">
                <option value="">Semua reaktor</option>
                <?php foreach ($reactors as $reactor): ?>
                    <option value="<?= esc($reactor['id']) ?>" <?= (string) $filters['reactor_id'] === (string) $reactor['id'] ? 'selected' : '' ?>>
                        <?= esc($reactor['name']) ?><?= $reactor['code'] ? ' (' . esc($reactor['code']) . ')' : '' ?>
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
            <button class="btn btn-outline-primary flex-grow-1" type="submit">Terapkan</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('feed/summaries') ?>">Reset</a>
        </div>
    </div>
</form>

<section class="mb-4">
    <h2 class="h5 mb-3">Rekap harian per reaktor</h2>
    <div class="card">
        <?php if ($daily === []): ?>
            <div class="card-body text-center text-secondary py-4">Belum ada transaksi aktif pada rentang filter ini.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Tanggal</th><th>Reaktor</th><th>Jumlah transaksi</th><th>Total pakan</th></tr></thead>
                    <tbody><?php foreach ($daily as $row): ?>
                        <tr>
                            <td><?= esc($row['period_date']) ?></td>
                            <td><?= esc($row['reactor_name']) ?><?= $row['reactor_code'] ? ' (' . esc($row['reactor_code']) . ')' : '' ?></td>
                            <td><?= esc($row['transaction_count']) ?></td>
                            <td><?= esc($row['total_quantity']) ?> <?= esc($row['feed_unit'] !== '' ? $row['feed_unit'] : 'Satuan belum tercatat') ?></td>
                        </tr>
                    <?php endforeach ?></tbody>
                </table>
            </div>
        <?php endif ?>
    </div>
</section>

<section>
    <h2 class="h5 mb-3">Rekap mingguan kalender per reaktor</h2>
    <div class="card">
        <?php if ($weekly === []): ?>
            <div class="card-body text-center text-secondary py-4">Belum ada transaksi aktif pada rentang filter ini.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Periode kalender</th><th>Reaktor</th><th>Jumlah transaksi</th><th>Total pakan</th></tr></thead>
                    <tbody><?php foreach ($weekly as $row): ?>
                        <tr>
                            <td><?= esc($row['week_start']) ?> — <?= esc($row['week_end']) ?></td>
                            <td><?= esc($row['reactor_name']) ?><?= $row['reactor_code'] ? ' (' . esc($row['reactor_code']) . ')' : '' ?></td>
                            <td><?= esc($row['transaction_count']) ?></td>
                            <td><?= esc($row['total_quantity']) ?> <?= esc($row['feed_unit'] !== '' ? $row['feed_unit'] : 'Satuan belum tercatat') ?></td>
                        </tr>
                    <?php endforeach ?></tbody>
                </table>
            </div>
        <?php endif ?>
    </div>
</section>
