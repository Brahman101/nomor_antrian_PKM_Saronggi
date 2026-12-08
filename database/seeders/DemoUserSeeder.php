<?php

namespace Database\Seeders;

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

        User::factory()->create([
            'name' => 'Petugas Loket',
            'email' => 'petugas@example.com',
        ]);
    }
}
