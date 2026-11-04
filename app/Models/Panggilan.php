<?php

namespace App\Models;

use App\Enums\JenisPanggilan;
use Database\Factories\PanggilanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Panggilan extends Model
{
    /** @use HasFactory<PanggilanFactory> */
    use HasFactory;

    protected $table = 'panggilan';

    public $timestamps = false;

    protected $fillable = [
        'antrean_id',
        'loket_id',
        'nomor_urut',
        'jumlah_panggil',
        'jenis',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'nomor_urut' => 'integer',
            'jumlah_panggil' => 'integer',
            'jenis' => JenisPanggilan::class,
            'waktu' => 'datetime',
        ];
    }

    public function antrean(): BelongsTo
    {
        return $this->belongsTo(Antrean::class);
    }

    public function loket(): BelongsTo
    {
        return $this->belongsTo(Loket::class);
    }
}
