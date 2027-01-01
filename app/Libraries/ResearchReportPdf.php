<?php

namespace App\Libraries;

use RuntimeException;

class ResearchReportPdf extends \FPDF
{
    public function create(array $report): string
    {
        $this->SetTitle($this->pdfText('Laporan Penelitian VRMS'));
        $this->SetMargins(12, 14, 12);
        $this->SetAutoPageBreak(true, 14);
        $this->AddPage();

        $this->SetFont('Arial', 'B', 16);
        $this->writeLine('Laporan Penelitian VRMS', 9);
        $this->SetFont('Arial', '', 9);
        $this->writeLine('Filter reaktor: ' . ($report['filters']['reactor_id'] === '' ? 'Semua' : $report['filters']['reactor_id']));
        $this->writeLine('Rentang tanggal: ' . ($report['filters']['from'] ?: 'Awal tidak dibatasi') . ' s.d. ' . ($report['filters']['to'] ?: 'Akhir tidak dibatasi'));

        $research = $report['research'] ?? [];
        $this->section('Identitas Penelitian');
        $this->writeLine('Judul: ' . ($research['title'] ?? 'Belum dicatat'));
        $this->writeLine('Tanggal mulai: ' . ($research['start_date'] ?? 'Belum dicatat'));
        $this->writeLine('Deskripsi: ' . ($research['description'] ?? 'Belum dicatat'));

        $this->section('Ringkasan');
        $this->writeLine('Observasi: ' . $report['summary']['observation_total'] . ' (' . $report['summary']['observation_active'] . ' aktif)');
        $this->writeLine('Sampel: ' . $report['summary']['sample_total'] . ' (' . $report['summary']['sample_active'] . ' aktif)');
        $this->writeLine('Transaksi pakan: ' . $report['summary']['feed_total'] . ' (' . $report['summary']['feed_active'] . ' aktif)');

        $this->section('Daftar Reaktor');
        if ($report['reactors'] === []) {
            $this->writeLine('Tidak ada reaktor pada filter ini.');
        }
        foreach ($report['reactors'] as $reactor) {
            $this->writeLine(($reactor['name'] ?: 'Tanpa nama') . ' | Kode: ' . ($reactor['code'] ?: '—') . ' | ' . ((int) $reactor['is_active'] === 1 ? 'Aktif' : 'Nonaktif'));
        }

        $this->section('Data Observasi');
        if ($report['observations'] === []) {
            $this->writeLine('Belum ada data observasi untuk filter ini.');
        }
        foreach ($report['observations'] as $row) {
            $population = $this->populationStatus($row['population_status']);
            if ($row['population_value'] !== null) {
                $population .= ': ' . $row['population_value'];
            }
            $this->writeLine(sprintf(
                '%s | %s | Populasi: %s | Berat: %s (%s; n=%s) | Panjang: %s (%s; n=%s) | %s',
                $row['actual_observation_date'],
                $row['reactor_name'],
                $population,
                $this->nullable($row['average_weight']),
                $row['weight_method'],
                $this->nullable($row['weight_sample_count']),
                $this->nullable($row['average_length']),
                $row['length_method'],
                $this->nullable($row['length_sample_count']),
                (int) $row['is_active'] === 1 ? 'Aktif' : 'Nonaktif'
            ));
        }

        $this->section('Data Sampel Individual');
        if ($report['samples'] === []) {
            $this->writeLine('Tidak ada record sampel individual untuk filter ini.');
        }
        foreach ($report['samples'] as $row) {
            $this->writeLine(sprintf(
                '%s | %s | Observasi #%s | Sampel %s | Berat: %s | Panjang: %s | %s',
                $row['actual_observation_date'],
                $row['reactor_name'],
                $row['observation_id'],
                $row['sample_code'],
                $this->nullable($row['individual_weight']),
                $this->nullable($row['individual_length']),
                (int) $row['is_active'] === 1 ? 'Aktif' : 'Nonaktif'
            ));
        }

        $this->section('Riwayat Pemberian Pakan');
        if ($report['feeds'] === []) {
            $this->writeLine('Belum ada transaksi pakan untuk filter ini.');
        }
        foreach ($report['feeds'] as $row) {
            $this->writeLine(sprintf(
                '%s %s | %s | %s %s | %s | %s',
                $row['feeding_date'],
                $row['feeding_time'] ?: '',
                $row['reactor_name'],
                $row['feed_quantity'],
                $row['feed_unit'] ?: '(satuan tidak dicatat)',
                $row['note'] ?: 'Tanpa catatan',
                (int) $row['is_active'] === 1 ? 'Aktif' : 'Nonaktif'
            ));
        }

        $this->section('Rekap Pakan Harian');
        $this->writeFeedSummary($report['daily_feed'], false);
        $this->section('Rekap Pakan Mingguan — Kalender ISO (Senin–Minggu)');
        $this->writeFeedSummary($report['weekly_feed'], true);

        return $this->Output('S');
    }

    private function section(string $title): void
    {
        $this->Ln(3);
        $this->SetFont('Arial', 'B', 11);
        $this->SetFillColor(232, 240, 248);
        $this->Cell(0, 7, $this->pdfText($title), 0, 1, 'L', true);
        $this->SetFont('Arial', '', 8);
    }

    private function writeLine(string $text, float $height = 5): void
    {
        $this->MultiCell(0, $height, $this->pdfText($text));
    }

    private function writeFeedSummary(array $rows, bool $weekly): void
    {
        if ($rows === []) {
            $this->writeLine('Tidak ada transaksi aktif untuk direkap.');
            return;
        }
        foreach ($rows as $row) {
            $period = $weekly
                ? $row['week_start'] . ' – ' . $row['week_end']
                : $row['period_date'];
            $this->writeLine(sprintf(
                '%s | %s | %s transaksi | Total: %s %s',
                $period,
                $row['reactor_name'],
                $row['transaction_count'],
                $row['total_quantity'],
                $row['feed_unit'] ?: '(satuan tidak dicatat)'
            ));
        }
    }

    private function populationStatus(?string $status): string
    {
        return match ($status) {
            'MEASURED_POSITIVE' => 'Terukur',
            'MEASURED_ZERO' => 'Terukur (0)',
            'NOT_MEASURED' => 'Belum diukur',
            'UNAVAILABLE' => 'Tidak tersedia',
            default => 'Status tidak tercatat',
        };
    }

    private function nullable(mixed $value): string
    {
        return $value === null ? 'NULL' : (string) $value;
    }

    private function pdfText(string $text): string
    {
        $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            throw new RuntimeException('Teks laporan tidak dapat dikonversi untuk PDF.');
        }
        return $converted;
    }
}
