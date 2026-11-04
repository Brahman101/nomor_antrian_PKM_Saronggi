<?php

namespace Tests\Feature\Loket;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Loket;
use App\Models\User;
use App\Services\AntreanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class HalamanLoketTest extends TestCase
{
    use RefreshDatabase;

    private Loket $loket;

    private Loket $loketLain;

    private User $petugas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loket = Loket::factory()->create(['kode' => 'DAFTAR', 'nama' => 'Loket Pendaftaran']);
        $this->loketLain = Loket::factory()->create(['kode' => 'ADUAN', 'nama' => 'Loket Pengaduan']);
        $this->petugas = User::factory()->petugas($this->loket)->create();
        $this->actingAs($this->petugas);
    }

    public function test_petugas_melihat_halaman_loket(): void
    {
        $this->get('/loket')
            ->assertOk()
            ->assertSee('Loket Pendaftaran')
            ->assertSee('Antrean Global Berikutnya');
    }

    public function test_panggil_berikutnya_mengambil_dari_antrean_global(): void
    {
        $pertama = Antrean::factory()->create([
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(10),
        ]);
        $kedua = Antrean::factory()->create([
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinutes(5),
        ]);

        Volt::test('loket')
            ->call('panggilBerikutnya')
            ->assertHasNoErrors();

        $pertama->refresh();
        $kedua->refresh();

        $this->assertSame(StatusAntrean::Dipanggil, $pertama->status);
        $this->assertSame($this->loket->id, $pertama->loket_id);
        $this->assertSame(StatusAntrean::Menunggu, $kedua->status);
        $this->assertNull($kedua->loket_id);
    }

    public function test_dua_loket_memanggil_dari_antrean_global_yang_sama(): void
    {
        $pertama = Antrean::factory()->create([
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(10),
        ]);
        $kedua = Antrean::factory()->create([
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinutes(5),
        ]);

        Volt::test('loket')->call('panggilBerikutnya');

        $this->actingAs(User::factory()->petugas($this->loketLain)->create());
        Volt::test('loket')->call('panggilBerikutnya');

        $this->assertSame($this->loket->id, $pertama->fresh()->loket_id);
        $this->assertSame($this->loketLain->id, $kedua->fresh()->loket_id);
    }

    public function test_panggil_ulang_menambah_jumlah_panggil(): void
    {
        $antrean = Antrean::factory()->untukLoket($this->loket)->berstatus(StatusAntrean::Dipanggil)->create([
            'jumlah_panggil' => 1,
        ]);

        Volt::test('loket')
            ->call('panggilUlang', $antrean->id)
            ->assertHasNoErrors();

        $antrean->refresh();

        $this->assertSame(2, $antrean->jumlah_panggil);
        $this->assertSame(StatusAntrean::Dipanggil, $antrean->status);
    }

    public function test_panggil_ulang_melewati_batas_menjadi_dilewati(): void
    {
        $antrean = Antrean::factory()->untukLoket($this->loket)->berstatus(StatusAntrean::Dipanggil)->create([
            'jumlah_panggil' => 2,
        ]);

        Volt::test('loket')
            ->call('panggilUlang', $antrean->id)
            ->assertSee('dilewati karena melewati batas panggilan');

        $this->assertSame(StatusAntrean::Dilewati, $antrean->fresh()->status);
        $this->assertSame(3, $antrean->fresh()->jumlah_panggil);
    }

    public function test_lewati_mengubah_status_menjadi_dilewati(): void
    {
        $antrean = Antrean::factory()->untukLoket($this->loket)->berstatus(StatusAntrean::Dipanggil)->create();

        Volt::test('loket')
            ->call('lewati', $antrean->id)
            ->assertHasNoErrors();

        $this->assertSame(StatusAntrean::Dilewati, $antrean->fresh()->status);
    }

    public function test_selesaikan_mengubah_status_menjadi_selesai(): void
    {
        $antrean = Antrean::factory()->untukLoket($this->loket)->berstatus(StatusAntrean::Dipanggil)->create();

        Volt::test('loket')
            ->call('selesaikan', $antrean->id)
            ->assertHasNoErrors();

        $this->assertSame(StatusAntrean::Selesai, $antrean->fresh()->status);
    }

    public function test_kembalikan_menempatkan_antrean_kembali_ke_antrean_global(): void
    {
        $dilewati = Antrean::factory()->untukLoket($this->loket)->berstatus(StatusAntrean::Dilewati)->create([
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(10),
        ]);
        $menunggu = Antrean::factory()->create([
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinutes(5),
        ]);

        Volt::test('loket')
            ->call('kembalikan', $dilewati->id)
            ->assertHasNoErrors();

        $dilewati->refresh();

        $this->assertSame(StatusAntrean::Menunggu, $dilewati->status);
        $this->assertNull($dilewati->loket_id);

        $this->assertTrue(app(AntreanService::class)->nomorBerikutnya()->is($menunggu));

        $menunggu->update(['status' => StatusAntrean::Selesai]);

        $this->assertTrue(app(AntreanService::class)->nomorBerikutnya()->is($dilewati));
    }

    public function test_petugas_tidak_dapat_mengelola_panggilan_loket_lain(): void
    {
        $antreanLain = Antrean::factory()->untukLoket($this->loketLain)->berstatus(StatusAntrean::Dipanggil)->create([
            'nomor_urut' => 1,
            'jumlah_panggil' => 1,
        ]);

        Volt::test('loket')
            ->call('panggilUlang', $antreanLain->id)
            ->assertSee('Nomor ini bukan milik loket Anda.');
        Volt::test('loket')
            ->call('lewati', $antreanLain->id)
            ->assertSee('Nomor ini bukan milik loket Anda.');
        Volt::test('loket')
            ->call('selesaikan', $antreanLain->id)
            ->assertSee('Nomor ini bukan milik loket Anda.');

        $this->assertSame(StatusAntrean::Dipanggil, $antreanLain->fresh()->status);
        $this->assertSame(1, $antreanLain->fresh()->jumlah_panggil);
    }

    public function test_petugas_tidak_dapat_mengembalikan_antrean_dilewati_loket_lain(): void
    {
        $dilewatiLain = Antrean::factory()->untukLoket($this->loketLain)->berstatus(StatusAntrean::Dilewati)->create();

        Volt::test('loket')
            ->call('kembalikan', $dilewatiLain->id)
            ->assertSee('Nomor ini bukan milik loket Anda.');

        $this->assertSame(StatusAntrean::Dilewati, $dilewatiLain->fresh()->status);
    }

    public function test_panggil_berikutnya_memberi_pesan_bila_tidak_ada_antrean(): void
    {
        Volt::test('loket')
            ->call('panggilBerikutnya')
            ->assertSee('Tidak ada antrean menunggu.');

        $this->assertDatabaseCount('antrean', 0);
    }

    public function test_menampilkan_jumlah_menunggu_global(): void
    {
        Antrean::factory()->create(['nomor_urut' => 10]);
        Antrean::factory()->create(['nomor_urut' => 11]);
        Antrean::factory()->create([
            'nomor_urut' => 12,
            'loket_id' => $this->loketLain->id,
        ]);
        Antrean::factory()->untukLoket($this->loketLain)->berstatus(StatusAntrean::Dipanggil)->create([
            'nomor_urut' => 13,
        ]);
        Antrean::factory()->create([
            'tanggal' => now()->subDay()->toDateString(),
            'nomor_urut' => 14,
        ]);

        Volt::test('loket')
            ->assertSeeHtml('Menunggu (global): <strong class="text-gray-900">3</strong>');
    }

    public function test_menampilkan_nomor_tiga_digit(): void
    {
        Antrean::factory()->create([
            'nomor_urut' => 7,
            'waktu_antri' => now()->subMinutes(5),
        ]);

        Volt::test('loket')
            ->assertSee('007');
    }
}
