<?php

namespace App\Models;

use App\Enums\StatusAntrean;
use Database\Factories\AntreanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Antrean extends Model
{
    /** @use HasFactory<AntreanFactory> */
    use HasFactory;

    protected $table = 'antrean';

    protected $fillable = [
        'loket_id',
        'diterbitkan_oleh_loket_id',
        'tanggal',
        'nomor_urut',
        'status',
        'jumlah_panggil',
        'waktu_antri',
        'waktu_diambil',
        'waktu_dipanggil',
        'waktu_selesai',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusAntrean::class,
            'diterbitkan_oleh_loket_id' => 'integer',
            'tanggal' => 'date',
            'nomor_urut' => 'integer',
            'jumlah_panggil' => 'integer',
            'waktu_antri' => 'datetime',
            'waktu_diambil' => 'datetime',
            'waktu_dipanggil' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    public function loket(): BelongsTo
    {
        return $this->belongsTo(Loket::class);
    }

    public function penerbit(): BelongsTo
    {
        return $this->belongsTo(Loket::class, 'diterbitkan_oleh_loket_id');
    }

    public function panggilan(): HasMany
    {
        return $this->hasMany(Panggilan::class);
    }

    public function nomorTampil(): string
    {
        return str_pad((string) $this->nomor_urut, 3, '0', STR_PAD_LEFT);
    }
}
