<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class CheckBookSchema extends Command
{
    protected $signature = 'library:check-book-schema';
    protected $description = 'Cek apakah kolom yang diasumsikan modul master buku ada di database';

    private const EXPECTED = [
        'books' => ['title', 'isbn', 'author_id', 'publisher_id', 'category_id', 'description', 'stock', 'cover_path', 'ebook_path'],
        'categories' => ['name'],
        'authors' => ['name'],
        'publishers' => ['name'],
        'loan_details' => ['book_id'],
        'reservations' => ['book_id'],
    ];

    public function handle(): int
    {
        $missing = 0;
        foreach (self::EXPECTED as $table => $columns) {
            if (!Schema::hasTable($table)) {
                $this->error("Tabel '$table' tidak ada.");
                $missing++;
                continue;
            }
            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    $this->error("Kolom $table.$column tidak ada.");
                    $missing++;
                }
            }
        }

        $missing === 0
            ? $this->info('Semua kolom yang diasumsikan tersedia.')
            : $this->warn("$missing masalah. Sesuaikan nama kolom di BookController/BookRequest/BookSearchService, atau jalankan migrasi.");

        return $missing === 0 ? self::SUCCESS : self::FAILURE;
    }
}
