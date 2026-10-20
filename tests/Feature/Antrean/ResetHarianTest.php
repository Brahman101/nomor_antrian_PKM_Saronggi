<?php

namespace Tests\Feature\Antrean;

use App\Enums\JenisAntrean;
use App\Models\Poli;
use App\Services\AntreanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResetHarianTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_nomor_kembali_ke_satu_pada_hari_berikutnya(): void
    {
        $poli = Poli::factory()->create(['kode' => 'U']);
        $service = app(AntreanService::class);

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        $hariPertama = $service->terbitkanNomor($poli, JenisAntrean::MJKN);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $hariKedua = $service->terbitkanNomor($poli, JenisAntrean::MJKN);

        $this->assertSame('UJ-001', $hariPertama->kode);
        $this->assertSame('UJ-001', $hariKedua->kode);
        $this->assertSame(1, $hariKedua->nomor_urut);
        $this->assertTrue($hariPertama->tanggal->isSameDay('2026-10-20'));
        $this->assertTrue($hariKedua->tanggal->isSameDay('2026-10-21'));
        $this->assertDatabaseCount('antrean', 2);
    }

    public function test_nomor_hari_sebelumnya_tidak_mengganggu_penghitung_hari_ini(): void
    {
        $poli = Poli::factory()->create(['kode' => 'U']);
        $service = app(AntreanService::class);

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        $service->terbitkanNomor($poli, JenisAntrean::MJKN);
        $service->terbitkanNomor($poli, JenisAntrean::MJKN);

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $antrean = $service->terbitkanNomor($poli, JenisAntrean::MJKN);

        $this->assertSame(1, $antrean->nomor_urut);
    }
}
