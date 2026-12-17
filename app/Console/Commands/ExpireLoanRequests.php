<?php

namespace App\Console\Commands;

use App\Services\LoanRequestService;
use Illuminate\Console\Command;

class ExpireLoanRequests extends Command
{
    protected $signature = 'library:expire-loan-requests';

    protected $description = 'Batalkan otomatis pengajuan pinjam yang menunggu melewati batas hari';

    public function handle(LoanRequestService $service): int
    {
        $count = $service->expireOverdue();

        $this->info("{$count} pengajuan pinjam kedaluwarsa dibatalkan.");

        return self::SUCCESS;
    }
}
