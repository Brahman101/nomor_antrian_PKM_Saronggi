<?php

namespace Tests\Feature\Display;

use App\Models\Antrean;
use App\Models\Loket;
use App\Models\Panggilan;
use App\Services\AntreanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class PanggilanSuaraTest extends TestCase
{
    use RefreshDatabase;

    public function test_kursor_suara_dimulai_dari_log_terakhir_saat_display_dibuka(): void
    {
        $terakhir = Panggilan::factory()->create();

        $komponen = Volt::test('display');

        $this->assertSame($terakhir->id, $komponen->get('kursorSuara'));

        $komponen->call('periksaPanggilan')
            ->assertNotDispatched('panggilan-baru');
    }

    public function test_panggilan_baru_mengirim_naskah_suara(): void
    {
        $komponen = Volt::test('display');
        $loket = Loket::factory()->create(['kode' => 'DAFTAR']);
        $antrean = Antrean::factory()->create(['nomor_urut' => 1]);

        app(AntreanService::class)->panggil($antrean, $loket);

        $komponen->call('periksaPanggilan')
            ->assertDispatched('panggilan-baru', function (string $nama, array $params): bool {
                $daftar = $params[0];

                return count($daftar) === 1
                    && is_array($daftar[0])
                    && count($daftar[0]) === 7;
            });

        $this->assertSame($antrean->panggilan()->sole()->id, $komponen->get('kursorSuara'));
    }

    public function test_dua_panggilan_cepat_dikirim_berurutan(): void
    {
        $komponen = Volt::test('display');
        $loket = Loket::factory()->create(['kode' => 'DAFTAR']);
        $pertama = Antrean::factory()->create([
            'nomor_urut' => 1,
            'waktu_antri' => now()->subMinute(),
        ]);
        $kedua = Antrean::factory()->create([
            'nomor_urut' => 2,
            'waktu_antri' => now(),
        ]);
        $service = app(AntreanService::class);

        $service->panggil($pertama, $loket);
        $service->selesaikan($pertama);
        $service->panggil($kedua, $loket);

        $komponen->call('periksaPanggilan')
            ->assertDispatched('panggilan-baru', function (string $nama, array $params): bool {
                return count($params[0]) === 2;
            });

        $this->assertSame($kedua->panggilan()->sole()->id, $komponen->get('kursorSuara'));
    }

    public function test_panggilan_di_luar_backlog_tidak_diumumkan_tetapi_kursor_maju(): void
    {
        $komponen = Volt::test('display');
        $komponen->set('kursorSuara', 0);
        $lama = Panggilan::factory()->create(['waktu' => now()->subMinutes(11)]);

        $komponen->call('periksaPanggilan')
            ->assertNotDispatched('panggilan-baru');

        $this->assertSame($lama->id, $komponen->get('kursorSuara'));
    }

    public function test_backlog_dibatasi_dua_puluh_panggilan(): void
    {
        $komponen = Volt::test('display');
        $komponen->set('kursorSuara', 0);
        $antrean = Antrean::factory()->create(['nomor_urut' => 1]);
        $loket = Loket::factory()->create(['kode' => 'DAFTAR']);

        foreach (range(1, 25) as $nomor) {
            Panggilan::factory()->create([
                'antrean_id' => $antrean->id,
                'loket_id' => $loket->id,
                'nomor_urut' => $nomor,
                'jumlah_panggil' => 1,
                'waktu' => now(),
            ]);
        }

        $komponen->call('periksaPanggilan')
            ->assertDispatched('panggilan-baru', function (string $nama, array $params): bool {
                return count($params[0]) === 20;
            });

        $this->assertSame(25, $komponen->get('kursorSuara'));
    }

    public function test_display_menyediakan_tombol_suara_dan_polling_log(): void
    {
        $this->get('/display')
            ->assertOk()
            ->assertSee('Aktifkan Suara')
            ->assertSee('periksaPanggilan', false)
            ->assertSee('data-suara-base', false)
            ->assertSee('data-jeda-angka-ms="0"', false);
    }
}
