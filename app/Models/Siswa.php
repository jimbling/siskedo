<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

use App\Models\Concerns\HasUuidRouteKey;

class Siswa extends Model
{
    use HasFactory;
    use HasUuidRouteKey;
    use SoftDeletes;

    protected $table = 'siswa';

    protected $fillable = [
        'nipd',
        'nisn',
        'nis',
        'nama_lengkap',
        'nama_panggilan',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'no_registrasi_akta_lahir',
        'nik',
        'no_kk',
        'agama_id',
        'kewarganegaraan',
        'nama_negara',
        'alamat_jalan',
        'rt',
        'rw',
        'nama_dusun',
        'kelurahan',
        'kecamatan',
        'kode_pos',
        'lintang',
        'bujur',
        'tempat_tinggal_id',
        'moda_transportasi_id',
        'telepon_rumah',
        'no_hp',
        'email',
        'jarak_rumah_ke_sekolah',
        'waktu_tempuh_jam',
        'waktu_tempuh_menit',
        'jumlah_saudara_kandung',
        'anak_ke_berapa',
        'penerima_kip',
        'nomor_kip',
        'nama_di_kip',
        'penerima_kps',
        'no_kps',
        'nomor_kks',
        'layak_pip',
        'alasan_layak_pip_id',
        'alasan_menolak_pip',
        'jenis_pendaftaran',
        'tahun_masuk',
        'tanggal_masuk',
        'sekolah_asal',
        'no_seri_ijazah',
        'status',
        'catatan',
        'foto_path',
    ];

    protected $casts = [
        'penerima_kip' => 'boolean',
        'penerima_kps' => 'boolean',
        'layak_pip' => 'boolean',
        'waktu_tempuh_jam' => 'integer',
        'waktu_tempuh_menit' => 'integer',
        'anak_ke_berapa' => 'integer',
        'jumlah_saudara_kandung' => 'integer',
        'tanggal_lahir' => 'date',
        'tanggal_masuk' => 'date',
        'lintang' => 'float',
        'bujur' => 'float',
        'jarak_rumah_ke_sekolah' => 'float',
        'nik' => 'encrypted',
        'no_kk' => 'encrypted',
    ];

    public $timestamps = true;

    // --- Boot: hitung hash NIK & No KK untuk pencarian / cek duplikat ---
    // UUID generation + route key disediakan oleh trait HasUuidRouteKey.
    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $model->nik_hash = ! empty($model->nik) ? hash('sha256', $model->nik) : null;
            $model->no_kk_hash = ! empty($model->no_kk) ? hash('sha256', $model->no_kk) : null;
        });
    }

    // --- Relations ---

    public function agama(): BelongsTo
    {
        return $this->belongsTo(Agama::class, 'agama_id');
    }

    public function tempatTinggal(): BelongsTo
    {
        return $this->belongsTo(TempatTinggal::class, 'tempat_tinggal_id');
    }

    public function modaTransportasi(): BelongsTo
    {
        return $this->belongsTo(ModaTransportasi::class, 'moda_transportasi_id');
    }

    public function alasanLayakPip(): BelongsTo
    {
        return $this->belongsTo(AlasanLayakPip::class, 'alasan_layak_pip_id');
    }

    public function orangTuaWali(): HasMany
    {
        return $this->hasMany(OrangTuaWali::class, 'siswa_id')->orderBy('hubungan');
    }

    public function pengukuranPeriodik(): HasMany
    {
        return $this->hasMany(PengukuranPeriodik::class, 'siswa_id')->latest('tanggal_periode');
    }

    /**
     * Riwayat kesehatan terakhir (satu record terbaru saja).
     */
    public function kesehatanTerakhir(): HasOne
    {
        return $this->hasOne(PengukuranPeriodik::class, 'siswa_id')->latestOfMany();
    }

    /**
     * Semua riwayat kesehatan siswa (termasuk lama yang belum punya semester/tahun).
     */
    public function riwayatKesehatan()
    {
        return $this->hasMany(PengukuranPeriodik::class, 'siswa_id')
            ->latest('tanggal_periode');
    }

    public function prestasi(): HasMany
    {
        return $this->hasMany(Prestasi::class, 'siswa_id')->latest('tahun');
    }

    public function beasiswa(): HasMany
    {
        return $this->hasMany(Beasiswa::class, 'siswa_id')->latest('tahun_mulai');
    }

    public function kesejahteraan(): HasMany
    {
        return $this->hasMany(Kesejahteraan::class, 'siswa_id');
    }

    public function rekeningBank(): HasOne
    {
        return $this->hasOne(RekeningBank::class, 'siswa_id');
    }

    public function kebutuhanKhusus(): BelongsToMany
    {
        return $this->belongsToMany(
            KebutuhanKhusus::class,
            'siswa_kebutuhan_khusus',
            'siswa_id',
            'kebutuhan_khusus_id'
        );
    }

    public function dokumenSiswa(): HasMany
    {
        return $this->hasMany(DokumenSiswa::class, 'siswa_id');
    }

    public function fotoSiswa(): HasMany
    {
        return $this->hasMany(FotoSiswa::class, 'siswa_id');
    }

    public function fotoMasuk(): HasOne
    {
        return $this->hasOne(FotoSiswa::class, 'siswa_id')->where('jenis', FotoSiswa::JENIS_MASUK);
    }

    public function fotoLulus(): HasOne
    {
        return $this->hasOne(FotoSiswa::class, 'siswa_id')->where('jenis', FotoSiswa::JENIS_LULUS);
    }

    /**
     * Foto utama untuk avatar/thumbnail: prioritas foto lulus, lalu foto masuk.
     * Fallback kolom lama `foto_path` ditangani oleh `hasFoto()`.
     */
    public function getFotoUtamaAttribute(): ?FotoSiswa
    {
        if ($this->relationLoaded('fotoSiswa')) {
            return $this->fotoSiswa->firstWhere('jenis', FotoSiswa::JENIS_LULUS)
                ?? $this->fotoSiswa->firstWhere('jenis', FotoSiswa::JENIS_MASUK);
        }

        return $this->fotoSiswa()
            ->orderByRaw("CASE WHEN jenis = ? THEN 0 ELSE 1 END", [FotoSiswa::JENIS_LULUS])
            ->first();
    }

    public function hasFoto(): bool
    {
        return $this->fotoUtama !== null || ! empty($this->foto_path);
    }

    public function programBantuan(): HasMany
    {
        // Hubungan menuju program bantuan via pivot siswa_program_bantuan
        // (jenis: PIP, BSM, SiabazKu, dan lainnya).
        return $this->hasMany(SiswaProgramBantuan::class, 'siswa_id')
            ->with('programBantuan')
            ->orderByDesc('tahun_terima');
    }

    public function rombelRiwayat(): HasMany
    {
        return $this->hasMany(SiswaRombel::class, 'siswa_id')
            ->with(['kelas', 'tahunAjaran'])
            ->orderByDesc('tahun_ajaran_id')
            ->orderByDesc('id');
    }

    public function mutasiMasuk(): HasOne
    {
        return $this->hasOne(MutasiMasuk::class, 'siswa_id');
    }

    public function rombelAktif()
    {
        return $this->hasOne(SiswaRombel::class, 'siswa_id')
            ->where('status', SiswaRombel::STATUS_AKTIF)
            ->latestOfMany('id');
    }

    public function rapor(): HasMany
    {
        return $this->hasMany(Rapor::class, 'siswa_id')
            ->with(['tahunAjaran', 'kelas', 'nilai.mataPelajaran', 'ekstrakurikuler'])
            ->orderByDesc('tahun_ajaran_id')
            ->orderByRaw("CASE WHEN semester = 'Genap' THEN 2 ELSE 1 END DESC");
    }

    // --- Scopes ---

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    public function scopeCari($query, string $kueri)
    {
        return $query->where(function ($q) use ($kueri) {
            $q->where('nama_lengkap', 'like', "%{$kueri}%")
                ->orWhere('nisn', 'like', "%{$kueri}%")
                ->orWhere('nipd', 'like', "%{$kueri}%")
                ->orWhere('alamat_jalan', 'like', "%{$kueri}%")
                ->orWhere('no_hp', 'like', "%{$kueri}%")
                ->orWhere('nik_hash', hash('sha256', $kueri))
                ->orWhere('no_kk_hash', hash('sha256', $kueri));
        });
    }

    /**
     * Tahun angkatan siswa: 4 digit pertama `tahun_masuk`
     * (mis. "2026/2027" => "2026"), atau tahun dari `tanggal_masuk`.
     */
    public function tahunAngkatan(): ?string
    {
        if (is_string($this->tahun_masuk) && preg_match('/^\s*(\d{4})/', $this->tahun_masuk, $cocok)) {
            return $cocok[1];
        }

        return $this->tanggal_masuk?->format('Y');
    }

    /**
     * Tampilkan NIK termasker: **********1234
     */
    public function nikMasked(): string
    {
        if (empty($this->nik)) {
            return '-';
        }

        return str_repeat('*', max(0, strlen($this->nik) - 4)).substr($this->nik, -4);
    }

    /**
     * Tampilkan No KK termasker: **********1234
     */
    public function noKkMasked(): string
    {
        if (empty($this->no_kk)) {
            return '-';
        }

        return str_repeat('*', max(0, strlen($this->no_kk) - 4)).substr($this->no_kk, -4);
    }
}