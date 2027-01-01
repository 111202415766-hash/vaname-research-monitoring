<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\ObservationModel;
use App\Models\ReactorModel;
use App\Models\ResearchModel;
use App\Models\SampleModel;
use App\Services\SamplePopulationFeedback;
use CodeIgniter\Exceptions\PageNotFoundException;
use DateTimeImmutable;
use Throwable;

class Observation extends BaseController
{
    private const METHODS = ['INDIVIDUAL', 'DIRECT_AVERAGE', 'NOT_AVAILABLE'];

    public function index()
    {
        $reactorId = $this->inputString($this->request->getGet('reactor_id'));
        $from = $this->inputString($this->request->getGet('from'));
        $to = $this->inputString($this->request->getGet('to'));
        if ($reactorId === null || $from === null || $to === null) {
            return redirect()->to('/observations')->with('error', 'Filter observasi harus berupa nilai tunggal.');
        }
        if (($from !== '' && !$this->isValidDate($from)) || ($to !== '' && !$this->isValidDate($to))) {
            return redirect()->to('/observations')->with('error', 'Rentang tanggal filter tidak valid.');
        }
        if ($from !== '' && $to !== '' && $from > $to) {
            return redirect()->to('/observations')->with('error', 'Tanggal awal filter tidak boleh setelah tanggal akhir.');
        }

        $builder = db_connect()->table('observations o')
            ->select('o.*, r.name AS reactor_name, r.code AS reactor_code')
            ->join('reactors r', 'r.id = o.reactor_id')
            ->orderBy('o.actual_observation_date', 'DESC')
            ->orderBy('o.id', 'DESC');

        if ($reactorId !== '') {
            if (filter_var($reactorId, FILTER_VALIDATE_INT) === false || (int) $reactorId < 1) {
                return redirect()->to('/observations')->with('error', 'Filter reaktor tidak valid.');
            }
            $builder->where('o.reactor_id', (int) $reactorId);
        }
        if ($from !== '') {
            $builder->where('o.actual_observation_date >=', $from);
        }
        if ($to !== '') {
            $builder->where('o.actual_observation_date <=', $to);
        }

        return $this->render('observations/index', [
            'title' => 'Observasi',
            'observations' => $builder->get()->getResultArray(),
            'reactors' => (new ReactorModel())->orderBy('name')->findAll(),
            'filters' => ['reactor_id' => $reactorId, 'from' => $from, 'to' => $to],
        ]);
    }

    public function create()
    {
        return $this->render('observations/form', [
            'title' => 'Tambah Observasi',
            'observation' => null,
            'samples' => [],
            'reactors' => (new ReactorModel())->where('is_active', 1)->orderBy('name')->findAll(),
            'action' => site_url('observations'),
            'samplingWarningThreshold' => $this->samplingWarningThreshold(),
        ]);
    }

    public function context()
    {
        $reactorRaw = $this->inputString($this->request->getGet('reactor_id'));
        $date = $this->inputString($this->request->getGet('actual_observation_date'));
        $excludeRaw = $this->inputString($this->request->getGet('exclude_id'));
        $reactorId = $reactorRaw === null ? false : filter_var($reactorRaw, FILTER_VALIDATE_INT);
        $excludeId = $excludeRaw === '' ? null : filter_var($excludeRaw, FILTER_VALIDATE_INT);

        if ($reactorId === false || $reactorId < 1 || $date === null || !$this->isValidDate($date)
            || ($excludeRaw !== '' && ($excludeId === false || $excludeId < 1))) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Reaktor atau tanggal observasi tidak valid.']);
        }

        $db = db_connect();
        $duplicateQuery = $db->table('observations')
            ->where('reactor_id', (int) $reactorId)
            ->where('actual_observation_date', $date)
            ->where('is_active', 1);
        if ($excludeId !== null) {
            $duplicateQuery->where('id !=', (int) $excludeId);
        }
        $hasDuplicate = $duplicateQuery->countAllResults() > 0;

        $previous = $db->table('observations')
            ->select('id, actual_observation_date, population_status, population_value, weight_method, average_weight, length_method, average_length')
            ->where('reactor_id', (int) $reactorId)
            ->where('actual_observation_date <', $date)
            ->where('is_active', 1)
            ->orderBy('actual_observation_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $expectedDate = null;
        $daysFromExpected = null;
        if ($previous !== null) {
            $expected = (new DateTimeImmutable($previous['actual_observation_date']))->modify('+7 days');
            $expectedDate = $expected->format('Y-m-d');
            $actual = new DateTimeImmutable($date);
            $daysFromExpected = (int) $expected->diff($actual)->format('%r%a');
        }

        return $this->response->setJSON([
            'duplicate' => $hasDuplicate,
            'previous' => $previous,
            'expected_date' => $expectedDate,
            'days_from_expected' => $daysFromExpected,
        ]);
    }

    public function store()
    {
        $input = $this->validatedInput();
        if (isset($input['errors'])) {
            return redirect()->back()->withInput()
                ->with('errors', $input['errors'])
                ->with('fieldErrors', $input['fieldErrors'] ?? []);
        }

        $reactor = (new ReactorModel())->find($input['reactor_id']);
        if ($reactor === null || (int) $reactor['is_active'] !== 1) {
            return redirect()->back()->withInput()->with('error', 'Observasi hanya dapat dibuat pada reaktor aktif.');
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $observations = new ObservationModel();
            $observationId = $observations->insert([
                'reactor_id' => $input['reactor_id'],
                'actual_observation_date' => $input['actual_observation_date'],
                'weight_method' => $input['weight_method'],
                'average_weight' => $input['weight_method'] === 'DIRECT_AVERAGE' ? $input['average_weight'] : null,
                'weight_sample_count' => $input['weight_method'] === 'DIRECT_AVERAGE' ? $input['weight_sample_count'] : null,
                'length_method' => $input['length_method'],
                'average_length' => $input['length_method'] === 'DIRECT_AVERAGE' ? $input['average_length'] : null,
                'length_sample_count' => $input['length_method'] === 'DIRECT_AVERAGE' ? $input['length_sample_count'] : null,
                'population_status' => $input['population_status'],
                'population_value' => $input['population_value'],
                'notes' => $input['notes'],
                'is_active' => 1,
                'created_by' => (int) session()->get('userId'),
                'updated_by' => (int) session()->get('userId'),
            ]);

            if (!$observationId) {
                throw new \RuntimeException('Observasi tidak dapat disimpan.');
            }

            $this->saveSamples((int) $observationId, $input['samples'], $input['weight_method'], $input['length_method'], []);
            $this->updateIndividualAverages((int) $observationId, $input['weight_method'], $input['length_method']);
            $savedObservation = (new ObservationModel())->find((int) $observationId);
            if (!(new AuditLogModel())->record(
                'OBSERVATION',
                (int) $observationId,
                'CREATE',
                null,
                null,
                $savedObservation,
                (int) session()->get('userId')
            )) {
                throw new \RuntimeException('Audit observasi tidak dapat disimpan.');
            }

            if (!$db->transStatus()) {
                throw new \RuntimeException('Transaksi penyimpanan observasi gagal.');
            }
            $db->transCommit();
            return redirect()->to('/observations/' . $observationId)->with('success', 'Observasi berhasil disimpan.');
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Gagal menyimpan observasi: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Observasi gagal disimpan. Periksa input dan coba kembali.');
        }
    }

    public function show(int $id)
    {
        $observation = $this->findObservation($id);
        $samples = (new SampleModel())
            ->where('observation_id', $id)
            ->orderBy('sample_code')
            ->findAll();
        $sampleIds = array_column($samples, 'id');
        $auditQuery = db_connect()->table('audit_log')
            ->select('audit_log.*, users.username AS actor_username')
            ->join('users', 'users.id = audit_log.actor_user_id', 'left')
            ->where('entity_type', 'OBSERVATION')
            ->where('entity_id', $id);
        if ($sampleIds !== []) {
            $auditQuery->orGroupStart()
                ->where('entity_type', 'SAMPLE')
                ->whereIn('entity_id', $sampleIds)
                ->groupEnd();
        }
        $auditHistory = $auditQuery->orderBy('occurred_at', 'DESC')->get()->getResultArray();

        return $this->render('observations/show', [
            'title' => 'Detail Observasi',
            'observation' => $observation,
            'samples' => $samples,
            'auditHistory' => $auditHistory,
        ]);
    }

    public function edit(int $id)
    {
        $observation = $this->findObservation($id);
        if ((int) $observation['is_active'] !== 1) {
            return redirect()->to('/observations/' . $id)->with('error', 'Observasi nonaktif tidak dapat dikoreksi.');
        }

        return $this->render('observations/form', [
            'title' => 'Koreksi Observasi',
            'observation' => $observation,
            'samples' => (new SampleModel())->where('observation_id', $id)->where('is_active', 1)->orderBy('sample_code')->findAll(),
            'reactors' => (new ReactorModel())->where('is_active', 1)->orderBy('name')->findAll(),
            'action' => site_url('observations/' . $id),
            'samplingWarningThreshold' => $this->samplingWarningThreshold(),
        ]);
    }

    public function update(int $id)
    {
        $existing = $this->findObservation($id);
        if ((int) $existing['is_active'] !== 1) {
            return redirect()->to('/observations/' . $id)->with('error', 'Observasi nonaktif tidak dapat dikoreksi.');
        }

        $input = $this->validatedInput();
        if (isset($input['errors'])) {
            return redirect()->back()->withInput()
                ->with('errors', $input['errors'])
                ->with('fieldErrors', $input['fieldErrors'] ?? []);
        }

        $reactor = (new ReactorModel())->find($input['reactor_id']);
        $sameInactiveReactor = $reactor !== null
            && (int) $reactor['is_active'] === 0
            && (int) $reactor['id'] === (int) $existing['reactor_id'];
        if ($reactor === null || ((int) $reactor['is_active'] !== 1 && !$sameInactiveReactor)) {
            return redirect()->back()->withInput()->with('error', 'Observasi hanya dapat dipindahkan ke reaktor aktif.');
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $model = new ObservationModel();
            $changes = [
                'reactor_id' => $input['reactor_id'],
                'actual_observation_date' => $input['actual_observation_date'],
                'weight_method' => $input['weight_method'],
                'average_weight' => $input['weight_method'] === 'DIRECT_AVERAGE' ? $input['average_weight'] : null,
                'weight_sample_count' => $input['weight_method'] === 'DIRECT_AVERAGE' ? $input['weight_sample_count'] : null,
                'length_method' => $input['length_method'],
                'average_length' => $input['length_method'] === 'DIRECT_AVERAGE' ? $input['average_length'] : null,
                'length_sample_count' => $input['length_method'] === 'DIRECT_AVERAGE' ? $input['length_sample_count'] : null,
                'population_status' => $input['population_status'],
                'population_value' => $input['population_value'],
                'notes' => $input['notes'],
                'updated_by' => (int) session()->get('userId'),
            ];
            if (!$model->update($id, $changes)) {
                throw new \RuntimeException('Perubahan observasi tidak dapat disimpan.');
            }
            $activeSamples = (new SampleModel())->where('observation_id', $id)->where('is_active', 1)->findAll();
            $this->saveSamples($id, $input['samples'], $input['weight_method'], $input['length_method'], $activeSamples, $input['correction_reason']);
            $this->updateIndividualAverages($id, $input['weight_method'], $input['length_method']);
            $savedObservation = (new ObservationModel())->find($id);
            $auditedFields = [
                'reactor_id' => $savedObservation['reactor_id'],
                'actual_observation_date' => $savedObservation['actual_observation_date'],
                'weight_method' => $savedObservation['weight_method'],
                'average_weight' => $savedObservation['average_weight'],
                'weight_sample_count' => $savedObservation['weight_sample_count'],
                'length_method' => $savedObservation['length_method'],
                'average_length' => $savedObservation['average_length'],
                'length_sample_count' => $savedObservation['length_sample_count'],
                'population_status' => $savedObservation['population_status'],
                'population_value' => $savedObservation['population_value'],
                'notes' => $savedObservation['notes'],
            ];
            $this->auditChanges('OBSERVATION', $id, $existing, $auditedFields, (int) session()->get('userId'), $input['correction_reason']);

            if (!$db->transStatus()) {
                throw new \RuntimeException('Transaksi koreksi observasi gagal.');
            }
            $db->transCommit();
            return redirect()->to('/observations/' . $id)->with('success', 'Koreksi observasi berhasil disimpan dan dicatat.');
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Gagal mengoreksi observasi: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Koreksi observasi gagal disimpan. Periksa input dan coba kembali.');
        }
    }

    public function deactivate(int $id)
    {
        $observation = $this->findObservation($id);
        if ((int) $observation['is_active'] === 0) {
            return redirect()->back()->with('error', 'Observasi sudah dinonaktifkan.');
        }

        $userId = (int) session()->get('userId');
        $db = db_connect();
        $db->transBegin();
        try {
            if (!(new ObservationModel())->update($id, ['is_active' => 0, 'updated_by' => $userId])) {
                throw new \RuntimeException('Status observasi tidak dapat diperbarui.');
            }
            if (!(new AuditLogModel())->record(
                'OBSERVATION',
                $id,
                'DEACTIVATE',
                'is_active',
                1,
                0,
                $userId,
                $this->inputString($this->request->getPost('reason')) ?: null
            )) {
                throw new \RuntimeException('Audit deaktivasi tidak dapat disimpan.');
            }
            if (!$db->transStatus()) {
                throw new \RuntimeException('Transaksi deaktivasi observasi gagal.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Gagal menonaktifkan observasi: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Observasi gagal dinonaktifkan.');
        }

        return redirect()->to('/observations')->with('success', 'Observasi dinonaktifkan; histori tetap dipertahankan.');
    }

    private function validatedInput(): array
    {
        $errors = [];
        $reactorRaw = $this->inputString($this->request->getPost('reactor_id'));
        $date = $this->inputString($this->request->getPost('actual_observation_date'));
        $weightMethod = $this->inputString($this->request->getPost('weight_method'));
        $lengthMethod = $this->inputString($this->request->getPost('length_method'));
        $populationStatus = $this->inputString($this->request->getPost('population_status'));
        $populationRaw = $this->inputString($this->request->getPost('population_value'));
        $notes = $this->inputString($this->request->getPost('notes'));
        $correctionReason = $this->inputString($this->request->getPost('correction_reason'));
        $reactorId = $reactorRaw === null ? false : filter_var($reactorRaw, FILTER_VALIDATE_INT);
        $fieldErrors = [];
        $addFieldError = static function (string $field, string $message) use (&$errors, &$fieldErrors): void {
            $errors[] = $message;
            $fieldErrors[$field] = $message;
        };

        if ($reactorId === false || $reactorId < 1) {
            $addFieldError('reactor_id', 'Pilih reaktor yang valid.');
        }
        if ($date === null || !$this->isValidDate($date)) {
            $addFieldError('actual_observation_date', 'Tanggal observasi aktual tidak valid.');
        }
        if ($weightMethod === null || !in_array($weightMethod, self::METHODS, true)) {
            $addFieldError('weight_method', 'Metode pengukuran berat tidak valid.');
        }
        if ($lengthMethod === null || !in_array($lengthMethod, self::METHODS, true)) {
            $addFieldError('length_method', 'Metode pengukuran panjang tidak valid.');
        }
        if ($populationStatus === null || !in_array($populationStatus, ['MEASURED_POSITIVE', 'MEASURED_ZERO', 'NOT_MEASURED', 'UNAVAILABLE'], true)) {
            $addFieldError('population_status', 'Status populasi tidak valid.');
        }
        if ($notes === null) {
            $errors[] = 'Catatan harus berupa teks.';
            $notes = '';
        }
        if ($correctionReason === null) {
            $errors[] = 'Alasan koreksi harus berupa teks.';
            $correctionReason = '';
        }
        if (mb_strlen($notes) > 5000) {
            $errors[] = 'Catatan maksimal 5000 karakter.';
        }
        if (mb_strlen($correctionReason) > 2000) {
            $errors[] = 'Alasan koreksi maksimal 2000 karakter.';
        }

        $populationValue = null;
        if (in_array($populationStatus, ['MEASURED_POSITIVE', 'MEASURED_ZERO'], true)) {
            $parsedPopulation = $this->parseNonNegativeInteger($populationRaw);
            if ($populationRaw === '' || $parsedPopulation === null) {
                $addFieldError('population_value', 'Populasi terukur harus berupa bilangan bulat nol atau lebih.');
            } else {
                $populationValue = $parsedPopulation;
                if ($populationStatus === 'MEASURED_ZERO' && $populationValue !== 0) {
                    $addFieldError('population_value', 'Status populasi terukur nol harus memakai nilai 0.');
                }
                if ($populationStatus === 'MEASURED_POSITIVE' && $populationValue < 1) {
                    $addFieldError('population_value', 'Status populasi positif harus memakai nilai lebih besar dari 0.');
                }
            }
        } elseif ($populationRaw === null || $populationRaw !== '') {
            $addFieldError('population_value', 'Nilai populasi harus kosong jika status belum diukur atau tidak tersedia.');
        }

        $averageWeight = $this->request->getPost('average_weight');
        $weightSampleCount = $this->request->getPost('weight_sample_count');
        $averageLength = $this->request->getPost('average_length');
        $lengthSampleCount = $this->request->getPost('length_sample_count');

        foreach ([
            ['Berat rata-rata', $weightMethod, $averageWeight, $weightSampleCount],
            ['Panjang rata-rata', $lengthMethod, $averageLength, $lengthSampleCount],
        ] as [$label, $method, $value, $count]) {
            if ($method === 'DIRECT_AVERAGE') {
                if (!$this->isNonNegativeNumber($value)) {
                    $field = $label === 'Berat rata-rata' ? 'average_weight' : 'average_length';
                    $addFieldError($field, $label . ' langsung wajib diisi dengan angka nol atau lebih.');
                }
            } elseif (($value !== null && $value !== '') || ($count !== null && $count !== '')) {
                $field = $label === 'Berat rata-rata' ? 'weight_method' : 'length_method';
                $addFieldError($field, $label . ' dan jumlah sampelnya harus kosong kecuali metode Rata-rata langsung dipilih.');
            }
        }

        $sampleErrorStart = count($errors);
        $rawSamples = $this->request->getPost('samples');
        if ($rawSamples !== null && !is_array($rawSamples)) {
            $errors[] = 'Format data sampel tidak valid.';
            $rawSamples = [];
        }
        $samples = [];
        $codes = [];
        $sampleIds = [];
        foreach (($rawSamples ?? []) as $index => $row) {
            if (!is_array($row)) {
                $errors[] = 'Format baris sampel tidak valid.';
                continue;
            }
            $sampleIdRaw = $this->inputString($row['id'] ?? '');
            $sampleId = $sampleIdRaw === '' ? null : filter_var($sampleIdRaw, FILTER_VALIDATE_INT);
            $code = $this->inputString($row['sample_code'] ?? '');
            $weightRaw = $this->inputString($row['individual_weight'] ?? '');
            $lengthRaw = $this->inputString($row['individual_length'] ?? '');
            if ($sampleIdRaw === null || $code === null || $weightRaw === null || $lengthRaw === null) {
                $errors[] = 'Identitas dan pengukuran sampel harus berupa teks atau angka.';
                continue;
            }
            if (($weightMethod !== 'INDIVIDUAL' && $weightRaw !== '') || ($lengthMethod !== 'INDIVIDUAL' && $lengthRaw !== '')) {
                $errors[] = 'Nilai sampel hanya boleh diisi jika parameter tersebut menggunakan metode Individual.';
            }
            $hasIndividualMeasurement = ($weightMethod === 'INDIVIDUAL' && $weightRaw !== '')
                || ($lengthMethod === 'INDIVIDUAL' && $lengthRaw !== '');

            if (!$hasIndividualMeasurement) {
                continue;
            }
            if ($sampleIdRaw !== '' && ($sampleId === false || $sampleId < 1)) {
                $errors[] = 'Identitas record sampel tidak valid.';
            }
            if ($sampleId !== null && $sampleId !== false) {
                if (isset($sampleIds[$sampleId])) {
                    $errors[] = 'Record sampel tidak boleh dikirim lebih dari satu kali.';
                }
                $sampleIds[$sampleId] = true;
            }
            if ($code === '' || mb_strlen($code) > 100) {
                $errors[] = 'Setiap sampel individual yang diukur harus memiliki kode maksimal 100 karakter.';
            }
            $codeKey = mb_strtolower($code);
            if ($code !== '' && isset($codes[$codeKey])) {
                $errors[] = 'Kode sampel harus unik dalam satu observasi.';
            }
            if ($code !== '') {
                $codes[$codeKey] = true;
            }
            if ($weightMethod === 'INDIVIDUAL' && $weightRaw !== '' && !$this->isNonNegativeNumber($weightRaw)) {
                $errors[] = 'Berat individual harus berupa angka nol atau lebih.';
            }
            if ($lengthMethod === 'INDIVIDUAL' && $lengthRaw !== '' && !$this->isNonNegativeNumber($lengthRaw)) {
                $errors[] = 'Panjang individual harus berupa angka nol atau lebih.';
            }

            $samples[] = [
                'id' => $sampleId ?: null,
                'sample_code' => $code,
                'individual_weight' => $weightMethod === 'INDIVIDUAL' && $weightRaw !== '' ? $weightRaw : null,
                'individual_length' => $lengthMethod === 'INDIVIDUAL' && $lengthRaw !== '' ? $lengthRaw : null,
            ];
        }

        if ($weightMethod === 'INDIVIDUAL' && $lengthMethod !== 'INDIVIDUAL') {
            foreach ($samples as $sample) {
                if ($sample['individual_weight'] === null) {
                    $errors[] = 'Setiap baris sampel pada metode berat Individual harus memiliki berat.';
                    break;
                }
            }
        }
        if ($lengthMethod === 'INDIVIDUAL' && $weightMethod !== 'INDIVIDUAL') {
            foreach ($samples as $sample) {
                if ($sample['individual_length'] === null) {
                    $errors[] = 'Setiap baris sampel pada metode panjang Individual harus memiliki panjang.';
                    break;
                }
            }
        }
        if (count($errors) > $sampleErrorStart) {
            $fieldErrors['samples'] = $errors[$sampleErrorStart];
        }

        $feedback = new SamplePopulationFeedback();
        $warningThreshold = $this->samplingWarningThreshold();
        foreach ([
            ['weight', 'berat', $weightMethod, $weightSampleCount],
            ['length', 'panjang', $lengthMethod, $lengthSampleCount],
        ] as [$parameter, $label, $method, $directCount]) {
            if (!in_array($method, ['INDIVIDUAL', 'DIRECT_AVERAGE'], true)) {
                continue;
            }

            $field = $parameter . '_sample_count';
            $count = $directCount;
            if ($method === 'INDIVIDUAL') {
                $count = count(array_filter(
                    $samples,
                    fn (array $sample): bool => $sample['individual_' . $parameter] !== null
                        && $this->isNonNegativeNumber($sample['individual_' . $parameter])
                ));
                $field = $parameter . '-count';
            }

            $assessment = $feedback->assess(
                $count,
                $populationValue,
                $warningThreshold !== null ? (float) $warningThreshold : null,
                $label
            );
            if ($assessment['error'] !== null) {
                $addFieldError($field, $assessment['error']);
            }
        }

        if ($errors !== []) {
            return [
                'errors' => array_values(array_unique($errors)),
                'fieldErrors' => $fieldErrors,
            ];
        }

        return [
            'reactor_id' => (int) $reactorId,
            'actual_observation_date' => $date,
            'weight_method' => $weightMethod,
            'average_weight' => $weightMethod === 'DIRECT_AVERAGE' ? (string) $averageWeight : null,
            'weight_sample_count' => $weightMethod === 'DIRECT_AVERAGE' ? (int) $weightSampleCount : null,
            'length_method' => $lengthMethod,
            'average_length' => $lengthMethod === 'DIRECT_AVERAGE' ? (string) $averageLength : null,
            'length_sample_count' => $lengthMethod === 'DIRECT_AVERAGE' ? (int) $lengthSampleCount : null,
            'population_status' => $populationStatus,
            'population_value' => $populationValue,
            'notes' => $notes !== '' ? $notes : null,
            'correction_reason' => $correctionReason !== '' ? $correctionReason : null,
            'samples' => $samples,
        ];
    }

    private function saveSamples(
        int $observationId,
        array $submitted,
        string $weightMethod,
        string $lengthMethod,
        array $existing,
        ?string $reason = null
    ): void {
        $model = new SampleModel();
        $audit = new AuditLogModel();
        $userId = (int) session()->get('userId');
        $existingById = [];
        foreach ($existing as $sample) {
            $existingById[(int) $sample['id']] = $sample;
        }
        $retainedIds = [];

        foreach ($submitted as $sample) {
            $data = [
                'observation_id' => $observationId,
                'sample_code' => $sample['sample_code'],
                'individual_weight' => $weightMethod === 'INDIVIDUAL' ? $sample['individual_weight'] : null,
                'individual_length' => $lengthMethod === 'INDIVIDUAL' ? $sample['individual_length'] : null,
                'is_active' => 1,
                'updated_by' => $userId,
            ];

            if ($sample['id'] !== null) {
                $sampleId = (int) $sample['id'];
                if (!isset($existingById[$sampleId])) {
                    throw new \RuntimeException('Sampel tidak termasuk observasi ini.');
                }
                $old = $existingById[$sampleId];
                if (!$model->update($sampleId, $data)) {
                    throw new \RuntimeException('Koreksi sampel tidak dapat disimpan.');
                }
                $this->auditChanges('SAMPLE', $sampleId, $old, $data, $userId, $reason);
                $retainedIds[] = $sampleId;
                continue;
            }

            $data['created_by'] = $userId;
            $sampleId = $model->insert($data);
            if (!$sampleId) {
                throw new \RuntimeException('Sampel tidak dapat disimpan.');
            }
            if (!$audit->record('SAMPLE', (int) $sampleId, 'CREATE', null, null, $data, $userId)) {
                throw new \RuntimeException('Audit sampel tidak dapat disimpan.');
            }
            $retainedIds[] = (int) $sampleId;
        }

        foreach ($existingById as $sampleId => $old) {
            if (in_array($sampleId, $retainedIds, true)) {
                continue;
            }
            if (!$model->update($sampleId, ['is_active' => 0, 'updated_by' => $userId])) {
                throw new \RuntimeException('Status sampel tidak dapat diperbarui.');
            }
            if (!$audit->record('SAMPLE', $sampleId, 'DEACTIVATE', 'is_active', 1, 0, $userId, $reason)) {
                throw new \RuntimeException('Audit deaktivasi sampel tidak dapat disimpan.');
            }
        }
    }

    private function updateIndividualAverages(int $observationId, string $weightMethod, string $lengthMethod): void
    {
        $sampleModel = new SampleModel();
        $changes = [];

        if ($weightMethod === 'INDIVIDUAL') {
            $rows = $sampleModel->select('individual_weight')->where('observation_id', $observationId)->where('is_active', 1)->where('individual_weight IS NOT NULL', null, false)->findAll();
            $count = count($rows);
            $changes['weight_sample_count'] = $count;
            $changes['average_weight'] = $count > 0
                ? array_sum(array_map(static fn (array $row): float => (float) $row['individual_weight'], $rows)) / $count
                : null;
        }
        if ($lengthMethod === 'INDIVIDUAL') {
            $rows = $sampleModel->select('individual_length')->where('observation_id', $observationId)->where('is_active', 1)->where('individual_length IS NOT NULL', null, false)->findAll();
            $count = count($rows);
            $changes['length_sample_count'] = $count;
            $changes['average_length'] = $count > 0
                ? array_sum(array_map(static fn (array $row): float => (float) $row['individual_length'], $rows)) / $count
                : null;
        }

        if ($changes !== []) {
            if (!(new ObservationModel())->update($observationId, $changes)) {
                throw new \RuntimeException('Hasil agregasi sampel tidak dapat disimpan.');
            }
        }
    }

    private function auditChanges(string $entityType, int $entityId, array $old, array $new, int $userId, ?string $reason = null): void
    {
        $audit = new AuditLogModel();
        foreach ($new as $field => $newValue) {
            if (!array_key_exists($field, $old) || $old[$field] == $newValue) {
                continue;
            }
            if (!$audit->record($entityType, $entityId, 'CORRECT', $field, $old[$field], $newValue, $userId, $reason)) {
                throw new \RuntimeException('Audit koreksi tidak dapat disimpan.');
            }
        }
    }

    private function findObservation(int $id): array
    {
        $observation = db_connect()->table('observations o')
            ->select('o.*, r.name AS reactor_name, r.code AS reactor_code')
            ->join('reactors r', 'r.id = o.reactor_id')
            ->where('o.id', $id)
            ->get()
            ->getRowArray();

        if ($observation === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $observation;
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function samplingWarningThreshold(): ?string
    {
        $research = (new ResearchModel())->orderBy('id', 'ASC')->first();
        $threshold = $research['sampling_warning_threshold_percent'] ?? null;

        return $threshold !== null && $threshold !== '' ? (string) $threshold : null;
    }

    private function inputString(mixed $value): ?string
    {
        if ($value === null) {
            return '';
        }
        return is_scalar($value) ? trim((string) $value) : null;
    }

    private function isNonNegativeNumber(mixed $value): bool
    {
        return $value !== null
            && $value !== ''
            && is_numeric($value)
            && is_finite((float) $value)
            && (float) $value >= 0;
    }

    private function parseNonNegativeInteger(mixed $value): ?int
    {
        if (!is_scalar($value) || !preg_match('/^\d+$/D', (string) $value)) {
            return null;
        }

        $normalized = ltrim((string) $value, '0');
        $integer = filter_var($normalized === '' ? '0' : $normalized, FILTER_VALIDATE_INT);

        return $integer === false ? null : $integer;
    }

    private function render(string $view, array $data)
    {
        return view('layouts/app', [
            'contentView' => $view,
            'data' => $data,
        ]);
    }
}
