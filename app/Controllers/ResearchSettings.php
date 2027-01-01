<?php

namespace App\Controllers;

use App\Models\ResearchModel;
use DateTimeImmutable;

class ResearchSettings extends BaseController
{
    public function edit()
    {
        $research = (new ResearchModel())->orderBy('id', 'ASC')->first();

        return view('layouts/app', [
            'contentView' => 'settings/research',
            'data' => [
                'title' => 'Pengaturan Penelitian',
                'research' => $research,
            ],
        ]);
    }

    public function update()
    {
        $model = new ResearchModel();
        $research = $model->orderBy('id', 'ASC')->first();
        if ($research === null) {
            return redirect()->to('/settings/research')->with('error', 'Record penelitian utama belum tersedia.');
        }

        $title = $this->inputString($this->request->getPost('title'));
        $startDate = $this->inputString($this->request->getPost('start_date'));
        $description = $this->inputString($this->request->getPost('description'));
        $thresholdRaw = $this->inputString($this->request->getPost('sampling_warning_threshold_percent'));
        $errors = [];

        if ($title === null || $title === '' || mb_strlen($title) > 255) {
            $errors[] = 'Judul penelitian wajib diisi dan maksimal 255 karakter.';
        }
        if ($startDate === null || !$this->isValidDate($startDate)) {
            $errors[] = 'Tanggal mulai penelitian wajib berupa tanggal yang valid.';
        }
        if ($description === null || mb_strlen($description) > 5000) {
            $errors[] = 'Deskripsi penelitian harus berupa teks maksimal 5000 karakter.';
        }
        if ($thresholdRaw === null) {
            $errors[] = 'Ambang peringatan sampel harus berupa angka.';
        } elseif ($thresholdRaw !== '' && !preg_match('/^(?:100(?:\.0{1,2})?|(?:\d{1,2})(?:\.\d{1,2})?)$/D', $thresholdRaw)) {
            $errors[] = 'Ambang peringatan sampel harus berada pada rentang 0–100 dengan maksimal dua angka desimal.';
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $updated = $model->update((int) $research['id'], [
            'title' => $title,
            'start_date' => $startDate,
            'description' => $description !== '' ? $description : null,
            'sampling_warning_threshold_percent' => $thresholdRaw !== '' ? $thresholdRaw : null,
        ]);

        if (!$updated) {
            return redirect()->back()->withInput()->with('error', 'Identitas penelitian gagal disimpan.');
        }

        return redirect()->to('/settings/research')->with('success', 'Identitas penelitian berhasil disimpan.');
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
}
