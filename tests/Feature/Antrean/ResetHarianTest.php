<?php

namespace Tests\Feature\Antrean;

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
        $service = app(AntreanService::class);

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        $hariPertama = $service->terbitkanNomor();

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $hariKedua = $service->terbitkanNomor();

        $this->assertSame(1, $hariPertama->nomor_urut);
        $this->assertSame(1, $hariKedua->nomor_urut);
        $this->assertTrue($hariPertama->tanggal->isSameDay('2026-10-20'));
        $this->assertTrue($hariKedua->tanggal->isSameDay('2026-10-21'));
        $this->assertDatabaseCount('antrean', 2);
        $this->assertDatabaseCount('penomoran_harian', 2);
    }

    public function test_nomor_hari_sebelumnya_tidak_mengganggu_penghitung_hari_ini(): void
    {
        $service = app(AntreanService::class);

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        $service->terbitkanNomor();
        $service->terbitkanNomor();

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $antrean = $service->terbitkanNomor();

        $this->assertSame(1, $antrean->nomor_urut);
    }

    public function test_penghitung_global_direset_per_tanggal(): void
    {
        $service = app(AntreanService::class);

        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00'));
        $service->terbitkanNomor();
        $service->terbitkanNomor();
        $service->terbitkanNomor();

        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00'));
        $pertama = $service->terbitkanNomor();
        $kedua = $service->terbitkanNomor();

        $this->assertSame(1, $pertama->nomor_urut);
        $this->assertSame(2, $kedua->nomor_urut);
    }
}
