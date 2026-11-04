<?php

namespace Database\Seeders;

use App\Models\Loket;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin Puskesmas',
            'email' => 'admin@example.com',
        ]);

        User::factory()->penerima()->create([
            'name' => 'Petugas Penerima Tamu',
            'email' => 'penerima@example.com',
        ]);

        Loket::query()->orderBy('kode')->each(function (Loket $loket) {
            User::factory()->petugas($loket)->create([
                'name' => 'Petugas Loket '.$loket->kode,
                'email' => 'loket'.strtolower($loket->kode).'@example.com',
            ]);
        });
    }
}
