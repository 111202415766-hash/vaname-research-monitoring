<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-secondary mb-0">Reaktor terdaftar pada penelitian VRMS.</p>
    <a class="btn btn-primary" href="<?= site_url('reactors/create') ?>">
        <i data-lucide="plus" class="me-1"></i>Tambah Reaktor
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Kode</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($reactors === []): ?>
                <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada reaktor. Tambahkan reaktor pertama untuk memulai penelitian.</td></tr>
            <?php else: ?>
                <?php foreach ($reactors as $reactor): ?>
                    <tr>
                        <td><?= esc($reactor['name']) ?></td>
                        <td><?= esc($reactor['code'] ?: '-') ?></td>
                        <td>
                            <?php if ((int) $reactor['is_active'] === 1): ?>
                                <span class="badge text-bg-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            <?php endif ?>
                        </td>
                        <td class="text-end">
                            <a class="btn btn-outline-primary btn-sm" href="<?= site_url('reactors/' . $reactor['id']) ?>">Detail</a>
                            <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('reactors/' . $reactor['id'] . '/edit') ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach ?>
            <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
