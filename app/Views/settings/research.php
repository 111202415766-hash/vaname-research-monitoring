<?php if ($research === null): ?>
    <div class="alert alert-warning mb-0">
        Record penelitian utama belum tersedia. Hubungi administrator untuk inisialisasi data penelitian.
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Identitas Penelitian</div>
        <div class="card-body">
            <form method="post" action="<?= site_url('settings/research') ?>">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="title" class="form-label">Judul penelitian <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control"
                            id="title"
                            name="title"
                            value="<?= esc(old('title', $research['title'] ?? '')) ?>"
                            maxlength="255"
                            required
                        >
                    </div>
                    <div class="col-md-4">
                        <label for="start_date" class="form-label">Tanggal mulai penelitian <span class="text-danger">*</span></label>
                        <input
                            type="date"
                            class="form-control"
                            id="start_date"
                            name="start_date"
                            value="<?= esc(old('start_date', $research['start_date'] ?? '')) ?>"
                            required
                        >
                    </div>
                    <div class="col-md-4">
                        <label for="sampling_warning_threshold_percent" class="form-label">Ambang peringatan proporsi sampel (opsional)</label>
                        <div class="input-group">
                            <input
                                type="number"
                                class="form-control"
                                id="sampling_warning_threshold_percent"
                                name="sampling_warning_threshold_percent"
                                value="<?= esc(old('sampling_warning_threshold_percent', $research['sampling_warning_threshold_percent'] ?? '')) ?>"
                                min="0"
                                max="100"
                                step="0.01"
                                placeholder="Kosong = tidak ada ambang"
                            >
                            <span class="input-group-text">%</span>
                        </div>
                        <div class="form-text">Ini hanya ambang peringatan perangkat lunak, bukan batas sampling ilmiah. Kosongkan jika belum disetujui. 80% hanya contoh untuk pengujian awal.</div>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label">Deskripsi penelitian</label>
                        <textarea
                            class="form-control"
                            id="description"
                            name="description"
                            rows="4"
                            maxlength="5000"
                            placeholder="Ringkasan tujuan, lokasi, atau catatan umum penelitian (opsional)"
                        ><?= esc(old('description', $research['description'] ?? '')) ?></textarea>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a class="btn btn-outline-secondary" href="<?= site_url('reports') ?>">Lihat di Laporan</a>
                </div>
            </form>
        </div>
    </div>
<?php endif ?>
