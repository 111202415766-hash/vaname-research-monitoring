<?php

namespace App\Services;

use App\Models\ResearchModel;
use DateTimeImmutable;

class ResearchReportService
{
    public function build(array $filters): array
    {
        $reactorQuery = db_connect()->table('reactors')
            ->select('id, name, code, description, is_active')
            ->orderBy('name', 'ASC');
        if ($filters['reactor_id'] !== '') {
            $reactorQuery->where('id', (int) $filters['reactor_id']);
        }
        $reactors = $reactorQuery->get()->getResultArray();

        $observationQuery = db_connect()->table('observations o')
            ->select('o.*, r.name AS reactor_name, r.code AS reactor_code')
            ->join('reactors r', 'r.id = o.reactor_id')
            ->orderBy('o.actual_observation_date', 'ASC')
            ->orderBy('r.name', 'ASC')
            ->orderBy('o.id', 'ASC');
        $this->applyFilters($observationQuery, 'o.reactor_id', 'o.actual_observation_date', $filters);
        $observations = $observationQuery
            ->get()
            ->getResultArray();

        $sampleQuery = db_connect()->table('samples s')
            ->select('s.*, o.actual_observation_date, o.weight_method, o.length_method, r.name AS reactor_name, r.code AS reactor_code')
            ->join('observations o', 'o.id = s.observation_id')
            ->join('reactors r', 'r.id = o.reactor_id')
            ->orderBy('o.actual_observation_date', 'ASC')
            ->orderBy('o.id', 'ASC')
            ->orderBy('s.sample_code', 'ASC');
        $this->applyFilters($sampleQuery, 'o.reactor_id', 'o.actual_observation_date', $filters);
        $samples = $sampleQuery->get()->getResultArray();

        $feedQuery = db_connect()->table('feed_transactions f')
            ->select('f.*, r.name AS reactor_name, r.code AS reactor_code')
            ->join('reactors r', 'r.id = f.reactor_id')
            ->orderBy('f.feeding_date', 'ASC')
            ->orderBy('r.name', 'ASC')
            ->orderBy('f.feeding_time', 'ASC')
            ->orderBy('f.id', 'ASC');
        $this->applyFilters($feedQuery, 'f.reactor_id', 'f.feeding_date', $filters);
        $feeds = $feedQuery->get()->getResultArray();

        $dailyFeed = $this->dailyFeed($filters);
        $weeklyFeed = $this->weeklyFeed($filters);

        return [
            'research' => (new ResearchModel())->first(),
            'filters' => $filters,
            'reactors' => $reactors,
            'observations' => $observations,
            'samples' => $samples,
            'feeds' => $feeds,
            'daily_feed' => $dailyFeed,
            'weekly_feed' => $weeklyFeed,
            'summary' => [
                'observation_total' => count($observations),
                'observation_active' => count(array_filter($observations, static fn (array $row): bool => (int) $row['is_active'] === 1)),
                'sample_total' => count($samples),
                'sample_active' => count(array_filter($samples, static fn (array $row): bool => (int) $row['is_active'] === 1)),
                'feed_total' => count($feeds),
                'feed_active' => count(array_filter($feeds, static fn (array $row): bool => (int) $row['is_active'] === 1)),
            ],
        ];
    }

    private function dailyFeed(array $filters): array
    {
        $builder = $this->feedSummaryBase($filters)
            ->select('f.feeding_date AS period_date', false)
            ->select('COUNT(*) AS transaction_count, SUM(f.feed_quantity) AS total_quantity', false)
            ->groupBy(['f.feeding_date']);
        return $builder
            ->groupBy("BINARY COALESCE(f.feed_unit, '')", false)
            ->orderBy('f.feeding_date', 'ASC')
            ->orderBy('r.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function weeklyFeed(array $filters): array
    {
        $rows = $this->feedSummaryBase($filters)
            ->select('YEARWEEK(f.feeding_date, 1) AS week_key, MIN(f.feeding_date) AS first_date', false)
            ->select('COUNT(*) AS transaction_count, SUM(f.feed_quantity) AS total_quantity', false)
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

    private function feedSummaryBase(array $filters)
    {
        $builder = db_connect()->table('feed_transactions f')
            ->select('f.reactor_id, r.name AS reactor_name, r.code AS reactor_code', false)
            ->select("COALESCE(f.feed_unit, '') AS feed_unit", false)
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
        return $builder
            ->groupBy(['f.reactor_id', 'r.name', 'r.code'])
            ->groupBy("BINARY COALESCE(f.feed_unit, '')", false);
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
}
