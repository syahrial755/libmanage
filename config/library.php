<?php

/*
 * Aturan bisnis perpustakaan. Semua angka bisa diubah lewat .env
 * tanpa menyentuh kode (kelompok perlu menyepakati nilainya).
 */
return [
    // Lama peminjaman (hari) sejak tanggal pinjam.
    'loan_days' => (int) env('LIBRARY_LOAN_DAYS', 7),

    // Maksimal buku yang boleh sedang dipinjam satu anggota pada saat bersamaan.
    'max_active_books' => (int) env('LIBRARY_MAX_ACTIVE_BOOKS', 3),

    // Tarif denda per hari keterlambatan (Rupiah).
    'fine_per_day' => (float) env('LIBRARY_FINE_PER_DAY', 1000),

    // Lama buku ditahan untuk anggota yang reservasinya sudah "siap diambil" (hari).
    'reservation_hold_days' => (int) env('LIBRARY_RESERVATION_HOLD_DAYS', 2),
];
