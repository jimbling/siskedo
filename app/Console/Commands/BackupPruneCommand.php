<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\BackupLog;
use App\Models\Settings as SettingsModel;
use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupPruneCommand extends Command
{
    protected $signature = 'siskedo:backup-prune';

    protected $description = 'Bersihkan file backup lama di atas batas retensi (default 30 hari)';

    public function handle(BackupService $service): int
    {
        $this->info('Memulai pembersihan backup lama...');

        $days = (int) SettingsModel::get('backup.retention_days', 30);
        $this->info("Retensi saat ini: {$days} hari");

        // Hapus file backup lama + catat log prune (via service, satu sumber logika)
        $result = $service->prune();
        $deletedFiles = (int) ($result['deleted_files'] ?? 0);
        $errors = $result['errors'] ?? [];

        if ($deletedFiles > 0) {
            $this->info("Hapus {$deletedFiles} file backup lama.");
        } else {
            $this->info('Tidak ada file backup lokal yang melewati batas retensi.');
        }

        $deletedR2 = (int) ($result['deleted_r2'] ?? 0);
        if ($deletedR2 > 0) {
            $this->info("Hapus {$deletedR2} salinan R2.");
        }

        // Hapus baris log lama dari database (di luar window retensi)
        $cutoff = now()->subDays($days);
        $deletedLogs = BackupLog::query()
            ->where('started_at', '<', $cutoff)
            ->where('status', '!=', 'running')
            ->delete();
        if ($deletedLogs > 0) {
            $this->info("Hapus log backup lama dari DB: {$deletedLogs} baris.");
        }

        if (! empty($errors)) {
            $this->error('Gagal menghapus '.count($errors).' file.');
        }

        return self::SUCCESS;
    }
}
