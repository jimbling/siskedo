<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class KebutuhanKhusus extends Model
{
    use HasFactory;

    protected $table = 'kebutuhan_khusus';

    protected $fillable = [
        'kode',
        'label',
        'alias',
        'keterangan',
        'sort',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    public $timestamps = false;

    // Pivot ke siswa sudah didefinisikan di Siswa::kebutuhanKhusus()
}