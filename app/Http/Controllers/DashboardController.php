<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard sederhana per role. Versi lengkap (statistik, grafik)
     * dikerjakan anggota 5 di branch feature/dashboard-laporan.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isStaff()) {
            $stats = [
                'Total buku' => Book::count(),
                'Total anggota' => Member::count(),
                'Peminjaman aktif' => Loan::whereNull('returned_at')->count(),
                'Denda belum lunas' => Fine::where('status', 'belum_lunas')->count(),
            ];
        } else {
            $member = $user->member;

            $stats = [
                'Peminjaman aktif saya' => $member
                    ? $member->loans()->whereNull('returned_at')->count()
                    : 0,
                'Reservasi aktif saya' => $member
                    ? $member->reservations()->whereIn('status', ['menunggu', 'siap_diambil'])->count()
                    : 0,
            ];
        }

        return view('dashboard', compact('stats'));
    }
}
