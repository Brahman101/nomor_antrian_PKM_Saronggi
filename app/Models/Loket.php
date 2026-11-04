<?php

namespace App\Models;

use Database\Factories\LoketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loket extends Model
{
    /** @use HasFactory<LoketFactory> */
    use HasFactory;

    protected $table = 'loket';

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

    public function panggilan(): HasMany
    {
        return $this->hasMany(Panggilan::class);
    }

    public function pengguna(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
