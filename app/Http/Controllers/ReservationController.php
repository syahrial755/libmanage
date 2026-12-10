<?php

namespace App\Http\Controllers;

use App\Exceptions\LoanRuleViolation;
use App\Models\Book;
use App\Models\Reservation;
use App\Services\ReservationQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationController extends Controller
{
    /** Staf melihat semua reservasi; anggota hanya miliknya sendiri. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Reservation::with(['book.author', 'member.user'])->latest('id');

        $status = $request->query('status');

        if ($user->isAnggota()) {
            $query->where('member_id', $user->member?->id ?? 0);
        } elseif (in_array($status, ['menunggu', 'siap_diambil', 'diambil', 'kedaluwarsa', 'dibatalkan'], true)) {
            $query->where('status', $status);
        }

        $reservations = $query->paginate(15)->withQueryString();

        // Posisi antrean (FIFO) untuk reservasi yang masih menunggu.
        $reservations->getCollection()->each(function (Reservation $reservation) {
            $reservation->queue_position = $reservation->status === 'menunggu'
                ? Reservation::where('book_id', $reservation->book_id)
                    ->where('status', 'menunggu')
                    ->where(function ($q) use ($reservation) {
                        $q->where('created_at', '<', $reservation->created_at)
                            ->orWhere(function ($q2) use ($reservation) {
                                $q2->where('created_at', $reservation->created_at)
                                    ->where('id', '<', $reservation->id);
                            });
                    })
                    ->count() + 1
                : null;
        });

        return view('reservations.index', compact('reservations', 'status'));
    }

    /**
     * Anggota mereservasi buku. Dipanggil dari halaman katalog (anggota 3):
     * <form method="POST" action="{{ route('reservations.store') }}"> + input hidden book_id.
     */
    public function store(Request $request, ReservationQueue $queue): RedirectResponse
    {
        $data = $request->validate([
            'book_id' => ['required', 'exists:books,id'],
        ]);

        $member = $request->user()->member;

        if (! $member) {
            return back()->with('error', 'Profil anggota tidak ditemukan.');
        }

        try {
            $queue->reserve($member, Book::findOrFail($data['book_id']));
        } catch (LoanRuleViolation $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('reservations.index')
            ->with('success', 'Reservasi berhasil. Anda akan masuk antrean buku ini.');
    }

    public function destroy(Request $request, Reservation $reservation, ReservationQueue $queue): RedirectResponse
    {
        $user = $request->user();

        if ($user->isAnggota() && $reservation->member_id !== $user->member?->id) {
            abort(403, 'Anda tidak berhak membatalkan reservasi ini.');
        }

        try {
            $queue->cancel($reservation);
        } catch (LoanRuleViolation $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Reservasi dibatalkan.');
    }
}
