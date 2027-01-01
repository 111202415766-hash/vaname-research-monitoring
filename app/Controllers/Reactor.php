<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\FeedTransactionModel;
use App\Models\ObservationModel;
use App\Models\ReactorModel;
use App\Models\ResearchModel;

class Reactor extends BaseController
{
    public function index()
    {
        $reactors = (new ReactorModel())
            ->orderBy('is_active', 'DESC')
            ->orderBy('name', 'ASC')
            ->findAll();

        return $this->render('reactors/index', [
            'title' => 'Reaktor',
            'reactors' => $reactors,
        ]);
    }

    public function create()
    {
        return $this->render('reactors/create', [
            'title' => 'Tambah Reaktor',
            'reactor' => null,
        ]);
    }

    public function store()
    {
        $rules = [
            'name' => 'required|max_length[150]',
            'code' => 'permit_empty|max_length[100]',
            'description' => 'permit_empty|max_length[1000]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $research = (new ResearchModel())->first();
        if ($research === null) {
            return redirect()->back()->withInput()->with('error', 'Record penelitian utama belum tersedia.');
        }

        $db = db_connect();
        $db->transStart();

        $model = new ReactorModel();
        $id = $model->insert([
            'research_id' => (int) $research['id'],
            'code' => trim((string) $this->request->getPost('code')) ?: null,
            'name' => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'is_active' => 1,
        ]);

        if ($id) {
            (new AuditLogModel())->record(
                'REACTOR',
                (int) $id,
                'CREATE',
                null,
                null,
                trim((string) $this->request->getPost('name')),
                session()->get('userId')
            );
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Reaktor gagal ditambahkan.');
        }

        return redirect()->to('/reactors')->with('success', 'Reaktor berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $reactor = (new ReactorModel())->find($id);
        if ($reactor === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $observations = (new ObservationModel())
            ->where('reactor_id', $id)
            ->orderBy('actual_observation_date', 'DESC')
            ->findAll();

        $feeds = (new FeedTransactionModel())
            ->where('reactor_id', $id)
            ->orderBy('feeding_date', 'DESC')
            ->findAll();

        return $this->render('reactors/show', [
            'title' => 'Detail Reaktor',
            'reactor' => $reactor,
            'observations' => $observations,
            'feeds' => $feeds,
        ]);
    }

    public function edit(int $id)
    {
        $reactor = (new ReactorModel())->find($id);
        if ($reactor === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('reactors/edit', [
            'title' => 'Edit Reaktor',
            'reactor' => $reactor,
        ]);
    }

    public function update(int $id)
    {
        $rules = [
            'name' => 'required|max_length[150]',
            'code' => 'permit_empty|max_length[100]',
            'description' => 'permit_empty|max_length[1000]',
            'correction_reason' => 'permit_empty|max_length[2000]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model = new ReactorModel();
        $reactor = $model->find($id);
        if ($reactor === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $newName = trim((string) $this->request->getPost('name'));
        $newCode = trim((string) $this->request->getPost('code')) ?: null;
        $newDescription = trim((string) $this->request->getPost('description')) ?: null;
        $reason = trim((string) $this->request->getPost('correction_reason')) ?: null;

        $db = db_connect();
        $db->transStart();
        $model->update($id, [
            'code' => $newCode,
            'name' => $newName,
            'description' => $newDescription,
        ]);

        $changed = [
            'code' => [$reactor['code'], $newCode],
            'name' => [$reactor['name'], $newName],
            'description' => [$reactor['description'], $newDescription],
        ];

        foreach ($changed as $field => [$old, $new]) {
            if ($old !== $new) {
                (new AuditLogModel())->record('REACTOR', $id, 'CORRECT', $field, $old, $new, session()->get('userId'), $reason);
            }
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Perubahan reaktor gagal disimpan.');
        }

        return redirect()->to('/reactors/' . $id)->with('success', 'Reaktor berhasil diperbarui.');
    }

    public function deactivate(int $id)
    {
        $model = new ReactorModel();
        $reactor = $model->find($id);
        if ($reactor === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if ((int) $reactor['is_active'] === 0) {
            return redirect()->back()->with('error', 'Reaktor sudah dinonaktifkan.');
        }

        $db = db_connect();
        $db->transStart();
        $model->update($id, ['is_active' => 0]);
        (new AuditLogModel())->record(
            'REACTOR',
            $id,
            'DEACTIVATE',
            'is_active',
            1,
            0,
            session()->get('userId'),
            trim((string) $this->request->getPost('reason')) ?: null
        );
        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->with('error', 'Reaktor gagal dinonaktifkan.');
        }

        return redirect()->to('/reactors')->with('success', 'Reaktor berhasil dinonaktifkan. Riwayat tetap dipertahankan.');
    }

    private function render(string $view, array $data)
    {
        return view('layouts/app', [
            'contentView' => $view,
            'data' => $data,
        ]);
    }
}
