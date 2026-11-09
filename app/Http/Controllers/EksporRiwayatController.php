<?php

namespace App\Http\Controllers;

use App\Services\RiwayatAntrean;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EksporRiwayatController extends Controller
{
    public function __invoke(RiwayatAntrean $riwayat): StreamedResponse
    {
        $antrean = $riwayat->query()->lazy(500);
        $namaBerkas = 'riwayat-antrean-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($antrean): void {
            $keluaran = fopen('php://output', 'w');

            fputcsv($keluaran, [
                'Tanggal',
                'Nomor',
                'Loket',
                'Status',
                'Waktu Ambil',
                'Waktu Dipanggil',
                'Waktu Selesai',
            ]);

            foreach ($antrean as $baris) {
                fputcsv($keluaran, [
                    $baris->tanggal->format('Y-m-d'),
                    $baris->nomorTampil(),
                    $baris->loket?->nama ?? '',
                    $baris->status->value,
                    $baris->waktu_diambil?->format('Y-m-d H:i:s') ?? '',
                    $baris->waktu_dipanggil?->format('Y-m-d H:i:s') ?? '',
                    $baris->waktu_selesai?->format('Y-m-d H:i:s') ?? '',
                ]);
            }

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
