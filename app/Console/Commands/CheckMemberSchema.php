<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class CheckMemberSchema extends Command
{
    protected $signature = 'library:check-member-schema';
    protected $description = 'Cek apakah kolom yang diasumsikan modul anggota/katalog/rekomendasi ada di database';

    private const EXPECTED = [
        'members' => ['user_id', 'member_code', 'phone', 'address', 'status'],
        'loans' => ['member_id', 'returned_at'],
        'loan_details' => ['loan_id', 'book_id'],
        'reservations' => ['member_id'],
        'books' => ['title', 'stock', 'category_id', 'author_id'],
        'users' => ['name', 'email', 'password', 'role'],
    ];

    public function handle(): int
    {
        $problems = 0;
        foreach (self::EXPECTED as $table => $columns) {
            if (!Schema::hasTable($table)) {
                $this->error("Tabel '$table' tidak ada.");
                $problems++;
                continue;
            }
            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    $this->error("Kolom $table.$column tidak ada.");
                    $problems++;
                }
            }
        }

        $problems === 0
            ? $this->info('Semua kolom yang diasumsikan tersedia.')
            : $this->warn("$problems masalah. Sesuaikan nama kolom di MemberController/RecommendationService, atau jalankan migrasi.");

        return $problems === 0 ? self::SUCCESS : self::FAILURE;
    }
}
