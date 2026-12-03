<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModaTransportasi extends Model
{
    use HasFactory;

    protected $table = 'moda_transportasi';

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
}