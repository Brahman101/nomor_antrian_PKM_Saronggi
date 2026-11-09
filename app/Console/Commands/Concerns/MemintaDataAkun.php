<?php

namespace App\Console\Commands\Concerns;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

trait MemintaDataAkun
{
    /**
     * @return array{name: string, email: string, password: string}|null
     */
    protected function mintaDataAkun(): ?array
    {
        $name = trim((string) ($this->option('name') ?: $this->ask('Nama')));
        $email = Str::lower(trim((string) ($this->option('email') ?: $this->ask('Email'))));
        $password = (string) $this->secret('Kata sandi (minimal 8 karakter)');
        $konfirmasi = (string) $this->secret('Ulangi kata sandi');

        if ($password !== $konfirmasi) {
            $this->error('Kata sandi dan konfirmasi tidak sama.');

            return null;
        }

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return null;
        }

        return $validator->validated();
    }
}
