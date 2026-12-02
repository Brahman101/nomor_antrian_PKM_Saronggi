<?php

namespace Tests\Feature\Antrean;

use App\Models\Antrean;
use App\Models\Loket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CetakTiketTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_dapat_mencetak_tiket_antrean_loketnya(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR', 'nama' => 'Loket Pendaftaran 1']);
        $petugas = User::factory()->petugas($loket)->create();
        $antrean = Antrean::factory()->diterbitkanOleh($loket)->create([
            'tanggal' => '2026-12-01',
            'nomor_urut' => 1,
            'waktu_diambil' => '2026-12-01 08:15:00',
        ]);

        $this->actingAs($petugas)
            ->get(route('antrean.tiket', $antrean))
            ->assertOk()
            ->assertSee('Puskesmas Saronggi')
            ->assertSee('Loket Pendaftaran 1')
            ->assertSee('001')
            ->assertSee('01/12/2026 08:15')
            ->assertSee('Tunggu panggilan di layar ruang tunggu.')
            ->assertSee('@media print', false)
            ->assertSee('window.print()', false)
            ->assertDontSee('NIK')
            ->assertDontSee('BPJS')
            ->assertDontSee('prioritas')
            ->assertDontSee('MJKN');
    }

    public function test_petugas_tidak_dapat_mencetak_tiket_loket_lain(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR', 'nama' => 'Loket Pendaftaran 1']);
        $loketLain = Loket::factory()->create(['kode' => 'DAFTAR2', 'nama' => 'Loket Pendaftaran 2']);
        $petugas = User::factory()->petugas($loket)->create();
        $antrean = Antrean::factory()->diterbitkanOleh($loketLain)->create();

        $this->actingAs($petugas)
            ->get(route('antrean.tiket', $antrean))
            ->assertForbidden();
    }

    public function test_admin_dapat_mencetak_tiket_dari_loket_mana_pun(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR2', 'nama' => 'Loket Pendaftaran 2']);
        $admin = User::factory()->admin()->create();
        $antrean = Antrean::factory()->diterbitkanOleh($loket)->create([
            'nomor_urut' => 7,
        ]);

        $this->actingAs($admin)
            ->get(route('antrean.tiket', $antrean))
            ->assertOk()
            ->assertSee('007')
            ->assertSee('Loket Pendaftaran 2');
    }

    public function test_tamu_dialihkan_ke_login_sebelum_mencetak_tiket(): void
    {
        $antrean = Antrean::factory()->diterbitkanOleh(Loket::factory()->create())->create();

        $this->get(route('antrean.tiket', $antrean))
            ->assertRedirect(route('login'));
    }
}
