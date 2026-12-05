<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Schedule
|--------------------------------------------------------------------------
|
| Backup otomatis: sekali sebulan (misalnya tanggal 1 bulan pertama, jam 02:30).
| Prune backup: setiap hari jam 02:00 (menghapus > retensi).
|
*/

Schedule::command('siskedo:backup-prune')->dailyAt('02:00');

Schedule::call(function () {
    try {
        app(\App\Services\BackupService::class)->run();
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('Scheduled backup failed: '.$e->getMessage());
    }
})->monthly()->at('02:30');
