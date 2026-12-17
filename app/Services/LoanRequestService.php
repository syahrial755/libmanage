<?php

namespace App\Services;

use App\Exceptions\LoanRuleViolation;
use App\Models\Book;
use App\Models\Loan;
use App\Models\LoanDetail;
use App\Models\LoanRequest;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Alur "ajukan pinjam": anggota mengajukan, petugas menyetujui/menolak.
 * Validasi aturan peminjaman yang sebenarnya tetap di LoanService::checkout
 * (dijalankan saat persetujuan), jadi aturan tidak digandakan.
 */
class LoanRequestService
{
    public function __construct(private readonly LoanService $loans)
    {
    }

    /** @throws LoanRuleViolation */
    public function submit(Member $member, Book $book): LoanRequest
    {
        if (! $member->isActive()) {
            throw new LoanRuleViolation('Keanggotaan tidak aktif.');
        }

        if ($book->stock < 1) {
            throw new LoanRuleViolation('Stok buku habis. Silakan buat reservasi.');
        }

        $pending = LoanRequest::where('member_id', $member->id)->where('status', 'menunggu');

        if ((clone $pending)->where('book_id', $book->id)->exists()) {
            throw new LoanRuleViolation('Anda sudah mengajukan pinjam buku ini dan masih menunggu persetujuan.');
        }

        $borrowing = LoanDetail::whereNull('returned_at')
            ->where('book_id', $book->id)
            ->whereHas('loan', fn ($q) => $q->where('member_id', $member->id))
            ->exists();

        if ($borrowing) {
            throw new LoanRuleViolation('Anda sedang meminjam buku ini.');
        }

        $active = LoanDetail::whereNull('returned_at')
            ->whereHas('loan', fn ($q) => $q->where('member_id', $member->id))
            ->count();
        $max = (int) config('library.max_active_books');

        if ($active + $pending->count() >= $max) {
            throw new LoanRuleViolation("Batas {$max} buku (dipinjam + diajukan) sudah tercapai.");
        }

        return LoanRequest::create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'status' => 'menunggu',
        ]);
    }

    /**
     * Setujui: catat peminjaman lewat LoanService. Bila aturan dilanggar
     * (stok habis, denda, dll.), pengajuan tetap menunggu dan pesan dilempar.
     *
     * @throws LoanRuleViolation
     */
    public function approve(LoanRequest $request, User $officer): Loan
    {
        return DB::transaction(function () use ($request, $officer) {
            $request = LoanRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! $request->isPending()) {
                throw new LoanRuleViolation('Pengajuan ini sudah diproses.');
            }

            $loan = $this->loans->checkout($request->member, [$request->book_id], $officer);

            $request->update([
                'status' => 'disetujui',
                'processed_by' => $officer->id,
                'loan_id' => $loan->id,
                'processed_at' => now(),
            ]);

            return $loan;
        });
    }

    /** @throws LoanRuleViolation */
    public function reject(LoanRequest $request, User $officer, ?string $note = null): LoanRequest
    {
        if (! $request->isPending()) {
            throw new LoanRuleViolation('Pengajuan ini sudah diproses.');
        }

        $request->update([
            'status' => 'ditolak',
            'processed_by' => $officer->id,
            'note' => $note,
            'processed_at' => now(),
        ]);

        return $request;
    }

    /** @throws LoanRuleViolation */
    public function cancel(LoanRequest $request): LoanRequest
    {
        if (! $request->isPending()) {
            throw new LoanRuleViolation('Hanya pengajuan yang menunggu yang bisa dibatalkan.');
        }

        $request->update(['status' => 'dibatalkan', 'processed_at' => now()]);

        return $request;
    }

    /**
     * Batalkan otomatis pengajuan yang menunggu lebih lama dari batas hari.
     * Memakai status 'dibatalkan' dengan catatan, jadi tanpa perubahan skema.
     *
     * @return int jumlah pengajuan yang dibatalkan
     */
    public function expireOverdue(): int
    {
        $limit = now()->subDays((int) config('library.loan_request_expire_days'));

        return LoanRequest::where('status', 'menunggu')
            ->where('created_at', '<', $limit)
            ->update([
                'status' => 'dibatalkan',
                'note' => 'Kedaluwarsa otomatis (tidak diproses tepat waktu)',
                'processed_at' => now(),
            ]);
    }
}
