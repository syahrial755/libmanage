# Modul Anggota 5: Dashboard, Laporan, dan Statistik (Algoritma 6)

Isi: dashboard lengkap per role, halaman laporan dengan filter periode, grafik, ekspor CSV, dan algoritma 6 (statistik: buku terpopuler, anggota teraktif, total denda per periode).

## Prasyarat
- Migrasi, model, dan seeder (paket db dan models).
- Paket auth anggota 1 (middleware `role`, layout, navbar, pemuat `routes/modules/*.php`).
- Opsional: paket loans (tautan `loans.show` di daftar terlambat) dan paket anggota 3 (rekomendasi di dashboard anggota). Keduanya dicek dulu (`Route::has`, `class_exists`, `@includeIf`), jadi dashboard tetap jalan bila belum dipasang.

## Cara pasang
1. Salin isi paket ke proyek (`app/`, `resources/views/`, `routes/modules/`, `tests/`).
2. **Dua berkas menimpa milik paket auth** (sengaja, paket auth menyebutnya "versi lengkap dikerjakan anggota 5"):
   - `app/Http/Controllers/DashboardController.php`
   - `resources/views/dashboard.blade.php`
   Beri tahu anggota 1 agar PR dashboard diambil dari branch `feature/dashboard-laporan`, supaya tidak ada dua versi.
3. Tidak ada migrasi baru. Navbar sudah punya menu **Laporan** (`reports.index`), jadi tidak perlu mengubah navbar.
4. `php artisan test --filter=ReportPeriodTest`, lalu `RankingTest`, `CsvFormatterTest`, lalu `--filter=ReportAndDashboardTest`.
5. Grafik memakai Chart.js 4.4.4 dari CDN jsDelivr (butuh internet saat demo; tanpa itu angka dan tabel tetap tampil, hanya grafik kosong).

## Route
| Route | Keterangan | Akses |
|---|---|---|
| `dashboard` | didaftarkan di `routes/web.php` (paket auth), isi dari paket ini | semua login |
| `reports.index` (`/laporan`) | laporan + filter periode | admin, petugas |
| `reports.export` (`/laporan/ekspor/{buku\|anggota\|denda}`) | unduh CSV | admin, petugas |

Parameter filter: `periode` (`bulan_ini` bawaan, `bulan_lalu`, `30_hari`, `tahun_ini`, `custom`), serta `dari` dan `sampai` (format `YYYY-MM-DD`, wajib untuk `custom`).

## Berkas utama
| Berkas | Tugas |
|---|---|
| `Services/Reporting/ReportPeriod.php` | periode (preset/kustom), validasi, daftar bulan. PHP murni |
| `Services/Reporting/Ranking.php` | peringkat top N, pemutus seri, peringkat kembar. PHP murni |
| `Services/Reporting/MonthlySeries.php` | deret per bulan tanpa lubang, label bulan Indonesia. PHP murni |
| `Services/Reporting/CsvFormatter.php` | menetralkan sel CSV yang berawalan `= + - @` (formula injection). PHP murni |
| `Services/Reporting/StatisticsService.php` | semua query agregasi (query builder, tanpa model) |
| `Http/Controllers/DashboardController.php`, `ReportController.php` | tampilan dan ekspor |

## Kontrak dengan modul lain
- Peminjaman **aktif** = `loans.returned_at IS NULL` (status `dipinjam` atau `terlambat`).
- Terlambat = aktif dan `due_date` sebelum hari ini (tidak bergantung pada kolom `status`, jadi benar walau scheduler `library:mark-overdue` belum jalan).
- Anggota aktif = `members.status = 'aktif'` (skema asli). Lihat "Temuan integrasi" di bawah.
- Rekomendasi dashboard anggota: `RecommendationService::forUser($user, 6)` dan partial `catalog._card` milik anggota 3.

## Bahan laporan: Algoritma 6 (statistik dashboard)
**Tujuan:** memberi petugas gambaran aktivitas perpustakaan pada periode tertentu: buku apa yang paling sering dipinjam, siapa yang paling aktif, dan berapa denda yang timbul.

**Definisi yang dipakai (disepakati agar angka konsisten):**
- Buku dihitung **per eksemplar yang dipinjam**: satu baris `loan_details` = 1 peminjaman buku. Periode memakai `loans.loan_date`.
- Anggota dihitung **per transaksi** (`COUNT(DISTINCT loans.id)`), seri diputus jumlah buku lalu nama.
- Denda dihitung pada **tanggal buku dikembalikan** (`loans.returned_at`), karena denda baru lahir saat buku kembali. Denda lunas/belum dipisah lewat `fines.status`.

**Pseudocode**
```
fungsi tentukan_periode(preset, dari, sampai, hari_ini):
    jika preset = custom:
        jika dari/sampai bukan tanggal valid, atau dari > sampai, atau rentang >= 3660 hari:
            kembali ke bulan_ini
    kalau tidak: hitung awal dan akhir dari preset (bulan_ini, bulan_lalu, 30_hari, tahun_ini)

fungsi buku_terpopuler(periode, N):
    hitung[buku] = jumlah baris loan_details dengan loan_date di periode   (SQL GROUP BY)
    urutkan: hitung menurun, judul menaik (tanpa beda huruf besar/kecil), id menaik
    peringkat: nilai sama => peringkat sama, berikutnya melompat (1, 2, 2, 4)
    ambil N baris pertama

fungsi anggota_teraktif(periode, N): sama, dengan hitung = jumlah transaksi,
    pemutus seri kedua = jumlah buku

fungsi denda(periode):
    untuk fines dengan returned_at di periode:
        total = jumlah amount; lunas = jumlah amount berstatus lunas; belum = total - lunas
        per_bulan[YYYY-MM] = jumlah amount; bulan tanpa denda diisi 0
```

**Contoh hasil (data uji, hari ini 9 Des 2026, periode Bulan ini = 1 s/d 9 Des):**

| Buku | Dipinjam | Peringkat |
|---|---:|---:|
| Bumi Manusia | 3 | 1 |
| Atlas | 2 | 2 |
| Cosmos | 1 | 3 |

| Anggota | Transaksi | Buku | Peringkat |
|---|---:|---:|---:|
| Budi | 2 | 4 | 1 |
| Ani | 1 | 1 | 2 |
| Cici | 1 | 1 | 2 (kembar) |

Periode **Tahun ini**: Atlas dan Cosmos sama-sama 2 dipinjam, sehingga peringkatnya 2, 2, lalu Edensor 4. Denda: satu denda Rp3.000 lunas yang kembali 5 Des masuk Desember, denda Rp3.000 belum lunas yang kembali 20 Nov masuk November, sehingga bulan ini total Rp3.000 dan tahun ini Rp6.000 (Rp3.000 belum lunas).

**Kompleksitas:** agregasi SQL membaca baris peminjaman dalam periode (O(n), dibantu indeks tanggal bila ada). Pengurutan peringkat O(m log m) dengan m = jumlah buku/anggota yang aktif pada periode. Deret bulanan O(jumlah bulan).

## Aturan dan batasan
- Rentang kustom maksimal 3660 hari; input tidak valid ditolak oleh validasi controller (pesan kesalahan tampil di atas halaman).
- Ekspor CSV memakai BOM UTF-8 supaya terbaca benar di Excel, dan menetralkan sel teks yang berawalan `= + - @`.
- Tombol **Cetak** memakai `window.print()` dengan gaya cetak (menu dan form disembunyikan). Untuk PDF, pilih "Simpan sebagai PDF" di dialog cetak.
- Pengelompokan bulan memakai `strftime` (SQLite), `DATE_FORMAT` (MySQL), atau `to_char` (PostgreSQL) sesuai driver.

## Status verifikasi
Yang SUDAH dijalankan:
- 30 uji unit (`ReportPeriodTest`, `RankingTest`, `CsvFormatterTest`, termasuk kasus data provider) lulus dengan PHPUnit 9.6 di PHP 8.3. Satu cacat nyata (periode non-string tidak ditandai fallback) ditemukan dan diperbaiki lewat uji ini.
- `StatisticsService` dijalankan terhadap **Query Builder Laravel 12 asli + SQLite**, setelah **10 migrasi asli dari paket db dijalankan**: 12 uji lulus (57 assertion), dengan hasil yang dihitung manual lebih dulu. Ini juga membuktikan migrasi db berjalan tanpa galat di SQLite.
- Semua view Blade dikompilasi dengan `BladeCompiler` Laravel asli dan hasilnya lolos `php -l`.
- Semua file PHP lolos `php -l`.

Yang BELUM dijalankan:
- 18 uji fitur di `ReportAndDashboardTest` (butuh aplikasi Laravel utuh). Jalankan `php artisan test` dan perbaiki bila ada yang gagal.
- Kueri pada **MySQL** (ekspresi `DATE_FORMAT` dan perilaku `GROUP BY ym`). Uji sekali di MySQL proyek.
- Tampilan di browser (grafik Chart.js, gaya cetak).

## Temuan integrasi (perlu keputusan kelompok)
Saat memeriksa semua paket, ditemukan ketidakcocokan antara paket anggota 3 dan sisanya:
- Skema asli (`libmanage-db`, model `Member`, paket auth, paket loans, dan dashboard ini) menyimpan status anggota di `members.status` (`aktif`/`nonaktif`).
- Paket anggota 3 membaca dan menulis kolom baru `members.is_active` (boolean) dan migrasinya menambahkannya.
- Akibatnya, menonaktifkan anggota lewat halaman kelola anggota **tidak** memblokir login maupun peminjaman, karena keduanya membaca `status`. Statistik "Anggota aktif" di dashboard juga ikut `status`.
- Perbaikan yang disarankan: ubah paket anggota 3 agar memakai `status` (cari-ganti `is_active` di `MemberController`, `MemberRequest`, view `members/*`, `profile/show`, uji, dan hapus migrasi `..._add_profile_columns_to_members_if_missing` untuk kolom itu).
