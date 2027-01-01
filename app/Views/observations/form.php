<?php
$isEdit = $observation !== null;
$methodOptions = ['INDIVIDUAL' => 'Individual', 'DIRECT_AVERAGE' => 'Rata-rata langsung', 'NOT_AVAILABLE' => 'Tidak tersedia'];
$oldSamples = old('samples');
if (!is_array($oldSamples)) {
    $oldSamples = $samples;
}
$sampleIndexes = array_map('intval', array_keys($oldSamples));
$nextSampleIndex = $sampleIndexes === [] ? 0 : max($sampleIndexes) + 1;
$fieldErrors = session()->getFlashdata('fieldErrors') ?? [];
$defaultDate = $observation['actual_observation_date'] ?? date('Y-m-d');
$weightMethod = old('weight_method', $observation['weight_method'] ?? 'NOT_AVAILABLE');
$lengthMethod = old('length_method', $observation['length_method'] ?? 'NOT_AVAILABLE');
$populationStatus = old('population_status', $observation['population_status'] ?? 'NOT_MEASURED');
$sameSampleCount = old('sample_counts_same') === '1';
?>
<form
    id="observation-form"
    method="post"
    action="<?= esc($action) ?>"
    class="needs-validation"
    novalidate
    data-context-url="<?= esc(site_url('observations/context')) ?>"
    data-observation-id="<?= esc($observation['id'] ?? '') ?>"
    data-next-sample-index="<?= (int) $nextSampleIndex ?>"
    data-sampling-warning-threshold="<?= esc($samplingWarningThreshold ?? '') ?>"
>
    <?= csrf_field() ?>
    <div class="alert alert-info" role="note">
        Ambang peringatan proporsi sampel:
        <?php if ($samplingWarningThreshold !== null): ?>
            <strong><?= esc($samplingWarningThreshold) ?>%</strong>.
        <?php else: ?>
            <strong>belum dikonfigurasi</strong>; sistem hanya menampilkan proporsi tanpa ambang.
        <?php endif ?>
        Ambang ini merupakan bantuan perangkat lunak, bukan batas metodologi penelitian.
    </div>
    <div class="alert alert-warning d-none" id="context-warning" role="alert" aria-live="polite" tabindex="-1">
        <strong>Periksa kembali sebelum menyimpan</strong>
        <ul class="mb-2 mt-2" id="context-warning-list"></ul>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-sm btn-outline-secondary" type="button" id="review-context">Kembali dan periksa data</button>
            <button class="btn btn-sm btn-warning" type="button" id="continue-context">Tetap lanjutkan</button>
        </div>
    </div>
    <div class="alert alert-danger d-none" id="blocking-errors" role="alert" aria-live="assertive" tabindex="-1">
        Perbaiki nilai yang ditandai sebelum menyimpan observasi.
    </div>
    <div class="small text-danger mb-3 d-none" id="context-load-error" role="status" aria-live="polite"></div>
    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Informasi observasi</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="reactor_id">Reaktor <span class="text-danger">*</span></label>
                    <select class="form-select<?= isset($fieldErrors['reactor_id']) ? ' is-invalid' : '' ?>" id="reactor_id" name="reactor_id" required>
                        <option value="">Pilih reaktor</option>
                        <?php foreach ($reactors as $reactor): ?>
                            <?php $selectedReactor = old('reactor_id', $observation['reactor_id'] ?? ''); ?>
                            <option value="<?= esc($reactor['id']) ?>" <?= (string) $selectedReactor === (string) $reactor['id'] ? 'selected' : '' ?>>
                                <?= esc($reactor['name']) ?><?= $reactor['code'] ? ' (' . esc($reactor['code']) . ')' : '' ?>
                            </option>
                        <?php endforeach ?>
                        <?php if ($isEdit && !in_array((int) $observation['reactor_id'], array_map(static fn ($r) => (int) $r['id'], $reactors), true)): ?>
                            <option value="<?= esc($observation['reactor_id']) ?>" selected><?= esc($observation['reactor_name']) ?> (nonaktif; dipertahankan)</option>
                        <?php endif ?>
                    </select>
                    <?php if (isset($fieldErrors['reactor_id'])): ?><div class="invalid-feedback d-block"><?= esc($fieldErrors['reactor_id']) ?></div><?php endif ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="actual_observation_date">Tanggal observasi aktual <span class="text-danger">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['actual_observation_date']) ? ' is-invalid' : '' ?>" id="actual_observation_date" name="actual_observation_date" type="date" required value="<?= esc(old('actual_observation_date', $defaultDate)) ?>">
                    <?php if (isset($fieldErrors['actual_observation_date'])): ?><div class="invalid-feedback d-block"><?= esc($fieldErrors['actual_observation_date']) ?></div><?php endif ?>
                    <div class="form-text" id="date-context" role="status" aria-live="polite"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="population_status">Status populasi <span class="text-danger">*</span></label>
                    <select class="form-select<?= isset($fieldErrors['population_status']) ? ' is-invalid' : '' ?>" id="population_status" name="population_status" required>
                        <?php foreach (['MEASURED_POSITIVE' => 'Terukur — positif', 'MEASURED_ZERO' => 'Terukur — nol', 'NOT_MEASURED' => 'Belum diukur', 'UNAVAILABLE' => 'Tidak tersedia'] as $value => $label): ?>
                            <option value="<?= esc($value) ?>" <?= $populationStatus === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach ?>
                    </select>
                    <div class="invalid-feedback<?= isset($fieldErrors['population_status']) ? ' d-block' : '' ?>" id="population-status-error" role="alert" aria-live="assertive"><?= esc($fieldErrors['population_status'] ?? '') ?></div>
                </div>
                <div class="col-md-6" id="population-value-wrap">
                    <label class="form-label" for="population_value">Jumlah populasi</label>
                    <input class="form-control<?= isset($fieldErrors['population_value']) ? ' is-invalid' : '' ?>" id="population_value" name="population_value" type="number" min="0" step="1" value="<?= esc(old('population_value', $observation['population_value'] ?? '')) ?>" aria-describedby="population-help population-feedback">
                    <div class="form-text" id="population-help">0 adalah nilai terukur yang valid; kosong bukan nol.</div>
                    <div class="invalid-feedback<?= isset($fieldErrors['population_value']) ? ' d-block' : '' ?>" id="population-feedback" role="alert" aria-live="assertive"><?= esc($fieldErrors['population_value'] ?? '') ?></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="notes">Catatan</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3" maxlength="5000"><?= esc(old('notes', $observation['notes'] ?? '')) ?></textarea>
                </div>
                <?php if ($isEdit): ?>
                    <div class="col-12">
                        <label class="form-label" for="correction_reason">Alasan koreksi (opsional)</label>
                        <textarea class="form-control" id="correction_reason" name="correction_reason" rows="2" maxlength="2000"><?= esc(old('correction_reason')) ?></textarea>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Pengukuran berat</div>
        <div class="card-body">
            <label class="form-label" for="weight_method">Metode berat</label>
            <select class="form-select mb-3 measurement-method<?= isset($fieldErrors['weight_method']) ? ' is-invalid' : '' ?>" id="weight_method" name="weight_method" data-parameter="weight" required>
                <?php foreach ($methodOptions as $value => $label): ?><option value="<?= esc($value) ?>" <?= $weightMethod === $value ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
            </select>
            <div class="invalid-feedback<?= isset($fieldErrors['weight_method']) ? ' d-block' : '' ?> mb-2" id="weight-method-error" role="alert" aria-live="assertive"><?= esc($fieldErrors['weight_method'] ?? '') ?></div>
            <div class="direct-fields row g-3" data-parameter="weight">
                <div class="col-md-6">
                    <label class="form-label" for="average_weight">Nilai rata-rata langsung</label>
                    <input class="form-control<?= isset($fieldErrors['average_weight']) ? ' is-invalid' : '' ?>" id="average_weight" name="average_weight" type="number" min="0" step="any" value="<?= esc(old('average_weight', $observation['average_weight'] ?? '')) ?>">
                    <div class="invalid-feedback<?= isset($fieldErrors['average_weight']) ? ' d-block' : '' ?>" id="average-weight-error" role="alert" aria-live="assertive"><?= esc($fieldErrors['average_weight'] ?? '') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="weight_sample_count">Jumlah sampel yang digunakan</label>
                    <input class="form-control<?= isset($fieldErrors['weight_sample_count']) ? ' is-invalid' : '' ?>" id="weight_sample_count" name="weight_sample_count" type="number" min="1" step="1" value="<?= esc(old('weight_sample_count', $observation['weight_sample_count'] ?? '')) ?>" aria-describedby="weight-count weight-sample-error">
                    <div class="invalid-feedback<?= isset($fieldErrors['weight_sample_count']) ? ' d-block' : '' ?>" id="weight-sample-error" role="alert" aria-live="assertive"><?= esc($fieldErrors['weight_sample_count'] ?? '') ?></div>
                </div>
            </div>
            <div class="small text-secondary mt-2" id="weight-count" role="status" aria-live="polite"></div>
            <div class="invalid-feedback" id="weight-count-error" role="alert" aria-live="assertive"></div>
            <div class="small text-secondary method-note" data-parameter="weight">Nilai tidak tersedia disimpan sebagai NULL, bukan nol.</div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Pengukuran panjang</div>
        <div class="card-body">
            <label class="form-label" for="length_method">Metode panjang</label>
            <select class="form-select mb-3 measurement-method<?= isset($fieldErrors['length_method']) ? ' is-invalid' : '' ?>" id="length_method" name="length_method" data-parameter="length" required>
                <?php foreach ($methodOptions as $value => $label): ?><option value="<?= esc($value) ?>" <?= $lengthMethod === $value ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
            </select>
            <div class="invalid-feedback<?= isset($fieldErrors['length_method']) ? ' d-block' : '' ?> mb-2" id="length-method-error" role="alert" aria-live="assertive"><?= esc($fieldErrors['length_method'] ?? '') ?></div>
            <div class="direct-fields row g-3" data-parameter="length">
                <div class="col-md-6">
                    <label class="form-label" for="average_length">Nilai rata-rata langsung</label>
                    <input class="form-control<?= isset($fieldErrors['average_length']) ? ' is-invalid' : '' ?>" id="average_length" name="average_length" type="number" min="0" step="any" value="<?= esc(old('average_length', $observation['average_length'] ?? '')) ?>">
                    <div class="invalid-feedback<?= isset($fieldErrors['average_length']) ? ' d-block' : '' ?>" id="average-length-error" role="alert" aria-live="assertive"><?= esc($fieldErrors['average_length'] ?? '') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="length_sample_count">Jumlah sampel yang digunakan</label>
                    <input class="form-control<?= isset($fieldErrors['length_sample_count']) ? ' is-invalid' : '' ?>" id="length_sample_count" name="length_sample_count" type="number" min="1" step="1" value="<?= esc(old('length_sample_count', $observation['length_sample_count'] ?? '')) ?>" aria-describedby="length-count length-sample-error">
                    <div class="invalid-feedback<?= isset($fieldErrors['length_sample_count']) ? ' d-block' : '' ?>" id="length-sample-error" role="alert" aria-live="assertive"><?= esc($fieldErrors['length_sample_count'] ?? '') ?></div>
                </div>
            </div>
            <div class="small text-secondary mt-2" id="length-count" role="status" aria-live="polite"></div>
            <div class="invalid-feedback" id="length-count-error" role="alert" aria-live="assertive"></div>
            <div class="small text-secondary method-note" data-parameter="length">Nilai tidak tersedia disimpan sebagai NULL, bukan nol.</div>
        </div>
    </div>

    <div class="form-check mb-3 d-none" id="sample-count-sync-wrap">
        <input class="form-check-input" type="checkbox" value="1" id="sample_counts_same" name="sample_counts_same" <?= $sameSampleCount ? 'checked' : '' ?>>
        <label class="form-check-label" for="sample_counts_same">Jumlah sampel berat dan panjang sama.</label>
        <div class="form-text">Khusus metode Rata-rata langsung: jumlah berat akan disalin ke jumlah panjang. Jumlah individual tetap dihitung dari sampel masing-masing.</div>
    </div>

    <div class="card mb-4" id="samples-card">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold">Sampel individual</span>
            <button type="button" class="btn btn-sm btn-outline-primary" id="add-sample">Tambah baris sampel</button>
        </div>
        <div class="card-body">
            <p class="small text-secondary">Jumlah sampel Individual dihitung dari nilai parameter yang tersimpan. Kode yang sama menghubungkan berat dan panjang dari udang yang sama.</p>
            <div class="table-responsive">
                <table class="table align-middle" id="sample-table">
                    <thead><tr><th>Kode sampel</th><th>Berat (Individual)</th><th>Panjang (Individual)</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($oldSamples as $index => $sample): ?>
                        <tr>
                            <td><input class="form-control sample-code" name="samples[<?= esc($index) ?>][sample_code]" value="<?= esc($sample['sample_code'] ?? '') ?>" maxlength="100" aria-label="Kode sampel"></td>
                            <td>
                                <?php if (isset($sample['id'])): ?><input type="hidden" name="samples[<?= esc($index) ?>][id]" value="<?= esc($sample['id']) ?>"><?php endif ?>
                                <input class="form-control sample-weight" name="samples[<?= esc($index) ?>][individual_weight]" type="number" min="0" step="any" value="<?= esc($sample['individual_weight'] ?? '') ?>" aria-label="Berat individual">
                            </td>
                            <td><input class="form-control sample-length" name="samples[<?= esc($index) ?>][individual_length]" type="number" min="0" step="any" value="<?= esc($sample['individual_length'] ?? '') ?>" aria-label="Panjang individual"></td>
                            <td><button class="btn btn-sm btn-outline-danger remove-sample" type="button" aria-label="Hapus baris">Hapus</button></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <div class="invalid-feedback<?= isset($fieldErrors['samples']) ? ' d-block' : '' ?>" id="samples-error" role="alert" aria-live="assertive"><?= esc($fieldErrors['samples'] ?? '') ?></div>
            <div class="form-text">Field parameter yang tidak diukur tidak menyimpan nilai. Baris yang dihapus saat koreksi akan dinonaktifkan dan tetap tercatat dalam audit.</div>
        </div>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Simpan koreksi' : 'Simpan observasi' ?></button>
        <a class="btn btn-outline-secondary" href="<?= $isEdit ? site_url('observations/' . $observation['id']) : site_url('observations') ?>">Batal</a>
    </div>
</form>

<script src="<?= base_url('assets/js/observation-form.js') ?>"></script>
