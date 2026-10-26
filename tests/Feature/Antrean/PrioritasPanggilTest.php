<?php

namespace Tests\Feature\Antrean;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Poli;
use App\Models\User;
use App\Services\AntreanService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class PrioritasPanggilTest extends TestCase
{
    use RefreshDatabase;

    private function service(): AntreanService
    {
        return app(AntreanService::class);
    }

    public function test_panggil_berikutnya_mendahulukan_mjkn(): void
    {
        $poli = Poli::factory()->create(['kode' => 'U', 'aktif' => true]);
        $nonMjkn = Antrean::factory()->nonMjkn()->create([
            'poli_id' => $poli->id,
            'kode' => 'UN-001',
            'nomor_urut' => 1,
            'waktu_antri' => now()->subHour(),
        ]);
        $mjkn = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'kode' => 'UJ-001',
            'nomor_urut' => 1,
            'waktu_antri' => now(),
        ]);
        $this->actingAs(User::factory()->create());

        Volt::test('loket')->call('panggilBerikutnya', $poli->id);

        $this->assertSame(StatusAntrean::Dipanggil, $mjkn->fresh()->status);
        $this->assertSame(1, $mjkn->fresh()->jumlah_panggil);
        $this->assertSame(StatusAntrean::Menunggu, $nonMjkn->fresh()->status);
    }

    public function test_panggil_berikutnya_memakai_non_mjkn_bila_tidak_ada_mjkn(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        $nonMjkn = Antrean::factory()->nonMjkn()->create([
            'poli_id' => $poli->id,
            'waktu_antri' => now(),
        ]);
        $this->actingAs(User::factory()->create());

        Volt::test('loket')->call('panggilBerikutnya', $poli->id);

        $this->assertSame(StatusAntrean::Dipanggil, $nonMjkn->fresh()->status);
    }

    public function test_panggil_berikutnya_pada_poli_kosong_memberi_pesan(): void
    {
        $poli = Poli::factory()->create(['nama' => 'Poli Kosong', 'aktif' => true]);
        $this->actingAs(User::factory()->create());

        Volt::test('loket')
            ->call('panggilBerikutnya', $poli->id)
            ->assertSee('Tidak ada antrean menunggu di Poli Kosong.');

        $this->assertDatabaseCount('antrean', 0);
    }

    public function test_setelah_dipanggil_rekomendasi_bergeser_ke_nomor_berikutnya(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        $pertama = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'kode' => 'UJ-001',
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(5),
        ]);
        $kedua = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'kode' => 'UJ-002',
            'nomor_urut' => 2,
            'waktu_antri' => now(),
        ]);
        $this->actingAs(User::factory()->create());

        Volt::test('loket')->call('panggilBerikutnya', $poli->id);

        $this->assertTrue($this->service()->nomorBerikutnya($poli)->is($kedua));
        $this->assertSame(StatusAntrean::Dipanggil, $pertama->fresh()->status);
    }

    public function test_melanggar_prioritas_untuk_non_mjkn_saat_mjkn_menunggu(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        $nonMjkn = Antrean::factory()->nonMjkn()->create(['poli_id' => $poli->id, 'waktu_antri' => now()->subHour()]);
        $mjkn = Antrean::factory()->create(['poli_id' => $poli->id, 'waktu_antri' => now()]);

        $this->assertTrue($this->service()->melanggarPrioritas($nonMjkn));
        $this->assertFalse($this->service()->melanggarPrioritas($mjkn));
    }

    public function test_melanggar_prioritas_untuk_mjkn_yang_bukan_paling_awal(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        $pertama = Antrean::factory()->create(['poli_id' => $poli->id, 'nomor_urut' => 1, 'waktu_antri' => now()->subMinutes(5)]);
        $kedua = Antrean::factory()->create(['poli_id' => $poli->id, 'nomor_urut' => 2, 'waktu_antri' => now()]);

        $this->assertFalse($this->service()->melanggarPrioritas($pertama));
        $this->assertTrue($this->service()->melanggarPrioritas($kedua));
    }

    public function test_tidak_melanggar_prioritas_bila_hanya_satu_antrean(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        $hanya = Antrean::factory()->nonMjkn()->create(['poli_id' => $poli->id, 'waktu_antri' => now()]);

        $this->assertFalse($this->service()->melanggarPrioritas($hanya));
    }

    public function test_loket_menampilkan_kartu_panggil_berikutnya_per_poli(): void
    {
        $poli = Poli::factory()->create(['kode' => 'U', 'nama' => 'Poli Umum', 'aktif' => true]);
        Antrean::factory()->nonMjkn()->create([
            'poli_id' => $poli->id,
            'kode' => 'UN-003',
            'nomor_urut' => 3,
            'waktu_antri' => now(),
        ]);
        $this->actingAs(User::factory()->create());

        Volt::test('loket')
            ->assertSee('Panggil Berikutnya per Poli')
            ->assertSee('UN-003')
            ->assertSee('Poli Umum');
    }

    public function test_tombol_panggil_baris_yang_melanggar_memuat_konfirmasi(): void
    {
        $poli = Poli::factory()->create(['kode' => 'U', 'nama' => 'Poli Umum', 'aktif' => true]);
        Antrean::factory()->nonMjkn()->create([
            'poli_id' => $poli->id,
            'kode' => 'UN-001',
            'nomor_urut' => 1,
            'waktu_antri' => now()->subHour(),
        ]);
        Antrean::factory()->nonMjkn()->create([
            'poli_id' => $poli->id,
            'kode' => 'UN-002',
            'nomor_urut' => 2,
            'waktu_antri' => now(),
        ]);
        $this->actingAs(User::factory()->create());

        Volt::test('loket')->assertSeeHtml(
            'wire:confirm="Nomor berikutnya untuk Poli Umum adalah UN-001. Tetap panggil UN-002 lebih dulu?"'
        );
    }

    public function test_tombol_panggil_tanpa_konfirmasi_untuk_nomor_rekomendasi(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        Antrean::factory()->nonMjkn()->create([
            'poli_id' => $poli->id,
            'kode' => 'UN-001',
            'waktu_antri' => now(),
        ]);
        $this->actingAs(User::factory()->create());

        Volt::test('loket')->assertDontSeeHtml('wire:confirm');
    }

    public function test_panggil_berikutnya_hanya_untuk_poli_aktif(): void
    {
        $poli = Poli::factory()->create(['aktif' => false]);
        $antrean = Antrean::factory()->nonMjkn()->create(['poli_id' => $poli->id, 'waktu_antri' => now()]);
        $this->actingAs(User::factory()->create());

        try {
            Volt::test('loket')->call('panggilBerikutnya', $poli->id);
        } catch (ModelNotFoundException) {
            $this->assertSame(StatusAntrean::Menunggu, $antrean->fresh()->status);

            return;
        }

        $this->fail('Poli nonaktif seharusnya tidak dapat dipanggil.');
    }
}
