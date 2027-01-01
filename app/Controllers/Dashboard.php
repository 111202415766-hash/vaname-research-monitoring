<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\FeedTransactionModel;
use App\Models\ObservationModel;
use App\Models\ReactorModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $reactorModel = new ReactorModel();
        $observationModel = new ObservationModel();
        $feedModel = new FeedTransactionModel();
        $auditModel = new AuditLogModel();
        $today = date('Y-m-d');
        $todayFeedTotals = db_connect()->table('feed_transactions f')
            ->select("COALESCE(f.feed_unit, '') AS feed_unit", false)
            ->select('COUNT(*) AS transaction_count, SUM(f.feed_quantity) AS total_quantity', false)
            ->where('f.is_active', 1)
            ->where('f.feeding_date', $today)
            ->groupBy("BINARY COALESCE(f.feed_unit, '')", false)
            ->get()
            ->getResultArray();
        $recentFeedTransactions = db_connect()->table('feed_transactions f')
            ->select('f.id, f.feeding_date, f.feeding_time, f.feed_quantity, f.feed_unit, r.name AS reactor_name')
            ->join('reactors r', 'r.id = f.reactor_id')
            ->where('f.is_active', 1)
            ->orderBy('f.feeding_date', 'DESC')
            ->orderBy('f.feeding_time', 'DESC')
            ->orderBy('f.id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $data = [
            'title' => 'Dashboard',
            'activeReactorCount' => $reactorModel->where('is_active', 1)->countAllResults(),
            'observationCount' => $observationModel->where('is_active', 1)->countAllResults(),
            'feedTransactionCount' => $feedModel->where('is_active', 1)->countAllResults(),
            'recentActivities' => $auditModel->orderBy('occurred_at', 'DESC')->findAll(10),
            'today' => $today,
            'todayFeedTotals' => $todayFeedTotals,
            'recentFeedTransactions' => $recentFeedTransactions,
        ];

        return view('layouts/app', [
            'contentView' => 'dashboard/index',
            'data' => $data,
        ]);
    }
}
