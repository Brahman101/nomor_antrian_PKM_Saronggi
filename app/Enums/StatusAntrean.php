<?php

namespace App\Enums;

enum StatusAntrean: string
{
    case Menunggu = 'menunggu';
    case Dipanggil = 'dipanggil';
    case Selesai = 'selesai';
    case Dilewati = 'dilewati';
}
