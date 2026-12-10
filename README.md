# LibManage - Sistem Informasi Perpustakaan Digital

Aplikasi web perpustakaan berbasis **Laravel + MySQL** untuk tugas Proyek Perangkat Lunak (Framework Laravel). Aplikasi mengelola koleksi buku, anggota, peminjaman dan pengembalian, denda keterlambatan, reservasi buku, serta dashboard dan laporan.

**Repository:** https://github.com/syahrial755/libmanage

## Daftar Isi
1. [Anggota Kelompok](#anggota-kelompok)
2. [Fitur](#fitur)
3. [Teknologi](#teknologi)
4. [Cara Menjalankan](#cara-menjalankan)
5. [Akun Contoh](#akun-contoh)
6. [Rancangan Database (ERD)](#rancangan-database-erd)
7. [Algoritma yang Diterapkan](#algoritma-yang-diterapkan)
8. [Aturan Bisnis](#aturan-bisnis)
9. [Pengujian](#pengujian)
10. [Struktur Modul dan Route](#struktur-modul-dan-route)
11. [Alur Kerja GitHub](#alur-kerja-github)
12. [Catatan dan Batasan](#catatan-dan-batasan)

## Anggota Kelompok

| No | Nama | NIM | Akun GitHub | Modul |
|---|---|---|---|---|
| 1 (Ketua) | (Syahrial) | (24105111006) | [syahrial755](https://github.com/syahrial755) | Setup repo, database, model, autentikasi, layout |
| 2 | (Subhan) | (24105111175) | [stoichkov-id](https://github.com/stoichkov-id) | Master buku, pencarian berperingkat |
| 3 | (Muammar) | (24105111007) | [amar-collab](https://github.com/amar-collab) | Anggota, katalog, rekomendasi buku |
| 4 | (Mukhlis) | (24105111022) | [muklis111](https://github.com/muklis111) | Peminjaman, denda, reservasi |
| 5 | (Auzir) | (24105111024) | [auzir020707-tech](https://github.com/auzir020707-tech) | Dashboard, laporan, statistik, dokumentasi |

## Fitur

**Semua pengguna yang login**
- Login, logout, dan profil sendiri (ubah data kontak dan kata sandi).
- Katalog buku dengan pencarian berperingkat, filter, dan unduh e-book.

**Anggota**
- Daftar mandiri (otomatis berperan anggota dan mendapat kode `MBR-xxxx`).
- Melihat Pinjaman Saya, denda, dan reservasi sendiri.
- Reservasi buku yang stoknya habis, dan rekomendasi buku berdasarkan riwayat pinjam.
- Dashboard pribadi dengan peringatan denda dan keterlambatan.

**Petugas dan admin**
- CRUD buku (cover dan e-book), kategori, penulis, dan penerbit.
- CRUD anggota (aktifkan atau nonaktifkan).
- Mencatat peminjaman, memproses pengembalian, dan menandai denda lunas.
- Dashboard staf dan halaman laporan dengan filter periode, grafik, cetak, dan ekspor CSV.

**Otomatis**
- Perhitungan denda saat pengembalian.
- Antrean reservasi FIFO dan kedaluwarsa reservasi lewat penjadwal Laravel.

## Teknologi
- Laravel 13, PHP, dan MySQL (pengujian otomatis memakai SQLite in-memory).
- Bootstrap 5 dan Chart.js (dimuat dari CDN, jadi butuh internet untuk tampilan dan grafik).
- Git dan GitHub untuk kolaborasi (branch per fitur dan pull request).

## Cara Menjalankan

Prasyarat: PHP dengan ekstensi `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `xml`, dan `gd` (untuk uji upload gambar); Composer; MySQL (misalnya lewat XAMPP); Git.

```bash
git clone https://github.com/syahrial755/libmanage.git
cd libmanage
git checkout develop        # atau main, sesuai branch rilis

composer install
copy .env.example .env      # Linux/Mac: cp .env.example .env
php artisan key:generate
```

Buat database kosong bernama `libmanage` di MySQL (misalnya lewat phpMyAdmin), lalu atur `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=libmanage
DB_USERNAME=root
DB_PASSWORD=
```

Lanjutkan:

```bash
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve
```

Buka http://127.0.0.1:8000. Perintah `migrate:fresh` menghapus semua tabel di database tersebut, jadi jangan dipakai pada database berisi data penting.

Untuk menjalankan penjadwal di lokal (kedaluwarsa reservasi dan penandaan terlambat), buka terminal terpisah:

```bash
php artisan schedule:work
```

## Rancangan Database (ERD)

```mermaid
erDiagram
    users ||--o| members : "punya profil"
    users ||--o{ loans : "petugas memproses"
    members ||--o{ loans : melakukan
    members ||--o{ reservations : membuat
    categories ||--o{ books : mengelompokkan
    authors ||--o{ books : menulis
    publishers ||--o{ books : menerbitkan
    books ||--o{ loan_details : dipinjam
    books ||--o{ reservations : direservasi
    loans ||--|{ loan_details : berisi
    loans ||--o| fines : "dikenai denda"
```

Daftar kolom lengkap ada di [ERD.md](ERD.md). Ringkasan tabel:

| Tabel | Isi |
|---|---|
| `users` | Akun login dan kolom `role` (admin, petugas, anggota) |
| `members` | Profil anggota: kode `MBR-xxxx`, kontak, `status` (aktif atau nonaktif) |
| `categories`, `authors`, `publishers` | Data master buku |
| `books` | Judul, ISBN, stok, harga, cover, e-book, dan relasi ke data master |
| `loans` dan `loan_details` | Transaksi peminjaman dan buku yang dipinjam di dalamnya |
| `fines` | Denda per peminjaman (belum lunas atau lunas) |
| `reservations` | Antrean reservasi (menunggu, siap diambil, diambil, kedaluwarsa, dibatalkan) |

## Algoritma yang Diterapkan

Metode yang diterapkan pada proyek ini adalah **algoritma di dalam aplikasi**, sebanyak enam algoritma.

### 1. Denda keterlambatan (anggota 4)

Denda dihitung saat buku dikembalikan: hari terlambat dikali tarif per hari, dibatasi total harga buku.

```
hari_terlambat = max(0, tanggal_kembali - jatuh_tempo)   // per hari kalender
denda          = hari_terlambat x tarif_per_hari
denda          = min(denda, total_harga_buku)            // jika total harga > 0
```

```mermaid
flowchart TD
    A([Buku dikembalikan]) --> B["hari_terlambat = max(0, tgl_kembali - jatuh_tempo)"]
    B --> C{"hari_terlambat > 0 ?"}
    C -- Tidak --> D([Tanpa denda])
    C -- Ya --> E["denda = hari_terlambat x tarif_per_hari"]
    E --> F{"total harga buku > 0 ?"}
    F -- Ya --> G["denda = min(denda, total_harga_buku)"]
    F -- Tidak --> H([Simpan denda])
    G --> H
```

Contoh: jatuh tempo 17 Des, kembali 20 Des, tarif Rp1.000, maka 3 hari dan denda Rp3.000. Jika harga buku hanya Rp2.500 dan terlambat 10 hari, denda dibatasi Rp2.500.

### 2. Validasi peminjaman (anggota 4)

Peminjaman ditolak jika salah satu syarat berikut terpenuhi:
1. Keanggotaan nonaktif.
2. Ada denda yang belum lunas.
3. Jumlah buku aktif ditambah buku baru melebihi batas (3).
4. Anggota sedang meminjam buku yang sama.
5. Stok bebas habis (stok fisik dikurangi salinan yang ditahan untuk reservasi anggota lain; pemilik reservasi siap diambil boleh meminjam salinannya).

Seluruh proses berjalan dalam satu transaksi database dengan penguncian baris (`lockForUpdate`), sehingga dua petugas tidak bisa meminjamkan stok terakhir secara bersamaan.

```mermaid
flowchart TD
    A([Petugas mencatat peminjaman]) --> B{"Anggota aktif?"}
    B -- Tidak --> X([Tolak])
    B -- Ya --> C{"Ada denda belum lunas?"}
    C -- Ya --> X
    C -- Tidak --> D{"Buku aktif + baru lebih dari 3?"}
    D -- Ya --> X
    D -- Tidak --> E{"Buku sama sedang dipinjam?"}
    E -- Ya --> X
    E -- Tidak --> F{"Stok bebas > 0?"}
    F -- Tidak --> X
    F -- Ya --> G["Catat peminjaman dan kurangi stok"]
    G --> H([Berhasil])
```

### 3. Antrean reservasi FIFO (anggota 4)

Anggota hanya bisa mereservasi buku yang stok bebasnya 0. Saat ada salinan yang tersedia, reservasi **tertua** berstatus "menunggu" naik menjadi "siap diambil" dan salinannya ditahan selama 2 hari.

```
promote(buku): selama stok bebas > 0:
                 ambil reservasi 'menunggu' TERTUA (created_at, lalu id)
                 ubah menjadi 'siap_diambil', tahan N hari
dipanggil saat: buku dikembalikan | penahanan dibatalkan | penahanan kedaluwarsa
library:expire-reservations (tiap jam): 'siap_diambil' yang lewat batas -> 'kedaluwarsa', lalu promote()
```

Status: `menunggu` -> `siap_diambil` -> `diambil` | `kedaluwarsa` | `dibatalkan`.

### 4. Pencarian dan filter berperingkat (anggota 2)

Hasil pencarian diurutkan berdasarkan skor relevansi. Judul paling penting, lalu penulis, lalu deskripsi.

Bobot per kata kunci: judul 3, penulis 2, deskripsi 1. Bonus: judul sama persis +10, frasa utuh (2 kata atau lebih) ada di judul +4.

```
tokens <- normalisasi(query)   // huruf kecil, pisah non huruf/angka, buang < 2 huruf, unik, maks 6
jika tokens kosong: kembalikan semua buku (setelah filter) urut judul A-Z
kandidat <- buku (setelah filter kategori/penulis/penerbit/stok)
            yang judul, deskripsi, atau nama penulisnya memuat salah satu token   // maks 500 baris
untuk tiap buku b di kandidat:
    skor <- 0
    untuk tiap token t:
        jika t di judul(b): skor += 3
        jika t di penulis(b): skor += 2
        jika t di deskripsi(b): skor += 1
    jika judul(b) = tokens digabung: skor += 10
    selain itu jika |tokens| > 1 dan tokens digabung ada di judul(b): skor += 4
urutkan: skor menurun, lalu judul A-Z; lalu paginasi
```

Contoh: kueri `laut`. "Laut Bercerita" (judul) = 3 + 10 = 13, buku berpenulis "Laut Biru" = 2, buku yang deskripsinya memuat "laut" = 1. Urutan: 13, 2, 1.

### 5. Rekomendasi buku content-based (anggota 3)

Menyarankan buku berdasarkan kategori dan penulis dari riwayat pinjam anggota.

```
skor(b) = 3 x catCount[kategori(b)] + 2 x authCount[penulis(b)]
```

`catCount[k]` adalah berapa kali anggota meminjam buku kategori k, dan `authCount[a]` untuk penulis a.

```
hitung catCount dan authCount dari riwayat pinjam anggota
kandidat <- semua buku yang belum pernah dipinjam anggota
berskor  <- kandidat dengan skor > 0, urut: skor menurun, popularitas menurun, judul A-Z
fallback <- kandidat dengan skor = 0 dan popularitas > 0, urut: popularitas menurun
hasil    <- (berskor + fallback), ambil 6 teratas
```

Contoh: anggota meminjam 2 novel karya Andrea Hirata dan 1 buku sains. Buku novel karya Andrea mendapat skor 3x2 + 2x2 = 10, novel penulis lain 3x2 = 6, buku sains penulis lain 3x1 = 3. Anggota tanpa riwayat hanya mendapat buku terpopuler.

### 6. Statistik dashboard (anggota 5)

Memberi gambaran aktivitas perpustakaan pada periode tertentu.

- **Buku terpopuler:** jumlah baris `loan_details` per buku menurut `loans.loan_date`.
- **Anggota teraktif:** jumlah transaksi per anggota (seri diputus jumlah buku, lalu nama).
- **Denda per periode:** dihitung pada tanggal pengembalian (`loans.returned_at`), dipisah lunas dan belum lunas, per bulan (bulan kosong bernilai 0).
- Peringkat kembar berbagi nomor (1, 2, 2, 4).
- Periode: bulan ini, bulan lalu, 30 hari, tahun ini, atau rentang kustom (maks 3660 hari).

```
buku_terpopuler(periode, N):
    hitung[buku] = jumlah loan_details dengan loan_date di periode   // SQL GROUP BY
    urutkan: hitung menurun, judul menaik, id menaik
    peringkat: nilai sama => peringkat sama, berikutnya melompat
    ambil N baris pertama
```

Ekspor CSV memakai BOM UTF-8 dan menetralkan sel yang berawalan `=`, `+`, `-`, atau `@` agar aman dari formula injection.

## Aturan Bisnis

Nilai berikut dapat diubah lewat `.env` tanpa menyentuh kode (default di `config/library.php`). Nilai ini perlu disepakati kelompok.

| Pengaturan | Variabel `.env` | Default |
|---|---|---|
| Lama pinjam (hari) | `LIBRARY_LOAN_DAYS` | 7 |
| Maksimal buku aktif per anggota | `LIBRARY_MAX_ACTIVE_BOOKS` | 3 |
| Tarif denda per hari | `LIBRARY_FINE_PER_DAY` | Rp1.000 |
| Lama penahanan reservasi (hari) | `LIBRARY_RESERVATION_HOLD_DAYS` | 2 |

Aturan lain:
- Anggota nonaktif tidak bisa login dan tidak bisa meminjam.
- Pengembalian memproses semua buku dalam satu peminjaman sekaligus.
- Buku dan anggota yang punya riwayat transaksi tidak bisa dihapus (nonaktifkan atau set stok 0).
- Cover maksimal 2 MB (jpg, png, webp) dan e-book maksimal 20 MB (pdf, epub).

## Pengujian

```bash
php artisan test
```

Pengujian mencakup uji unit untuk algoritma murni (denda, relevansi pencarian, rekomendasi, peringkat, periode laporan, CSV) dan uji fitur untuk autentikasi dan peran, master buku, anggota dan katalog, alur peminjaman, serta dashboard dan laporan. Pada pengujian lokal (Laravel 13, SQLite in-memory), seluruh 123 uji lulus.

Pengujian otomatis memakai SQLite, sedangkan aplikasi berjalan di MySQL. Grafik laporan memakai fungsi `DATE_FORMAT` di MySQL, jadi laporan tetap perlu dicoba manual di browser.

## Struktur Modul dan Route

Setiap modul memiliki file route sendiri di `routes/modules/` yang dimuat otomatis oleh `routes/web.php` (semua sudah wajib login).

| File route | Modul | Pemilik |
|---|---|---|
| `routes/web.php` | Login, daftar, dashboard | Anggota 1 |
| `routes/modules/master-buku.php` | `books.*`, `categories.*`, `authors.*`, `publishers.*` | Anggota 2 |
| `routes/modules/anggota-katalog.php` | `catalog.*`, `profile.*`, `members.*` | Anggota 3 |
| `routes/modules/loans.php` | `loans.*`, `fines.pay`, `my-loans.index`, `reservations.*` | Anggota 4 |
| `routes/modules/laporan.php` | `reports.index`, `reports.export` | Anggota 5 |

Navbar menampilkan menu sesuai peran dan otomatis menyembunyikan menu yang route-nya belum ada. Dokumentasi rinci tiap modul ada di folder [`docs/`](docs/).

## Alur Kerja GitHub

- Satu repository untuk kelompok; semua anggota menjadi collaborator dan meng-commit dari akun masing-masing.
- Branch: `main` (versi stabil), `develop` (integrasi), dan branch fitur per anggota: `feature/auth-setup`, `feature/master-buku`, `feature/anggota-katalog`, `feature/transaksi-denda`, `feature/dashboard-laporan`.
- Setiap fitur digabung lewat **pull request** ke `develop` dan di-review anggota lain. Format pesan commit: `feat:`, `fix:`, `docs:`, `test:`.
- Rilis akhir: pull request `develop` ke `main`, lalu diberi tag `v1.0`.
- Kontribusi tiap anggota dapat diperiksa di tab **Commits** dan **Insights > Contributors**.

## Catatan dan Batasan
- Denda hanya dibuat saat pengembalian; pembayaran denda berupa penandaan lunas oleh petugas (belum ada pembayaran online).
- Tidak ada pengembalian sebagian dalam satu peminjaman.
- Pengelompokan bulan di laporan memakai `DATE_FORMAT` (MySQL); perilaku di SQLite atau PostgreSQL ditangani lewat deteksi driver.
- Chart.js dan Bootstrap dimuat dari CDN, sehingga demo membutuhkan koneksi internet.
- Akun contoh dan kata sandi `password` hanya untuk pengembangan; jangan dipakai di server sungguhan.

## Lisensi
Proyek ini dibuat untuk keperluan tugas perkuliahan.
