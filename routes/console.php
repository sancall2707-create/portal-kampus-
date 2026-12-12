<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Ulang push darurat tiap menit sampai Kepala Sekolah & Koordinator konfirmasi
Schedule::command('panic:repeat')->everyMinute()->withoutOverlapping();
