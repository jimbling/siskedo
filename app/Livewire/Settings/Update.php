<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Models\UpdateLog;
use App\Services\UpdateService;
use Flux\Flux;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Update extends Component
{
    public ?array $pending = null;

    public ?string $rollbackUuid = null;

    public ?string $rollbackLabel = null;

    public bool $installing = false;

    public ?UpdateLog $lastLog = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('update.run'), 403);
    }

    /**
     * Dipanggil dari JavaScript setelah seluruh potongan paket terunggah.
     */
    public function inspectUpload(string $uploadId, string $filename): void
    {
        abort_unless(auth()->user()?->can('update.run'), 403);
        $uploadId = trim($uploadId);
        if (preg_match('/^[a-f0-9\-]{36}$/i', $uploadId) !== 1) {
            Flux::toast(text: 'ID unggahan tidak valid.', variant: 'danger', position: 'bottom-end');

            return;
        }

        $zipPath = $this->uploadPath($uploadId);
        if (! is_file($zipPath)) {
            Flux::toast(text: 'Berkas paket belum lengkap.', variant: 'danger', position: 'bottom-end');

            return;
        }

        $filename = basename(str_replace('\\', '/', $filename)) ?: 'paket.zip';
        try {
            $summary = app(UpdateService::class)->inspectPackage($zipPath);
        } catch (\Throwable $e) {
            @unlink($zipPath);
            Flux::toast(text: 'Paket ditolak: '.$e->getMessage(), variant: 'danger', position: 'bottom-end');

            return;
        }

        $this->pending = [
            'upload_id' => $uploadId,
            'filename' => $filename,
            'summary' => $summary,
        ];
        $this->modal('konfirmasi-update')->show();
    }

    public function confirmUpdate(): void
    {
        abort_unless(auth()->user()?->can('update.run'), 403);
        if (! $this->pending) {
            $this->modal('konfirmasi-update')->close();

            return;
        }

        $zipPath = $this->uploadPath((string) $this->pending['upload_id']);
        if (! is_file($zipPath)) {
            $this->modal('konfirmasi-update')->close();
            Flux::toast(text: 'Berkas paket tidak ditemukan.', variant: 'danger', position: 'bottom-end');

            return;
        }

        $this->installing = true;
        try {
            $log = app(UpdateService::class)->install($zipPath, (string) $this->pending['filename']);
            $this->lastLog = $log;
            @unlink($zipPath);
            $this->pending = null;
            $this->modal('konfirmasi-update')->close();

            if ($log->status === 'success') {
                Flux::toast(text: 'Pembaruan berhasil ke versi '.$log->to_version.'.', variant: 'success', position: 'bottom-end');
            } elseif ($log->status === 'rolled_back') {
                Flux::toast(text: 'Pembaruan gagal dan otomatis di-rollback: '.($log->error_message ?? 'tidak diketahui'), variant: 'danger', position: 'bottom-end');
            } else {
                Flux::toast(text: 'Pembaruan gagal: '.($log->error_message ?? 'tidak diketahui'), variant: 'danger', position: 'bottom-end');
            }
        } catch (\Throwable $e) {
            Flux::toast(text: 'Pembaruan gagal: '.$e->getMessage(), variant: 'danger', position: 'bottom-end');
        } finally {
            $this->installing = false;
        }
    }

    public function openRollback(string $uuid): void
    {
        abort_unless(auth()->user()?->can('update.run'), 403);
        $log = UpdateLog::query()->where('uuid', $uuid)->first();
        if (! $log || ! $log->canRollback()) {
            Flux::toast(text: 'Snapshot rollback untuk pembaruan ini tidak tersedia.', variant: 'danger', position: 'bottom-end');

            return;
        }
        $this->rollbackUuid = $uuid;
        $this->rollbackLabel = ($log->to_version ?? '?').' → '.($log->from_version ?? '?');
        $this->modal('konfirmasi-rollback')->show();
    }

    public function confirmRollback(): void
    {
        abort_unless(auth()->user()?->can('update.run'), 403);
        $log = $this->rollbackUuid ? UpdateLog::query()->where('uuid', $this->rollbackUuid)->first() : null;
        if (! $log) {
            $this->modal('konfirmasi-rollback')->close();

            return;
        }

        $this->installing = true;
        try {
            $log = app(UpdateService::class)->rollback($log);
            $this->lastLog = $log;
            Flux::toast(text: 'Rollback selesai. Aplikasi kembali ke versi '.$log->from_version.'.', variant: 'success', position: 'bottom-end');
        } catch (\Throwable $e) {
            Flux::toast(text: $e->getMessage(), variant: 'danger', position: 'bottom-end');
        } finally {
            $this->installing = false;
            $this->rollbackUuid = null;
            $this->rollbackLabel = null;
            $this->modal('konfirmasi-rollback')->close();
        }
    }

    private function uploadPath(string $uploadId): string
    {
        return rtrim((string) config('update.work_dir', storage_path('app/private/siskedo/updates')), '/\\')
            .DIRECTORY_SEPARATOR.'uploads'
            .DIRECTORY_SEPARATOR.$uploadId.'.zip';
    }

    public function render()
    {
        $service = app(UpdateService::class);

        return view('livewire.settings.update', [
            'currentVersion' => $service->currentVersion(),
            'checks' => $service->preflight(),
            'logs' => UpdateLog::query()->latest('id')->limit(15)->get(),
            'chunkBytes' => (int) config('update.chunk_bytes', 524288),
            'uploadUrl' => route('settings.update.upload'),
        ]);
    }
}
