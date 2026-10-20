<?php

namespace App\Models;

use Database\Factories\PoliFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Poli extends Model
{
    /** @use HasFactory<PoliFactory> */
    use HasFactory;

    protected $table = 'poli';

    protected $fillable = [
        'kode',
        'nama',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function antrean(): HasMany
    {
        return $this->hasMany(Antrean::class);
    }
}
