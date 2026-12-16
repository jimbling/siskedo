<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SchoolIdentity extends Model
{
    protected $table = 'school_identity';

    protected $fillable = [
        'nama_satuan_pendidikan',
        'alamat',
        'npsn',
        'email',
        'no_telp',
        'kop_path',
        'logo_path',
        'nama_kepala_sekolah',
        'nip_kepala_sekolah',
        'pangkat_golongan_kepala_sekolah',
        'dusun',
        'kelurahan',
        'kecamatan',
        'kabupaten',
        'provinsi',
        'kode_pos',
        'favicon_path',
    ];

    /**
     * Ambil (atau buat) record identitas sekolah tunggal.
     */
    public static function instance(): self
    {
        return static::query()->firstOrCreate([], [
            'nama_satuan_pendidikan' => 'SD Negeri Kedungrejo',
        ]);
    }

    public function kopExists(): bool
    {
        return ! empty($this->kop_path) && Storage::disk('local')->exists($this->kop_path);
    }

    public function logoExists(): bool
    {
        return ! empty($this->logo_path) && Storage::disk('local')->exists($this->logo_path);
    }

    public function faviconExists(): bool
    {
        return ! empty($this->favicon_path) && Storage::disk('local')->exists($this->favicon_path);
    }

    /**
     * Alamat lengkap dari komponen wilayah, fallback ke kolom alamat lama.
     */
    public function alamatLengkap(): string
    {
        $wilayah = array_filter([
            trim((string) $this->dusun),
            trim((string) $this->kelurahan),
            trim((string) $this->kecamatan),
            trim((string) $this->kabupaten),
            trim((string) $this->provinsi),
            trim((string) $this->kode_pos),
        ], fn ($v) => $v !== '');

        return $wilayah !== [] ? implode(', ', $wilayah) : trim((string) $this->alamat);
    }

    /**
     * Alamat wilayah untuk baris "Alamat" pada surat (dusun s.d. kabupaten).
     */
    public function alamatWilayah(): string
    {
        $wilayah = array_filter([
            trim((string) $this->dusun),
            trim((string) $this->kelurahan),
            trim((string) $this->kecamatan),
            trim((string) $this->kabupaten),
        ], fn ($v) => $v !== '');

        return $wilayah !== [] ? implode(', ', $wilayah) : trim((string) $this->alamat);
    }

    /**
     * Unit kerja kepala sekolah pada surat, mis. "SD Negeri Kedungrejo Kapanewon Pengasih".
     */
    public function unitKerja(): string
    {
        $nama = trim((string) $this->nama_satuan_pendidikan);
        $kecamatan = trim((string) $this->kecamatan);

        return $kecamatan !== '' ? trim($nama.' Kapanewon '.$kecamatan) : $nama;
    }

    public function tempatTtd(): string
    {
        return trim((string) $this->kecamatan);
    }

    /**
     * Daftar label field identitas sekolah yang belum lengkap untuk surat rekomendasi.
     *
     * @return list<string>
     */
    public function kurangUntukSuratRekomendasi(): array
    {
        $fields = [
            'nama_satuan_pendidikan' => 'Nama Satuan Pendidikan',
            'npsn' => 'NPSN',
            'nama_kepala_sekolah' => 'Nama Kepala Sekolah',
            'nip_kepala_sekolah' => 'NIP Kepala Sekolah',
            'pangkat_golongan_kepala_sekolah' => 'Pangkat/Gol. Ru Kepala Sekolah',
            'kecamatan' => 'Kecamatan',
            'kabupaten' => 'Kabupaten/Kota',
            'provinsi' => 'Provinsi',
        ];

        $kurang = [];
        foreach ($fields as $field => $label) {
            if (trim((string) $this->{$field}) === '') {
                $kurang[] = $label;
            }
        }

        if ($this->alamatWilayah() === '') {
            $kurang[] = 'Alamat (Dusun/Kalurahan/Kecamatan)';
        }

        return $kurang;
    }
}
