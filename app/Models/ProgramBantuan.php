<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgramBantuan extends Model
{
    use HasFactory;

    protected $table = 'program_bantuan';

    protected $fillable = [
        'kode',
        'label',
        'alias',
        'keterangan',
        'jenis_bantuan',
        'ketentuan_pendaftaran',
        'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public $timestamps = false;
}