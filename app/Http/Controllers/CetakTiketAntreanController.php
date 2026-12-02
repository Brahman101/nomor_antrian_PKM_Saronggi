<?php

namespace App\Http\Controllers;

use App\Models\Antrean;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CetakTiketAntreanController extends Controller
{
    public function __invoke(Request $request, Antrean $antrean): View
    {
        $pengguna = $request->user();

        $bolehMencetak = $pengguna->adalahAdmin()
            || (
                $pengguna->adalahPetugas()
                && $pengguna->loket_id !== null
                && $antrean->diterbitkan_oleh_loket_id === $pengguna->loket_id
            );

        abort_unless($bolehMencetak, 403);

        $antrean->loadMissing('penerbit');

        return view('antrean.tiket', ['antrean' => $antrean]);
    }
}
