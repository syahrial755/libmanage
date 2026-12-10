<?php

namespace App\Console\Commands;

use App\Services\ReservationQueue;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature = 'library:expire-reservations';

    protected $description = 'Tandai reservasi siap diambil yang lewat batas sebagai kedaluwarsa dan naikkan antrean berikutnya';

    public function handle(ReservationQueue $queue): int
    {
        $count = $queue->expireOverdue();

        $this->info("{$count} reservasi kedaluwarsa diproses.");

        return self::SUCCESS;
    }
}
