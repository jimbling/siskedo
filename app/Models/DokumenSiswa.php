<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenSiswa extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'dokumen_siswa';

    /**
     * Daftar jenis dokumen yang dikenal sistem.
     * Tambahkan entri baru di sini (tanpa perlu migrasi karena kolom jenis = string).
     */
    public const JENIS = [
        'akta_kelahiran' => 'Akta Kelahiran',
        'kk' => 'Kartu Keluarga',
        'ijazah' => 'Ijazah',
        'skhun' => 'SKHUN / Transkrip Nilai',
        'skl' => 'Surat Keterangan Lulus (SKL)',
        'kt' => 'Surat Keterangan',
        'surat_permohonan_pindah' => 'Surat Permohonan Pindah',
        'surat_keterangan_pindah' => 'Surat Keterangan Pindah',
        'surat_penerimaan_sekolah' => 'Surat Penerimaan Sekolah',
        'rapor' => 'Rapor',
        'surat_pendukung' => 'Surat Pendukung',
        'lain' => 'Lain-lain',
    ];

    /**
     * Dokumen yang wajib dilengkapi setiap siswa.
     */
    public const JENIS_WAJIB = ['akta_kelahiran', 'kk'];

    /**
     * Dokumen wajib tambahan untuk peserta didik non-aktif berdasarkan tipe.
     *
     * @return list<string>
     */
    public static function wajibNonaktif(string $tipe): array
    {
        $dasar = self::JENIS_WAJIB;

        return match ($tipe) {
            'lulus' => [...$dasar, 'ijazah'],
            'pindah' => [...$dasar, 'surat_permohonan_pindah', 'surat_keterangan_pindah'],
            'keluar' => $dasar,
            default => $dasar,
        };
    }

    protected $fillable = [
        'siswa_id',
        'jenis',
        'nomor',
        'tanggal_terbit',
        'file_path',
        'mime',
        'ukuran',
        'catatan',
        'uploaded_by',
        'is_verified',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'tanggal_terbit' => 'date',
        'is_verified' => 'boolean',
        'ukuran' => 'integer',
        'verified_at' => 'datetime',
    ];

    public $timestamps = true;

    // Relations

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Accessors

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? ucfirst(str_replace('_', ' ', (string) $this->jenis));
    }

    public function getStatusVerifikasiAttribute(): string
    {
        return $this->is_verified ? 'Sudah diverifikasi' : 'Belum diverifikasi';
    }
}