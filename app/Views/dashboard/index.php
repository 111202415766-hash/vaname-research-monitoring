<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">Reaktor aktif</div>
                <div class="fs-2 fw-semibold"><?= esc($activeReactorCount) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">Observasi aktif</div>
                <div class="fs-2 fw-semibold"><?= esc($observationCount) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">Transaksi pakan aktif</div>
                <div class="fs-2 fw-semibold"><?= esc($feedTransactionCount) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Pakan hari ini · <?= esc($today) ?></div>
            <?php if ($todayFeedTotals === []): ?>
                <div class="card-body text-secondary">Belum ada transaksi pakan aktif untuk tanggal ini.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Satuan</th><th>Transaksi</th><th>Total pakan</th></tr></thead>
                        <tbody><?php foreach ($todayFeedTotals as $total): ?>
                            <tr>
                                <td><?= esc($total['feed_unit'] !== '' ? $total['feed_unit'] : 'Satuan belum tercatat') ?></td>
                                <td><?= esc($total['transaction_count']) ?></td>
                                <td><?= esc($total['total_quantity']) ?></td>
                            </tr>
                        <?php endforeach ?></tbody>
                    </table>
                </div>
            <?php endif ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Pemberian pakan terbaru</div>
            <?php if ($recentFeedTransactions === []): ?>
                <div class="card-body text-secondary">Belum ada transaksi pakan aktif.</div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recentFeedTransactions as $feed): ?>
                        <a class="list-group-item list-group-item-action" href="<?= site_url('feed/' . $feed['id']) ?>">
                            <div class="d-flex justify-content-between gap-2">
                                <span><?= esc($feed['reactor_name']) ?></span>
                                <span class="text-nowrap"><?= esc($feed['feeding_date']) ?><?= $feed['feeding_time'] ? ' · ' . esc($feed['feeding_time']) : '' ?></span>
                            </div>
                            <span class="small text-secondary"><?= esc($feed['feed_quantity']) ?> <?= esc($feed['feed_unit'] ?: 'Satuan belum tercatat') ?></span>
                        </a>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Aktivitas terbaru</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Entitas</th>
                    <th>Tindakan</th>
                    <th>Alasan</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($recentActivities === []): ?>
                <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada aktivitas yang tersimpan.</td></tr>
            <?php else: ?>
                <?php foreach ($recentActivities as $activity): ?>
                    <tr>
                        <td><?= esc($activity['occurred_at']) ?></td>
                        <td><?= esc($activity['entity_type']) ?> #<?= esc($activity['entity_id']) ?></td>
                        <td><?= esc($activity['action']) ?></td>
                        <td><?= esc($activity['reason'] ?: '-') ?></td>
                    </tr>
                <?php endforeach ?>
            <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
