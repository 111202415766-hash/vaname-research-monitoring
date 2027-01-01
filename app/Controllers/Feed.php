<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\FeedTransactionModel;
use App\Models\ReactorModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use DateTimeImmutable;
use Throwable;

class Feed extends BaseController
{
    private const PAGE_SIZE = 20;

    public function index()
    {
        $filters = $this->readFilters(true);
        if (isset($filters['errors'])) {
            return redirect()->to('/feed')->with('error', implode(' ', $filters['errors']));
        }

        $model = (new FeedTransactionModel())
            ->select('feed_transactions.*, reactors.name AS reactor_name, reactors.code AS reactor_code')
            ->join('reactors', 'reactors.id = feed_transactions.reactor_id');
        $this->applyFilters($model, $filters);

        if ($filters['q'] !== '') {
            $model->groupStart()
                ->like('reactors.name', $filters['q'])
                ->orLike('reactors.code', $filters['q'])
                ->orLike('feed_transactions.note', $filters['q'])
                ->orLike('feed_transactions.feed_unit', $filters['q']);
            if (ctype_digit($filters['q'])) {
                $model->orWhere('feed_transactions.id', (int) $filters['q']);
            }
            $model->groupEnd();
        }

        $transactions = $model
            ->orderBy('feed_transactions.feeding_date', 'DESC')
            ->orderBy('feed_transactions.feeding_time', 'DESC')
            ->orderBy('feed_transactions.id', 'DESC')
            ->paginate(self::PAGE_SIZE);

        return $this->render('feed/index', [
            'title' => 'Pemberian Pakan',
            'transactions' => $transactions,
            'pager' => $model->pager,
            'reactors' => (new ReactorModel())->orderBy('name')->findAll(),
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return $this->render('feed/form', [
            'title' => 'Tambah Pemberian Pakan',
            'transaction' => null,
            'reactors' => (new ReactorModel())->where('is_active', 1)->orderBy('name')->findAll(),
            'allowedUnits' => config('Feed')->allowedUnits,
            'action' => site_url('feed'),
        ]);
    }

    public function store()
    {
        $input = $this->validatedInput();
        if (isset($input['errors'])) {
            return redirect()->back()->withInput()->with('errors', $input['errors']);
        }

        $reactor = (new ReactorModel())->find($input['reactor_id']);
        if ($reactor === null || (int) $reactor['is_active'] !== 1) {
            return redirect()->back()->withInput()->with('error', 'Transaksi hanya dapat dibuat untuk reaktor aktif.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $model = new FeedTransactionModel();
            $id = $model->insert([
                'reactor_id' => $input['reactor_id'],
                'feeding_date' => $input['feeding_date'],
                'feeding_time' => $input['feeding_time'],
                'feed_quantity' => $input['feed_quantity'],
                'feed_unit' => $input['feed_unit'],
                'note' => $input['note'],
                'is_active' => 1,
                'created_by' => (int) session()->get('userId'),
                'updated_by' => (int) session()->get('userId'),
            ]);
            if (!$id) {
                throw new \RuntimeException('Transaksi pakan tidak dapat disimpan.');
            }

            $saved = $model->find((int) $id);
            if (!(new AuditLogModel())->record(
                'FEED_TRANSACTION',
                (int) $id,
                'CREATE',
                null,
                null,
                $saved,
                (int) session()->get('userId')
            )) {
                throw new \RuntimeException('Audit transaksi pakan tidak dapat disimpan.');
            }
            $this->assertTransaction($db);
            $db->transCommit();

            return redirect()->to('/feed/' . $id)->with('success', 'Transaksi pemberian pakan berhasil disimpan.');
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Gagal menyimpan transaksi pakan: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Transaksi pakan gagal disimpan. Periksa input dan coba kembali.');
        }
    }

    public function show(int $id)
    {
        $transaction = $this->findTransaction($id);
        $auditHistory = db_connect()->table('audit_log')
            ->select('audit_log.*, users.username AS actor_username')
            ->join('users', 'users.id = audit_log.actor_user_id', 'left')
            ->where('audit_log.entity_type', 'FEED_TRANSACTION')
            ->where('audit_log.entity_id', $id)
            ->orderBy('audit_log.occurred_at', 'DESC')
            ->orderBy('audit_log.id', 'DESC')
            ->get()
            ->getResultArray();

        return $this->render('feed/show', [
            'title' => 'Detail Pemberian Pakan',
            'transaction' => $transaction,
            'auditHistory' => $auditHistory,
        ]);
    }

    public function edit(int $id)
    {
        $transaction = $this->findTransaction($id);
        if ((int) $transaction['is_active'] !== 1) {
            return redirect()->to('/feed/' . $id)->with('error', 'Transaksi nonaktif tidak dapat dikoreksi.');
        }

        return $this->render('feed/form', [
            'title' => 'Koreksi Pemberian Pakan',
            'transaction' => $transaction,
            'reactors' => (new ReactorModel())->where('is_active', 1)->orderBy('name')->findAll(),
            'allowedUnits' => config('Feed')->allowedUnits,
            'action' => site_url('feed/' . $id),
        ]);
    }

    public function update(int $id)
    {
        $existing = $this->findTransaction($id);
        if ((int) $existing['is_active'] !== 1) {
            return redirect()->to('/feed/' . $id)->with('error', 'Transaksi nonaktif tidak dapat dikoreksi.');
        }

        $input = $this->validatedInput();
        if (isset($input['errors'])) {
            return redirect()->back()->withInput()->with('errors', $input['errors']);
        }

        $reactor = (new ReactorModel())->find($input['reactor_id']);
        $sameInactiveReactor = $reactor !== null
            && (int) $reactor['is_active'] === 0
            && (int) $reactor['id'] === (int) $existing['reactor_id'];
        if ($reactor === null || ((int) $reactor['is_active'] !== 1 && !$sameInactiveReactor)) {
            return redirect()->back()->withInput()->with('error', 'Transaksi hanya dapat dipindahkan ke reaktor aktif.');
        }

        $changes = [
            'reactor_id' => $input['reactor_id'],
            'feeding_date' => $input['feeding_date'],
            'feeding_time' => $input['feeding_time'],
            'feed_quantity' => $input['feed_quantity'],
            'feed_unit' => $input['feed_unit'],
            'note' => $input['note'],
            'updated_by' => (int) session()->get('userId'),
        ];

        $db = db_connect();
        $db->transBegin();
        try {
            $model = new FeedTransactionModel();
            if (!$model->update($id, $changes)) {
                throw new \RuntimeException('Koreksi transaksi pakan tidak dapat disimpan.');
            }
            $audit = new AuditLogModel();
            foreach (array_diff_key($changes, ['updated_by' => true]) as $field => $newValue) {
                if ($existing[$field] == $newValue) {
                    continue;
                }
                if (!$audit->record(
                    'FEED_TRANSACTION',
                    $id,
                    'CORRECT',
                    $field,
                    $existing[$field],
                    $newValue,
                    (int) session()->get('userId'),
                    $input['correction_reason']
                )) {
                    throw new \RuntimeException('Audit koreksi transaksi pakan tidak dapat disimpan.');
                }
            }
            $this->assertTransaction($db);
            $db->transCommit();

            return redirect()->to('/feed/' . $id)->with('success', 'Koreksi transaksi pakan berhasil disimpan dan dicatat.');
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Gagal mengoreksi transaksi pakan: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Koreksi transaksi pakan gagal disimpan.');
        }
    }

    public function deactivate(int $id)
    {
        $transaction = $this->findTransaction($id);
        if ((int) $transaction['is_active'] === 0) {
            return redirect()->back()->with('error', 'Transaksi sudah dinonaktifkan.');
        }

        $reason = $this->inputString($this->request->getPost('reason'));
        if ($reason === null || mb_strlen($reason) > 2000) {
            return redirect()->back()->with('error', 'Alasan deaktivasi harus berupa teks maksimal 2000 karakter.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            if (!(new FeedTransactionModel())->update($id, [
                'is_active' => 0,
                'updated_by' => (int) session()->get('userId'),
            ])) {
                throw new \RuntimeException('Status transaksi pakan tidak dapat diperbarui.');
            }
            if (!(new AuditLogModel())->record(
                'FEED_TRANSACTION',
                $id,
                'DEACTIVATE',
                'is_active',
                1,
                0,
                (int) session()->get('userId'),
                $reason !== '' ? $reason : null
            )) {
                throw new \RuntimeException('Audit deaktivasi transaksi tidak dapat disimpan.');
            }
            $this->assertTransaction($db);
            $db->transCommit();

            return redirect()->to('/feed')->with('success', 'Transaksi dinonaktifkan dan tidak lagi masuk rekap aktif.');
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Gagal menonaktifkan transaksi pakan: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Transaksi gagal dinonaktifkan.');
        }
    }

    public function summaries()
    {
        $filters = $this->readFilters(false);
        if (isset($filters['errors'])) {
            return redirect()->to('/feed/summaries')->with('error', implode(' ', $filters['errors']));
        }

        $daily = $this->summaryBuilder($filters)
            ->select('f.feeding_date AS period_date', false)
            ->select('COUNT(*) AS transaction_count, SUM(f.feed_quantity) AS total_quantity', false)
            ->groupBy(['f.reactor_id', 'r.name', 'r.code', 'f.feeding_date'])
            ->groupBy("BINARY COALESCE(f.feed_unit, '')", false)
            ->orderBy('f.feeding_date', 'DESC')
            ->orderBy('r.name', 'ASC')
            ->get()
            ->getResultArray();

        $weeklyRows = $this->summaryBuilder($filters)
            ->select('YEARWEEK(f.feeding_date, 1) AS week_key', false)
            ->select('MIN(f.feeding_date) AS first_date, COUNT(*) AS transaction_count, SUM(f.feed_quantity) AS total_quantity', false)
            ->groupBy(['f.reactor_id', 'r.name', 'r.code'])
            ->groupBy('YEARWEEK(f.feeding_date, 1)', false)
            ->groupBy("BINARY COALESCE(f.feed_unit, '')", false)
            ->orderBy('week_key', 'DESC', false)
            ->orderBy('r.name', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($weeklyRows as &$row) {
            $firstDate = new DateTimeImmutable($row['first_date']);
            $row['week_start'] = $firstDate->modify('monday this week')->format('Y-m-d');
            $row['week_end'] = $firstDate->modify('monday this week')->modify('+6 days')->format('Y-m-d');
        }
        unset($row);

        return $this->render('feed/summaries', [
            'title' => 'Rekapitulasi Pakan',
            'reactors' => (new ReactorModel())->orderBy('name')->findAll(),
            'filters' => $filters,
            'daily' => $daily,
            'weekly' => $weeklyRows,
        ]);
    }

    private function readFilters(bool $withSearch): array
    {
        $reactorId = $this->inputString($this->request->getGet('reactor_id'));
        $from = $this->inputString($this->request->getGet('from'));
        $to = $this->inputString($this->request->getGet('to'));
        $query = $withSearch ? $this->inputString($this->request->getGet('q')) : '';
        $errors = [];

        if ($reactorId === null || $from === null || $to === null || $query === null) {
            $errors[] = 'Filter harus berupa nilai tunggal.';
        } else {
            if ($reactorId !== '' && (filter_var($reactorId, FILTER_VALIDATE_INT) === false || (int) $reactorId < 1)) {
                $errors[] = 'Filter reaktor tidak valid.';
            }
            if (($from !== '' && !$this->isValidDate($from)) || ($to !== '' && !$this->isValidDate($to))) {
                $errors[] = 'Tanggal filter tidak valid.';
            }
            if ($from !== '' && $to !== '' && $from > $to) {
                $errors[] = 'Tanggal awal tidak boleh setelah tanggal akhir.';
            }
            if (mb_strlen($query) > 100) {
                $errors[] = 'Pencarian maksimal 100 karakter.';
            }
        }

        if ($errors !== []) {
            return ['errors' => $errors];
        }
        return [
            'reactor_id' => $reactorId,
            'from' => $from,
            'to' => $to,
            'q' => $query,
        ];
    }

    private function applyFilters(FeedTransactionModel $model, array $filters): void
    {
        if ($filters['reactor_id'] !== '') {
            $model->where('feed_transactions.reactor_id', (int) $filters['reactor_id']);
        }
        if ($filters['from'] !== '') {
            $model->where('feed_transactions.feeding_date >=', $filters['from']);
        }
        if ($filters['to'] !== '') {
            $model->where('feed_transactions.feeding_date <=', $filters['to']);
        }
    }

    private function summaryBuilder(array $filters)
    {
        $builder = db_connect()->table('feed_transactions f')
            ->select('f.reactor_id, r.name AS reactor_name, r.code AS reactor_code, COALESCE(f.feed_unit, \'\') AS feed_unit', false)
            ->join('reactors r', 'r.id = f.reactor_id')
            ->where('f.is_active', 1);
        if ($filters['reactor_id'] !== '') {
            $builder->where('f.reactor_id', (int) $filters['reactor_id']);
        }
        if ($filters['from'] !== '') {
            $builder->where('f.feeding_date >=', $filters['from']);
        }
        if ($filters['to'] !== '') {
            $builder->where('f.feeding_date <=', $filters['to']);
        }
        return $builder;
    }

    private function validatedInput(): array
    {
        $reactorRaw = $this->inputString($this->request->getPost('reactor_id'));
        $date = $this->inputString($this->request->getPost('feeding_date'));
        $time = $this->inputString($this->request->getPost('feeding_time'));
        $quantity = $this->inputString($this->request->getPost('feed_quantity'));
        $unit = $this->inputString($this->request->getPost('feed_unit'));
        $note = $this->inputString($this->request->getPost('note'));
        $reason = $this->inputString($this->request->getPost('correction_reason'));
        $errors = [];
        $reactorId = $reactorRaw === null ? false : filter_var($reactorRaw, FILTER_VALIDATE_INT);

        if ($reactorId === false || $reactorId < 1) {
            $errors[] = 'Pilih reaktor yang valid.';
        }
        if ($date === null || !$this->isValidDate($date)) {
            $errors[] = 'Tanggal pemberian pakan wajib berupa tanggal yang valid.';
        }

        $normalizedTime = null;
        if ($time === null) {
            $errors[] = 'Waktu pemberian harus berupa waktu yang valid.';
        } elseif ($time !== '') {
            if (!preg_match('/^\d{2}:\d{2}(?::\d{2})?$/', $time)) {
                $errors[] = 'Waktu pemberian harus menggunakan format jam yang valid.';
            } else {
                $candidateTime = strlen($time) === 5 ? $time . ':00' : $time;
                $parsedTime = DateTimeImmutable::createFromFormat('!H:i:s', $candidateTime);
                if ($parsedTime === false || $parsedTime->format('H:i:s') !== $candidateTime) {
                    $errors[] = 'Waktu pemberian tidak valid.';
                } else {
                    $normalizedTime = $candidateTime;
                }
            }
        }

        if ($quantity === null || !is_numeric($quantity) || !is_finite((float) $quantity) || (float) $quantity <= 0) {
            $errors[] = 'Jumlah pakan harus berupa angka yang lebih besar dari nol.';
        } elseif (!preg_match('/^\d{1,8}(?:\.\d{1,4})?$/', $quantity)) {
            $errors[] = 'Jumlah pakan harus sesuai kapasitas penyimpanan saat ini (maksimal 8 angka sebelum dan 4 angka sesudah desimal).';
        }
        if ($unit === null || $unit === '' || mb_strlen($unit) > 50) {
            $errors[] = 'Satuan pakan wajib diisi dan maksimal 50 karakter.';
        } elseif (config('Feed')->allowedUnits !== [] && !in_array($unit, config('Feed')->allowedUnits, true)) {
            $errors[] = 'Satuan pakan harus dipilih dari satuan yang dikonfigurasi.';
        }
        if ($note === null || mb_strlen($note) > 5000) {
            $errors[] = 'Catatan harus berupa teks maksimal 5000 karakter.';
            $note = '';
        }
        if ($reason === null || mb_strlen($reason) > 2000) {
            $errors[] = 'Alasan koreksi harus berupa teks maksimal 2000 karakter.';
            $reason = '';
        }

        if ($errors !== []) {
            return ['errors' => $errors];
        }
        return [
            'reactor_id' => (int) $reactorId,
            'feeding_date' => $date,
            'feeding_time' => $normalizedTime,
            'feed_quantity' => $quantity,
            'feed_unit' => $unit,
            'note' => $note !== '' ? $note : null,
            'correction_reason' => $reason !== '' ? $reason : null,
        ];
    }

    private function findTransaction(int $id): array
    {
        $transaction = db_connect()->table('feed_transactions f')
            ->select('f.*, r.name AS reactor_name, r.code AS reactor_code, creator.username AS created_by_username, updater.username AS updated_by_username')
            ->join('reactors r', 'r.id = f.reactor_id')
            ->join('users creator', 'creator.id = f.created_by', 'left')
            ->join('users updater', 'updater.id = f.updated_by', 'left')
            ->where('f.id', $id)
            ->get()
            ->getRowArray();
        if ($transaction === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $transaction;
    }

    private function assertTransaction($db): void
    {
        if (!$db->transStatus()) {
            throw new \RuntimeException('Transaksi database pakan gagal.');
        }
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function inputString(mixed $value): ?string
    {
        if ($value === null) {
            return '';
        }
        return is_scalar($value) ? trim((string) $value) : null;
    }

    private function render(string $view, array $data)
    {
        return view('layouts/app', [
            'contentView' => $view,
            'data' => $data,
        ]);
    }
}
