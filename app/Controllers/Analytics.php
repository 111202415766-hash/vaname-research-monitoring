<?php

namespace App\Controllers;

use App\Models\ReactorModel;
use DateTimeImmutable;

class Analytics extends BaseController
{
    private const COLORS = [
        '#2563eb',
        '#dc2626',
        '#059669',
        '#d97706',
        '#7c3aed',
        '#0891b2',
        '#c026d3',
        '#4b5563',
    ];

    public function index()
    {
        $filters = $this->readFilters();
        if (isset($filters['errors'])) {
            return redirect()->to('/analytics')->with('error', implode(' ', $filters['errors']));
        }

        $observations = $this->observationQuery($filters)
            ->orderBy('o.actual_observation_date', 'ASC')
            ->orderBy('o.id', 'ASC')
            ->get()
            ->getResultArray();
        $feedCount = $this->feedQuery($filters)->countAllResults();
        $dailyFeedRows = $this->dailyFeedQuery($filters)->get()->getResultArray();
        $weeklyFeedRows = $this->weeklyFeedQuery($filters);

        return view('layouts/app', [
            'contentView' => 'analytics/index',
            'data' => [
                'title' => 'Analitik dan Monitoring',
                'filters' => $filters,
                'reactors' => (new ReactorModel())->orderBy('name')->findAll(),
                'observationCount' => count($observations),
                'feedTransactionCount' => $feedCount,
                'weightChart' => $this->observationChart($observations, 'average_weight', 'weight_method', 'Berat rata-rata'),
                'lengthChart' => $this->observationChart($observations, 'average_length', 'length_method', 'Panjang rata-rata'),
                'populationChart' => $this->populationChart($observations),
                'observationRows' => $observations,
                'reactorComparison' => $this->reactorComparison($observations),
                'dailyFeedCharts' => $this->feedCharts($dailyFeedRows, 'period_date'),
                'weeklyFeedCharts' => $this->feedCharts($weeklyFeedRows, 'week_start', true),
            ],
        ]);
    }

    private function readFilters(): array
    {
        $reactorId = $this->inputString($this->request->getGet('reactor_id'));
        $from = $this->inputString($this->request->getGet('from'));
        $to = $this->inputString($this->request->getGet('to'));
        $errors = [];

        if ($reactorId === null || $from === null || $to === null) {
            $errors[] = 'Filter harus berupa nilai tunggal.';
        } else {
            if ($reactorId !== '' && (filter_var($reactorId, FILTER_VALIDATE_INT) === false || (int) $reactorId < 1)) {
                $errors[] = 'Filter reaktor tidak valid.';
            }
            if (($from !== '' && !$this->isValidDate($from)) || ($to !== '' && !$this->isValidDate($to))) {
                $errors[] = 'Rentang tanggal tidak valid.';
            }
            if ($from !== '' && $to !== '' && $from > $to) {
                $errors[] = 'Tanggal awal tidak boleh setelah tanggal akhir.';
            }
        }

        if ($errors !== []) {
            return ['errors' => $errors];
        }
        return ['reactor_id' => $reactorId, 'from' => $from, 'to' => $to];
    }

    private function observationQuery(array $filters)
    {
        $builder = db_connect()->table('observations o')
            ->select('o.id, o.reactor_id, o.actual_observation_date, o.weight_method, o.average_weight, o.length_method, o.average_length, o.population_status, o.population_value, r.name AS reactor_name, r.code AS reactor_code')
            ->join('reactors r', 'r.id = o.reactor_id')
            ->where('o.is_active', 1);
        $this->applyFilters($builder, 'o.reactor_id', 'o.actual_observation_date', $filters);
        return $builder;
    }

    private function feedQuery(array $filters)
    {
        $builder = db_connect()->table('feed_transactions f')->where('f.is_active', 1);
        $this->applyFilters($builder, 'f.reactor_id', 'f.feeding_date', $filters);
        return $builder;
    }

    private function dailyFeedQuery(array $filters)
    {
        $builder = db_connect()->table('feed_transactions f')
            ->select('f.reactor_id, r.name AS reactor_name, r.code AS reactor_code, f.feeding_date AS period_date', false)
            ->select("COALESCE(f.feed_unit, '') AS feed_unit", false)
            ->select('COUNT(*) AS transaction_count, SUM(f.feed_quantity) AS total_quantity', false)
            ->join('reactors r', 'r.id = f.reactor_id')
            ->where('f.is_active', 1);
        $this->applyFilters($builder, 'f.reactor_id', 'f.feeding_date', $filters);
        return $builder
            ->groupBy(['f.reactor_id', 'r.name', 'r.code', 'f.feeding_date'])
            ->groupBy("BINARY COALESCE(f.feed_unit, '')", false)
            ->orderBy('f.feeding_date', 'ASC')
            ->orderBy('r.name', 'ASC');
    }

    private function weeklyFeedQuery(array $filters)
    {
        $builder = db_connect()->table('feed_transactions f')
            ->select('f.reactor_id, r.name AS reactor_name, r.code AS reactor_code', false)
            ->select("COALESCE(f.feed_unit, '') AS feed_unit", false)
            ->select('YEARWEEK(f.feeding_date, 1) AS week_key, MIN(f.feeding_date) AS first_date', false)
            ->select('COUNT(*) AS transaction_count, SUM(f.feed_quantity) AS total_quantity', false)
            ->join('reactors r', 'r.id = f.reactor_id')
            ->where('f.is_active', 1);
        $this->applyFilters($builder, 'f.reactor_id', 'f.feeding_date', $filters);

        $rows = $builder
            ->groupBy(['f.reactor_id', 'r.name', 'r.code'])
            ->groupBy('YEARWEEK(f.feeding_date, 1)', false)
            ->groupBy("BINARY COALESCE(f.feed_unit, '')", false)
            ->orderBy('week_key', 'ASC', false)
            ->orderBy('r.name', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $weekStart = (new DateTimeImmutable($row['first_date']))->modify('monday this week');
            $row['week_start'] = $weekStart->format('Y-m-d');
            $row['week_end'] = $weekStart->modify('+6 days')->format('Y-m-d');
        }
        unset($row);
        return $rows;
    }

    private function applyFilters($builder, string $reactorColumn, string $dateColumn, array $filters): void
    {
        if ($filters['reactor_id'] !== '') {
            $builder->where($reactorColumn, (int) $filters['reactor_id']);
        }
        if ($filters['from'] !== '') {
            $builder->where($dateColumn . ' >=', $filters['from']);
        }
        if ($filters['to'] !== '') {
            $builder->where($dateColumn . ' <=', $filters['to']);
        }
    }

    private function observationChart(array $observations, string $valueField, string $methodField, string $label): array
    {
        $grouped = [];
        foreach ($observations as $observation) {
            $reactorId = (int) $observation['reactor_id'];
            $date = $observation['actual_observation_date'];
            $grouped[$reactorId]['reactor_name'] = $observation['reactor_name'];
            $method = $observation[$methodField];
            $isMeasured = in_array($method, ['INDIVIDUAL', 'DIRECT_AVERAGE'], true)
                && $observation[$valueField] !== null;
            $grouped[$reactorId]['points'][] = [
                'x' => $this->dateTimestamp($date),
                'y' => $isMeasured ? (float) $observation[$valueField] : null,
                'date' => $date,
                'method' => $method,
                'observation_id' => (int) $observation['id'],
            ];
        }

        $datasets = [];
        $index = 0;
        foreach ($grouped as $reactor) {
            $color = self::COLORS[$index % count(self::COLORS)];
            $datasets[] = [
                'label' => $reactor['reactor_name'],
                'data' => $reactor['points'],
                'showLine' => true,
                'spanGaps' => false,
                'borderColor' => $color,
                'backgroundColor' => $color,
                'pointRadius' => 4,
                'pointHoverRadius' => 6,
                'borderWidth' => 2,
            ];
            $index++;
        }

        $hasMeasuredValue = false;
        foreach ($datasets as $dataset) {
            foreach ($dataset['data'] as $point) {
                if ($point['y'] !== null) {
                    $hasMeasuredValue = true;
                    break 2;
                }
            }
        }

        return ['title' => $label, 'datasets' => $datasets, 'hasMeasuredValue' => $hasMeasuredValue];
    }

    private function populationChart(array $observations): array
    {
        $grouped = [];
        foreach ($observations as $observation) {
            $reactorId = (int) $observation['reactor_id'];
            $grouped[$reactorId]['reactor_name'] = $observation['reactor_name'];
            $isMeasured = in_array($observation['population_status'], ['MEASURED_POSITIVE', 'MEASURED_ZERO'], true)
                && $observation['population_value'] !== null;
            $grouped[$reactorId]['points'][] = [
                'x' => $this->dateTimestamp($observation['actual_observation_date']),
                'y' => $isMeasured ? (int) $observation['population_value'] : null,
                'date' => $observation['actual_observation_date'],
                'status' => $observation['population_status'],
                'observation_id' => (int) $observation['id'],
            ];
        }

        $datasets = [];
        $hasMeasuredValue = false;
        $index = 0;
        foreach ($grouped as $reactor) {
            $color = self::COLORS[$index % count(self::COLORS)];
            $datasets[] = [
                'label' => $reactor['reactor_name'],
                'data' => $reactor['points'],
                'showLine' => true,
                'spanGaps' => false,
                'borderColor' => $color,
                'backgroundColor' => $color,
                'pointRadius' => 4,
                'pointHoverRadius' => 6,
                'borderWidth' => 2,
            ];
            foreach ($reactor['points'] as $point) {
                if ($point['y'] !== null) {
                    $hasMeasuredValue = true;
                }
            }
            $index++;
        }

        return ['title' => 'Populasi', 'datasets' => $datasets, 'hasMeasuredValue' => $hasMeasuredValue];
    }

    private function reactorComparison(array $observations): array
    {
        $comparison = [];
        foreach ($observations as $observation) {
            $reactorId = (int) $observation['reactor_id'];
            if (!isset($comparison[$reactorId])) {
                $comparison[$reactorId] = [
                    'reactor_name' => $observation['reactor_name'],
                    'reactor_code' => $observation['reactor_code'],
                    'observation_count' => 0,
                ];
            }
            $comparison[$reactorId]['observation_count']++;
            $comparison[$reactorId]['latest'] = $observation;
        }
        return array_values($comparison);
    }

    private function feedCharts(array $rows, string $periodField, bool $isWeekly = false): array
    {
        $units = [];
        foreach ($rows as $row) {
            $unit = (string) ($row['feed_unit'] ?? '');
            $unitKey = bin2hex($unit);
            $period = $isWeekly ? $row['week_start'] : $row[$periodField];
            $units[$unitKey]['unit'] = $unit;
            $units[$unitKey]['periods'][$period] = $isWeekly
                ? $row['week_start'] . ' — ' . $row['week_end']
                : $period;
            $reactorId = (int) $row['reactor_id'];
            $units[$unitKey]['reactors'][$reactorId]['name'] = $row['reactor_name'];
            $units[$unitKey]['reactors'][$reactorId]['values'][$period] = (float) $row['total_quantity'];
        }

        $charts = [];
        foreach ($units as $unitData) {
            $periods = array_keys($unitData['periods']);
            sort($periods, SORT_STRING);
            $labels = array_map(static fn (string $period): string => $unitData['periods'][$period], $periods);
            $datasets = [];
            $index = 0;
            foreach ($unitData['reactors'] as $reactor) {
                $values = [];
                foreach ($periods as $period) {
                    $values[] = $reactor['values'][$period] ?? null;
                }
                $color = self::COLORS[$index % count(self::COLORS)];
                $datasets[] = [
                    'label' => $reactor['name'],
                    'data' => $values,
                    'backgroundColor' => $color,
                    'borderColor' => $color,
                    'borderWidth' => 1,
                ];
                $index++;
            }
            $charts[] = [
                'unit' => $unitData['unit'],
                'labels' => $labels,
                'datasets' => $datasets,
                'hasData' => $datasets !== [],
            ];
        }
        return $charts;
    }

    private function dateTimestamp(string $date): int
    {
        return (int) (strtotime($date . ' 00:00:00 UTC') * 1000);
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
