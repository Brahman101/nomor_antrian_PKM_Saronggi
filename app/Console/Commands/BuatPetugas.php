<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\MemintaDataAkun;
use App\Enums\Peran;
use App\Models\Loket;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class BuatPetugas extends Command
{
    use MemintaDataAkun;

    protected $signature = 'antrean:buat-petugas
                            {--loket= : Kode loket}
                            {--name= : Nama petugas}
                            {--email= : Email petugas}';

    protected $description = 'Membuat akun petugas loket antrean';

    public function handle(): int
    {
        $kode = Str::upper(trim((string) ($this->option('loket') ?: $this->ask('Kode loket'))));

        $loket = Loket::query()->where('kode', $kode)->first();

        if ($loket === null) {
            $this->error("Loket dengan kode {$kode} tidak ditemukan.");

            $tersedia = Loket::query()->orderBy('kode')->pluck('kode')->implode(', ');

            if ($tersedia !== '') {
                $this->line("Loket tersedia: {$tersedia}");
            }

            return self::FAILURE;
        }

        $data = $this->mintaDataAkun();

        if ($data === null) {
            return self::FAILURE;
        }

        User::query()->forceCreate([
            ...$data,
            'peran' => Peran::Petugas,
            'loket_id' => $loket->id,
            'email_verified_at' => now(),
        ]);

        $this->info("Akun petugas berhasil dibuat: {$data['email']} (loket {$loket->kode})");

        return self::SUCCESS;
    }
}
