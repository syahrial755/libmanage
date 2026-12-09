# Proyek LibManage (gabungan semua paket)

Isi folder ini adalah overlay untuk proyek Laravel baru. Cara pakai:

1. `composer create-project laravel/laravel libmanage` (jika belum ada)
2. Salin seluruh isi folder ini ke root proyek (timpa `bootstrap/app.php`, `routes/web.php`; hapus `tests/Feature/ExampleTest.php`).
3. Buat database `libmanage` di MySQL, atur `.env`.
4. Tambahkan jadwal (lihat README paket loans): `library:expire-reservations` tiap jam, `library:mark-overdue` harian, di `routes/console.php`.
5. Di `AppServiceProvider::boot()` tambahkan `\Illuminate\Pagination\Paginator::useBootstrapFive();`
6. `php artisan migrate:fresh --seed` lalu `php artisan test`.

Akun contoh (hanya development): admin, petugas, 3 anggota; password `password` (lihat UserSeeder).
