<?php

namespace Tests\Feature;

use App\Models\Loket;
use Database\Seeders\DataAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataAwalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_dua_loket_pendaftaran(): void
    {
        (new DataAwalSeeder())->run();

        $this->assertDatabaseHas('loket', [
            'kode' => 'DAFTAR',
            'nama' => 'Loket Pendaftaran 1',
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('loket', [
            'kode' => 'DAFTAR2',
            'nama' => 'Loket Pendaftaran 2',
            'aktif' => true,
        ]);
        $this->assertSame(2, Loket::query()->count());
    }

    public function test_seeder_dapat_dijalankan_ulang_tanpa_duplikat(): void
    {
        (new DataAwalSeeder())->run();
        (new DataAwalSeeder())->run();

        $this->assertSame(2, Loket::query()->count());
    }
}
