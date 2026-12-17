<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Reservasi siap diambil yang melewati batas 2 hari otomatis kedaluwarsa.
Schedule::command('library:expire-reservations')->hourly();

// Tandai pinjaman yang lewat jatuh tempo.
Schedule::command('library:mark-overdue')->daily();

// Pengajuan pinjam yang menunggu terlalu lama dibatalkan otomatis.
Schedule::command('library:expire-loan-requests')->hourly();
