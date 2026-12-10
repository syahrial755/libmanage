<?php

// Modul anggota 2. File ini dimuat otomatis dan sudah di dalam grup auth.

use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PublisherController;
use Illuminate\Support\Facades\Route;

// Unduh e-book: semua pengguna login (anggota 3 boleh menautkan ke route 'books.ebook').
Route::get('books/{book}/ebook', [BookController::class, 'ebook'])->name('books.ebook');

// Kelola data master: hanya admin & petugas.
Route::middleware('role:admin,petugas')->group(function () {
    Route::resource('books', BookController::class);
    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('authors', AuthorController::class)->except('show');
    Route::resource('publishers', PublisherController::class)->except('show');
});
