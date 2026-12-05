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
}
