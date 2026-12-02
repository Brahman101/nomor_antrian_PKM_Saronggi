<?php

namespace Tests\Feature\Riwayat;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Loket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatAntreanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_melihat_riwayat_antrean(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR', 'nama' => 'Loket Pendaftaran']);
        $penerbit = Loket::factory()->create(['kode' => 'DAFTAR2', 'nama' => 'Loket Penerbit Rahasia']);

        $antrean = Antrean::factory()->untukLoket($loket)->berstatus(StatusAntrean::Selesai)->create([
            'tanggal' => '2026-11-09',
            'nomor_urut' => 7,
            'diterbitkan_oleh_loket_id' => $penerbit->id,
            'waktu_diambil' => '2026-11-09 08:15:00',
            'waktu_dipanggil' => '2026-11-09 08:20:00',
            'waktu_selesai' => '2026-11-09 08:25:00',
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('riwayat'))
            ->assertOk()
            ->assertSee('Riwayat Antrean')
            ->assertSee('09/11/2026')
            ->assertSee('007')
            ->assertSee('Loket Pendaftaran')
            ->assertSee('Selesai')
            ->assertSee('08:15:00')
            ->assertSee('08:20:00')
            ->assertSee('08:25:00')
            ->assertSee(route('riwayat.ekspor'))
            ->assertSee('Cetak Tiket')
            ->assertSee(route('antrean.tiket', $antrean))
            ->assertDontSee('Diterbitkan di')
            ->assertDontSee('Loket Penerbit Rahasia');
    }

    public function test_riwayat_kosong_menampilkan_pesan(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('riwayat'))
            ->assertOk()
            ->assertSee('Belum ada riwayat antrean.');
    }

    public function test_tamu_dialihkan_dan_petugas_tidak_boleh_membuka_riwayat(): void
    {
        $this->get(route('riwayat'))->assertRedirect(route('login'));

        $petugas = User::factory()->petugas(Loket::factory()->create())->create();

        $this->actingAs($petugas)
            ->get(route('riwayat'))
            ->assertForbidden();
    }

    public function test_dashboard_menampilkan_tautan_riwayat_untuk_admin_saja(): void
    {
        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->petugas(Loket::factory()->create())->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('riwayat'));

        $this->actingAs($petugas)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('riwayat'));
    }
}
