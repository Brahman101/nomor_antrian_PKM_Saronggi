<?php

namespace Tests\Feature\Antrean;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Pengaturan;
use App\Models\Poli;
use App\Models\User;
use App\Services\AntreanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanggilanAntreanTest extends TestCase
{
    use RefreshDatabase;

    private function service(): AntreanService
    {
        return app(AntreanService::class);
    }

    public function test_panggil_menambah_jumlah_panggil_dan_status_dipanggil(): void
    {
        $antrean = Antrean::factory()->create(['jumlah_panggil' => 0]);

        $hasil = $this->service()->panggil($antrean);

        $this->assertSame(StatusAntrean::Dipanggil, $hasil->status);
        $this->assertSame(1, $hasil->jumlah_panggil);
        $this->assertNotNull($hasil->waktu_dipanggil);
    }

    public function test_panggil_ulang_di_bawah_batas_tetap_dipanggil(): void
    {
        $antrean = Antrean::factory()->berstatus(StatusAntrean::Dipanggil)->create([
            'jumlah_panggil' => 1,
        ]);

        $hasil = $this->service()->panggilUlang($antrean);

        $this->assertSame(StatusAntrean::Dipanggil, $hasil->status);
        $this->assertSame(2, $hasil->jumlah_panggil);
    }

    public function test_panggil_ulang_melewati_batas_menjadi_dilewati(): void
    {
        $antrean = Antrean::factory()->berstatus(StatusAntrean::Dipanggil)->create([
            'jumlah_panggil' => 2,
        ]);

        $hasil = $this->service()->panggilUlang($antrean);

        $this->assertSame(StatusAntrean::Dilewati, $hasil->status);
    }

    public function test_batas_panggil_ulang_mengikuti_pengaturan(): void
    {
        Pengaturan::create(['kunci' => 'batas_panggil_ulang', 'nilai' => '3']);
        $antrean = Antrean::factory()->berstatus(StatusAntrean::Dipanggil)->create([
            'jumlah_panggil' => 2,
        ]);

        $hasil = $this->service()->panggilUlang($antrean);

        $this->assertSame(StatusAntrean::Dipanggil, $hasil->status);
        $this->assertSame(3, $hasil->jumlah_panggil);
    }

    public function test_selesaikan_mengubah_status_dan_waktu_selesai(): void
    {
        $antrean = Antrean::factory()->berstatus(StatusAntrean::Dipanggil)->create();

        $hasil = $this->service()->selesaikan($antrean);

        $this->assertSame(StatusAntrean::Selesai, $hasil->status);
        $this->assertNotNull($hasil->waktu_selesai);
    }

    public function test_lewati_langsung_mengubah_status(): void
    {
        $antrean = Antrean::factory()->create();

        $hasil = $this->service()->lewati($antrean);

        $this->assertSame(StatusAntrean::Dilewati, $hasil->status);
    }

    public function test_tombol_aksi_loket_bekerja_lewat_komponen(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        $this->actingAs(User::factory()->create());
        $antrean = Antrean::factory()->create(['poli_id' => $poli->id]);

        \Livewire\Volt\Volt::test('loket')->call('panggil', $antrean->id);
        $this->assertSame(StatusAntrean::Dipanggil, $antrean->fresh()->status);

        \Livewire\Volt\Volt::test('loket')->call('selesai', $antrean->id);
        $this->assertSame(StatusAntrean::Selesai, $antrean->fresh()->status);
    }

    public function test_lewati_lewat_komponen_masuk_daftar_dilewati(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        $this->actingAs(User::factory()->create());
        $antrean = Antrean::factory()->create(['poli_id' => $poli->id]);

        \Livewire\Volt\Volt::test('loket')->call('lewati', $antrean->id);

        $this->assertSame(StatusAntrean::Dilewati, $antrean->fresh()->status);
    }
}
