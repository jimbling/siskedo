<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiswaProgramBantuan extends Model
{
    use HasFactory, HasUuidRouteKey;

    protected $table = 'siswa_program_bantuan';

    protected $fillable = [
        'uuid',
        'siswa_id',
        'program_bantuan_id',
        'tahun_terima',
        'besaran_dana',
        'status',
        'nisn',
        'tahap',
        'tahap_keterangan',
        'sudah_diambil',
        'sudah_dicetak',
        'layak_pip',
        'kelas',
        'no_rekening',
        'nama_rekening',
        'nama_ayah',
        'nama_ibu',
        'status_cair',
        'no_kip',
        'no_kks',
        'no_kps',
        'virtual_acc',
        'nama_kartu',
        'nomor_sk',
        'tanggal_sk',
        'file_surat_keterangan',
        'semester_id',
        'keterangan_pencairan',
        'confirmation_text',
        'nama_pengusul',
    ];

    protected $casts = [
        'uuid' => 'string',
        'besaran_dana' => 'decimal:2',
        'layak_pip' => 'boolean',
        'sudah_diambil' => 'boolean',
        'sudah_dicetak' => 'boolean',
        'tanggal_sk' => 'date',
    ];

    public $timestamps = true;

    /**
     * Nominasi = tahap_keterangan mengandung kata "Nominasi" (case-insensitive).
     * Dipakai untuk membedakan jalur surat (aktivasi rekening SimPel PIP).
     */
    public function isNominasi(): bool
    {
        return str_contains(mb_strtolower((string) ($this->tahap_keterangan ?? '')), 'nominasi');
    }

    // --- Relations ---

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function programBantuan(): BelongsTo
    {
        return $this->belongsTo(ProgramBantuan::class, 'program_bantuan_id');
    }
}