<?php

namespace Tests\Feature\Display;

use App\Models\Antrean;
use App\Models\Loket;
use App\Services\AntreanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_display_dapat_diakses_tanpa_login(): void
    {
        $this->get('/display')
            ->assertOk()
            ->assertSee('Belum ada panggilan');
    }

    public function test_display_menampilkan_panggilan_terakhir(): void
    {
        $loket = Loket::factory()->create(['nama' => 'Loket Pendaftaran']);
        $antrean = Antrean::factory()->create(['nomor_urut' => 1]);

        app(AntreanService::class)->panggil($antrean, $loket);

        $this->get('/display')
            ->assertOk()
            ->assertSee('001')
            ->assertSee('Loket Pendaftaran');
    }

    public function test_display_menampilkan_status_terakhir_tiap_loket_aktif(): void
    {
        $loketA = Loket::factory()->create(['kode' => 'DAFTAR', 'nama' => 'Loket Pendaftaran']);
        $loketB = Loket::factory()->create(['kode' => 'ADUAN', 'nama' => 'Loket Pengaduan']);
        $a = Antrean::factory()->create(['nomor_urut' => 1]);
        $b = Antrean::factory()->create(['nomor_urut' => 2]);

        app(AntreanService::class)->panggil($a, $loketA);
        app(AntreanService::class)->panggil($b, $loketB);

        $this->get('/display')
            ->assertOk()
            ->assertSee('002')
            ->assertSee('001')
            ->assertSee('Loket Pendaftaran')
            ->assertSee('Loket Pengaduan');
    }

    public function test_display_tampil_tanpa_panggilan_saat_tidak_ada(): void
    {
        Loket::factory()->create(['nama' => 'Loket Pendaftaran']);

        $this->get('/display')
            ->assertOk()
            ->assertSee('Belum ada panggilan')
            ->assertSee('Loket Pendaftaran');
    }

    public function test_display_menampilkan_nomor_tiga_digit(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->create(['nomor_urut' => 5]);

        app(AntreanService::class)->panggil($antrean, $loket);

        $this->get('/display')
            ->assertOk()
            ->assertSee('005');
    }

    public function test_display_tidak_menampilkan_panggilan_kemarin(): void
    {
        $loket = Loket::factory()->create(['nama' => 'Loket Pendaftaran']);
        $antrean = Antrean::factory()->create([
            'tanggal' => now()->subDay()->toDateString(),
            'nomor_urut' => 1,
        ]);

        app(AntreanService::class)->panggil($antrean, $loket);

        $this->get('/display')
            ->assertOk()
            ->assertSee('Belum ada panggilan');
    }
}
