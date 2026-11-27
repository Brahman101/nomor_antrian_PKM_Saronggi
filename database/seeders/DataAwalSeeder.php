<?php

namespace Database\Seeders;

use App\Models\Loket;
use App\Models\Pengaturan;
use Illuminate\Database\Seeder;

class DataAwalSeeder extends Seeder
{
    public function run(): void
    {
        Pengaturan::firstOrCreate(
            ['kunci' => 'batas_panggil_ulang'],
            [
                'nilai' => '2',
                'deskripsi' => 'Jumlah panggilan sebelum status menjadi dilewati',
            ],
        );

        foreach ([
            ['kode' => 'DAFTAR', 'nama' => 'Loket Pendaftaran 1'],
            ['kode' => 'DAFTAR2', 'nama' => 'Loket Pendaftaran 2'],
        ] as $dataLoket) {
            Loket::firstOrCreate(
                ['kode' => $dataLoket['kode']],
                ['nama' => $dataLoket['nama'], 'aktif' => true],
            );
        }
    }
}
