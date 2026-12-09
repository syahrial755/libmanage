<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    /**
     * Data katalog contoh (judul, penulis, dan penerbit fiktif).
     */
    public function run(): void
    {
        $categories = ['Teknologi', 'Sains', 'Fiksi', 'Sejarah', 'Bisnis'];
        foreach ($categories as $name) {
            Category::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $authors = ['Rina Wijaya', 'Dewi Lestari Putri', 'Hendra Kusuma', 'Maya Anggraini', 'Fajar Nugroho'];
        foreach ($authors as $name) {
            Author::firstOrCreate(['name' => $name]);
        }

        $publishers = ['Penerbit Nusantara Ilmu', 'Cakrawala Pustaka', 'Media Aksara'];
        foreach ($publishers as $name) {
            Publisher::firstOrCreate(['name' => $name]);
        }

        // [isbn, judul, kategori, penulis, penerbit, tahun, stok, harga]
        $books = [
            ['9786020000011', 'Dasar-Dasar Pemrograman Web', 'Teknologi', 'Rina Wijaya', 'Penerbit Nusantara Ilmu', 2022, 5, 85000],
            ['9786020000012', 'Basis Data untuk Pemula', 'Teknologi', 'Hendra Kusuma', 'Penerbit Nusantara Ilmu', 2021, 4, 78000],
            ['9786020000013', 'Algoritma dan Struktur Data', 'Teknologi', 'Fajar Nugroho', 'Cakrawala Pustaka', 2020, 3, 95000],
            ['9786020000014', 'Mengenal Alam Semesta', 'Sains', 'Maya Anggraini', 'Cakrawala Pustaka', 2019, 6, 70000],
            ['9786020000015', 'Kimia dalam Kehidupan Sehari-hari', 'Sains', 'Rina Wijaya', 'Media Aksara', 2018, 2, 65000],
            ['9786020000016', 'Senja di Tepi Danau', 'Fiksi', 'Dewi Lestari Putri', 'Media Aksara', 2023, 7, 60000],
            ['9786020000017', 'Jejak Langkah Sang Pelaut', 'Fiksi', 'Dewi Lestari Putri', 'Media Aksara', 2021, 1, 62000],
            ['9786020000018', 'Sejarah Nusantara Ringkas', 'Sejarah', 'Hendra Kusuma', 'Cakrawala Pustaka', 2017, 4, 88000],
            ['9786020000019', 'Strategi Memulai Usaha Kecil', 'Bisnis', 'Maya Anggraini', 'Penerbit Nusantara Ilmu', 2022, 5, 75000],
            ['9786020000020', 'Manajemen Keuangan Pribadi', 'Bisnis', 'Fajar Nugroho', 'Penerbit Nusantara Ilmu', 2020, 0, 72000],
        ];

        foreach ($books as [$isbn, $title, $category, $author, $publisher, $year, $stock, $price]) {
            Book::updateOrCreate(
                ['isbn' => $isbn],
                [
                    'title' => $title,
                    'category_id' => Category::where('name', $category)->value('id'),
                    'author_id' => Author::where('name', $author)->value('id'),
                    'publisher_id' => Publisher::where('name', $publisher)->value('id'),
                    'year' => $year,
                    'description' => 'Buku contoh: ' . $title . '.',
                    'stock' => $stock,
                    'price' => $price,
                ]
            );
        }
    }
}
