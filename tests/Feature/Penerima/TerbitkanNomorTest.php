<?php

namespace Tests\Feature\Penerima;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class TerbitkanNomorTest extends TestCase
{
    use RefreshDatabase;

    private function penerima(): User
    {
        return User::factory()->penerima()->create();
    }

    public function test_penerima_dapat_menerbitkan_nomor(): void
    {
        $this->actingAs($this->penerima());

        $komponen = Volt::test('penerima')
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
        $this->actingAs($this->penerima());

        Volt::test('penerima')
            ->call('terbitkan')
            ->assertSee('Nomor Baru')
            ->assertSee('001')
            ->assertSee('Berikan nomor ini kepada pasien.');
    }

    public function test_penomoran_global_berurutan(): void
    {
        $this->actingAs($this->penerima());

        $komponen = Volt::test('penerima');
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

        $this->actingAs($this->penerima());

        Volt::test('penerima')
            ->assertSeeHtml('Menunggu: <strong class="text-gray-900">2</strong>');
    }

    public function test_halaman_tidak_meminta_pilih_loket(): void
    {
        $this->actingAs($this->penerima());

        Volt::test('penerima')
            ->assertSee('Nomor berlaku untuk seluruh loket.')
            ->assertDontSee('Pilih loket tujuan pasien.');
    }

    public function test_penerima_dapat_menerbitkan_tanpa_loket_aktif(): void
    {
        $this->actingAs($this->penerima());

        Volt::test('penerima')
            ->call('terbitkan')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('antrean', 1);
    }
}
