<?php

namespace App\Services;

use App\Models\Loket;
use Illuminate\Support\Facades\Log;

class SuaraAntrean
{
    /**
     * @return list<string>
     */
    public function naskah(int $nomorUrut, Loket $loket): array
    {
        $direktori = trim((string) config('antrean.suara.direktori', 'suara'), '/');
        $berkas = [
            'frasa/nomor-antrean.mp3',
        ];

        foreach (str_split(str_pad((string) $nomorUrut, 3, '0', STR_PAD_LEFT)) as $digit) {
            $berkas[] = "angka/{$digit}.mp3";
        }

        $berkas[] = 'frasa/silahkan-menuju.mp3';
        $berkas[] = 'kata/loket.mp3';

        $namaLoket = config('antrean.suara.peta_loket.'.strtoupper($loket->kode));

        if (is_string($namaLoket) && $namaLoket !== '') {
            $berkas[] = "kata/{$namaLoket}.mp3";
        } else {
            Log::warning('Nama suara loket belum dipetakan.', [
                'loket_id' => $loket->id,
                'kode' => $loket->kode,
            ]);
        }

        $naskah = [];

        foreach ($berkas as $path) {
            if (! $this->tersedia($direktori, $path)) {
                Log::warning('Berkas suara tidak ditemukan atau kosong.', [
                    'berkas' => "{$direktori}/{$path}",
                ]);

                continue;
            }

            $naskah[] = asset("{$direktori}/{$path}");
        }

        return $naskah;
    }

    private function tersedia(string $direktori, string $path): bool
    {
        $berkas = public_path("{$direktori}/{$path}");

        return is_file($berkas) && filesize($berkas) > 0;
    }
}
