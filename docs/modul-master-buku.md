# Modul Anggota 2: Master Buku + Pencarian Berperingkat

Isi: CRUD buku (cover + e-book), CRUD kategori/penulis/penerbit, algoritma 4 (pencarian dan filter berperingkat).

## Cara pasang
1. Salin isi paket ke proyek Laravel (`app/`, `database/migrations/`, `resources/views/`, `routes/modules/`, `tests/`). Tidak ada file bawaan yang ditimpa.
2. `php artisan storage:link` (agar cover tampil).
3. `php artisan migrate` (migrasi tambahan hanya menambah `cover_path`/`ebook_path` jika belum ada).
4. `php artisan library:check-book-schema` untuk mengecek asumsi kolom (lihat bawah).
5. `php artisan test --filter=RelevanceScorerTest` lalu `php artisan test --filter=BookMasterTest`.
6. Jika tampilan pagination berantakan, tambahkan di `AppServiceProvider::boot()`: `\Illuminate\Pagination\Paginator::useBootstrapFive();`

## Asumsi (belum bisa dicocokkan dengan kode asli)
- Layout: `resources/views/layouts/app.blade.php` dengan `@section('content')`. Jika beda, ubah `@extends`/`@section` di view.
- Notifikasi flash: pesan flash ditampilkan oleh layout utama.
- Kolom `books`: `title, isbn, author_id, publisher_id, category_id, description, stock, cover_path, ebook_path`. Kolom `name` di `categories/authors/publishers`. `loan_details.book_id` dan `reservations.book_id` dipakai untuk cek riwayat sebelum hapus buku.
- Relasi model `Book`: `author()`, `category()`, `publisher()`.
- Penyimpanan memakai `forceFill`, jadi tidak bergantung pada `$fillable`.
- Middleware `role` menolak anggota dengan 403 (uji memakai `assertForbidden`; ubah jika middleware Anda me-redirect).
- Uji fitur memakai `UploadedFile::fake()->image()` (butuh ekstensi GD) dan `User::forceCreate` dengan kolom `name,email,password,role`.

## Route (nama sesuai kontrak navbar)
| Route | Keterangan | Akses |
|---|---|---|
| `books.index/create/store/show/edit/update/destroy` | CRUD buku + pencarian | admin, petugas |
| `categories.*`, `authors.*`, `publishers.*` (tanpa show) | CRUD data master | admin, petugas |
| `books.ebook` | unduh e-book | semua pengguna login |

## Untuk anggota 3 (katalog)
Pakai service yang sama agar pencarian konsisten:
```php
$books = app(\App\Services\BookSearch\BookSearchService::class)
    ->search($request->query('q'), ['category_id' => $request->query('category_id'), 'available' => true], 12);
// tiap $book punya ->relevance saat ada kueri; tautkan e-book dengan route('books.ebook', $book)
```
Filter yang didukung: `category_id`, `author_id`, `publisher_id`, `available` (stok > 0).

## Aturan bisnis
- ISBN opsional; jika diisi harus 10 digit (boleh berakhiran X) atau 13 digit, tanda hubung/spasi dibuang, unik. Checksum ISBN tidak diperiksa.
- Stok 0 sampai 9999. Cover maks 2 MB (jpg/png/webp), e-book maks 20 MB (pdf/epub); sesuaikan `upload_max_filesize` dan `post_max_size` di php.ini.
- Cover disimpan di disk `public/covers`, e-book di disk `local/ebooks` (tidak bisa diakses langsung, hanya lewat `books.ebook`).
- Buku dengan riwayat di `loan_details`/`reservations` tidak bisa dihapus (set stok 0). Kategori/penulis/penerbit yang masih dipakai buku juga tidak bisa dihapus.

## Bahan laporan: Algoritma 4 (pencarian dan filter berperingkat)
**Tujuan:** menampilkan buku yang paling relevan lebih dulu; judul lebih penting daripada penulis, penulis lebih penting daripada deskripsi.

**Bobot:** judul 3, penulis 2, deskripsi 1 per kata kunci; bonus judul sama persis +10; frasa utuh (2+ kata) ada di judul +4.

**Pseudocode**
```
tokens <- normalisasi(query)   // huruf kecil, pisah non huruf/angka, buang < 2 huruf, unik, maks 6
jika tokens kosong: kembalikan semua buku (setelah filter) urut judul A-Z
kandidat <- buku (setelah filter kategori/penulis/stok)
            yang judul/deskripsi/nama penulisnya memuat salah satu token   // maks 500 baris
untuk tiap buku b di kandidat:
    skor <- 0
    untuk tiap token t:
        jika t di judul(b): skor += 3
        jika t di penulis(b): skor += 2
        jika t di deskripsi(b): skor += 1
    jika judul(b) = tokens digabung: skor += 10
    selain itu jika |tokens| > 1 dan tokens digabung ada di judul(b): skor += 4
urutkan kandidat: skor menurun, lalu judul A-Z; paginasi
```
**Contoh:** kueri `laut`. "Laut Bercerita" (judul) = 3 + bonus exact 10 = 13; "Novel Lain" oleh "Laut Biru" (penulis) = 2; "Kisah Anak" yang deskripsinya "tentang laut luas" = 1. Urutan: Laut Bercerita, Novel Lain, Kisah Anak.

**Kompleksitas:** O(n x k) untuk n kandidat (maks 500) dan k kata kunci (maks 6).

## Status verifikasi
- `RelevanceScorerTest` (6 uji) SUDAH dijalankan lewat runner minimal dan lulus 6/6. Jalankan ulang dengan PHPUnit asli di proyek.
- Semua file PHP lolos `php -l`.
- Controller, view Blade, service berbasis database, dan 12 uji fitur BELUM dijalankan di Laravel nyata (Laravel tidak bisa dipasang di sandbox). Jalankan `php artisan test` dan perbaiki bila ada yang gagal; kirim pesan error jika perlu bantuan.
