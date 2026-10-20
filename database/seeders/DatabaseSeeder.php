<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Pengaturan::create([
            'kunci' => 'format_kode',
            'nilai' => '{poli}{jenis}-{urut:3}',
            'deskripsi' => 'Format kode nomor antrean, contoh UJ-003',
        ]);

        Pengaturan::create([
            'kunci' => 'batas_panggil_ulang',
            'nilai' => '2',
            'deskripsi' => 'Jumlah panggilan sebelum status menjadi dilewati',
        ]);

        Poli::create(['kode' => 'U', 'nama' => 'Poli Umum', 'aktif' => true]);
        Poli::create(['kode' => 'G', 'nama' => 'Poli Gigi', 'aktif' => true]);

        User::factory()->admin()->create([
            'name' => 'Admin Puskesmas',
            'email' => 'admin@example.com',
        ]);

        User::factory()->create([
            'name' => 'Petugas Loket',
            'email' => 'petugas@example.com',
        ]);
    }
}
