<?php

namespace Tests\Feature\Suara;

use App\Models\Loket;
use App\Services\SuaraAntrean;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SuaraAntreanTest extends TestCase
{
    public function test_nomor_dibaca_per_digit_dengan_tiga_digit(): void
    {
        $loket = Loket::factory()->make(['kode' => 'DAFTAR']);

        $naskah = app(SuaraAntrean::class)->naskah(1, $loket);

        $this->assertSame([
            asset('suara/frasa/nomor-antrean.mp3'),
            asset('suara/angka/0.mp3'),
            asset('suara/angka/0.mp3'),
            asset('suara/angka/1.mp3'),
            asset('suara/frasa/silahkan-menuju.mp3'),
            asset('suara/kata/loket.mp3'),
            asset('suara/kata/pendaftaran.mp3'),
        ], $naskah);
    }

    public function test_naskah_memakai_suara_loket_pengaduan(): void
    {
        $loket = Loket::factory()->make(['kode' => 'ADUAN']);

        $naskah = app(SuaraAntrean::class)->naskah(12, $loket);

        $this->assertSame(asset('suara/angka/0.mp3'), $naskah[1]);
        $this->assertSame(asset('suara/angka/1.mp3'), $naskah[2]);
        $this->assertSame(asset('suara/angka/2.mp3'), $naskah[3]);
        $this->assertSame(asset('suara/kata/pengaduan.mp3'), $naskah[6]);
    }

    public function test_semua_berkas_suara_wajib_tersedia(): void
    {
        $berkas = [
            'angka/0.mp3',
            'angka/1.mp3',
            'angka/2.mp3',
            'angka/3.mp3',
            'angka/4.mp3',
            'angka/5.mp3',
            'angka/6.mp3',
            'angka/7.mp3',
            'angka/8.mp3',
            'angka/9.mp3',
            'frasa/nomor-antrean.mp3',
            'frasa/silahkan-menuju.mp3',
            'kata/loket.mp3',
            'kata/pendaftaran.mp3',
            'kata/pengaduan.mp3',
        ];

        foreach ($berkas as $path) {
            $lengkap = public_path("suara/{$path}");

            $this->assertFileExists($lengkap);
            $this->assertNotFalse(filesize($lengkap));
            $this->assertGreaterThan(0, filesize($lengkap), "Berkas suara kosong: {$path}");
        }
    }

    public function test_berkas_hilang_dilewati_dan_dicatat(): void
    {
        config(['antrean.suara.direktori' => 'suara-tidak-ada']);
        Log::spy();

        $naskah = app(SuaraAntrean::class)->naskah(1, Loket::factory()->make(['kode' => 'DAFTAR']));

        $this->assertSame([], $naskah);
        Log::shouldHaveReceived('warning')->atLeast()->once();
    }

    public function test_loket_tanpa_peta_suara_tetap_mengumumkan_nomor(): void
    {
        Log::spy();
        $loket = Loket::factory()->make(['kode' => 'LAIN']);

        $naskah = app(SuaraAntrean::class)->naskah(1, $loket);

        $this->assertCount(6, $naskah);
        Log::shouldHaveReceived('warning')->atLeast()->once();
    }
}
