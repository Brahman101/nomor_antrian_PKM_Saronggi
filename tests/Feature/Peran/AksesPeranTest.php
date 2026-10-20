<?php

namespace Tests\Feature\Peran;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AksesPeranTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get(route('kelola-poli'))->assertRedirect(route('login'));
    }

    public function test_petugas_tidak_boleh_membuka_kelola_poli(): void
    {
        $petugas = User::factory()->create();

        $this->actingAs($petugas)->get(route('kelola-poli'))->assertForbidden();
    }

    public function test_admin_dapat_membuka_kelola_poli(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('kelola-poli'))->assertOk();
    }

    public function test_dashboard_menampilkan_tautan_kelola_poli_untuk_admin_saja(): void
    {
        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->create();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('kelola-poli'));

        $this->actingAs($petugas)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('kelola-poli'));
    }

    public function test_peran_default_adalah_petugas(): void
    {
        $user = User::factory()->create();

        $this->assertSame(Peran::Petugas, $user->peran);
        $this->assertTrue($user->adalahPetugas());
        $this->assertFalse($user->adalahAdmin());
    }
}
