<?php

namespace Tests\Feature\Antrean;

use App\Enums\JenisAntrean;
use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Poli;
use App\Models\User;
use App\Services\AntreanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AturanHarianTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function service(): AntreanService
    {
        return app(AntreanService::class);
    }

    public function test_antrean_menunggu_kemarin_tidak_dipilih_hari_ini(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        Antrean::factory()->create([
            'poli_id' => $poli->id,
            'status' => StatusAntrean::Menunggu,
            'nomor_urut' => 1,
            'waktu_antri' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));

        $this->assertNull($this->service()->nomorBerikutnya($poli));
    }

    public function test_berikutnya_per_poli_tidak_memuat_sisa_kemarin(): void
    {
        $poli = Poli::factory()->create(['kode' => 'P', 'aktif' => true]);

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        $kemarin = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'kode' => 'PN-001',
            'status' => StatusAntrean::Menunggu,
            'nomor_urut' => 1,
            'waktu_antri' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $hariIni = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'kode' => 'PN-001',
            'status' => StatusAntrean::Menunggu,
            'nomor_urut' => 1,
            'waktu_antri' => now(),
        ]);

        $hasil = $this->service()->berikutnyaPerPoli();

        $this->assertTrue($hasil->first()['antrean']->is($hariIni));
        $this->assertFalse($hasil->first()['antrean']->is($kemarin));
    }

    public function test_hanya_antrean_hari_ini_yang_dipilih_saat_keduanya_ada(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        $kemarin = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'status' => StatusAntrean::Menunggu,
            'nomor_urut' => 1,
            'waktu_antri' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $hariIni = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'status' => StatusAntrean::Menunggu,
            'nomor_urut' => 1,
            'waktu_antri' => now(),
        ]);

        $this->assertTrue($this->service()->nomorBerikutnya($poli)->is($hariIni));
        $this->assertFalse($this->service()->nomorBerikutnya($poli)->is($kemarin));
    }

    public function test_terbitkan_nomor_hari_ini_tetap_benar_meski_ada_data_kemarin(): void
    {
        $poli = Poli::factory()->create(['kode' => 'U', 'aktif' => true]);

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        Antrean::factory()->create([
            'poli_id' => $poli->id,
            'jenis' => JenisAntrean::MJKN,
            'kode' => 'UJ-005',
            'nomor_urut' => 5,
            'waktu_antri' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $baru = $this->service()->terbitkanNomor($poli, JenisAntrean::MJKN);

        $this->assertSame(1, $baru->nomor_urut);
        $this->assertSame('UJ-001', $baru->kode);
    }

    public function test_sedang_dipanggil_mengabaikan_panggilan_kemarin(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        Antrean::factory()->berstatus(StatusAntrean::Dipanggil)->create([
            'poli_id' => $poli->id,
            'kode' => 'UJ-001',
            'waktu_dipanggil' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));

        $this->assertNull($this->service()->sedangDipanggil());
    }

    public function test_display_tidak_menampilkan_sisa_kemarin(): void
    {
        $poli = Poli::factory()->create(['kode' => 'P', 'nama' => 'Poli Sisa', 'aktif' => true]);

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        Antrean::factory()->create([
            'poli_id' => $poli->id,
            'kode' => 'PN-999',
            'status' => StatusAntrean::Menunggu,
            'waktu_antri' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));

        $this->get(route('display'))->assertOk()->assertDontSee('PN-999');
    }
}
