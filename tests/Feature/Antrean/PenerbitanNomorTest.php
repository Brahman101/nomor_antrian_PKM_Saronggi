<?php

namespace Tests\Feature\Antrean;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Loket;
use App\Services\AntreanService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenerbitanNomorTest extends TestCase
{
    use RefreshDatabase;

    public function test_nomor_urut_mulai_dari_satu_tanpa_loket(): void
    {
        $antrean = app(AntreanService::class)->terbitkanNomor();

        $this->assertSame(1, $antrean->nomor_urut);
        $this->assertSame('001', $antrean->nomorTampil());
        $this->assertNull($antrean->loket_id);
        $this->assertSame(StatusAntrean::Menunggu, $antrean->status);
        $this->assertNotNull($antrean->waktu_antri);
        $this->assertNotNull($antrean->waktu_diambil);
        $this->assertDatabaseHas('penomoran_harian', [
            'tanggal' => now()->toDateString(),
            'nomor_terakhir' => 1,
        ]);
    }

    public function test_penomoran_global_berurutan(): void
    {
        $service = app(AntreanService::class);

        $pertama = $service->terbitkanNomor();
        $kedua = $service->terbitkanNomor();
        $ketiga = $service->terbitkanNomor();

        $this->assertSame([1, 2, 3], [
            $pertama->nomor_urut,
            $kedua->nomor_urut,
            $ketiga->nomor_urut,
        ]);
        $this->assertNull($pertama->loket_id);
        $this->assertNull($kedua->loket_id);
        $this->assertNull($ketiga->loket_id);
        $this->assertDatabaseHas('penomoran_harian', [
            'tanggal' => now()->toDateString(),
            'nomor_terakhir' => 3,
        ]);
    }

    public function test_batas_unik_mencegah_nomor_ganda_pada_tanggal_yang_sama(): void
    {
        $dasar = [
            'loket_id' => null,
            'tanggal' => now()->toDateString(),
            'nomor_urut' => 1,
        ];
        Antrean::factory()->create($dasar);

        $this->expectException(QueryException::class);

        Antrean::factory()->create($dasar);
    }

    public function test_nomor_yang_sama_boleh_terbit_pada_tanggal_berbeda(): void
    {
        Antrean::factory()->create([
            'tanggal' => now()->subDay()->toDateString(),
            'nomor_urut' => 1,
        ]);
        Antrean::factory()->create([
            'tanggal' => now()->toDateString(),
            'nomor_urut' => 1,
        ]);

        $this->assertDatabaseCount('antrean', 2);
    }

    public function test_loket_penerbit_tersimpan_saat_nomor_diterbitkan(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR2', 'nama' => 'Loket Pendaftaran 2']);

        $antrean = app(AntreanService::class)->terbitkanNomor($loket);

        $this->assertSame($loket->id, $antrean->diterbitkan_oleh_loket_id);
        $this->assertTrue($antrean->penerbit->is($loket));
        $this->assertNull($antrean->loket_id);
    }
}
