<?php

namespace App\Services;

use App\Models\Antrean;
use Illuminate\Database\Eloquent\Builder;

class RiwayatAntrean
{
    /**
     * @return Builder<Antrean>
     */
    public function query(): Builder
    {
        return Antrean::query()
            ->with('loket')
            ->orderByDesc('tanggal')
            ->orderByDesc('nomor_urut')
            ->orderByDesc('id');
    }
}
