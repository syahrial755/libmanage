# Katalog buku asli + cover asli

## Pasang (di folder proyek, mis. C:\xampp\htdocs\libmanage)
1. Ekstrak zip ini ke root proyek (timpa `database/seeders/CatalogSeeder.php`).
2. `php artisan storage:link` (sekali saja)
3. `php artisan db:seed --class=CatalogSeeder`  (buku fiktif lama yang belum dipakai transaksi dihapus otomatis)
4. `php artisan db:seed --class=CoverSeeder`    (cover contoh SVG sebagai cadangan)
5. `php artisan books:fetch-covers`             (unduh cover asli + lengkapi ISBN yang kosong)
6. `php artisan test`

Atau dari nol: `php artisan migrate:fresh --seed` lalu langkah 5.

## Opsi books:fetch-covers
- `--insecure`  bila muncul error cURL 60 (SSL) di XAMPP/Windows
- `--only=Bumi` hanya buku yang judulnya mengandung teks itu
- `--force`     unduh ulang cover web sebelumnya
- `--sleep=800` jeda antarbuku (ms) bila terkena batas API

## Aturan
- Cover yang diunggah manual lewat Kelola Buku TIDAK pernah ditimpa. Upload manual tetap jalan seperti biasa.
- Buku yang gagal diunduh tetap memakai cover contoh; perintah aman diulang.
- Sumber: Open Library (via ISBN), Google Books, pencarian Open Library. Tanpa API key.
- Cover adalah hak cipta pemiliknya; dipakai hanya untuk demo tugas kuliah (tidak untuk dipublikasikan/dijual). Cantumkan sumber di README.
- ISBN di seeder hanya yang sudah lolos checksum; sisanya diisi dari Google Books. Cek lagi sebelum dijadikan data resmi.
