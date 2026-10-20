<?php

namespace Tests\Feature\Antrean;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Poli;
use App\Services\AntreanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NomorBerikutnyaTest extends TestCase
{
    use RefreshDatabase;

    public function test_urutan_panggil_mjkn_mjkn_lalu_non_mjkn(): void
    {
        $poli = Poli::factory()->create();
        $service = app(AntreanService::class);

        $nonMjkn = Antrean::factory()->nonMjkn()->create([
            'poli_id' => $poli->id,
            'waktu_antri' => now()->subMinutes(10),
        ]);
        $mjkn1 = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(5),
        ]);
        $mjkn2 = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinutes(1),
        ]);

        $this->assertTrue($service->nomorBerikutnya($poli)->is($mjkn1));

        $mjkn1->update(['status' => StatusAntrean::Selesai]);
        $this->assertTrue($service->nomorBerikutnya($poli)->is($mjkn2));

        $mjkn2->update(['status' => StatusAntrean::Dipanggil]);
        $this->assertTrue($service->nomorBerikutnya($poli)->is($nonMjkn));
    }

    public function test_tanpa_mjkn_menunggu_non_mjkn_dipanggil(): void
    {
        $poli = Poli::factory()->create();
        $nonMjkn = Antrean::factory()->nonMjkn()->create(['poli_id' => $poli->id]);

        $berikutnya = app(AntreanService::class)->nomorBerikutnya($poli);

        $this->assertTrue($berikutnya->is($nonMjkn));
    }

    public function test_antrean_berstatus_dilewati_tidak_ikut_dipilih(): void
    {
        $poli = Poli::factory()->create();
        $service = app(AntreanService::class);

        $dilewati = Antrean::factory()->berstatus(StatusAntrean::Dilewati)->create([
            'poli_id' => $poli->id,
            'waktu_antri' => now()->subMinutes(10),
        ]);
        $menunggu = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'nomor_urut' => 2,
            'waktu_antri' => now(),
        ]);

        $berikutnya = $service->nomorBerikutnya($poli);

        $this->assertFalse($berikutnya->is($dilewati));
        $this->assertTrue($berikutnya->is($menunggu));
    }

    public function test_yang_dipilih_adalah_antrean_menunggu_paling_awal(): void
    {
        $poli = Poli::factory()->create();
        $service = app(AntreanService::class);

        $kedua = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinutes(5),
        ]);
        $pertama = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(10),
        ]);

        $this->assertTrue($service->nomorBerikutnya($poli)->is($pertama));

        $pertama->update(['status' => StatusAntrean::Dipanggil]);
        $this->assertTrue($service->nomorBerikutnya($poli)->is($kedua));
    }

    public function test_antrean_poli_lain_tidak_terpengaruh(): void
    {
        $poliA = Poli::factory()->create();
        $poliB = Poli::factory()->create();
        $service = app(AntreanService::class);

        $antreanB = Antrean::factory()->create(['poli_id' => $poliB->id]);

        $this->assertNull($service->nomorBerikutnya($poliA));
        $this->assertTrue($service->nomorBerikutnya($poliB)->is($antreanB));
    }
}
