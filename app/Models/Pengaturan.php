<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
        'deskripsi',
    ];

    public static function nilai(string $kunci, string $default = ''): string
    {
        $tersimpan = static::query()->where('kunci', $kunci)->value('nilai');

        return $tersimpan ?? $default;
    }
}
