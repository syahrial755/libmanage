<?php

namespace App\Http\Controllers;

use App\Services\Recommendation\RecommendationService;
use App\Services\Reporting\MonthlySeries;
use App\Services\Reporting\ReportPeriod;
use App\Services\Reporting\StatisticsService;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard lengkap (anggota 5). Menimpa DashboardController sederhana dari paket auth.
 *
 *  - admin/petugas: angka ringkas, peminjaman terlambat, tren 6 bulan,
 *    top 5 buku dan anggota bulan ini (algoritma 6).
 *  - anggota: ringkasan pribadi + rekomendasi (algoritma 5, milik anggota 3).
 */
class DashboardController extends Controller
{
    public function index(Request $request, StatisticsService $stats): View
    {
        $user = $request->user();
        $today = new DateTimeImmutable(now()->toDateString());

        if ($user->isStaff()) {
            $month = ReportPeriod::fromInput([], $today);
            $trendPeriod = ReportPeriod::fromInput([
                'periode' => 'custom',
                'dari' => $today->modify('first day of this month')->modify('-5 months')->format('Y-m-d'),
                'sampai' => $today->format('Y-m-d'),
            ], $today);

            $trend = $stats->loanTrend($trendPeriod);

            return view('dashboard', [
                'mode' => 'staff',
                'overview' => $stats->overview($today),
                'overdue' => $stats->overdueLoans($today, 5),
                'month' => $month,
                'topBooks' => $stats->topBooks($month, 5),
                'topMembers' => $stats->topMembers($month, 5),
                'trendLabels' => array_map(MonthlySeries::label(...), array_keys($trend)),
                'trendValues' => array_values($trend),
            ]);
        }

        $member = $user->member;

        $recommended = collect();
        // Rekomendasi milik modul anggota 3; dashboard tetap jalan bila modul itu belum dipasang.
        if ($member && class_exists(RecommendationService::class)) {
            $recommended = app(RecommendationService::class)->forUser($user, 6);
        }

        return view('dashboard', [
            'mode' => 'anggota',
            'hasMember' => $member !== null,
            'mine' => $member ? $stats->memberOverview($member->id, $today) : null,
            'recommended' => $recommended,
        ]);
    }
}
