<?php

namespace Tests\Feature\Loket;

use App\Models\Loket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class KelolaLoketTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_dapat_menambah_loket(): void
    {
        $this->actingAs($this->admin());

        Volt::test('kelola-loket')
            ->set('kode', 'D')
            ->set('nama', 'Loket Pendaftaran D')
            ->set('aktif', true)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('loket', [
            'kode' => 'D',
            'nama' => 'Loket Pendaftaran D',
            'aktif' => true,
        ]);
    }

    public function test_kode_loket_dinormalisasi_ke_huruf_besar(): void
    {
        $this->actingAs($this->admin());

        Volt::test('kelola-loket')
            ->set('kode', ' d ')
            ->set('nama', 'Loket Pendaftaran D')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('loket', ['kode' => 'D']);
    }

    public function test_kode_loket_duplikat_ditolak(): void
    {
        Loket::factory()->create(['kode' => 'A']);
        $this->actingAs($this->admin());

        Volt::test('kelola-loket')
            ->set('kode', 'a')
            ->set('nama', 'Loket Lain')
            ->call('simpan')
            ->assertHasErrors(['kode' => 'unique']);
    }

    public function test_nama_loket_wajib_diisi(): void
    {
        $this->actingAs($this->admin());

        Volt::test('kelola-loket')
            ->set('kode', 'D')
            ->set('nama', '')
            ->call('simpan')
            ->assertHasErrors(['nama' => 'required']);
    }

    public function test_admin_dapat_mengubah_loket(): void
    {
        $loket = Loket::factory()->create(['kode' => 'A', 'nama' => 'Loket A']);
        $this->actingAs($this->admin());

        Volt::test('kelola-loket')
            ->call('edit', $loket->id)
            ->set('nama', 'Loket Pendaftaran A')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('Loket Pendaftaran A', $loket->fresh()->nama);
    }

    public function test_admin_dapat_menonaktifkan_dan_mengaktifkan_loket(): void
    {
        $loket = Loket::factory()->create(['aktif' => true]);
        $this->actingAs($this->admin());

        Volt::test('kelola-loket')->call('toggleAktif', $loket->id);
        $this->assertFalse($loket->fresh()->aktif);

        Volt::test('kelola-loket')->call('toggleAktif', $loket->id);
        $this->assertTrue($loket->fresh()->aktif);
    }

    public function test_loket_tidak_dihapus_hanya_dinonaktifkan(): void
    {
        $loket = Loket::factory()->create();
        $this->actingAs($this->admin());

        Volt::test('kelola-loket')->call('toggleAktif', $loket->id);

        $this->assertDatabaseHas('loket', ['id' => $loket->id]);
    }
}
