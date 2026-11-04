<?php

namespace Tests\Feature\Peran;

use App\Enums\Peran;
use App\Models\Loket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AksesPeranTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get(route('kelola-loket'))->assertRedirect(route('login'));
    }

    public function test_petugas_loket_tidak_boleh_membuka_kelola_loket(): void
    {
        $loket = Loket::factory()->create();
        $petugas = User::factory()->petugas($loket)->create();

        $this->actingAs($petugas)->get(route('kelola-loket'))->assertForbidden();
    }

    public function test_penerima_tamu_tidak_boleh_membuka_kelola_loket(): void
    {
        $penerima = User::factory()->penerima()->create();

        $this->actingAs($penerima)->get(route('kelola-loket'))->assertForbidden();
    }

    public function test_admin_dapat_membuka_kelola_loket(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('kelola-loket'))->assertOk();
    }

    public function test_dashboard_menampilkan_tautan_kelola_loket_untuk_admin_saja(): void
    {
        $admin = User::factory()->admin()->create();
        $penerima = User::factory()->penerima()->create();
        $petugas = User::factory()->petugas(Loket::factory()->create())->create();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('kelola-loket'));

        $this->actingAs($penerima)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('kelola-loket'));

        $this->actingAs($petugas)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('kelola-loket'));
    }

    public function test_tamu_dialihkan_ke_login_dari_halaman_penerima(): void
    {
        $this->get(route('penerima'))->assertRedirect(route('login'));
    }

    public function test_petugas_loket_tidak_boleh_membuka_halaman_penerima(): void
    {
        $petugas = User::factory()->petugas(Loket::factory()->create())->create();

        $this->actingAs($petugas)->get(route('penerima'))->assertForbidden();
    }

    public function test_admin_tidak_boleh_membuka_halaman_penerima(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('penerima'))->assertForbidden();
    }

    public function test_penerima_dapat_membuka_halaman_penerima(): void
    {
        $penerima = User::factory()->penerima()->create();

        $this->actingAs($penerima)->get(route('penerima'))->assertOk();
    }

    public function test_dashboard_menampilkan_tautan_penerima_untuk_penerima_saja(): void
    {
        $penerima = User::factory()->penerima()->create();
        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->petugas(Loket::factory()->create())->create();

        $this->actingAs($penerima)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('penerima'));

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('penerima'));

        $this->actingAs($petugas)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('penerima'));
    }

    public function test_tamu_dialihkan_ke_login_dari_halaman_loket(): void
    {
        $this->get(route('loket'))->assertRedirect(route('login'));
    }

    public function test_penerima_tidak_boleh_membuka_halaman_loket(): void
    {
        $penerima = User::factory()->penerima()->create();

        $this->actingAs($penerima)->get(route('loket'))->assertForbidden();
    }

    public function test_admin_tidak_boleh_membuka_halaman_loket(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('loket'))->assertForbidden();
    }

    public function test_petugas_tanpa_loket_tidak_boleh_membuka_halaman_loket(): void
    {
        $petugas = User::factory()->create([
            'peran' => Peran::Petugas,
            'loket_id' => null,
        ]);

        $this->actingAs($petugas)->get(route('loket'))->assertForbidden();
    }

    public function test_petugas_dengan_loket_dapat_membuka_halaman_loket(): void
    {
        $petugas = User::factory()->petugas(Loket::factory()->create())->create();

        $this->actingAs($petugas)->get(route('loket'))->assertOk();
    }

    public function test_dashboard_menampilkan_tautan_loket_untuk_petugas_saja(): void
    {
        $petugas = User::factory()->petugas(Loket::factory()->create())->create();
        $penerima = User::factory()->penerima()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($petugas)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('loket'));

        $this->actingAs($penerima)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('loket'));

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('loket'));
    }

    public function test_dashboard_menampilkan_tautan_display_untuk_semua_peran(): void
    {
        $pengguna = [
            User::factory()->admin()->create(),
            User::factory()->penerima()->create(),
            User::factory()->petugas(Loket::factory()->create())->create(),
        ];

        foreach ($pengguna as $user) {
            $this->actingAs($user)->get(route('dashboard'))
                ->assertOk()
                ->assertSee(route('display'));
        }
    }

    public function test_peran_default_adalah_penerima(): void
    {
        $user = User::factory()->create();

        $this->assertSame(Peran::Penerima, $user->peran);
        $this->assertTrue($user->adalahPenerima());
        $this->assertFalse($user->adalahPetugas());
        $this->assertFalse($user->adalahAdmin());
    }

    public function test_petugas_loket_terhubung_ke_satu_loket(): void
    {
        $loket = Loket::factory()->create();
        $petugas = User::factory()->petugas($loket)->create();

        $this->assertSame(Peran::Petugas, $petugas->peran);
        $this->assertTrue($petugas->adalahPetugas());
        $this->assertTrue($petugas->loket->is($loket));
    }

    public function test_admin_tidak_terhubung_ke_loket(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertNull($admin->loket_id);
        $this->assertTrue($admin->adalahAdmin());
    }
}
