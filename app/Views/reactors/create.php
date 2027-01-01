<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="post" action="<?= site_url('reactors') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="name" class="form-label">Nama reaktor</label>
                    <input type="text" class="form-control" id="name" name="name" value="<?= esc(old('name')) ?>" maxlength="150" required>
                </div>
                <div class="col-md-4">
                    <label for="code" class="form-label">Kode reaktor <span class="text-secondary">(TBD format)</span></label>
                    <input type="text" class="form-control" id="code" name="code" value="<?= esc(old('code')) ?>" maxlength="100">
                </div>
                <div class="col-12">
                    <label for="description" class="form-label">Deskripsi</label>
                    <textarea class="form-control" id="description" name="description" rows="4" maxlength="1000"><?= esc(old('description')) ?></textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a class="btn btn-outline-secondary" href="<?= site_url('reactors') ?>">Batal</a>
            </div>
        </form>
    </div>
</div>
