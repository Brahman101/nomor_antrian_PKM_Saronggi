<?php

namespace Tests\Feature\Poli;

use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class KelolaPoliTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_dapat_menambah_poli(): void
    {
        $this->actingAs($this->admin());

        Volt::test('kelola-poli')
            ->set('kode', 'U')
            ->set('nama', 'Poli Umum')
            ->set('aktif', true)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('poli', [
            'kode' => 'U',
            'nama' => 'Poli Umum',
            'aktif' => true,
        ]);
    }

    public function test_kode_poli_duplikat_ditolak(): void
    {
        Poli::factory()->create(['kode' => 'U']);
        $this->actingAs($this->admin());

        Volt::test('kelola-poli')
            ->set('kode', 'U')
            ->set('nama', 'Poli Umum Lain')
            ->call('simpan')
            ->assertHasErrors(['kode' => 'unique']);
    }

    public function test_nama_poli_wajib_diisi(): void
    {
        $this->actingAs($this->admin());

        Volt::test('kelola-poli')
            ->set('kode', 'G')
            ->set('nama', '')
            ->call('simpan')
            ->assertHasErrors(['nama' => 'required']);
    }

    public function test_admin_dapat_mengubah_poli(): void
    {
        $poli = Poli::factory()->create(['kode' => 'U', 'nama' => 'Poli Umum']);
        $this->actingAs($this->admin());

        Volt::test('kelola-poli')
            ->call('edit', $poli->id)
            ->set('nama', 'Poli Umum Baru')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('Poli Umum Baru', $poli->fresh()->nama);
    }

    public function test_admin_dapat_menonaktifkan_dan_mengaktifkan_poli(): void
    {
        $poli = Poli::factory()->create(['aktif' => true]);
        $this->actingAs($this->admin());

        Volt::test('kelola-poli')->call('toggleAktif', $poli->id);
        $this->assertFalse($poli->fresh()->aktif);

        Volt::test('kelola-poli')->call('toggleAktif', $poli->id);
        $this->assertTrue($poli->fresh()->aktif);
    }

    public function test_poli_tidak_dihapus_hanya_dinonaktifkan(): void
    {
        $poli = Poli::factory()->create();
        $this->actingAs($this->admin());

        Volt::test('kelola-poli')->call('toggleAktif', $poli->id);

        $this->assertDatabaseHas('poli', ['id' => $poli->id]);
    }
}
