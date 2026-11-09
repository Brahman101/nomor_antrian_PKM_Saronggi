<?php

namespace Tests\Feature\Console;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BuatAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_akun_admin_baru(): void
    {
        $this->artisan('antrean:buat-admin')
            ->expectsQuestion('Nama', 'Admin Baru')
            ->expectsQuestion('Email', 'Admin@Example.Test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->expectsOutput('Akun admin berhasil dibuat: admin@example.test')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();

        $this->assertSame('Admin Baru', $admin->name);
        $this->assertSame(Peran::Admin, $admin->peran);
        $this->assertNull($admin->loket_id);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('rahasia123', $admin->password));
    }

    public function test_menerima_nama_dan_email_lewat_opsi(): void
    {
        $this->artisan('antrean:buat-admin', [
            '--name' => 'Admin Opsi',
            '--email' => 'opsi@example.test',
        ])
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'name' => 'Admin Opsi',
            'email' => 'opsi@example.test',
            'peran' => Peran::Admin->value,
            'loket_id' => null,
        ]);
    }

    public function test_menolak_email_yang_sudah_dipakai(): void
    {
        User::factory()->create(['email' => 'admin@example.test']);

        $this->artisan('antrean:buat-admin')
            ->expectsQuestion('Nama', 'Admin Baru')
            ->expectsQuestion('Email', 'admin@example.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->assertFailed();

        $this->assertSame(1, User::query()->where('email', 'admin@example.test')->count());
    }

    public function test_menolak_sandi_yang_tidak_sama(): void
    {
        $this->artisan('antrean:buat-admin')
            ->expectsQuestion('Nama', 'Admin Baru')
            ->expectsQuestion('Email', 'admin@example.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'beda12345')
            ->expectsOutput('Kata sandi dan konfirmasi tidak sama.')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'admin@example.test']);
    }

    public function test_menolak_sandi_kurang_dari_delapan_karakter(): void
    {
        $this->artisan('antrean:buat-admin')
            ->expectsQuestion('Nama', 'Admin Baru')
            ->expectsQuestion('Email', 'admin@example.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'pendek')
            ->expectsQuestion('Ulangi kata sandi', 'pendek')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'admin@example.test']);
    }
}
