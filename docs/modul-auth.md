# Auth, Role, dan Layout Dasar (anggota 1)

## Isi paket
| Berkas | Tujuan |
|---|---|
| `app/Http/Middleware/RoleMiddleware.php` | Pembatas akses per role: `role:admin,petugas` |
| `app/Http/Controllers/Auth/LoginController.php` | Login, logout, blokir anggota nonaktif |
| `app/Http/Controllers/Auth/RegisterController.php` | Daftar mandiri (selalu role anggota) + buat profil member |
| `app/Http/Controllers/DashboardController.php` | Dashboard sederhana per role |
| `bootstrap/app.php` | Mendaftarkan alias middleware `role` (menimpa file bawaan Laravel 11/12) |
| `routes/web.php` | Route auth + dashboard + pemuat otomatis `routes/modules/*.php` (menimpa file bawaan) |
| `resources/views/layouts/app.blade.php` | Layout utama (Bootstrap 5 via CDN, pesan flash, error) |
| `resources/views/layouts/navbar.blade.php` | Navbar berbasis role |
| `resources/views/auth/login.blade.php`, `register.blade.php` | Form masuk dan daftar |
| `resources/views/dashboard.blade.php` | Tampilan dashboard |
| `tests/Feature/AuthAndRoleTest.php` | 7 uji otomatis (login, role, nonaktif, daftar) |

Prasyarat: migrasi, model, dan seeder dari paket sebelumnya sudah dipasang.

## Cara pasang
1. Salin semua folder ke proyek Laravel (timpa `bootstrap/app.php` dan `routes/web.php` bawaan).
2. Buat folder `routes/modules/` (sudah ada `.gitkeep` di paket ini).
3. `php artisan migrate:fresh --seed`
4. `php artisan test` untuk memastikan semuanya lolos
5. `php artisan serve`, lalu buka `/login` dan masuk dengan akun seeder (password `password`).

## Kontrak untuk anggota lain

### Route per modul
Tiap anggota membuat file sendiri di `routes/modules/`, tidak mengedit `web.php`. File ini otomatis dimuat di dalam grup `auth`, jadi sudah wajib login. Tentukan sendiri middleware role-nya, contoh `routes/modules/books.php`:

```php
<?php

use App\Http\Controllers\BookController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin,petugas')->group(function () {
    Route::resource('books', BookController::class);
});
```

### Nama route yang dipakai navbar
Menu muncul otomatis begitu route dengan nama berikut tersedia (dan disembunyikan selama belum ada):

| Menu | Nama route | Role | Pemilik |
|---|---|---|---|
| Katalog | `catalog.index` | semua | anggota 3 |
| Kelola Buku | `books.index` | admin, petugas | anggota 2 |
| Kategori | `categories.index` | admin, petugas | anggota 2 |
| Penulis | `authors.index` | admin, petugas | anggota 2 |
| Penerbit | `publishers.index` | admin, petugas | anggota 2 |
| Anggota | `members.index` | admin, petugas | anggota 3 |
| Peminjaman | `loans.index` | admin, petugas | anggota 4 |
| Pinjaman Saya | `my-loans.index` | anggota | anggota 4 |
| Reservasi | `reservations.index` | semua | anggota 4 |
| Laporan | `reports.index` | admin, petugas | anggota 5 |

Menambah menu baru: edit array `$menus` di `layouts/navbar.blade.php` (PR kecil).

### Halaman baru
```blade
@extends('layouts.app')
@section('title', 'Judul Halaman')
@section('content')
    ...
@endsection
```
Pesan `session('success')`, `session('error')`, dan `$errors` sudah ditampilkan oleh layout.

## Catatan
- Pendaftaran mandiri hanya membuat role `anggota`; role dari input form diabaikan (ada uji untuk ini).
- Login dibatasi 5 percobaan per menit (`throttle:5,1`).
- Kode anggota dibuat berurutan (`MBR-0001`, dst.). Pada pendaftaran yang sangat bersamaan, kode bisa bentrok; cukup coba lagi (kolom `member_code` unik sehingga tidak ada data ganda).
- Ditulis untuk Laravel 11/12. Pada Laravel 10, alias middleware didaftarkan di `app/Http/Kernel.php`, bukan `bootstrap/app.php`.
- `tests/Feature/ExampleTest.php` bawaan Laravel akan gagal karena `/` sekarang mengarah ke `/dashboard`. Hapus file itu atau ubah asersinya menjadi `assertRedirect()`.
- **Status verifikasi:** semua file PHP lolos `php -l`, tetapi paket ini belum dijalankan di proyek Laravel sungguhan (lingkungan penyusun tidak bisa mengunduh Laravel). Jalankan `php artisan test` setelah memasang; jika ada uji gagal, kirim pesan galatnya ke kelompok untuk diperbaiki.
