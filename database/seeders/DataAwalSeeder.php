<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use App\Models\Poli;
use Illuminate\Database\Seeder;

class DataAwalSeeder extends Seeder
{
    public function run(): void
    {
        Pengaturan::query()->firstOrCreate(
            ['kunci' => 'format_kode'],
            [
                'nilai' => '{poli}{jenis}-{urut:3}',
                'deskripsi' => 'Format kode nomor antrean, contoh UN-003',
            ],
        );

        Pengaturan::query()->firstOrCreate(
            ['kunci' => 'batas_panggil_ulang'],
            [
                'nilai' => '2',
                'deskripsi' => 'Jumlah panggilan sebelum status menjadi dilewati',
            ],
        );

        Poli::query()->firstOrCreate(
            ['kode' => 'U'],
            ['nama' => 'Poli Umum', 'aktif' => true],
        );

        Poli::query()->firstOrCreate(
            ['kode' => 'G'],
            ['nama' => 'Poli Gigi', 'aktif' => true],
        );
    }
}
