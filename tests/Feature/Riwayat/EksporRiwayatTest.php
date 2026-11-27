<?php

namespace Tests\Feature\Riwayat;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Loket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EksporRiwayatTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_mengekspor_riwayat_ke_csv(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR', 'nama' => 'Loket, Pendaftaran']);
        $penerbit = Loket::factory()->create(['kode' => 'DAFTAR2', 'nama' => 'Loket Penerbit Rahasia']);

        Antrean::factory()->untukLoket($loket)->berstatus(StatusAntrean::Selesai)->create([
            'tanggal' => '2026-11-09',
            'nomor_urut' => 7,
            'diterbitkan_oleh_loket_id' => $penerbit->id,
            'waktu_diambil' => '2026-11-09 08:15:00',
            'waktu_dipanggil' => '2026-11-09 08:20:00',
            'waktu_selesai' => '2026-11-09 08:25:00',
        ]);

        $admin = User::factory()->admin()->create();

        $respons = $this->actingAs($admin)->get(route('riwayat.ekspor'));

        $respons->assertOk()
            ->assertDownload()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $respons->streamedContent();

        $this->assertStringContainsString(
            "Tanggal,Nomor,Loket,Status,\"Waktu Ambil\",\"Waktu Dipanggil\",\"Waktu Selesai\"\n",
            $csv,
        );
        $this->assertStringContainsString(
            '2026-11-09,007,"Loket, Pendaftaran",selesai,"2026-11-09 08:15:00","2026-11-09 08:20:00","2026-11-09 08:25:00"',
            $csv,
        );
        $this->assertStringNotContainsString('Diterbitkan', $csv);
        $this->assertStringNotContainsString('Loket Penerbit Rahasia', $csv);
    }

    public function test_csv_tetap_menghasilkan_header_saat_tidak_ada_riwayat(): void
    {
        $admin = User::factory()->admin()->create();

        $respons = $this->actingAs($admin)->get(route('riwayat.ekspor'));

        $respons->assertOk()->assertDownload();

        $this->assertSame(
            "Tanggal,Nomor,Loket,Status,\"Waktu Ambil\",\"Waktu Dipanggil\",\"Waktu Selesai\"\n",
            $respons->streamedContent(),
        );
    }

    public function test_tamu_dialihkan_dan_petugas_tidak_boleh_mengekspor_csv(): void
    {
        $this->get(route('riwayat.ekspor'))->assertRedirect(route('login'));

        $petugas = User::factory()->petugas(Loket::factory()->create())->create();

        $this->actingAs($petugas)
            ->get(route('riwayat.ekspor'))
            ->assertForbidden();
    }
}
