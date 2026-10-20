<?php

namespace App\Models;

use App\Enums\JenisAntrean;
use App\Enums\StatusAntrean;
use Database\Factories\AntreanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Antrean extends Model
{
    /** @use HasFactory<AntreanFactory> */
    use HasFactory;

    protected $table = 'antrean';

    protected $fillable = [
        'poli_id',
        'jenis',
        'tanggal',
        'nomor_urut',
        'kode',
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
            'jenis' => JenisAntrean::class,
            'status' => StatusAntrean::class,
            'tanggal' => 'date',
            'nomor_urut' => 'integer',
            'jumlah_panggil' => 'integer',
            'waktu_antri' => 'datetime',
            'waktu_diambil' => 'datetime',
            'waktu_dipanggil' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    public function poli(): BelongsTo
    {
        return $this->belongsTo(Poli::class);
    }
}
