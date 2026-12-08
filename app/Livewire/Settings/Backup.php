<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Models\BackupLog;
use App\Models\Settings as SettingsModel;
use App\Services\AuditLogger;
use App\Services\BackupService;
use Flux\Flux;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Backup extends Component
{
    use WithFileUploads;

    public int $retentionDays = 30;

    public ?BackupLog $latestLog = null;

    public bool $isRunning = false;

    public string $restoreMode = 'existing'; // existing | external

    public ?string $restoreTargetUuid = null;

    public ?string $deleteTargetUuid = null;

    public $uploadFile = null;

    public string $importPassword = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('backup.manage'), 403);
        $this->retentionDays = (int) SettingsModel::get('backup.retention_days', 30);
        $this->refreshLogs();
    }

    public function refreshLogs(): void
    {
        abort_unless(auth()->user()?->can('backup.manage'), 403);
        $this->retentionDays = (int) SettingsModel::get('backup.retention_days', 30);
        $this->latestLog = BackupLog::query()->where('type','backup')->latest('started_at')->first();
        $this->isRunning = $this->latestLog?->status === 'running';
    }

    /** ═══════════════════════════════════════════════════════════════
     *  MANUAL BACKUP
     *  ═══════════════════════════════════════════════════════════════ */
    public function triggerBackup(): void
    {
        abort_unless(auth()->user()?->can('backup.manage'), 403);

        $this->isRunning = true;
        $service = app(BackupService::class);

        try {
            $log = $service->run();
            $this->latestLog = $log->fresh();
            $this->isRunning = $this->latestLog?->status === 'running';

            if ($this->latestLog?->status === 'success') {
                AuditLogger::record('backup.completed', $this->latestLog, [], ['filename' => $this->latestLog->filename]);
                Flux::toast(text: 'Backup berhasil dibuat.', variant: 'success', position: 'bottom-end');
            } elseif ($this->latestLog?->status === 'failed') {
                AuditLogger::record('backup.failed', $this->latestLog, [], ['error' => $this->latestLog->error_message]);
                Flux::toast(text: 'Backup gagal: '.($this->latestLog->error_message ?? 'Unknown error'), variant: 'danger', position: 'bottom-end');
            } else {
                Flux::toast(text: 'Backup dimulai. Progres akan diperbarui otomatis.', variant: 'info', position: 'bottom-end');
            }
        } catch (\Throwable $e) {
            $log = BackupLog::create([
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'type' => 'backup',
                'status' => 'failed',
                'started_at' => now(),
                'finished_at' => now(),
                'driver' => $service->driverName(),
                'error_message' => $e->getMessage(),
                'created_by' => auth()->id(),
            ]);
            $this->latestLog = $log;
            $this->isRunning = false;
            AuditLogger::record('backup.failed', $log, [], ['error' => $e->getMessage()]);
            Flux::toast(text: 'Backup gagal: '.$e->getMessage(), variant: 'danger', position: 'bottom-end');
        }
    }

    /** ═══════════════════════════════════════════════════════════════
     *  UNGGAH ULANG SALINAN KE R2 (offsite)
     *  ═══════════════════════════════════════════════════════════════ */
    public function syncToR2(string $uuid): void
    {
        abort_unless(auth()->user()?->can('backup.manage'), 403);

        $log = BackupLog::where('uuid', $uuid)->first();
        if (! $log || ! $log->isBackup()) {
            Flux::toast(text: 'Backup tidak ditemukan.', variant: 'danger', position: 'bottom-end');
            return;
        }

        $service = app(BackupService::class);
        $ok = $service->syncToR2($log);
        $fresh = $log->fresh();

        if ($ok) {
            AuditLogger::record('backup.r2_synced', $fresh, [], ['r2_path' => $fresh->r2_path]);
            Flux::toast(text: 'Salinan backup berhasil diunggah ke R2.', variant: 'success', position: 'bottom-end');
        } else {
            Flux::toast(
                text: 'Gagal mengunggah ke R2: '.($fresh->r2_error ?? 'Tidak diketahui'),
                variant: 'danger',
                position: 'bottom-end'
            );
        }

        $this->refreshLogs();
    }

    /** ═══════════════════════════════════════════════════════════════
     *  POLLING STEP (untuk MySQL chunked backup)
     *  ═══════════════════════════════════════════════════════════════ */
    public function processStep(): void
    {
        $log = $this->latestLog;
        if (! $log || $log->status !== 'running') {
            $this->isRunning = false;
            return;
        }

        $service = app(BackupService::class);
        try {
            $service->processStep($log);
        } catch (\Throwable $e) {
            $log->finish('failed', $e->getMessage());
        }

        $this->latestLog = $log->fresh();
        $this->isRunning = $this->latestLog?->status === 'running';

        if (! $this->isRunning) {
            if ($this->latestLog?->status === 'success') {
                AuditLogger::record('backup.completed', $this->latestLog, [], ['filename' => $this->latestLog->filename]);
                Flux::toast(text: 'Backup berhasil dibuat.', variant: 'success', position: 'bottom-end');
            } elseif ($this->latestLog?->status === 'failed') {
                AuditLogger::record('backup.failed', $this->latestLog, [], ['error' => $this->latestLog->error_message]);
                Flux::toast(text: 'Backup gagal: '.($this->latestLog->error_message ?? 'Unknown error'), variant: 'danger', position: 'bottom-end');
            }
        }
    }

    /** ═══════════════════════════════════════════════════════════════
     *  RESTORE - MODAL
     *  ═══════════════════════════════════════════════════════════════ */
    public function openRestore(string $uuid): void
    {
        abort_unless(auth()->user()?->can('backup.manage'), 403);
        $this->restoreTargetUuid = $uuid;
        $this->restoreMode = 'existing';
        $this->importPassword = '';
        $this->uploadFile = null;
        $this->resetValidation();
        $this->modal('restore-backup')->show();
    }

    public function openExternalRestore(): void
    {
        abort_unless(auth()->user()?->can('backup.manage'), 403);
        $this->restoreTargetUuid = null;
        $this->restoreMode = 'external';
        $this->importPassword = '';
        $this->uploadFile = null;
        $this->resetValidation();
        $this->modal('restore-backup')->show();
    }

    public function confirmRestore(): void
    {
        abort_unless(auth()->user()?->can('backup.manage'), 403);

        $user = auth()->user();
        if (empty($this->importPassword) || ! Hash::check($this->importPassword, $user->password)) {
            $this->addError('importPassword', 'Password tidak cocok.');
            return;
        }

        $service = app(BackupService::class);

        if ($this->restoreMode === 'existing') {
            if (! $this->restoreTargetUuid) {
                Flux::toast(text: 'Pilih backup terlebih dahulu.', variant: 'danger', position: 'bottom-end');
                return;
            }
            $target = BackupLog::where('uuid', $this->restoreTargetUuid)->first();
            if (! $target || $target->status !== 'success' || ! $target->disk_path) {
                Flux::toast(text: 'Backup tidak valid atau belum selesai.', variant: 'danger', position: 'bottom-end');
                return;
            }
            $absolute = storage_path('app/private/'.$target->disk_path);
            $result = $service->restoreFromArchive($absolute, $this->importPassword);
            $subject = $target;
        } else {
            $this->validate([
                'uploadFile' => ['required', 'file', 'max:1048576',
                    function ($attribute, $value, $fail) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if (! in_array($ext, ['zip', 'sql', 'sqlite'])) {
                            $fail('Format file harus .zip, .sql, atau .sqlite.');
                        }
                    }
                ],
            ], [
                'uploadFile.required' => 'Pilih file backup terlebih dahulu.',
                'uploadFile.mimes' => 'Format file harus .zip, .sql, atau .sqlite.',
                'uploadFile.max' => 'Ukuran file maksimal 1 GB.',
            ]);

            $path = $this->uploadFile->store('siskedo/uploads', 'local');
            $absolute = storage_path('app/private/'.$path);
            $result = $service->restoreFromArchive($absolute, $this->importPassword);
            @unlink($absolute);
            $subject = null;
        }

        if (($result['status'] ?? '') === 'success') {
            AuditLogger::record('backup.restored', $subject, [], [
                'mode' => $this->restoreMode,
                'source' => $this->restoreTargetUuid,
            ]);
            $this->modal('restore-backup')->close();
            $this->reset(['importPassword', 'uploadFile', 'restoreTargetUuid']);
            Flux::toast(text: 'Restore berhasil. Data database telah dipulihkan.', variant: 'success', position: 'bottom-end');
            $this->refreshLogs();
        } else {
            Flux::toast(text: 'Restore gagal: '.($result['error'] ?? 'Unknown error'), variant: 'danger', position: 'bottom-end');
        }
    }

    /** ═══════════════════════════════════════════════════════════════
     *  HAPUS BACKUP MANUAL
     *  ═══════════════════════════════════════════════════════════════ */
    public function confirmDelete(string $uuid): void
    {
        abort_unless(auth()->user()?->can('backup.manage'), 403);
        $this->deleteTargetUuid = $uuid;
        $this->modal('hapus-backup')->show();
    }

    public function deleteBackup(): void
    {
        abort_unless(auth()->user()?->can('backup.manage'), 403);
        $log = BackupLog::where('uuid', $this->deleteTargetUuid)->first();
        if (! $log) {
            $this->modal('hapus-backup')->close();
            return;
        }

        if ($log->disk_path) {
            $full = storage_path('app/private/'.$log->disk_path);
            if (is_file($full)) {
                @unlink($full);
            }
        }

        // Hapus juga salinan offsite di R2 (jika ada)
        if ($log->r2_path) {
            try {
                $r2 = \Illuminate\Support\Facades\Storage::disk('r2');
                if ($r2->exists($log->r2_path)) {
                    $r2->delete($log->r2_path);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gagal menghapus salinan backup R2', [
                    'uuid' => $log->uuid,
                    'key' => $log->r2_path,
                    'error' => $e->getMessage(),
                ]);
            }
        }
        AuditLogger::record('backup.deleted', $log, ['filename' => $log->filename], []);
        $log->delete();
        $this->deleteTargetUuid = null;
        $this->modal('hapus-backup')->close();
        Flux::toast(text: 'Backup berhasil dihapus.', variant: 'success', position: 'bottom-end');
        $this->refreshLogs();
    }

    /** ═══════════════════════════════════════════════════════════════
     *  PRUNE & RETENTION
     *  ═══════════════════════════════════════════════════════════════ */
    public function runPrune(): void
    {
        abort_unless(auth()->user()?->can('backup.manage'), 403);
        $service = app(BackupService::class);
        $result = $service->prune();
        AuditLogger::record('backup.pruned', null, [], $result);
        $deletedR2 = (int) ($result['deleted_r2'] ?? 0);
        Flux::toast(text: "Pembersihan selesai: {$result['deleted_files']} file lokal + {$deletedR2} salinan R2 dihapus (retensi {$result['retention_days']} hari).", variant: 'success', position: 'bottom-end');
        $this->refreshLogs();
    }

    public function saveRetention(): void
    {
        abort_unless(auth()->user()?->can('backup.manage'), 403);
        $this->validate([
            'retentionDays' => ['required', 'integer', 'min:1', 'max:365'],
        ]);
        SettingsModel::put('backup.retention_days', $this->retentionDays);
        Flux::toast(text: 'Pengaturan retensi disimpan.', variant: 'success', position: 'bottom-end');
    }

    public function render()
    {
        $logs = BackupLog::query()->latest('started_at')->limit(15)->get();

        return view('livewire.settings.backup', [
            'logs' => $logs,
        ]);
    }
}