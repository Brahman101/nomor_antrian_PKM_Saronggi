<?php

namespace Tests\Feature\Console;

use App\Enums\Peran;
use App\Models\Loket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BuatPetugasCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_akun_petugas_untuk_loket(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR']);

        $this->artisan('antrean:buat-petugas', ['--loket' => 'DAFTAR'])
            ->expectsQuestion('Nama', 'Petugas Pendaftaran')
            ->expectsQuestion('Email', 'petugas@example.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->expectsOutput('Akun petugas berhasil dibuat: petugas@example.test (loket DAFTAR)')
            ->assertSuccessful();

        $petugas = User::query()->where('email', 'petugas@example.test')->firstOrFail();

        $this->assertSame('Petugas Pendaftaran', $petugas->name);
        $this->assertSame(Peran::Petugas, $petugas->peran);
        $this->assertTrue($petugas->loket->is($loket));
        $this->assertNotNull($petugas->email_verified_at);
        $this->assertTrue(Hash::check('rahasia123', $petugas->password));
    }

    public function test_kode_loket_tidak_peka_huruf_besar_kecil(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR']);

        $this->artisan('antrean:buat-petugas', [
            '--loket' => 'daftar',
            '--name' => 'Petugas Kedua',
            '--email' => 'petugas2@example.test',
        ])
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->assertSuccessful();

        $petugas = User::query()->where('email', 'petugas2@example.test')->firstOrFail();

        $this->assertTrue($petugas->loket->is($loket));
    }

    public function test_menolak_loket_yang_tidak_ada(): void
    {
        Loket::factory()->create(['kode' => 'DAFTAR']);

        $this->artisan('antrean:buat-petugas', ['--loket' => 'TIDAK_ADA'])
            ->expectsOutputToContain('Loket dengan kode TIDAK_ADA tidak ditemukan.')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'petugas@example.test']);
    }

    public function test_menanyakan_kode_loket_bila_tidak_diberi_opsi(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR']);

        $this->artisan('antrean:buat-petugas')
            ->expectsQuestion('Kode loket', 'DAFTAR')
            ->expectsQuestion('Nama', 'Petugas Pendaftaran')
            ->expectsQuestion('Email', 'petugas@example.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->assertSuccessful();

        $petugas = User::query()->where('email', 'petugas@example.test')->firstOrFail();

        $this->assertTrue($petugas->loket->is($loket));
    }

    public function test_menolak_email_yang_sudah_dipakai(): void
    {
        $loket = Loket::factory()->create(['kode' => 'DAFTAR']);
        User::factory()->petugas($loket)->create(['email' => 'petugas@example.test']);

        $this->artisan('antrean:buat-petugas', ['--loket' => 'DAFTAR'])
            ->expectsQuestion('Nama', 'Petugas Baru')
            ->expectsQuestion('Email', 'petugas@example.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->assertFailed();

        $this->assertSame(1, User::query()->where('email', 'petugas@example.test')->count());
    }
}
