<?php

// Modul anggota 3. Dimuat otomatis dan sudah di dalam grup auth.

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Katalog: semua pengguna login.
Route::get('catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('catalog/{book}', [CatalogController::class, 'show'])->name('catalog.show');

// Profil sendiri: semua pengguna login.
Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
Route::get('profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

// Kelola anggota: hanya admin & petugas.
Route::middleware('role:admin,petugas')->group(function () {
    Route::patch('members/{member}/toggle', [MemberController::class, 'toggle'])->name('members.toggle');
    Route::resource('members', MemberController::class);
});
