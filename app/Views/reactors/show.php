<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="h4 mb-1"><?= esc($reactor['name']) ?></h2>
        <div class="text-secondary">Kode: <?= esc($reactor['code'] ?: '-') ?></div>
    </div>
    <a class="btn btn-outline-secondary" href="<?= site_url('reactors/' . $reactor['id'] . '/edit') ?>">
        <i data-lucide="pencil" class="me-1"></i>Edit
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="fw-semibold mb-2">Deskripsi</div>
                <p class="mb-0"><?= $reactor['description'] ? esc($reactor['description']) : '<span class="text-secondary">Belum ada deskripsi.</span>' ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="fw-semibold mb-2">Status</div>
                <?php if ((int) $reactor['is_active'] === 1): ?>
                    <span class="badge text-bg-success">Aktif</span>
                <?php else: ?>
                    <span class="badge text-bg-secondary">Nonaktif</span>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Observasi</div>
            <div class="card-body">
                <?php if ($observations === []): ?>
                    <p class="text-secondary mb-0">Belum ada observasi untuk reaktor ini.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($observations as $observation): ?>
                            <div class="list-group-item px-0"><?= esc($observation['actual_observation_date']) ?></div>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Transaksi pakan</div>
            <div class="card-body">
                <?php if ($feeds === []): ?>
                    <p class="text-secondary mb-0">Belum ada transaksi pakan untuk reaktor ini.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($feeds as $feed): ?>
                            <div class="list-group-item px-0">
                                <?= esc($feed['feeding_date']) ?> - <?= esc($feed['feed_quantity']) ?> <?= esc($feed['feed_unit'] ?: '') ?>
                            </div>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>

<?php if ((int) $reactor['is_active'] === 1): ?>
<div class="card border-danger border-1 mt-4">
    <div class="card-body">
        <h3 class="h6">Nonaktifkan reaktor</h3>
        <p class="text-secondary small">Riwayat observasi dan transaksi pakan tetap dipertahankan.</p>
        <form method="post" action="<?= site_url('reactors/' . $reactor['id'] . '/deactivate') ?>" onsubmit="return confirm('Nonaktifkan reaktor ini?')">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="reason" class="form-label">Alasan</label>
                <input type="text" class="form-control" id="reason" name="reason" maxlength="255">
            </div>
            <button type="submit" class="btn btn-outline-danger">Nonaktifkan</button>
        </form>
    </div>
</div>
<?php endif ?>
