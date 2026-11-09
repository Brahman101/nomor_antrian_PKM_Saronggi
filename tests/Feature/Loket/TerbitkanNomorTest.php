<?php

namespace Tests\Feature\Loket;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Loket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class TerbitkanNomorTest extends TestCase
{
    use RefreshDatabase;

    private function petugas(bool $loketAktif = true): User
    {
        $loket = Loket::factory()->create([
            'kode' => 'DAFTAR',
            'nama' => 'Loket Pendaftaran',
            'aktif' => $loketAktif,
        ]);

        return User::factory()->petugas($loket)->create();
    }

    public function test_petugas_dapat_menerbitkan_nomor(): void
    {
        $this->actingAs($this->petugas());

        $komponen = Volt::test('loket')
            ->call('terbitkan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('antrean', [
            'loket_id' => null,
            'nomor_urut' => 1,
            'status' => StatusAntrean::Menunggu->value,
        ]);

        $nomorBaru = $komponen->get('nomorBaru');

        $this->assertNotNull($nomorBaru);
        $this->assertSame(1, $nomorBaru->nomor_urut);
        $this->assertSame('001', $nomorBaru->nomorTampil());
        $this->assertNull($nomorBaru->loket_id);
    }

    public function test_nomor_baru_tampil_setelah_diterbitkan(): void
    {
        $this->actingAs($this->petugas());

        Volt::test('loket')
            ->call('terbitkan')
            ->assertSee('Nomor Baru')
            ->assertSee('001')
            ->assertSee('Berikan nomor ini kepada pasien.');
    }

    public function test_penomoran_global_berurutan(): void
    {
        $this->actingAs($this->petugas());

        $komponen = Volt::test('loket');
        $komponen->call('terbitkan');
        $komponen->call('terbitkan');
        $komponen->call('terbitkan');

        $this->assertDatabaseHas('antrean', ['loket_id' => null, 'nomor_urut' => 1]);
        $this->assertDatabaseHas('antrean', ['loket_id' => null, 'nomor_urut' => 2]);
        $this->assertDatabaseHas('antrean', ['loket_id' => null, 'nomor_urut' => 3]);
    }

    public function test_jumlah_menunggu_global_tampil(): void
    {
        Antrean::factory()->create(['nomor_urut' => 1]);
        Antrean::factory()->create(['nomor_urut' => 2]);
        Antrean::factory()->create([
            'tanggal' => now()->subDay()->toDateString(),
            'nomor_urut' => 99,
        ]);

        $this->actingAs($this->petugas());

        Volt::test('loket')
            ->assertSeeHtml('Menunggu (global): <strong class="text-gray-900">2</strong>');
    }

    public function test_halaman_tidak_meminta_pilih_loket(): void
    {
        $this->actingAs($this->petugas());

        Volt::test('loket')
            ->assertSee('Terbitkan Nomor')
            ->assertDontSee('Pilih loket');
    }

    public function test_petugas_dapat_menerbitkan_tanpa_loket_aktif(): void
    {
        $this->actingAs($this->petugas(loketAktif: false));

        Volt::test('loket')
            ->call('terbitkan')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('antrean', 1);
    }
}
