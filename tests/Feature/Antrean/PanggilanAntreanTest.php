<?php

namespace Tests\Feature\Antrean;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Loket;
use App\Models\Pengaturan;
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

    public function test_panggil_menetapkan_loket_dan_menambah_jumlah_panggil(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->create([
            'nomor_urut' => 1,
            'jumlah_panggil' => 0,
        ]);

        $hasil = $this->service()->panggil($antrean, $loket);

        $this->assertSame(StatusAntrean::Dipanggil, $hasil->status);
        $this->assertSame($loket->id, $hasil->loket_id);
        $this->assertSame(1, $hasil->jumlah_panggil);
        $this->assertNotNull($hasil->waktu_dipanggil);
    }

    public function test_panggil_berikutnya_mengambil_nomor_terkecil_dan_menetapkan_loket(): void
    {
        $loket = Loket::factory()->create();
        $pertama = Antrean::factory()->diterbitkanOleh($loket)->create([
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinutes(5),
        ]);
        $kedua = Antrean::factory()->diterbitkanOleh($loket)->create([
            'nomor_urut' => 2,
            'waktu_antri' => now()->subMinutes(10),
        ]);

        $hasil = $this->service()->panggilBerikutnya($loket);

        $this->assertNotNull($hasil);
        $this->assertTrue($hasil->is($pertama));
        $this->assertSame($loket->id, $pertama->fresh()->loket_id);
        $this->assertSame(StatusAntrean::Menunggu, $kedua->fresh()->status);
        $this->assertNull($kedua->fresh()->loket_id);
    }

    public function test_dua_loket_memanggil_nomor_miliknya_masing_masing(): void
    {
        $loketA = Loket::factory()->create(['kode' => 'DAFTAR']);
        $loketB = Loket::factory()->create(['kode' => 'DAFTAR2']);
        $milikA = Antrean::factory()->diterbitkanOleh($loketA)->create([
            'nomor_urut' => 1,
        ]);
        $milikB = Antrean::factory()->diterbitkanOleh($loketB)->create([
            'nomor_urut' => 2,
        ]);

        $this->assertTrue($this->service()->panggilBerikutnya($loketA)->is($milikA));
        $this->assertTrue($this->service()->panggilBerikutnya($loketB)->is($milikB));

        $this->assertSame($loketA->id, $milikA->fresh()->loket_id);
        $this->assertSame($loketB->id, $milikB->fresh()->loket_id);
        $this->assertSame(StatusAntrean::Dipanggil, $milikA->fresh()->status);
        $this->assertSame(StatusAntrean::Dipanggil, $milikB->fresh()->status);
    }

    public function test_panggil_berikutnya_mengembalikan_null_jika_tidak_ada_antrean(): void
    {
        $loket = Loket::factory()->create();

        $this->assertNull($this->service()->panggilBerikutnya($loket));
    }

    public function test_panggil_ulang_di_bawah_batas_tetap_dipanggil(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->untukLoket($loket)->berstatus(StatusAntrean::Dipanggil)->create([
            'jumlah_panggil' => 1,
        ]);

        $hasil = $this->service()->panggilUlang($antrean);

        $this->assertSame(StatusAntrean::Dipanggil, $hasil->status);
        $this->assertSame(2, $hasil->jumlah_panggil);
    }

    public function test_panggil_ulang_melewati_batas_menjadi_dilewati(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->untukLoket($loket)->berstatus(StatusAntrean::Dipanggil)->create([
            'jumlah_panggil' => 2,
        ]);

        $hasil = $this->service()->panggilUlang($antrean);

        $this->assertSame(StatusAntrean::Dilewati, $hasil->status);
        $this->assertSame(3, $hasil->jumlah_panggil);
    }

    public function test_batas_panggil_ulang_mengikuti_pengaturan(): void
    {
        Pengaturan::create(['kunci' => 'batas_panggil_ulang', 'nilai' => '3']);
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->untukLoket($loket)->berstatus(StatusAntrean::Dipanggil)->create([
            'jumlah_panggil' => 2,
        ]);

        $hasil = $this->service()->panggilUlang($antrean);

        $this->assertSame(StatusAntrean::Dipanggil, $hasil->status);
        $this->assertSame(3, $hasil->jumlah_panggil);
    }

    public function test_selesaikan_mengubah_status_dan_waktu_selesai(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->untukLoket($loket)->berstatus(StatusAntrean::Dipanggil)->create();

        $hasil = $this->service()->selesaikan($antrean);

        $this->assertSame(StatusAntrean::Selesai, $hasil->status);
        $this->assertNotNull($hasil->waktu_selesai);
    }

    public function test_lewati_langsung_mengubah_status(): void
    {
        $loket = Loket::factory()->create();
        $antrean = Antrean::factory()->untukLoket($loket)->create();

        $hasil = $this->service()->lewati($antrean);

        $this->assertSame(StatusAntrean::Dilewati, $hasil->status);
    }

    public function test_kembalikan_mengikuti_nomor_urutnya_di_loket_penerbit(): void
    {
        $loket = Loket::factory()->create();
        $dilewati = Antrean::factory()->diterbitkanOleh($loket)->untukLoket($loket)->berstatus(StatusAntrean::Dilewati)->create([
            'nomor_urut' => 1,
        ]);
        $menunggu = Antrean::factory()->diterbitkanOleh($loket)->create([
            'nomor_urut' => 2,
        ]);

        $hasil = $this->service()->kembalikanKeAntrean($dilewati);

        $this->assertSame(StatusAntrean::Menunggu, $hasil->status);
        $this->assertNull($hasil->loket_id);
        $this->assertSame($loket->id, $hasil->diterbitkan_oleh_loket_id);
        $this->assertTrue($this->service()->nomorBerikutnya($loket)->is($hasil));

        $hasil->update(['status' => StatusAntrean::Selesai]);

        $this->assertTrue($this->service()->nomorBerikutnya($loket)->is($menunggu));
    }

    public function test_sedang_dipanggil_mengambil_panggilan_terakhir(): void
    {
        $loket = Loket::factory()->create();
        $pertama = Antrean::factory()->create(['nomor_urut' => 1]);
        $kedua = Antrean::factory()->create(['nomor_urut' => 2]);

        $this->service()->panggil($pertama, $loket);
        $this->service()->panggil($kedua, $loket);

        $this->assertTrue($this->service()->sedangDipanggil()->is($kedua));
    }

    public function test_sedang_dipanggil_per_loket_mengambil_panggilan_terakhir_tiap_loket(): void
    {
        $loketA = Loket::factory()->create(['kode' => 'DAFTAR']);
        $loketB = Loket::factory()->create(['kode' => 'LAIN']);
        $a1 = Antrean::factory()->create(['nomor_urut' => 1]);
        $a2 = Antrean::factory()->create(['nomor_urut' => 2]);
        $b1 = Antrean::factory()->create(['nomor_urut' => 3]);

        $this->service()->panggil($a1, $loketA);
        $this->service()->panggil($a2, $loketA);
        $this->service()->panggil($b1, $loketB);

        $hasil = $this->service()->sedangDipanggilPerLoket()
            ->keyBy(fn (array $baris) => $baris['loket']->kode);

        $this->assertTrue($hasil['DAFTAR']['antrean']->is($a2));
        $this->assertTrue($hasil['LAIN']['antrean']->is($b1));
    }
}
