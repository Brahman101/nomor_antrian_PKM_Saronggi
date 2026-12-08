<?php

namespace App\Console\Commands;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class BuatAdmin extends Command
{
    protected $signature = 'antrean:buat-admin {email? : Email admin} {--nama= : Nama admin}';

    protected $description = 'Membuat akun admin baru untuk produksi';

    public function handle(): int
    {
        $email = $this->argument('email') ?? $this->ask('Email admin');
        $nama = $this->option('nama') ?: $this->ask('Nama admin', 'Admin Puskesmas');
        $sandi = $this->secret('Sandi admin (minimal 8 karakter)');
        $ulangi = $this->secret('Ulangi sandi');

        $validator = Validator::make([
            'email' => $email,
            'nama' => $nama,
            'sandi' => $sandi,
            'ulangi' => $ulangi,
        ], [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'nama' => ['required', 'string', 'max:255'],
            'sandi' => ['required', 'string', 'min:8', 'same:ulangi'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $admin = User::create([
            'name' => $nama,
            'email' => $email,
            'password' => $sandi,
            'peran' => Peran::Admin,
        ]);

        $admin->forceFill(['email_verified_at' => now()])->save();

        $this->info("Akun admin {$email} berhasil dibuat.");

        return self::SUCCESS;
    }
}
