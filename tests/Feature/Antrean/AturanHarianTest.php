<?php

namespace Tests\Feature\Antrean;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Loket;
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
        $loket = Loket::factory()->create();

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        Antrean::factory()->diterbitkanOleh($loket)->create([
            'status' => StatusAntrean::Menunggu,
            'nomor_urut' => 1,
            'waktu_antri' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));

        $this->assertNull($this->service()->nomorBerikutnya($loket));
    }

    public function test_hanya_antrean_hari_ini_yang_dipilih_saat_keduanya_ada(): void
    {
        $loket = Loket::factory()->create();

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        $kemarin = Antrean::factory()->diterbitkanOleh($loket)->create([
            'status' => StatusAntrean::Menunggu,
            'nomor_urut' => 1,
            'waktu_antri' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $hariIni = Antrean::factory()->diterbitkanOleh($loket)->create([
            'status' => StatusAntrean::Menunggu,
            'nomor_urut' => 1,
            'waktu_antri' => now(),
        ]);

        $this->assertTrue($this->service()->nomorBerikutnya($loket)->is($hariIni));
        $this->assertFalse($this->service()->nomorBerikutnya($loket)->is($kemarin));
    }

    public function test_terbitkan_nomor_hari_ini_tetap_benar_meski_ada_data_kemarin(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        Antrean::factory()->create([
            'nomor_urut' => 5,
            'waktu_antri' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $baru = $this->service()->terbitkanNomor();

        $this->assertSame(1, $baru->nomor_urut);
    }

    public function test_sedang_dipanggil_mengabaikan_panggilan_kemarin(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        Antrean::factory()->berstatus(StatusAntrean::Dipanggil)->create([
            'waktu_dipanggil' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));

        $this->assertNull($this->service()->sedangDipanggil());
    }

    public function test_sedang_dipanggil_per_loket_mengabaikan_panggilan_kemarin(): void
    {
        $loket = Loket::factory()->create();

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        Antrean::factory()->untukLoket($loket)->berstatus(StatusAntrean::Dipanggil)->create([
            'waktu_dipanggil' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $hasil = $this->service()->sedangDipanggilPerLoket();

        $this->assertNull($hasil->first()['antrean']);
    }

    public function test_jumlah_menunggu_per_loket_hanya_menghitung_hari_ini(): void
    {
        $loket = Loket::factory()->create();

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        Antrean::factory()->diterbitkanOleh($loket)->create([
            'status' => StatusAntrean::Menunggu,
            'waktu_antri' => now(),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $this->assertSame(0, $this->service()->jumlahMenunggu($loket));

        Antrean::factory()->diterbitkanOleh($loket)->create([
            'status' => StatusAntrean::Menunggu,
            'waktu_antri' => now(),
        ]);

        $this->assertSame(1, $this->service()->jumlahMenunggu($loket));
    }
}
