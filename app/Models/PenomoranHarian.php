<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenomoranHarian extends Model
{
    protected $table = 'penomoran_harian';

    protected $primaryKey = 'tanggal';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'tanggal',
        'nomor_terakhir',
    ];

    protected function casts(): array
    {
        return [
            'nomor_terakhir' => 'integer',
        ];
    }
}
