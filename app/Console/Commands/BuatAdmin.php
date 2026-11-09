<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\MemintaDataAkun;
use App\Enums\Peran;
use App\Models\User;
use Illuminate\Console\Command;

class BuatAdmin extends Command
{
    use MemintaDataAkun;

    protected $signature = 'antrean:buat-admin
                            {--name= : Nama admin}
                            {--email= : Email admin}';

    protected $description = 'Membuat akun admin antrean';

    public function handle(): int
    {
        $data = $this->mintaDataAkun();

        if ($data === null) {
            return self::FAILURE;
        }

        User::query()->forceCreate([
            ...$data,
            'peran' => Peran::Admin,
            'loket_id' => null,
            'email_verified_at' => now(),
        ]);

        $this->info("Akun admin berhasil dibuat: {$data['email']}");

        return self::SUCCESS;
    }
}
