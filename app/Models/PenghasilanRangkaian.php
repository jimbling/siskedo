<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenghasilanRangkaian extends Model
{
    use HasFactory;

    protected $table = 'penghasilan_rangkaian';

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