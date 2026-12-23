<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\UpdateLog;
use App\Services\UpdateService;
use Illuminate\Console\Command;

class UpdateDoctorCommand extends Command
{
    protected $signature = 'siskedo:update:doctor';

    protected $description = 'Diagnosa izin pembaruan dan menunjukkan perintah perbaikan yang diperlukan';

    public function handle(): int
    {
        $service = app(UpdateService::class);
        $checks = $service->preflight();

        $this->info('=== DIAGNOSTIK PEMBARUAN SISKEDO ===');
        $this->info('');

        $failed = 0;
        $ok = 0;

        foreach ($checks as $check) {
            $status = $check['ok'] ? 'OK' : 'GAGAL';
            $color = $check['ok'] ? 'green' : 'red';
            $this->info("[$status] {$check['label']}");
            if (! empty($check['detail'])) {
                $this->info("         {$check['detail']}");
            }
            if (! empty($check['fix_command'])) {
                $this->info("         Perbaikan: {$check['fix_command']}");
            }
            $this->info("");

            if ($check['ok']) {
                $ok++;
            } else {
                $failed++;
            }
        }

        $this->info("Ringkasan: {$ok} OK, {$failed} perlu perbaikan");
        $this->info("");
        $this->info('Catatan:');
        $this->info('1. Jalankan perintah perbaikan sebagai user root/ sudo di server.');
        $this->info('2. Setelah izin diperbaiki, jalankan "php artisan migrate --force" dan "php artisan optimize:clear".');
        $this->info('3. Coba unggah paket kembali via menu "Pengaturan → Pembaruan Aplikasi".');

        return Command::SUCCESS;
    }
}