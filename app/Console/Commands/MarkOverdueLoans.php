<?php

namespace App\Console\Commands;

use App\Models\Loan;
use Illuminate\Console\Command;

class MarkOverdueLoans extends Command
{
    protected $signature = 'library:mark-overdue';

    protected $description = 'Tandai peminjaman yang melewati jatuh tempo dan belum dikembalikan sebagai terlambat';

    public function handle(): int
    {
        $count = Loan::where('status', 'dipinjam')
            ->whereNull('returned_at')
            ->whereDate('due_date', '<', today())
            ->update(['status' => 'terlambat']);

        $this->info("{$count} peminjaman ditandai terlambat.");

        return self::SUCCESS;
    }
}
