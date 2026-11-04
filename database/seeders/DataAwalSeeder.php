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

        Loket::firstOrCreate(
            ['kode' => 'DAFTAR'],
            ['nama' => 'Loket Pendaftaran', 'aktif' => true],
        );

        Loket::firstOrCreate(
            ['kode' => 'ADUAN'],
            ['nama' => 'Loket Pengaduan', 'aktif' => true],
        );
    }
}
