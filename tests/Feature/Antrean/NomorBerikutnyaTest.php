<?php

namespace Tests\Feature\Antrean;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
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

    public function test_yang_dipilih_adalah_antrean_menunggu_paling_awal(): void
    {
        $service = $this->service();

        $kedua = Antrean::factory()->create([
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinutes(5),
        ]);
        $pertama = Antrean::factory()->create([
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(10),
        ]);

        $this->assertTrue($service->nomorBerikutnya()->is($pertama));

        $pertama->update(['status' => StatusAntrean::Dipanggil]);
        $this->assertTrue($service->nomorBerikutnya()->is($kedua));
    }

    public function test_antrean_yang_sudah_dipanggil_selesai_atau_dilewati_tidak_dipilih(): void
    {
        foreach ([StatusAntrean::Dipanggil, StatusAntrean::Selesai, StatusAntrean::Dilewati] as $index => $status) {
            Antrean::factory()->berstatus($status)->create([
                'nomor_urut' => $index + 1,
                'waktu_antri' => now()->subMinutes(10),
            ]);
        }

        $this->assertNull($this->service()->nomorBerikutnya());
    }

    public function test_antrean_global_dipilih_tanpa_parameter_loket(): void
    {
        $pertama = Antrean::factory()->create([
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(10),
        ]);
        Antrean::factory()->create([
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinutes(5),
        ]);

        $this->assertTrue($this->service()->nomorBerikutnya()->is($pertama));
    }

    public function test_urutan_tetap_fifo_meski_nomor_urut_tidak_berurutan(): void
    {
        $nomorLima = Antrean::factory()->create([
            'nomor_urut' => 5,
            'waktu_antri' => now()->subMinutes(10),
        ]);
        Antrean::factory()->create([
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(1),
        ]);

        $this->assertTrue($this->service()->nomorBerikutnya()->is($nomorLima));
    }

    public function test_jika_waktu_antri_sama_yang_id_lebih_kecil_dipilih(): void
    {
        $waktu = now()->subMinutes(5);

        $pertama = Antrean::factory()->create([
            'nomor_urut' => 2,
            'waktu_antri' => $waktu,
        ]);
        Antrean::factory()->create([
            'nomor_urut' => 1,
            'waktu_antri' => $waktu,
        ]);

        $this->assertTrue($this->service()->nomorBerikutnya()->is($pertama));
    }
}
