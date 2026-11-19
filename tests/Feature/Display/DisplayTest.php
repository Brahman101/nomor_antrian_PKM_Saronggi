<?php

namespace Tests\Feature\Display;

use App\Enums\StatusAntrean;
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
            ->assertSee('Loket Pendaftaran')
            ->assertDontSee('Nomor Selanjutnya');
    }

    public function test_display_menampilkan_nomor_selanjutnya_saat_ada_antrean_menunggu(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR', 'nama' => 'Loket Pendaftaran']);
        $pertama = Antrean::factory()->create(['nomor_urut' => 1]);
        Antrean::factory()->create(['nomor_urut' => 2]);

        app(AntreanService::class)->panggil($pertama, $loket);

        $this->get('/display')
            ->assertOk()
            ->assertSee('001')
            ->assertSee('Nomor Selanjutnya')
            ->assertSee('002');
    }

    public function test_display_menampilkan_nomor_menunggu_paling_awal(): void
    {
        Antrean::factory()->create([
            'nomor_urut' => 5,
            'waktu_antri' => now()->subMinutes(5),
        ]);
        Antrean::factory()->create([
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinute(),
        ]);

        $this->get('/display')
            ->assertOk()
            ->assertSee('Nomor Selanjutnya')
            ->assertSee('005')
            ->assertDontSee('002');
    }

    public function test_display_tidak_menampilkan_nomor_yang_belum_diterbitkan(): void
    {
        Antrean::factory()->berstatus(StatusAntrean::Selesai)->create(['nomor_urut' => 5]);

        $this->get('/display')
            ->assertOk()
            ->assertDontSee('Nomor Selanjutnya')
            ->assertDontSee('006');
    }

    public function test_display_tampil_tanpa_panggilan_saat_tidak_ada(): void
    {
        Loket::factory()->create(['nama' => 'Loket Pendaftaran']);

        $this->get('/display')
            ->assertOk()
            ->assertSee('Belum ada panggilan')
            ->assertDontSee('Nomor Selanjutnya')
            ->assertDontSee('Loket Pendaftaran');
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

    public function test_display_menampilkan_panel_informasi_umum_secara_statis(): void
    {
        $this->get('/display')
            ->assertOk()
            ->assertSee('Informasi Antrean')
            ->assertSee('Cara Mengambil Nomor')
            ->assertSee('Pasien Umum')
            ->assertSee('Mobile JKN')
            ->assertSee('BPJS Kesehatan')
            ->assertDontSee('NIK')
            ->assertDontSee('prioritas');
    }

    public function test_panel_informasi_tetap_tampil_saat_ada_panggilan(): void
    {
        $loket = Loket::factory()->create(['nama' => 'Loket Pendaftaran']);
        $antrean = Antrean::factory()->create(['nomor_urut' => 1]);

        app(AntreanService::class)->panggil($antrean, $loket);

        $this->get('/display')
            ->assertOk()
            ->assertSee('001')
            ->assertSee('Informasi Antrean')
            ->assertSee('Mobile JKN');
    }
}
