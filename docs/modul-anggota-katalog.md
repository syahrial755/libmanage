# Modul Anggota 3: Anggota, Profil, Katalog + Rekomendasi

Isi: CRUD anggota (staf), profil sendiri, katalog buku sisi anggota, algoritma 5 (rekomendasi buku content-based), pembuat kode anggota `MBR-xxxx`.

## Prasyarat
- Paket auth anggota 1 (middleware `role`, model `User` dengan `isAnggota()`, layout).
- Paket master buku anggota 2 (`BookSearchService`, model `Book` dengan relasi `author/category/publisher`). Katalog memakai service ini.
- Opsional: paket transaksi anggota 4 (`reservations.store`, `loans.show`). Tombol reservasi dan tautan detail pinjaman muncul otomatis bila route-nya ada.

## Cara pasang
1. Salin isi paket ke proyek (`app/`, `database/migrations/`, `resources/views/`, `routes/modules/`, `tests/`). Tidak ada file bawaan yang ditimpa.
2. `php artisan migrate` (migrasi tambahan hanya menambah `phone`, `address` di `members` jika belum ada).
3. `php artisan library:check-member-schema` untuk mengecek asumsi kolom.
4. `php artisan test --filter=RecommendationScorerTest`, `--filter=MemberCodeGeneratorTest`, lalu `--filter=MemberCatalogTest`.

## Asumsi (belum bisa dicocokkan dengan kode asli)
- `members`: `user_id, member_code, phone, address, status` ('aktif'/'nonaktif', sesuai skema paket db).
- `loans.member_id`, `loans.returned_at` (aktif = `returned_at IS NULL`, sesuai kontrak), `loan_details.loan_id/book_id`, `reservations.member_id`.
- `users`: `name, email, password, role`; peran anggota bernilai `anggota`.
- `layouts.app` dengan `@section('content')`; pesan flash ditampilkan oleh layout utama.
- Penyimpanan memakai `forceFill` (tidak bergantung `$fillable`); kata sandi di-hash dengan `Hash::make`.
- Uji fitur: helper `makeLoan()` di `MemberCatalogTest` mengisi kolom `loans` (`member_id, loan_date, due_date, returned_at`). Sesuaikan bila migrasi `loans` Anda punya kolom wajib lain.

## Route
| Route | Keterangan | Akses |
|---|---|---|
| `catalog.index`, `catalog.show` | katalog (cari, filter, rekomendasi, reservasi, unduh e-book) | semua pengguna login |
| `profile.show`, `profile.edit`, `profile.update` | profil sendiri + ganti kata sandi | semua pengguna login |
| `members.index/create/store/show/edit/update/destroy`, `members.toggle` | kelola anggota | admin, petugas |

Navbar menampilkan `catalog.index` dan `members.index` otomatis. Tautan profil belum ada di navbar: anggota 1 dapat menambah `route('profile.show')` lewat PR kecil (katalog sudah punya tombol "Profil saya").

## Aturan bisnis
- Admin/petugas menambah anggota: sistem membuat akun `User` (role `anggota`) + profil `Member` dengan kode berurutan `MBR-0001`, `MBR-0002`, ... Jika kata sandi dikosongkan, dibuat otomatis (10 karakter) dan ditampilkan sekali di halaman detail.
- Anggota nonaktif (`status = 'nonaktif'`) diblokir login oleh paket auth dan ditolak meminjam oleh paket transaksi.
- Anggota yang punya riwayat `loans`/`reservations` tidak bisa dihapus (nonaktifkan saja). Anggota tanpa riwayat dihapus bersama akunnya.
- Ganti kata sandi di profil wajib mengisi kata sandi saat ini.
- Tombol reservasi tampil untuk anggota saat stok buku 0. Longgarkan syarat itu di `CatalogController@show` jika perlu.

## Untuk anggota 5 (dashboard)
```php
$recommended = app(\App\Services\Recommendation\RecommendationService::class)->forUser(auth()->user(), 6);
// Collection<Book>; tiap buku punya ->recommendation_score dan ->recommendation_reason
```

## Bahan laporan: Algoritma 5 (rekomendasi buku content-based)
**Tujuan:** menyarankan buku yang kemungkinan disukai anggota berdasarkan kategori dan penulis dari riwayat pinjamnya.

**Profil minat:** `catCount[k]` = berapa kali anggota meminjam buku kategori k; `authCount[a]` = berapa kali meminjam buku penulis a (setiap baris `loan_details` dihitung satu kali).

**Rumus skor** untuk buku kandidat b: `skor(b) = 3 x catCount[kategori(b)] + 2 x authCount[penulis(b)]`

**Pseudocode**
```
hitung catCount, authCount dari riwayat pinjam anggota
kandidat <- semua buku yang belum pernah dipinjam anggota
untuk tiap b di kandidat: hitung skor(b) dan popularitas(b) = jumlah peminjaman b oleh semua anggota
berskor <- kandidat dengan skor > 0, urut: skor menurun, popularitas menurun, judul A-Z
fallback <- kandidat dengan skor = 0 dan popularitas > 0, urut: popularitas menurun, judul A-Z
hasil <- (berskor + fallback), ambil sebanyak batas (default 6)
```
**Contoh:** riwayat anggota: 2 novel karya Andrea Hirata + 1 buku sains karya Yuval (catCount: Novel 2, Sains 1; authCount: Andrea 2, Yuval 1).

| Buku kandidat | Perhitungan | Skor |
|---|---|---|
| Edensor (Novel, Andrea) | 3x2 + 2x2 | 10 |
| Bumi Manusia (Novel, Pram) | 3x2 + 0 | 6 |
| Cosmos (Sains, Carl) | 3x1 + 0 | 3 |
| Kamus (Referensi, populer, 7 pinjam) | 0, masuk fallback | 0 |

Urutan hasil: Edensor, Bumi Manusia, Cosmos, Kamus ("Populer di perpustakaan").

**Catatan:** anggota tanpa riwayat hanya mendapat buku terpopuler; jika belum ada peminjaman sama sekali, daftar kosong dan bagian rekomendasi tidak ditampilkan. Kompleksitas O(n) untuk n kandidat (maks 2000) ditambah satu pass atas riwayat.

## Status verifikasi
- `RecommendationScorer` (4 uji) dan `MemberCodeGenerator` (1 uji) SUDAH dijalankan lewat runner minimal dan lulus 5/5; contoh perhitungan di atas dicek dengan kode. Jalankan ulang dengan PHPUnit asli di proyek.
- Semua file PHP lolos `php -l`.
- Controller, view Blade, service berbasis database, dan 15 uji fitur BELUM dijalankan di Laravel nyata. Jalankan `php artisan test` dan perbaiki bila ada yang gagal; kirim pesan error jika perlu bantuan.
