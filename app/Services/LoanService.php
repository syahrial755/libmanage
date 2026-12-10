<?php

namespace App\Services;

use App\Exceptions\LoanRuleViolation;
use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanDetail;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class LoanService
{
    public function __construct(private readonly ReservationQueue $queue)
    {
    }

    /**
     * Algoritma 2: validasi peminjaman, lalu catat peminjaman.
     *
     * Ditolak jika: anggota nonaktif, ada denda belum lunas, melebihi batas buku aktif,
     * sedang meminjam buku yang sama, atau stok bebas habis (stok fisik dikurangi
     * salinan yang ditahan untuk anggota lain). Seluruh proses satu transaksi.
     *
     * @param  array<int, int|string>  $bookIds
     *
     * @throws LoanRuleViolation
     */
    public function checkout(Member $member, array $bookIds, ?User $officer = null): Loan
    {
        $bookIds = array_values(array_unique(array_map('intval', $bookIds)));

        if ($bookIds === []) {
            throw new LoanRuleViolation('Pilih minimal satu buku.');
        }

        return DB::transaction(function () use ($member, $bookIds, $officer) {
            $member = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if (! $member->isActive()) {
                throw new LoanRuleViolation('Keanggotaan tidak aktif.');
            }

            $hasUnpaidFine = Fine::where('status', 'belum_lunas')
                ->whereHas('loan', fn ($q) => $q->where('member_id', $member->id))
                ->exists();

            if ($hasUnpaidFine) {
                throw new LoanRuleViolation('Anggota masih memiliki denda yang belum lunas.');
            }

            $activeCount = LoanDetail::whereNull('returned_at')
                ->whereHas('loan', fn ($q) => $q->where('member_id', $member->id))
                ->count();

            $max = (int) config('library.max_active_books');

            if ($activeCount + count($bookIds) > $max) {
                throw new LoanRuleViolation(
                    "Batas peminjaman {$max} buku aktif terlampaui (saat ini meminjam {$activeCount} buku)."
                );
            }

            $alreadyBorrowing = LoanDetail::whereNull('returned_at')
                ->whereIn('book_id', $bookIds)
                ->whereHas('loan', fn ($q) => $q->where('member_id', $member->id))
                ->exists();

            if ($alreadyBorrowing) {
                throw new LoanRuleViolation('Anggota sedang meminjam salah satu buku yang dipilih.');
            }

            // Kunci baris buku dengan urutan tetap agar tidak terjadi deadlock.
            $books = Book::whereIn('id', $bookIds)->orderBy('id')->lockForUpdate()->get();

            if ($books->count() !== count($bookIds)) {
                throw new LoanRuleViolation('Ada buku yang tidak ditemukan.');
            }

            foreach ($books as $book) {
                $ownReservation = Reservation::where('member_id', $member->id)
                    ->where('book_id', $book->id)
                    ->where('status', 'siap_diambil')
                    ->where('expires_at', '>=', now())
                    ->first();

                $heldForOthers = $this->queue->heldCount($book, $ownReservation?->id);

                if ($book->stock - $heldForOthers < 1) {
                    throw new LoanRuleViolation("Stok buku \"{$book->title}\" sedang tidak tersedia.");
                }

                $book->decrement('stock');

                // Reservasi anggota ini terpenuhi.
                $ownReservation?->update(['status' => 'diambil']);
            }

            $today = now()->startOfDay();

            $loan = Loan::create([
                'member_id' => $member->id,
                'officer_id' => $officer?->id,
                'loan_date' => $today->toDateString(),
                'due_date' => $today->copy()->addDays((int) config('library.loan_days'))->toDateString(),
                'status' => 'dipinjam',
            ]);

            foreach ($books as $book) {
                LoanDetail::create(['loan_id' => $loan->id, 'book_id' => $book->id]);
            }

            return $loan->load('details.book');
        });
    }

    /**
     * Pengembalian: kembalikan stok, hitung denda (algoritma 1),
     * lalu naikkan antrean reservasi tiap buku (algoritma 3).
     *
     * Denda dibatasi total harga buku yang dipinjam (bila harga > 0).
     *
     * @throws LoanRuleViolation
     */
    public function returnLoan(Loan $loan, ?CarbonInterface $returnedAt = null): Loan
    {
        return DB::transaction(function () use ($loan, $returnedAt) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($loan->returned_at !== null) {
                throw new LoanRuleViolation('Peminjaman ini sudah dikembalikan.');
            }

            $returnedAt = ($returnedAt ?? now())->copy()->startOfDay();

            $details = $loan->details()->whereNull('returned_at')->with('book')->get();

            foreach ($details as $detail) {
                $detail->update(['returned_at' => $returnedAt->toDateString()]);
                Book::whereKey($detail->book_id)->increment('stock');
            }

            $cap = (float) $details->sum(fn ($detail) => (float) $detail->book->price);

            $result = FineCalculator::fromConfig()->calculate(
                $loan->due_date,
                $returnedAt,
                $cap > 0 ? $cap : null
            );

            $loan->update([
                'returned_at' => $returnedAt->toDateString(),
                'status' => 'dikembalikan',
            ]);

            if ($result['days_late'] > 0) {
                Fine::updateOrCreate(
                    ['loan_id' => $loan->id],
                    [
                        'days_late' => $result['days_late'],
                        'amount' => $result['amount'],
                        'status' => 'belum_lunas',
                        'paid_at' => null,
                    ]
                );
            }

            foreach ($details->pluck('book_id')->unique() as $bookId) {
                $this->queue->promote(Book::findOrFail($bookId));
            }

            return $loan->fresh(['details.book', 'fine']);
        });
    }

    public function markFinePaid(Fine $fine): Fine
    {
        if ($fine->isPaid()) {
            throw new LoanRuleViolation('Denda ini sudah lunas.');
        }

        $fine->update(['status' => 'lunas', 'paid_at' => now()]);

        return $fine;
    }
}
