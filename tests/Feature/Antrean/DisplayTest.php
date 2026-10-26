<?php

namespace Tests\Feature\Antrean;

use App\Enums\JenisAntrean;
use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Poli;
use App\Services\AntreanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_display_dapat_diakses_tanpa_login(): void
    {
        $this->get(route('display'))->assertOk();
    }

    public function test_display_menampilkan_nomor_sedang_dipanggil(): void
    {
        $poli = Poli::factory()->create(['kode' => 'U', 'nama' => 'Poli Umum', 'aktif' => true]);
        Antrean::factory()->berstatus(StatusAntrean::Dipanggil)->create([
            'poli_id' => $poli->id,
            'kode' => 'UJ-005',
            'waktu_dipanggil' => now(),
        ]);

        $this->get(route('display'))->assertOk()->assertSee('UJ-005');
    }

    public function test_display_menampilkan_nomor_dipanggil_terbaru(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        Antrean::factory()->berstatus(StatusAntrean::Dipanggil)->create([
            'poli_id' => $poli->id,
            'kode' => 'UJ-001',
            'waktu_dipanggil' => now()->subMinutes(5),
            'nomor_urut' => 1,
        ]);
        Antrean::factory()->berstatus(StatusAntrean::Dipanggil)->create([
            'poli_id' => $poli->id,
            'kode' => 'UJ-002',
            'waktu_dipanggil' => now(),
            'nomor_urut' => 2,
        ]);

        $this->assertSame('UJ-002', app(AntreanService::class)->sedangDipanggil()->kode);
    }

    public function test_display_tidak_menampilkan_antrean_menunggu_sebagai_sedang_dipanggil(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        Antrean::factory()->create([
            'poli_id' => $poli->id,
            'kode' => 'UJ-009',
            'status' => StatusAntrean::Menunggu,
        ]);

        $this->assertNull(app(AntreanService::class)->sedangDipanggil());
    }

    public function test_display_memuat_polling(): void
    {
        $this->get(route('display'))
            ->assertOk()
            ->assertSee('wire:poll.', false);
    }

    public function test_interval_polling_mengikuti_pengaturan(): void
    {
        config(['antrean.poll_detik' => 5]);

        $this->get(route('display'))->assertSee('wire:poll.5s', false);
    }

    public function test_display_menampilkan_indikator_koneksi_terputus(): void
    {
        $this->get(route('display'))->assertSee('Koneksi terputus');
    }

    public function test_berikutnya_per_poli_memisah_tiap_poli_dan_mengikuti_br1(): void
    {
        $umum = Poli::factory()->create(['kode' => 'U', 'aktif' => true]);
        $gigi = Poli::factory()->create(['kode' => 'G', 'aktif' => true]);

        Antrean::factory()->nonMjkn()->create([
            'poli_id' => $umum->id,
            'kode' => 'UN-001',
            'waktu_antri' => now()->subMinutes(10),
        ]);
        $mjknUmum = Antrean::factory()->create([
            'poli_id' => $umum->id,
            'kode' => 'UJ-001',
            'waktu_antri' => now()->subMinutes(5),
            'nomor_urut' => 2,
        ]);
        $gigiMenunggu = Antrean::factory()->nonMjkn()->create([
            'poli_id' => $gigi->id,
            'kode' => 'GN-001',
            'waktu_antri' => now(),
        ]);

        $hasil = app(AntreanService::class)->berikutnyaPerPoli();

        $this->assertCount(2, $hasil);

        $perPoli = $hasil->keyBy(fn ($item) => $item['poli']->kode);
        $this->assertTrue($perPoli['U']['antrean']->is($mjknUmum));
        $this->assertTrue($perPoli['G']['antrean']->is($gigiMenunggu));
    }

    public function test_poli_nonaktif_tidak_muncul_di_berikutnya_per_poli(): void
    {
        Poli::factory()->create(['kode' => 'U', 'aktif' => true]);
        Poli::factory()->create(['kode' => 'X', 'aktif' => false]);

        $hasil = app(AntreanService::class)->berikutnyaPerPoli();

        $this->assertCount(1, $hasil);
        $this->assertSame('U', $hasil->first()['poli']->kode);
    }

    public function test_display_tanpa_antrean_tetap_ok(): void
    {
        Poli::factory()->create(['aktif' => true]);

        $this->get(route('display'))->assertOk()->assertSee('Belum ada panggilan');
    }
}
