<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan pinjam dari anggota. Stok baru berkurang saat petugas menyetujui
 * (lewat LoanService::checkout), bukan saat anggota mengajukan.
 */
class LoanRequest extends Model
{
    protected $fillable = [
        'member_id',
        'book_id',
        'status',
        'processed_by',
        'loan_id',
        'note',
        'processed_at',
    ];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'menunggu';
    }
}
