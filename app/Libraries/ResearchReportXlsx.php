<?php

namespace App\Libraries;

use RuntimeException;

class ResearchReportXlsx
{
    public function create(array $report): string
    {
        $sheets = $this->sheets($report);
        $files = $this->packageFiles($sheets);

        return $this->buildZip($files);
    }

    private function buildZip(array $files): string
    {
        if (!function_exists('gzdeflate')) {
            throw new RuntimeException('Ekstensi zlib diperlukan untuk membuat arsip Excel (.xlsx).');
        }

        $dosTime = $this->dosDateTime();
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $entryCount = 0;

        foreach ($files as $name => $content) {
            $name = str_replace('\\', '/', $name);
            $nameLen = strlen($name);
            $uncompressedSize = strlen($content);
            $crc = crc32($content) & 0xFFFFFFFF;
            $compressed = gzdeflate($content, 6);
            if ($compressed === false) {
                throw new RuntimeException('Gagal mengompresi entri laporan Excel: ' . $name);
            }
            $compressedSize = strlen($compressed);

            // Local file header (PKZIP 2.0, deflate method 8)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                8,
                $dosTime['time'],
                $dosTime['date'],
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLen,
                0
            );
            $localData .= $localHeader . $name . $compressed;

            // Central directory file header
            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                8,
                $dosTime['time'],
                $dosTime['date'],
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $name;

            $offset += strlen($localHeader) + $nameLen + $compressedSize;
            $entryCount++;
        }

        // End of central directory record
        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $entryCount,
            $entryCount,
            strlen($centralDir),
            strlen($localData),
            0
        );

        return $localData . $centralDir . $eocd;
    }

    private function dosDateTime(): array
    {
        $parts = getdate();
        $year = max(1980, (int) $parts['year']);
        $date = (($year - 1980) << 9) | ((int) $parts['mon'] << 5) | (int) $parts['mday'];
        $time = ((int) $parts['hours'] << 11) | ((int) $parts['minutes'] << 5) | intdiv((int) $parts['seconds'], 2);

        return ['date' => $date, 'time' => $time];
    }

    private function sheets(array $report): array
    {
        $research = $report['research'] ?? [];
        $sheets = [
            [
                'name' => 'Ringkasan',
                'rows' => [
                    [$this->text('Laporan Penelitian VRMS')],
                    [$this->text('Judul penelitian'), $this->text($research['title'] ?? 'Belum dicatat')],
                    [$this->text('Tanggal mulai'), $this->text($research['start_date'] ?? 'Belum dicatat')],
                    [$this->text('Deskripsi'), $this->text($research['description'] ?? 'Belum dicatat')],
                    [$this->text('Filter reaktor'), $this->text($report['filters']['reactor_id'] === '' ? 'Semua' : $report['filters']['reactor_id'])],
                    [$this->text('Tanggal dari'), $this->text($report['filters']['from'] ?: 'Tidak dibatasi')],
                    [$this->text('Tanggal sampai'), $this->text($report['filters']['to'] ?: 'Tidak dibatasi')],
                    [$this->text('Jumlah observasi'), $this->number($report['summary']['observation_total'])],
                    [$this->text('Observasi aktif'), $this->number($report['summary']['observation_active'])],
                    [$this->text('Jumlah sampel'), $this->number($report['summary']['sample_total'])],
                    [$this->text('Sampel aktif'), $this->number($report['summary']['sample_active'])],
                    [$this->text('Jumlah transaksi pakan'), $this->number($report['summary']['feed_total'])],
                    [$this->text('Transaksi pakan aktif'), $this->number($report['summary']['feed_active'])],
                    [$this->text('Catatan rekap mingguan'), $this->text('Kalender ISO, Senin–Minggu; bukan minggu penelitian.')],
                ],
            ],
            [
                'name' => 'Reaktor',
                'rows' => $this->tableRows(
                    ['ID', 'Nama', 'Kode', 'Status', 'Deskripsi'],
                    array_map(fn (array $row): array => [
                        $this->number($row['id']), $this->text($row['name']), $this->nullableText($row['code']),
                        $this->text((int) $row['is_active'] === 1 ? 'Aktif' : 'Nonaktif'), $this->nullableText($row['description']),
                    ], $report['reactors'])
                ),
            ],
            [
                'name' => 'Observasi',
                'rows' => $this->tableRows(
                    ['ID', 'Tanggal', 'Reaktor', 'Status', 'Populasi', 'Status populasi', 'Rata-rata berat', 'Metode berat', 'Jumlah sampel berat', 'Rata-rata panjang', 'Metode panjang', 'Jumlah sampel panjang'],
                    array_map(fn (array $row): array => [
                        $this->number($row['id']), $this->text($row['actual_observation_date']), $this->text($row['reactor_name']),
                        $this->text((int) $row['is_active'] === 1 ? 'Aktif' : 'Nonaktif'), $this->number($row['population_value']),
                        $this->text($row['population_status']), $this->number($row['average_weight']), $this->text($row['weight_method']),
                        $this->number($row['weight_sample_count']), $this->number($row['average_length']), $this->text($row['length_method']),
                        $this->number($row['length_sample_count']),
                    ], $report['observations'])
                ),
            ],
            [
                'name' => 'Sampel',
                'rows' => $this->tableRows(
                    ['ID', 'Observasi ID', 'Tanggal observasi', 'Reaktor', 'Identitas sampel', 'Berat', 'Panjang', 'Status'],
                    array_map(fn (array $row): array => [
                        $this->number($row['id']), $this->number($row['observation_id']), $this->text($row['actual_observation_date']),
                        $this->text($row['reactor_name']), $this->text($row['sample_code']), $this->number($row['individual_weight']),
                        $this->number($row['individual_length']), $this->text((int) $row['is_active'] === 1 ? 'Aktif' : 'Nonaktif'),
                    ], $report['samples'])
                ),
            ],
            [
                'name' => 'Pakan',
                'rows' => $this->tableRows(
                    ['ID', 'Tanggal', 'Waktu', 'Reaktor', 'Jumlah', 'Satuan', 'Catatan', 'Status'],
                    array_map(fn (array $row): array => [
                        $this->number($row['id']), $this->text($row['feeding_date']), $this->nullableText($row['feeding_time']),
                        $this->text($row['reactor_name']), $this->number($row['feed_quantity']), $this->nullableText($row['feed_unit']),
                        $this->nullableText($row['note']), $this->text((int) $row['is_active'] === 1 ? 'Aktif' : 'Nonaktif'),
                    ], $report['feeds'])
                ),
            ],
            [
                'name' => 'Rekap Harian',
                'rows' => $this->tableRows(
                    ['Tanggal', 'Reaktor', 'Transaksi', 'Total jumlah', 'Satuan'],
                    array_map(fn (array $row): array => [
                        $this->text($row['period_date']), $this->text($row['reactor_name']), $this->number($row['transaction_count']),
                        $this->number($row['total_quantity']), $this->text($row['feed_unit']),
                    ], $report['daily_feed'])
                ),
            ],
            [
                'name' => 'Rekap Mingguan',
                'rows' => $this->tableRows(
                    ['Awal minggu', 'Akhir minggu', 'Reaktor', 'Transaksi', 'Total jumlah', 'Satuan'],
                    array_map(fn (array $row): array => [
                        $this->text($row['week_start']), $this->text($row['week_end']), $this->text($row['reactor_name']),
                        $this->number($row['transaction_count']), $this->number($row['total_quantity']), $this->text($row['feed_unit']),
                    ], $report['weekly_feed'])
                ),
            ],
        ];
        return $sheets;
    }

    private function tableRows(array $headers, array $rows): array
    {
        $headerCells = array_map(fn (string $header): array => $this->text($header), $headers);
        return array_merge([$headerCells], $rows);
    }

    private function packageFiles(array $sheets): array
    {
        $files = [
            '[Content_Types].xml' => $this->contentTypes(count($sheets)),
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $this->workbookXml($sheets),
            'xl/_rels/workbook.xml.rels' => $this->workbookRelationships(count($sheets)),
            'xl/styles.xml' => $this->stylesXml(),
        ];
        foreach ($sheets as $index => $sheet) {
            $files['xl/worksheets/sheet' . ($index + 1) . '.xml'] = $this->worksheetXml($sheet['rows'], $index > 0);
        }
        return $files;
    }

    private function contentTypes(int $count): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        for ($i = 1; $i <= $count; $i++) {
            $xml .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        return $xml . '</Types>';
    }

    private function workbookXml(array $sheets): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><bookViews><workbookView/></bookViews><sheets>';
        foreach ($sheets as $index => $sheet) {
            $xml .= '<sheet name="' . $this->xml($sheet['name']) . '" sheetId="' . ($index + 1) . '" r:id="rId' . ($index + 1) . '"/>';
        }
        return $xml . '</sheets></workbook>';
    }

    private function workbookRelationships(int $count): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        for ($i = 1; $i <= $count; $i++) {
            $xml .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $xml .= '<Relationship Id="rId' . ($count + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
        return $xml;
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF1F4E78"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs></styleSheet>';
    }

    private function worksheetXml(array $rows, bool $autoFilter = true): string
    {
        $maxCol = 1;
        foreach ($rows as $row) {
            if (count($row) > $maxCol) {
                $maxCol = count($row);
            }
        }
        $maxRow = max(1, count($rows));
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><dimension ref="A1:' . $this->columnName($maxCol) . $maxRow . '"/><sheetViews><sheetView workbookViewId="0"/></sheetViews><sheetFormatPr defaultRowHeight="15"/><sheetData>';
        foreach ($rows as $rowIndex => $row) {
            $excelRow = $rowIndex + 1;
            $xml .= '<row r="' . $excelRow . '">';
            foreach ($row as $columnIndex => $cell) {
                if ($cell === null) {
                    continue;
                }
                $reference = $this->columnName($columnIndex + 1) . $excelRow;
                $style = $rowIndex === 0 ? ' s="1"' : '';
                if ($cell['type'] === 'number') {
                    $xml .= '<c r="' . $reference . '"' . $style . '><v>' . $this->xml($cell['value']) . '</v></c>';
                } else {
                    $xml .= '<c r="' . $reference . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">' . $this->xml($cell['value']) . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';
        if ($autoFilter && count($rows) > 0 && count($rows[0]) > 0) {
            $xml .= '<autoFilter ref="A1:' . $this->columnName(count($rows[0])) . count($rows) . '"/>';
        }
        return $xml . '</worksheet>';
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $name = chr(65 + $remainder) . $name;
            $number = intdiv($number - 1, 26);
        }
        return $name;
    }

    private function text(mixed $value): array
    {
        return ['type' => 'string', 'value' => (string) $value];
    }

    private function nullableText(mixed $value): array
    {
        return $value === null || $value === '' ? $this->text('') : $this->text($value);
    }

    private function number(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            throw new RuntimeException('Nilai numerik laporan tidak valid.');
        }
        return ['type' => 'number', 'value' => (string) $value];
    }

    private function xml(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value);
        return htmlspecialchars($clean === null ? '' : $clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
