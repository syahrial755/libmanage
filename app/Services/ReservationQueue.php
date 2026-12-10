<?php

namespace App\Services;

use App\Exceptions\LoanRuleViolation;
use App\Models\Book;
use App\Models\LoanDetail;
use App\Models\Member;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;

/**
 * Algoritma 3: antrean reservasi FIFO.
 *
 * Status reservasi: menunggu -> siap_diambil -> diambil | kedaluwarsa | dibatalkan
 *
 * - Anggota hanya boleh mereservasi buku yang sedang tidak tersedia.
 * - Saat ada salinan kembali, reservasi "menunggu" TERTUA (created_at, lalu id)
 *   menjadi "siap_diambil" dan salinan itu ditahan selama N hari.
 * - Salinan yang ditahan tidak bisa dipinjam anggota lain.
 * - Reservasi yang lewat batas ditandai "kedaluwarsa" dan antrean berikutnya naik.
 */
class ReservationQueue
{
    /** Jumlah salinan yang sedang ditahan (reservasi siap diambil dan belum lewat batas). */
    public function heldCount(Book $book, ?int $exceptReservationId = null): int
    {
        return Reservation::query()
            ->where('book_id', $book->id)
            ->where('status', 'siap_diambil')
            ->where('expires_at', '>=', now())
            ->when($exceptReservationId, fn ($q) => $q->where('id', '!=', $exceptReservationId))
            ->count();
    }

    /** Stok yang benar-benar bebas dipinjam siapa saja (stok fisik dikurangi yang ditahan). */
    public function effectiveAvailability(Book $book): int
    {
        return max(0, $book->stock - $this->heldCount($book));
    }

    public function reserve(Member $member, Book $book): Reservation
    {
        return DB::transaction(function () use ($member, $book) {
            $book = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();

            if (! $member->isActive()) {
                throw new LoanRuleViolation('Keanggotaan Anda tidak aktif.');
            }

            if ($this->effectiveAvailability($book) > 0) {
                throw new LoanRuleViolation('Buku ini tersedia, silakan pinjam langsung tanpa reservasi.');
            }

            $alreadyReserved = Reservation::where('member_id', $member->id)
                ->where('book_id', $book->id)
                ->whereIn('status', ['menunggu', 'siap_diambil'])
                ->exists();

            if ($alreadyReserved) {
                throw new LoanRuleViolation('Anda sudah memiliki reservasi aktif untuk buku ini.');
            }

            $alreadyBorrowing = LoanDetail::whereNull('returned_at')
                ->where('book_id', $book->id)
                ->whereHas('loan', fn ($q) => $q->where('member_id', $member->id))
                ->exists();

            if ($alreadyBorrowing) {
                throw new LoanRuleViolation('Anda sedang meminjam buku ini.');
            }

            return Reservation::create([
                'member_id' => $member->id,
                'book_id' => $book->id,
                'status' => 'menunggu',
            ]);
        });
    }

    /**
     * Naikkan antrean tertua selama masih ada salinan bebas.
     * Dipanggil setiap kali stok bertambah atau sebuah penahanan dilepas.
     *
     * @return int jumlah reservasi yang dinaikkan menjadi siap_diambil
     */
    public function promote(Book $book): int
    {
        return DB::transaction(function () use ($book) {
            $book = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();
            $promoted = 0;

            while ($this->effectiveAvailability($book) > 0) {
                $next = Reservation::where('book_id', $book->id)
                    ->where('status', 'menunggu')
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if (! $next) {
                    break;
                }

                $next->update([
                    'status' => 'siap_diambil',
                    'ready_at' => now(),
                    'expires_at' => now()->addDays((int) config('library.reservation_hold_days')),
                ]);

                $promoted++;
            }

            return $promoted;
        });
    }

    /**
     * Tandai reservasi siap_diambil yang lewat batas sebagai kedaluwarsa,
     * lalu naikkan antrean berikutnya. Dijalankan terjadwal (library:expire-reservations).
     *
     * @return int jumlah reservasi yang kedaluwarsa
     */
    public function expireOverdue(): int
    {
        $overdue = Reservation::where('status', 'siap_diambil')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($overdue as $reservation) {
            $reservation->update(['status' => 'kedaluwarsa']);
        }

        foreach ($overdue->pluck('book_id')->unique() as $bookId) {
            $book = Book::find($bookId);

            if ($book) {
                $this->promote($book);
            }
        }

        return $overdue->count();
    }

    public function cancel(Reservation $reservation): void
    {
        if (! in_array($reservation->status, ['menunggu', 'siap_diambil'], true)) {
            throw new LoanRuleViolation('Reservasi ini sudah tidak aktif.');
        }

        $wasReady = $reservation->status === 'siap_diambil';

        $reservation->update(['status' => 'dibatalkan']);

        // Penahanan dilepas, jadi antrean berikutnya boleh naik.
        if ($wasReady) {
            $this->promote($reservation->book);
        }
    }
}
