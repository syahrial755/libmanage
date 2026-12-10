# Modul Transaksi (anggota 4): Peminjaman, Denda, Reservasi

Branch: `feature/transaksi-denda`. Prasyarat: paket DB, model/seeder, dan auth sudah terpasang.

## Isi paket
| Berkas | Tujuan |
|---|---|
| `config/library.php` | Aturan bisnis (lama pinjam, batas buku, tarif denda, lama penahanan) dari `.env` |
| `app/Services/FineCalculator.php` | **Algoritma 1** denda keterlambatan (PHP murni, tanpa Laravel) |
| `app/Services/LoanService.php` | **Algoritma 2** validasi + pencatatan peminjaman, pengembalian, pelunasan denda |
| `app/Services/ReservationQueue.php` | **Algoritma 3** antrean reservasi FIFO |
| `app/Exceptions/LoanRuleViolation.php` | Pelanggaran aturan dengan pesan ramah pengguna |
| `app/Console/Commands/ExpireReservations.php` | `php artisan library:expire-reservations` |
| `app/Console/Commands/MarkOverdueLoans.php` | `php artisan library:mark-overdue` |
| `app/Http/Controllers/LoanController.php`, `MyLoanController.php`, `ReservationController.php` | Controller |
| `routes/modules/loans.php` | Route modul (dimuat otomatis oleh `web.php`) |
| `resources/views/loans/*`, `my-loans/index`, `reservations/index` | Tampilan Bootstrap |
| `tests/Unit/FineCalculatorTest.php`, `tests/Feature/LoanFlowTest.php` | 8 uji unit + 21 uji fitur |

## Cara pasang
1. Salin semua folder ke proyek (tidak ada file bawaan Laravel yang ditimpa).
2. Tambahkan jadwal di `routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('library:expire-reservations')->hourly();
Schedule::command('library:mark-overdue')->dailyAt('00:05');
```

3. (Opsional) atur nilai di `.env`:

```
LIBRARY_LOAN_DAYS=7
LIBRARY_MAX_ACTIVE_BOOKS=3
LIBRARY_FINE_PER_DAY=1000
LIBRARY_RESERVATION_HOLD_DAYS=2
```

4. `php artisan test` lalu `php artisan serve`. Untuk menjalankan jadwal di lokal: `php artisan schedule:work`.

## Route dan nama route
| Nama | Method + URL | Role |
|---|---|---|
| `loans.index`, `loans.create`, `loans.store`, `loans.show` | `/loans...` | admin, petugas |
| `loans.return` | POST `/loans/{loan}/return` | admin, petugas |
| `fines.pay` | POST `/fines/{fine}/pay` | admin, petugas |
| `my-loans.index` | GET `/my-loans` | anggota |
| `reservations.store` | POST `/reservations` (field `book_id`) | anggota |
| `reservations.index` | GET `/reservations` | semua (anggota hanya melihat miliknya) |
| `reservations.destroy` | DELETE `/reservations/{reservation}` | semua (anggota hanya miliknya) |

Menu navbar `Peminjaman`, `Pinjaman Saya`, dan `Reservasi` muncul otomatis.

## Untuk anggota 3 (katalog)
Tombol reservasi di halaman detail buku, tampilkan hanya untuk anggota dan saat stok bebas habis:

```blade
<form method="POST" action="{{ route('reservations.store') }}">
    @csrf
    <input type="hidden" name="book_id" value="{{ $book->id }}">
    <button class="btn btn-outline-primary btn-sm">Reservasi</button>
</form>
```

Stok bebas = `stock` dikurangi salinan yang ditahan; gunakan `app(\App\Services\ReservationQueue::class)->effectiveAvailability($book)`.

## Untuk anggota 5 (dashboard/laporan)
- Peminjaman **aktif** = `loans.returned_at IS NULL` (status bisa `dipinjam` atau `terlambat`). Jangan hitung aktif dari `status = 'dipinjam'` saja.
- Denda belum lunas = `fines.status = 'belum_lunas'`.

## Aturan bisnis dan algoritma (bahan laporan)

### Algoritma 1: denda keterlambatan
```
hari_terlambat = max(0, tanggal_kembali - jatuh_tempo)   // per hari kalender, jam diabaikan
denda          = hari_terlambat x tarif_per_hari
denda          = min(denda, total_harga_buku)            // jika total harga > 0
```
Contoh: jatuh tempo 17 Des, kembali 20 Des, tarif Rp1.000, harga buku Rp85.000, maka 3 hari, denda Rp3.000.
Contoh batas: harga buku Rp2.500, terlambat 10 hari, maka denda Rp2.500 (bukan Rp10.000).

### Algoritma 2: validasi peminjaman
Peminjaman ditolak jika salah satu terpenuhi:
1. Keanggotaan nonaktif.
2. Ada denda belum lunas.
3. Buku aktif saat ini + buku baru lebih dari batas (3).
4. Anggota sedang meminjam buku yang sama.
5. Stok bebas habis. Stok bebas = stok fisik dikurangi salinan yang ditahan untuk anggota lain; pemilik reservasi siap diambil boleh meminjam salinannya.

Semua dalam satu transaksi database dengan penguncian baris (`lockForUpdate`) agar dua petugas tidak bisa meminjamkan stok terakhir secara bersamaan.

### Algoritma 3: antrean reservasi FIFO
```
reserve(anggota, buku):  hanya jika stok bebas = 0, belum ada reservasi aktif, belum meminjam buku itu
promote(buku):           selama stok bebas > 0:
                           ambil reservasi 'menunggu' TERTUA (created_at, lalu id)
                           ubah jadi 'siap_diambil', tahan N hari
dipanggil saat:          buku dikembalikan | penahanan dibatalkan | penahanan kedaluwarsa
library:expire-reservations (tiap jam): siap_diambil yang lewat batas -> 'kedaluwarsa', lalu promote()
```
Status: `menunggu` -> `siap_diambil` -> `diambil` | `kedaluwarsa` | `dibatalkan`.

## Catatan dan batasan
- Pengembalian memproses **semua buku** dalam satu peminjaman sekaligus (tidak ada pengembalian sebagian).
- Denda hanya dibuat saat pengembalian; peminjaman yang masih berjalan menampilkan perkiraan denda di halaman detail.
- Pembayaran denda hanya berupa penandaan "lunas" oleh petugas (belum ada pembayaran online).
- **Status verifikasi:** `FineCalculator` dan `FineCalculatorTest` sudah dijalankan dan lolos di lingkungan penyusun. Kode yang memakai database (service, controller, view, `LoanFlowTest`) baru lolos `php -l` dan **belum pernah dijalankan** di proyek Laravel sungguhan. Jalankan `php artisan test`; jika ada uji gagal, kirim pesan galatnya ke kelompok untuk diperbaiki.
