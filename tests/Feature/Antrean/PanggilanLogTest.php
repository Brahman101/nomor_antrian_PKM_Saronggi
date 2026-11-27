<?php

namespace Tests\Feature\Antrean;

use App\Enums\JenisPanggilan;
use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Loket;
use App\Services\AntreanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanggilanLogTest extends TestCase
{
    use RefreshDatabase;

    private function service(): AntreanService
    {
        return app(AntreanService::class);
    }

    public function test_panggil_mencatat_log_panggilan(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->create([
            'nomor_urut' => 7,
            'jumlah_panggil' => 0,
        ]);

        $hasil = $this->service()->panggil($antrean, $loket);
        $log = $hasil->panggilan()->sole();

        $this->assertSame($antrean->id, $log->antrean_id);
        $this->assertSame($loket->id, $log->loket_id);
        $this->assertSame(7, $log->nomor_urut);
        $this->assertSame(1, $log->jumlah_panggil);
        $this->assertSame(JenisPanggilan::Panggil, $log->jenis);
        $this->assertNotNull($log->waktu);
        $this->assertDatabaseCount('panggilan', 1);
    }

    public function test_panggil_berikutnya_mencatat_log_panggilan(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->diterbitkanOleh($loket)->create(['nomor_urut' => 3]);

        $hasil = $this->service()->panggilBerikutnya($loket);

        $this->assertNotNull($hasil);
        $this->assertDatabaseHas('panggilan', [
            'antrean_id' => $antrean->id,
            'loket_id' => $loket->id,
            'nomor_urut' => 3,
            'jumlah_panggil' => 1,
            'jenis' => JenisPanggilan::Panggil->value,
        ]);
    }

    public function test_panggil_ulang_di_bawah_batas_mencatat_log_panggil_ulang(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->untukLoket($loket)->berstatus(StatusAntrean::Dipanggil)->create([
            'nomor_urut' => 8,
            'jumlah_panggil' => 1,
        ]);

        $this->service()->panggilUlang($antrean);

        $this->assertDatabaseHas('panggilan', [
            'antrean_id' => $antrean->id,
            'loket_id' => $loket->id,
            'nomor_urut' => 8,
            'jumlah_panggil' => 2,
            'jenis' => JenisPanggilan::PanggilUlang->value,
        ]);
    }

    public function test_panggil_ulang_melewati_batas_tidak_mencatat_log(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->untukLoket($loket)->berstatus(StatusAntrean::Dipanggil)->create([
            'jumlah_panggil' => 2,
        ]);

        $hasil = $this->service()->panggilUlang($antrean);

        $this->assertSame(StatusAntrean::Dilewati, $hasil->status);
        $this->assertDatabaseCount('panggilan', 0);
    }

    public function test_lewati_tidak_mencatat_log(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->untukLoket($loket)->create();

        $this->service()->lewati($antrean);

        $this->assertDatabaseCount('panggilan', 0);
    }

    public function test_selesaikan_tidak_mencatat_log(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->untukLoket($loket)->berstatus(StatusAntrean::Dipanggil)->create();

        $this->service()->selesaikan($antrean);

        $this->assertDatabaseCount('panggilan', 0);
    }

    public function test_kembalikan_ke_antrean_tidak_mencatat_log(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->untukLoket($loket)->berstatus(StatusAntrean::Dilewati)->create();

        $this->service()->kembalikanKeAntrean($antrean);

        $this->assertDatabaseCount('panggilan', 0);
    }
}
