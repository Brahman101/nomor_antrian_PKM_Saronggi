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
        $this->artisan('antrean:buat-admin', [
            'email' => 'admin@puskesmas.test',
            '--nama' => 'Admin Uji',
        ])
            ->expectsQuestion('Sandi admin (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi sandi', 'rahasia123')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'admin@puskesmas.test')->first();

        $this->assertNotNull($admin);
        $this->assertSame('Admin Uji', $admin->name);
        $this->assertSame(Peran::Admin, $admin->peran);
        $this->assertTrue(Hash::check('rahasia123', $admin->password));
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_menolak_email_yang_sudah_dipakai(): void
    {
        User::factory()->create(['email' => 'admin@puskesmas.test']);

        $this->artisan('antrean:buat-admin', [
            'email' => 'admin@puskesmas.test',
            '--nama' => 'Admin Kedua',
        ])
            ->expectsQuestion('Sandi admin (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi sandi', 'rahasia123')
            ->assertFailed();

        $this->assertSame(1, User::query()->where('email', 'admin@puskesmas.test')->count());
    }

    public function test_menolak_sandi_yang_tidak_sama(): void
    {
        $this->artisan('antrean:buat-admin', [
            'email' => 'admin@puskesmas.test',
            '--nama' => 'Admin Uji',
        ])
            ->expectsQuestion('Sandi admin (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi sandi', 'berbeda123')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'admin@puskesmas.test']);
    }
}
