<?php

declare(strict_types=1);

namespace App\Livewire\Siswa;

use App\Services\Import\SiswaImportService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class ImportSiswa extends Component
{
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    /** Set sidebar expanded saat halaman ini dimuat (mencegah sidebar terkunci dari state sebelumnya). */
    public string $sidebarState = 'expanded';

    public array $importResult = [];
    public ?string $errorLogPath = null;
    public string $errorLogFilename = '';
    public bool $isImporting = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('importer.run'), 403);
        // Pastikan sidebar SISKEDO terbuka (expanded) saat halaman import dimuat.
        $this->sidebarState = 'expanded';
    }

    public function updatedFile(): void
    {
        $this->resetValidation();
        $this->importResult = [];
        $this->errorLogPath = null;
    }

    public function import(): void
    {
        abort_unless(auth()->user()?->can('importer.run'), 403);
        $this->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'], // 10MB
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $this->isImporting = true;
        $this->importResult = [];
        $this->errorLogPath = null;

        $tempPath = null;

        try {
            // Simpan ke storage privat sementara
            $stored = $this->file->store('siskedo/import-temp', 'local');
            $tempPath = Storage::disk('local')->path($stored);

            $service = new SiswaImportService($tempPath);
            $result = $service->import();

            $this->importResult = [
                'success'      => $result['success'] ?? 0,
                'errors'       => $result['errors'] ?? 0,
                'totalRows'    => $result['totalRows'] ?? 0,
                'skippedEmpty' => $result['skippedEmpty'] ?? 0,
                'mutasiMasukCocok' => $result['mutasiMasukCocok'] ?? 0,
                'errorLogFilename' => basename($result['errorLogPath'] ?? ''),
            ];
            $this->errorLogPath = $result['errorLogPath'] ?? null;
            $this->errorLogFilename = $this->importResult['errorLogFilename'] ?? '';

            if (($result['errors'] ?? 0) > 0) {
                Flux::toast(
                    text: "Import selesai: {$result['success']} berhasil, {$result['errors']} baris dilewati/gagal.",
                    variant: 'warning',
                    duration: 8000,
                    position: 'bottom-end',
                );
            } else {
                Flux::toast(
                    text: "Import berhasil! {$result['success']} siswa ditambahkan.".((($result['mutasiMasukCocok'] ?? 0) > 0) ? " {$result['mutasiMasukCocok']} mutasi masuk dicocokkan." : ''),
                    variant: 'success',
                    duration: 5000,
                    position: 'bottom-end',
                );
            }

            // Reset file input setelah sukses diproses
            $this->file = null;
        } catch (Throwable $e) {
            report($e);
            Flux::toast(
                text: 'Gagal import: ' . $e->getMessage(),
                variant: 'danger',
                duration: 8000,
                position: 'bottom-end',
            );
        } finally {
            $this->isImporting = false;
            // Bersihkan file temp upload
            if ($tempPath && is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    public function downloadErrorLog()
    {
        $path = $this->errorLogPath;
        if (! $path || ! is_file($path)) {
            Flux::toast(
                text: 'File log error tidak ditemukan atau sudah kedaluwarsa.',
                variant: 'warning',
                position: 'bottom-end',
            );
            return null;
        }

        return response()->download($path, basename($path), [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render(): View
    {
        return view('livewire.siswa.import-siswa')
            ->layout('layouts.app', [
                'title' => 'Import Data Siswa',
            ]);
    }
}
