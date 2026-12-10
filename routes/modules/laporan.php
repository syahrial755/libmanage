<?php

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// Modul anggota 5. Dimuat otomatis oleh routes/web.php di dalam grup 'auth'.
// Dashboard sendiri tetap didaftarkan di routes/web.php (paket auth).

Route::middleware('role:admin,petugas')->group(function () {
    Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('laporan/ekspor/{type}', [ReportController::class, 'export'])
        ->whereIn('type', ['buku', 'anggota', 'denda'])
        ->name('reports.export');
});
