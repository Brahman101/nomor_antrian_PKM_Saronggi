<?php

namespace Tests\Feature\Antrean;

use App\Enums\JenisAntrean;
use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class LoketTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_loket_dapat_dibuka_oleh_petugas(): void
    {
        $petugas = User::factory()->create();

        $this->actingAs($petugas)->get(route('loket'))->assertOk();
    }

    public function test_terbitkan_nomor_dari_loket_menyimpan_antrean(): void
    {
        $poli = Poli::factory()->create(['kode' => 'U', 'aktif' => true]);
        $this->actingAs(User::factory()->create());

        Volt::test('loket')
            ->set('poli_id', $poli->id)
            ->set('jenis', 'mjkn')
            ->call('terbitkan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('antrean', [
            'poli_id' => $poli->id,
            'jenis' => 'mjkn',
            'kode' => 'UJ-001',
            'status' => 'menunggu',
        ]);
    }

    public function test_dropdown_hanya_menampilkan_poli_aktif(): void
    {
        Poli::factory()->create(['kode' => 'U', 'nama' => 'Poli Aktif', 'aktif' => true]);
        Poli::factory()->create(['kode' => 'X', 'nama' => 'Poli Nonaktif', 'aktif' => false]);
        $this->actingAs(User::factory()->create());

        Volt::test('loket')
            ->assertSee('Poli Aktif')
            ->assertDontSee('Poli Nonaktif');
    }

    public function test_jenis_tidak_valid_ditolak(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        $this->actingAs(User::factory()->create());

        Volt::test('loket')
            ->set('poli_id', $poli->id)
            ->set('jenis', 'aneh')
            ->call('terbitkan')
            ->assertHasErrors(['jenis']);
    }

    public function test_kembalikan_antrean_dilewati_menjadi_menunggu(): void
    {
        $antrean = Antrean::factory()->berstatus(StatusAntrean::Dilewati)->create([
            'waktu_antri' => now()->subHour(),
        ]);
        $this->actingAs(User::factory()->create());

        Volt::test('loket')->call('kembalikan', $antrean->id);

        $segar = $antrean->fresh();
        $this->assertSame(StatusAntrean::Menunggu, $segar->status);
        $this->assertTrue($segar->waktu_antri->greaterThan(now()->subMinute()));
    }

    public function test_kembalikan_hanya_berlaku_untuk_status_dilewati(): void
    {
        $antrean = Antrean::factory()->berstatus(StatusAntrean::Dipanggil)->create();
        $this->actingAs(User::factory()->create());

        Volt::test('loket')->call('kembalikan', $antrean->id);

        $this->assertSame(StatusAntrean::Dipanggil, $antrean->fresh()->status);
    }

    public function test_nomor_dikembalikan_masuk_ke_daftar_tunggu_poli_berikutnya(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        $dilewati = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'jenis' => JenisAntrean::MJKN,
            'nomor_urut' => 1,
            'status' => StatusAntrean::Dilewati,
            'waktu_antri' => now()->subHour(),
        ]);
        $berikutnya = Antrean::factory()->create([
            'poli_id' => $poli->id,
            'jenis' => JenisAntrean::MJKN,
            'nomor_urut' => 2,
            'status' => StatusAntrean::Menunggu,
            'waktu_antri' => now()->subMinutes(30),
        ]);

        app(\App\Services\AntreanService::class)->kembalikanKeAntrean($dilewati);

        $this->assertTrue(
            app(\App\Services\AntreanService::class)->nomorBerikutnya($poli)->is($berikutnya),
            'Nomor yang dikembalikan harus berada di belakang nomor menunggu lain.'
        );
    }
}
