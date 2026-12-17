<?php

use App\Http\Controllers\LoanRequestController;
use Illuminate\Support\Facades\Route;

// File ini dimuat otomatis oleh routes/web.php di dalam grup 'auth'.

// Anggota: ajukan dan batalkan pengajuan pinjam.
Route::middleware('role:anggota')->group(function () {
    Route::post('loan-requests', [LoanRequestController::class, 'store'])->name('loan-requests.store');
    Route::delete('loan-requests/{loanRequest}', [LoanRequestController::class, 'destroy'])->name('loan-requests.destroy');
});

// Admin dan petugas: setujui atau tolak.
Route::middleware('role:admin,petugas')->group(function () {
    Route::post('loan-requests/{loanRequest}/approve', [LoanRequestController::class, 'approve'])->name('loan-requests.approve');
    Route::post('loan-requests/{loanRequest}/reject', [LoanRequestController::class, 'reject'])->name('loan-requests.reject');
});

// Semua role: daftar (dipersempit per role di controller).
Route::get('loan-requests', [LoanRequestController::class, 'index'])->name('loan-requests.index');
