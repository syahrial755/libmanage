<?php

use App\Http\Controllers\LoanController;
use App\Http\Controllers\MyLoanController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

// File ini dimuat otomatis oleh routes/web.php di dalam grup 'auth'.

// Admin dan petugas: kelola peminjaman, pengembalian, denda.
Route::middleware('role:admin,petugas')->group(function () {
    Route::resource('loans', LoanController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('loans/{loan}/return', [LoanController::class, 'returnLoan'])->name('loans.return');
    Route::post('fines/{fine}/pay', [LoanController::class, 'payFine'])->name('fines.pay');
});

// Anggota: pinjaman sendiri dan membuat reservasi.
Route::middleware('role:anggota')->group(function () {
    Route::get('my-loans', [MyLoanController::class, 'index'])->name('my-loans.index');
    Route::post('reservations', [ReservationController::class, 'store'])->name('reservations.store');
});

// Semua role: daftar reservasi (dipersempit per role di controller) dan pembatalan.
Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
Route::delete('reservations/{reservation}', [ReservationController::class, 'destroy'])->name('reservations.destroy');
