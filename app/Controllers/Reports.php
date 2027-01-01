<?php

namespace App\Controllers;

use App\Services\ResearchReportService;
use App\Libraries\ResearchReportPdf;
use App\Libraries\ResearchReportXlsx;
use DateTimeImmutable;
use Throwable;

class Reports extends BaseController
{
    public function index()
    {
        $filters = $this->readFilters();
        if (isset($filters['errors'])) {
            return redirect()->to('/reports')->with('error', implode(' ', $filters['errors']));
        }

        return view('layouts/app', [
            'contentView' => 'reports/index',
            'data' => [
                'title' => 'Laporan Penelitian',
                'filters' => $filters,
                'report' => (new ResearchReportService())->build($filters),
                'reactors' => db_connect()->table('reactors')->orderBy('name')->get()->getResultArray(),
            ],
        ]);
    }

    public function pdf()
    {
        $filters = $this->readFilters();
        if (isset($filters['errors'])) {
            return redirect()->to('/reports')->with('error', implode(' ', $filters['errors']));
        }

        try {
            $content = (new ResearchReportPdf())->create((new ResearchReportService())->build($filters));
        } catch (Throwable $exception) {
            log_message('error', 'Gagal membuat laporan PDF: {message}', ['message' => $exception->getMessage()]);
            return redirect()->to('/reports')->with('error', 'Laporan PDF gagal dibuat. Periksa log aplikasi.');
        }

        return $this->download($content, 'application/pdf', 'vrms-laporan-penelitian.pdf');
    }

    public function xlsx()
    {
        $filters = $this->readFilters();
        if (isset($filters['errors'])) {
            return redirect()->to('/reports')->with('error', implode(' ', $filters['errors']));
        }

        try {
            $content = (new ResearchReportXlsx())->create((new ResearchReportService())->build($filters));
        } catch (Throwable $exception) {
            log_message('error', 'Gagal membuat laporan XLSX: {message}', ['message' => $exception->getMessage()]);
            return redirect()->to('/reports')->with('error', 'Laporan Excel gagal dibuat. Periksa log aplikasi.');
        }

        return $this->download(
            $content,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'vrms-laporan-penelitian.xlsx'
        );
    }

    private function readFilters(): array
    {
        $reactorId = $this->inputString($this->request->getGet('reactor_id'));
        $from = $this->inputString($this->request->getGet('from'));
        $to = $this->inputString($this->request->getGet('to'));
        $errors = [];

        if ($reactorId === null || $from === null || $to === null) {
            return ['errors' => ['Filter harus berupa nilai tunggal.']];
        }
        if ($reactorId !== '' && (filter_var($reactorId, FILTER_VALIDATE_INT) === false || (int) $reactorId < 1)) {
            $errors[] = 'Filter reaktor tidak valid.';
        } elseif ($reactorId !== '' && db_connect()->table('reactors')->where('id', (int) $reactorId)->countAllResults() === 0) {
            $errors[] = 'Reaktor yang dipilih tidak ditemukan.';
        }
        if (($from !== '' && !$this->isValidDate($from)) || ($to !== '' && !$this->isValidDate($to))) {
            $errors[] = 'Rentang tanggal tidak valid.';
        }
        if ($from !== '' && $to !== '' && $from > $to) {
            $errors[] = 'Tanggal awal tidak boleh setelah tanggal akhir.';
        }

        return $errors !== []
            ? ['errors' => $errors]
            : ['reactor_id' => $reactorId, 'from' => $from, 'to' => $to];
    }

    private function download(string $content, string $contentType, string $filename)
    {
        return $this->response
            ->setHeader('Content-Type', $contentType)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Content-Length', (string) strlen($content))
            ->setBody($content);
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
