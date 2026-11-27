<?php

namespace Tests\Feature\Antrean;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Loket;
use App\Services\AntreanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NomorBerikutnyaTest extends TestCase
{
    use RefreshDatabase;

    private function service(): AntreanService
    {
        return app(AntreanService::class);
    }

    public function test_yang_dipilih_adalah_nomor_urut_terkecil_di_loket_penerbit(): void
    {
        $loket = Loket::factory()->create();
        $kedua = Antrean::factory()->diterbitkanOleh($loket)->create([
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinutes(10),
        ]);
        $pertama = Antrean::factory()->diterbitkanOleh($loket)->create([
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(5),
        ]);

        $this->assertTrue($this->service()->nomorBerikutnya($loket)->is($pertama));

        $pertama->update(['status' => StatusAntrean::Dipanggil]);

        $this->assertTrue($this->service()->nomorBerikutnya($loket)->is($kedua));
    }

    public function test_antrean_yang_sudah_dipanggil_selesa_atau_dilewati_tidak_dipilih(): void
    {
        $loket = Loket::factory()->create();

        foreach ([StatusAntrean::Dipanggil, StatusAntrean::Selesai, StatusAntrean::Dilewati] as $index => $status) {
            Antrean::factory()->diterbitkanOleh($loket)->berstatus($status)->create([
                'nomor_urut' => $index + 1,
            ]);
        }

        $this->assertNull($this->service()->nomorBerikutnya($loket));
    }

    public function test_antrean_loket_lain_tidak_dipilih(): void
    {
        $loketSatu = Loket::factory()->create(['kode' => 'DAFTAR']);
        $loketDua = Loket::factory()->create(['kode' => 'DAFTAR2']);

        $milikSatu = Antrean::factory()->diterbitkanOleh($loketSatu)->create([
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinutes(10),
        ]);
        $milikDua = Antrean::factory()->diterbitkanOleh($loketDua)->create([
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(5),
        ]);

        $this->assertTrue($this->service()->nomorBerikutnya($loketSatu)->is($milikSatu));
        $this->assertTrue($this->service()->nomorBerikutnya($loketDua)->is($milikDua));
    }

    public function test_urutan_memakai_nomor_urut_bukan_waktu_antri(): void
    {
        $loket = Loket::factory()->create();

        Antrean::factory()->diterbitkanOleh($loket)->create([
            'nomor_urut' => 5,
            'waktu_antri' => now()->subMinutes(10),
        ]);
        $nomorSatu = Antrean::factory()->diterbitkanOleh($loket)->create([
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinute(),
        ]);

        $this->assertTrue($this->service()->nomorBerikutnya($loket)->is($nomorSatu));
    }

    public function test_nomor_menunggu_dan_jumlah_dihitung_per_loket(): void
    {
        $loketSatu = Loket::factory()->create(['kode' => 'DAFTAR']);
        $loketDua = Loket::factory()->create(['kode' => 'DAFTAR2']);

        $pertamaSatu = Antrean::factory()->diterbitkanOleh($loketSatu)->create(['nomor_urut' => 2]);
        Antrean::factory()->diterbitkanOleh($loketSatu)->create(['nomor_urut' => 4]);
        Antrean::factory()->diterbitkanOleh($loketDua)->create(['nomor_urut' => 3]);

        $this->assertSame(2, $this->service()->jumlahMenunggu($loketSatu));
        $this->assertSame(1, $this->service()->jumlahMenunggu($loketDua));

        $kartu = $this->service()->nomorMenungguPerLoket();

        $this->assertTrue($kartu->firstWhere('loket.id', $loketSatu->id)['antrean']->is($pertamaSatu));
        $this->assertNotNull($kartu->firstWhere('loket.id', $loketDua->id)['antrean']);
    }
}
