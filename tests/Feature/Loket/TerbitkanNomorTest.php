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
        $petugas = $this->petugas();
        $this->actingAs($petugas);

        $komponen = Volt::test('loket')
            ->call('terbitkan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('antrean', [
            'loket_id' => null,
            'diterbitkan_oleh_loket_id' => $petugas->loket_id,
            'nomor_urut' => 1,
            'status' => StatusAntrean::Menunggu->value,
        ]);

        $nomorBaru = $komponen->get('nomorBaru');

        $this->assertNotNull($nomorBaru);
        $this->assertSame(1, $nomorBaru->nomor_urut);
        $this->assertSame('001', $nomorBaru->nomorTampil());
        $this->assertNull($nomorBaru->loket_id);
        $this->assertSame($petugas->loket_id, $nomorBaru->diterbitkan_oleh_loket_id);
        $this->assertTrue($nomorBaru->penerbit->is($petugas->loket));
    }

    public function test_nomor_baru_tampil_setelah_diterbitkan(): void
    {
        $this->actingAs($this->petugas());

        Volt::test('loket')
            ->call('terbitkan')
            ->assertSee('Nomor Baru')
            ->assertSee('001')
            ->assertSee('Berikan nomor ini kepada pasien.')
            ->assertSee('Diterbitkan di Loket Pendaftaran');
    }

    public function test_kartu_nomor_baru_menyediakan_tombol_cetak_tiket(): void
    {
        $this->actingAs($this->petugas());

        $komponen = Volt::test('loket')->call('terbitkan');
        $nomorBaru = $komponen->get('nomorBaru');

        $komponen
            ->assertSee('Cetak Tiket')
            ->assertSee(route('antrean.tiket', $nomorBaru))
            ->assertSee('target="_blank"', false);
    }

    public function test_kartu_nomor_baru_menampilkan_peringatan_penyerahan_soft_gate(): void
    {
        $this->actingAs($this->petugas());

        Volt::test('loket')
            ->call('terbitkan')
            ->assertSee('Cetak atau serahkan nomor ini ke pasien sebelum memanggil nomor berikutnya.')
            ->assertSee('Sudah Diserahkan')
            ->assertDontSee('Sudah diserahkan ke pasien')
            ->assertSeeHtml('wire:click="terbitkan" wire:loading.attr="disabled" wire:target="terbitkan"')
            ->assertSeeHtml('wire:click="panggilBerikutnya" wire:loading.attr="disabled"');
    }

    public function test_petugas_dapat_menandai_nomor_baru_sudah_diserahkan(): void
    {
        $this->actingAs($this->petugas());

        $komponen = Volt::test('loket')
            ->call('terbitkan')
            ->call('tandaiDiserahkan')
            ->assertSee('Sudah diserahkan ke pasien')
            ->assertDontSee('Cetak atau serahkan nomor ini ke pasien sebelum memanggil nomor berikutnya.')
            ->assertSee('Cetak Tiket');

        $this->assertTrue($komponen->get('nomorBaruDiserahkan'));
    }

    public function test_terbitkan_nomor_baru_mereset_status_penyerahan(): void
    {
        $this->actingAs($this->petugas());

        $komponen = Volt::test('loket')
            ->call('terbitkan')
            ->call('tandaiDiserahkan')
            ->call('terbitkan')
            ->assertSee('Cetak atau serahkan nomor ini ke pasien sebelum memanggil nomor berikutnya.')
            ->assertDontSee('Sudah diserahkan ke pasien');

        $this->assertFalse($komponen->get('nomorBaruDiserahkan'));
    }

    public function test_peringatan_penyerahan_tidak_menghalangi_panggil_nomor_berikutnya(): void
    {
        $this->actingAs($this->petugas());

        Volt::test('loket')
            ->call('terbitkan')
            ->call('panggilBerikutnya')
            ->assertHasNoErrors()
            ->assertSee('Memanggil nomor 001');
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

    public function test_jumlah_menunggu_loket_tampil(): void
    {
        $petugas = $this->petugas();
        $loket = $petugas->loket;

        Antrean::factory()->diterbitkanOleh($loket)->create(['nomor_urut' => 1]);
        Antrean::factory()->diterbitkanOleh($loket)->create(['nomor_urut' => 2]);
        Antrean::factory()->create(['nomor_urut' => 3]);
        Antrean::factory()->diterbitkanOleh($loket)->create([
            'tanggal' => now()->subDay()->toDateString(),
            'nomor_urut' => 99,
        ]);

        $this->actingAs($petugas);

        Volt::test('loket')
            ->assertSeeHtml('Menunggu (Loket Pendaftaran): <strong class="text-gray-900">2</strong>');
    }

    public function test_halaman_tidak_meminta_pilih_loket(): void
    {
        $this->actingAs($this->petugas());

        Volt::test('loket')
            ->assertSee('Terbitkan Nomor')
            ->assertDontSee('Pilih loket');
    }

    public function test_tombol_terbitkan_hanya_menargetkan_aksi_terbitkan(): void
    {
        $this->actingAs($this->petugas());

        Volt::test('loket')
            ->assertSeeHtml('wire:click="terbitkan" wire:loading.attr="disabled" wire:target="terbitkan" wire:confirm="Terbitkan nomor baru?"')
            ->assertDontSeeHtml('wire:nonce');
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
