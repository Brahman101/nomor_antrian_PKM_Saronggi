<?php

namespace App\Exceptions;

use App\Models\Antrean;
use RuntimeException;

class NomorMasihDipanggil extends RuntimeException
{
    public function __construct(public Antrean $antrean)
    {
        parent::__construct("Nomor {$antrean->nomorTampil()} masih dipanggil. Selesaikan atau lewati dulu.");
    }
}
