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
            ->assertSee('Belum ada panggilan')
            ->assertSee('Klik sekali untuk mengaktifkan suara.');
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
            ->assertSee('Nomor Selanjutnya')
            ->assertSee('Tidak ada antrean');
    }

    public function test_display_menampilkan_nomor_selanjutnya_saat_ada_antrean_menunggu(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR', 'nama' => 'Loket Pendaftaran']);
        $loketDua = Loket::factory()->create(['kode' => 'DAFTAR2', 'nama' => 'Loket Pendaftaran 2']);
        $pertama = Antrean::factory()->diterbitkanOleh($loket)->create(['nomor_urut' => 1]);
        Antrean::factory()->diterbitkanOleh($loketDua)->create(['nomor_urut' => 2]);

        app(AntreanService::class)->panggil($pertama, $loket);

        $this->get('/display')
            ->assertOk()
            ->assertSee('001')
            ->assertSee('Nomor Selanjutnya')
            ->assertSee('Loket Pendaftaran 2')
            ->assertSee('002')
            ->assertSee('Tidak ada antrean');
    }

    public function test_display_menampilkan_nomor_menunggu_terkecil(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR']);
        Antrean::factory()->diterbitkanOleh($loket)->create([
            'nomor_urut' => 5,
            'waktu_antri' => now()->subMinutes(5),
        ]);
        Antrean::factory()->diterbitkanOleh($loket)->create([
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinute(),
        ]);

        $this->get('/display')
            ->assertOk()
            ->assertSee('Nomor Selanjutnya')
            ->assertSee('002')
            ->assertDontSee('005');
    }

    public function test_display_menampilkan_dua_kartu_satu_per_loket(): void
    {
        $loketSatu = Loket::factory()->create(['kode' => 'DAFTAR', 'nama' => 'Loket Pendaftaran 1']);
        $loketDua = Loket::factory()->create(['kode' => 'DAFTAR2', 'nama' => 'Loket Pendaftaran 2']);
        Antrean::factory()->diterbitkanOleh($loketSatu)->create(['nomor_urut' => 2]);
        Antrean::factory()->diterbitkanOleh($loketDua)->create(['nomor_urut' => 3]);

        $this->get('/display')
            ->assertOk()
            ->assertSee('Loket Pendaftaran 1')
            ->assertSee('002')
            ->assertSee('Loket Pendaftaran 2')
            ->assertSee('003');
    }

    public function test_display_tidak_menampilkan_nomor_yang_belum_diterbitkan(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR']);
        Antrean::factory()->diterbitkanOleh($loket)->berstatus(StatusAntrean::Selesai)->create(['nomor_urut' => 5]);

        $this->get('/display')
            ->assertOk()
            ->assertSee('Nomor Selanjutnya')
            ->assertSee('Tidak ada antrean')
            ->assertDontSee('005')
            ->assertDontSee('006');
    }

    public function test_display_tampil_tanpa_panggilan_saat_tidak_ada(): void
    {
        Loket::factory()->create(['nama' => 'Loket Pendaftaran']);

        $this->get('/display')
            ->assertOk()
            ->assertSee('Belum ada panggilan')
            ->assertDontSee('Sedang Dipanggil')
            ->assertSee('Nomor Selanjutnya')
            ->assertSee('Tidak ada antrean');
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
            ->assertDontSee('Informasi Antrean')
            ->assertDontSee('>Puskesmas Saronggi</p>', false)
            ->assertSee('Cara Mengambil Nomor')
            ->assertSee('Pasien Non-MJKN')
            ->assertSee('Mobile JKN')
            ->assertSeeInOrder(['Nomor Selanjutnya', 'Cara Mengambil Nomor', 'Pasien Non-MJKN', 'Mobile JKN'])
            ->assertSee('flex w-full flex-1 flex-col items-center justify-center', false)
            ->assertDontSee('relative flex flex-col items-center justify-center border-b', false)
            ->assertSee('Pasien MJKN cukup memperlihatkan hasil pendaftaran pada aplikasi Mobile JKN kepada petugas.')
            ->assertDontSee('NIK')
            ->assertDontSee('prioritas');
    }

    public function test_panel_informasi_tetap_tampil_saat_ada_panggilan(): void
    {
        $penerbit = Loket::factory()->create(['kode' => 'DAFTAR2', 'nama' => 'Loket Penerbit Rahasia']);
        $loket = Loket::factory()->create(['nama' => 'Loket Pendaftaran']);
        $antrean = Antrean::factory()->create([
            'nomor_urut' => 1,
            'diterbitkan_oleh_loket_id' => $penerbit->id,
        ]);

        app(AntreanService::class)->panggil($antrean, $loket);

        $this->get('/display')
            ->assertOk()
            ->assertSee('001')
            ->assertDontSee('Informasi Antrean')
            ->assertSee('Mobile JKN')
            ->assertSeeInOrder(['Sedang Dipanggil', '001', 'Nomor Selanjutnya', 'Cara Mengambil Nomor', 'Pasien Non-MJKN', 'Mobile JKN'])
            ->assertDontSee('Diterbitkan di');
    }
}
