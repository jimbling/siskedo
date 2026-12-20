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

    /**
     * Label kelas untuk tampilan: snapshot bantuan → rombel aktif → rapor terbaru.
     */
    public function kelasLabel(): string
    {
        $kelas = trim((string) ($this->kelas ?? ''));

        if ($kelas === '') {
            $this->loadMissing('siswa.rombelAktif.kelas');
            $kelas = trim((string) ($this->siswa?->rombelAktif?->kelas?->labelLengkap() ?? ''));
        }

        if ($kelas === '' && $this->siswa_id) {
            $kelas = trim((string) (Rapor::query()
                ->where('siswa_id', $this->siswa_id)
                ->whereNotNull('kelas_id')
                ->orderByDesc('tahun_ajaran_id')
                ->orderByRaw("CASE WHEN semester = 'Genap' THEN 2 ELSE 1 END DESC")
                ->with('kelas:id,nama,kode')
                ->first()?->kelas?->labelLengkap() ?? ''));
        }

        if ($kelas === '') {
            return '-';
        }

        if (preg_match('/^\d{1,2}$/', $kelas) === 1) {
            return 'Kelas ' . (int) $kelas;
        }

        return $kelas;
    }

    /**
     * Normalisasi nilai kelas ("1", "01", "Kelas 1", "I", "1A") ke kunci filter.
     */
    public static function normalizeKelas(mixed $value): ?string
    {
        $teks = strtolower(trim((string) $value));
        if ($teks === '') {
            return null;
        }

        $teks = trim((string) preg_replace('/^kelas\s+/i', '', $teks));

        if (preg_match('/^0*(\d{1,2})(?:\s*[a-z])?$/', $teks, $cocok) === 1) {
            return (string) (int) $cocok[1];
        }

        $romawi = ['i' => 1, 'ii' => 2, 'iii' => 3, 'iv' => 4, 'v' => 5, 'vi' => 6];
        if (isset($romawi[$teks])) {
            return (string) $romawi[$teks];
        }

        return $teks;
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