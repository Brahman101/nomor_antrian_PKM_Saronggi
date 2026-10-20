<?php

namespace Tests\Feature\Antrean;

use App\Enums\JenisAntrean;
use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Pengaturan;
use App\Models\Poli;
use App\Services\AntreanService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenerbitanNomorTest extends TestCase
{
    use RefreshDatabase;

    public function test_nomor_urut_mulai_dari_satu_dan_kode_sesuai_format(): void
    {
        $poli = Poli::factory()->create(['kode' => 'U']);

        $antrean = app(AntreanService::class)->terbitkanNomor($poli, JenisAntrean::MJKN);

        $this->assertSame(1, $antrean->nomor_urut);
        $this->assertSame('UJ-001', $antrean->kode);
        $this->assertSame(StatusAntrean::Menunggu, $antrean->status);
        $this->assertNotNull($antrean->waktu_antri);
        $this->assertNotNull($antrean->waktu_diambil);
    }

    public function test_penomoran_terpisah_per_poli_dan_jenis(): void
    {
        $umum = Poli::factory()->create(['kode' => 'U']);
        $gigi = Poli::factory()->create(['kode' => 'G']);
        $service = app(AntreanService::class);

        $uj1 = $service->terbitkanNomor($umum, JenisAntrean::MJKN);
        $un1 = $service->terbitkanNomor($umum, JenisAntrean::NonMjkn);
        $gj1 = $service->terbitkanNomor($gigi, JenisAntrean::MJKN);
        $uj2 = $service->terbitkanNomor($umum, JenisAntrean::MJKN);

        $this->assertSame('UJ-001', $uj1->kode);
        $this->assertSame('UN-001', $un1->kode);
        $this->assertSame('GJ-001', $gj1->kode);
        $this->assertSame('UJ-002', $uj2->kode);
    }

    public function test_format_kode_dapat_diatur_lewat_pengaturan(): void
    {
        Pengaturan::create([
            'kunci' => 'format_kode',
            'nilai' => '{poli}/{jenis}/{urut:4}',
        ]);
        $poli = Poli::factory()->create(['kode' => 'U']);

        $antrean = app(AntreanService::class)->terbitkanNomor($poli, JenisAntrean::MJKN);

        $this->assertSame('U/J/0001', $antrean->kode);
    }

    public function test_nomor_urut_naik_satu_per_penerbitan(): void
    {
        $poli = Poli::factory()->create(['kode' => 'U']);
        $service = app(AntreanService::class);

        $service->terbitkanNomor($poli, JenisAntrean::MJKN);
        $service->terbitkanNomor($poli, JenisAntrean::MJKN);
        $ketiga = $service->terbitkanNomor($poli, JenisAntrean::MJKN);

        $this->assertSame(3, $ketiga->nomor_urut);
        $this->assertSame('UJ-003', $ketiga->kode);
    }

    public function test_batas_unik_mencegah_nomor_ganda_pada_poli_dan_jenis_dan_tanggal_yang_sama(): void
    {
        $poli = Poli::factory()->create();
        $dasar = [
            'poli_id' => $poli->id,
            'jenis' => JenisAntrean::MJKN,
            'tanggal' => now()->toDateString(),
            'nomor_urut' => 1,
        ];
        Antrean::factory()->create($dasar);

        $this->expectException(QueryException::class);

        Antrean::factory()->create($dasar + ['kode' => 'XX-001']);
    }
}
