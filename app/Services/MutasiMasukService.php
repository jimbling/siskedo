<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MutasiMasuk;
use App\Models\Siswa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class MutasiMasukService
{
    /**
     * Aturan validasi data mutasi masuk.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(?MutasiMasuk $ignore = null): array
    {
        $id = $ignore?->id;

        return [
            'nisn' => ['required', 'digits_between:1,10', 'unique:mutasi_masuk,nisn'.($id ? ",{$id}" : '')],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tempat_lahir' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'nama_ayah' => ['required', 'string', 'max:255'],
            'nama_ibu' => ['required', 'string', 'max:255'],
            'sekolah_asal' => ['required', 'string', 'max:255'],
            'npsn_sekolah_asal' => ['required', 'string', 'max:20'],
            'alamat_sekolah_asal' => ['required', 'string', 'max:1000'],
            'nomor_surat' => ['required', 'string', 'max:100', 'unique:mutasi_masuk,nomor_surat'.($id ? ",{$id}" : '')],
            'tanggal_surat' => ['required', 'date'],
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'nisn.required' => 'NISN wajib diisi.',
            'nisn.digits_between' => 'NISN harus berupa angka dengan panjang maksimal 10 digit.',
            'nisn.unique' => 'NISN sudah tercatat pada mutasi masuk lain.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin tidak valid.',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'nama_ayah.required' => 'Nama ayah wajib diisi.',
            'nama_ibu.required' => 'Nama ibu wajib diisi.',
            'sekolah_asal.required' => 'Nama sekolah asal wajib diisi.',
            'npsn_sekolah_asal.required' => 'NPSN sekolah asal wajib diisi.',
            'alamat_sekolah_asal.required' => 'Alamat sekolah asal wajib diisi.',
            'nomor_surat.required' => 'Nomor surat wajib diisi.',
            'nomor_surat.unique' => 'Nomor surat sudah dipakai mutasi masuk lain.',
            'tanggal_surat.required' => 'Tanggal surat wajib diisi.',
            'tahun_ajaran_id.required' => 'Tahun pelajaran wajib dipilih.',
            'tahun_ajaran_id.exists' => 'Tahun pelajaran tidak valid.',
        ];
    }

    public function catat(array $data, ?int $userId = null): MutasiMasuk
    {
        $validated = Validator::make($data, self::rules(), self::messages())->validate();
        $userId ??= auth()->id();

        $mutasi = DB::transaction(function () use ($validated, $userId) {
            $record = MutasiMasuk::create(array_merge($validated, [
                'status' => MutasiMasuk::STATUS_MENUNGGU,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]));

            AuditLogger::record(
                'mutasi_masuk.dicatat',
                $record,
                [],
                $record->only(['nisn', 'nama_lengkap', 'sekolah_asal', 'nomor_surat', 'tanggal_surat', 'tahun_ajaran_id', 'status']),
                $userId ? (string) $userId : null,
            );

            return $record;
        });

        // Jika siswa dengan NISN tersebut sudah ada di database induk, langsung cocokkan.
        if (Siswa::query()->where('nisn', $mutasi->nisn)->exists()) {
            $this->cocokkan($mutasi, $userId);
        }

        return $mutasi->fresh(['siswa', 'tahunAjaran']);
    }

    public function ubah(MutasiMasuk $mutasi, array $data, ?int $userId = null): MutasiMasuk
    {
        if ($mutasi->isDibatalkan()) {
            throw ValidationException::withMessages([
                'mutasi' => 'Mutasi masuk yang sudah dibatalkan tidak dapat diubah.',
            ]);
        }

        if ($mutasi->isCocok()) {
            throw ValidationException::withMessages([
                'mutasi' => 'Mutasi masuk yang sudah cocok dengan data siswa terkunci. Perubahan data siswa dilakukan melalui menu Data Siswa.',
            ]);
        }

        $validated = Validator::make($data, self::rules($mutasi), self::messages())->validate();
        $userId ??= auth()->id();

        $mutasi = DB::transaction(function () use ($mutasi, $validated, $userId) {
            $before = $mutasi->only(array_keys($validated));
            $mutasi->update(array_merge($validated, ['updated_by' => $userId]));

            AuditLogger::record(
                'mutasi_masuk.diubah',
                $mutasi,
                $before,
                $mutasi->only(array_keys($validated)),
                $userId ? (string) $userId : null,
            );

            return $mutasi->fresh();
        });

        if ($mutasi->isMenunggu() && Siswa::query()->where('nisn', $mutasi->nisn)->exists()) {
            $this->cocokkan($mutasi, $userId);
        }

        return $mutasi->fresh(['siswa', 'tahunAjaran']);
    }

    /**
     * Cocokkan satu mutasi masuk dengan data siswa berdasarkan NISN.
     * Mengembalikan null bila siswa belum ditemukan.
     */
    public function cocokkan(MutasiMasuk $mutasi, ?int $userId = null): ?MutasiMasuk
    {
        $userId ??= auth()->id();

        return DB::transaction(function () use ($mutasi, $userId) {
            /** @var MutasiMasuk $record */
            $record = MutasiMasuk::query()->lockForUpdate()->findOrFail($mutasi->id);

            if (! $record->isMenunggu()) {
                return $record->isCocok() ? $record : null;
            }

            $siswa = Siswa::query()
                ->where('nisn', $record->nisn)
                ->lockForUpdate()
                ->first();

            if (! $siswa) {
                return null;
            }

            $snapshot = [
                'jenis_pendaftaran' => $siswa->jenis_pendaftaran,
                'sekolah_asal' => $siswa->sekolah_asal,
            ];

            $siswa->jenis_pendaftaran = 'pindah';
            if (trim((string) $siswa->sekolah_asal) === '') {
                $siswa->sekolah_asal = $record->sekolah_asal;
            }
            $siswa->save();

            $record->update([
                'siswa_id' => $siswa->id,
                'status' => MutasiMasuk::STATUS_COCOK,
                'dicocokkan_at' => now(),
                'dicocokkan_oleh' => $userId,
                'snapshot_siswa' => $snapshot,
                'updated_by' => $userId,
            ]);

            AuditLogger::record(
                'mutasi_masuk.dicocokkan',
                $record,
                ['status' => MutasiMasuk::STATUS_MENUNGGU],
                [
                    'status' => MutasiMasuk::STATUS_COCOK,
                    'nisn' => $record->nisn,
                    'siswa_id' => $siswa->id,
                    'jenis_pendaftaran' => 'pindah',
                ],
                $userId ? (string) $userId : null,
            );

            return $record->fresh(['siswa', 'tahunAjaran']);
        });
    }

    /**
     * Cocokkan semua mutasi berstatus menunggu. Dipakai setelah import Dapodik.
     */
    public function cocokkanSemuaMenunggu(?int $userId = null): int
    {
        $jumlah = 0;

        MutasiMasuk::query()
            ->where('status', MutasiMasuk::STATUS_MENUNGGU)
            ->orderBy('id')
            ->get()
            ->each(function (MutasiMasuk $mutasi) use (&$jumlah, $userId) {
                try {
                    if ($this->cocokkan($mutasi, $userId)) {
                        $jumlah++;
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            });

        return $jumlah;
    }

    public function batalkan(MutasiMasuk $mutasi, string $alasan, ?int $userId = null): MutasiMasuk
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw ValidationException::withMessages([
                'alasanPembatalan' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        $userId ??= auth()->id();

        return DB::transaction(function () use ($mutasi, $alasan, $userId) {
            /** @var MutasiMasuk $record */
            $record = MutasiMasuk::query()->lockForUpdate()->findOrFail($mutasi->id);

            if ($record->isDibatalkan()) {
                throw ValidationException::withMessages([
                    'mutasi' => 'Mutasi masuk ini sudah dibatalkan sebelumnya.',
                ]);
            }

            if ($record->isCocok()) {
                throw ValidationException::withMessages([
                    'mutasi' => 'Mutasi masuk yang sudah cocok dengan data siswa terkunci dan tidak dapat dibatalkan. Kelola data melalui menu Data Siswa.',
                ]);
            }

            $record->update([
                'status' => MutasiMasuk::STATUS_DIBATALKAN,
                'dibatalkan_at' => now(),
                'dibatalkan_oleh' => $userId,
                'alasan_pembatalan' => $alasan,
                'siswa_id' => null,
                'updated_by' => $userId,
            ]);

            AuditLogger::record(
                'mutasi_masuk.dibatalkan',
                $record,
                ['status' => MutasiMasuk::STATUS_MENUNGGU],
                ['status' => MutasiMasuk::STATUS_DIBATALKAN, 'alasan_pembatalan' => $alasan],
                $userId ? (string) $userId : null,
            );

            return $record->fresh(['siswa', 'tahunAjaran']);
        });
    }

    public function unggahSuratPindah(MutasiMasuk $mutasi, UploadedFile $file, ?int $userId = null): MutasiMasuk
    {
        $userId ??= auth()->id();
        $ext = strtolower($file->getClientOriginalExtension() ?: (string) $file->extension());

        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            throw ValidationException::withMessages([
                'fileSuratPindah' => 'Format file harus PDF, JPG, PNG, atau WebP.',
            ]);
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'fileSuratPindah' => 'Ukuran file maksimal 5 MB.',
            ]);
        }

        $oldPath = $mutasi->surat_pindah_path;
        $filename = $mutasi->uuid.'-'.now()->format('YmdHis').'.'.$ext;
        $path = $file->storeAs('private/mutasi-masuk', $filename, 'local');

        $mutasi->update([
            'surat_pindah_path' => $path,
            'surat_pindah_mime' => $file->getMimeType(),
            'surat_pindah_ukuran' => $file->getSize(),
            'updated_by' => $userId,
        ]);

        if ($oldPath && $oldPath !== $path && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        AuditLogger::record(
            'mutasi_masuk.surat_pindah.diunggah',
            $mutasi,
            ['surat_pindah_path' => $oldPath],
            ['surat_pindah_path' => $path, 'ukuran' => $file->getSize()],
            $userId ? (string) $userId : null,
        );

        return $mutasi->fresh();
    }

    public function hapusSuratPindah(MutasiMasuk $mutasi, ?int $userId = null): void
    {
        $userId ??= auth()->id();
        $oldPath = $mutasi->surat_pindah_path;

        if ($oldPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        $mutasi->update([
            'surat_pindah_path' => null,
            'surat_pindah_mime' => null,
            'surat_pindah_ukuran' => null,
            'updated_by' => $userId,
        ]);

        AuditLogger::record(
            'mutasi_masuk.surat_pindah.dihapus',
            $mutasi,
            ['surat_pindah_path' => $oldPath],
            ['surat_pindah_path' => null],
            $userId ? (string) $userId : null,
        );
    }
}
