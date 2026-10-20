<?php

namespace Database\Factories;

use App\Enums\JenisAntrean;
use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Poli;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Antrean>
 */
class AntreanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'poli_id' => Poli::factory(),
            'jenis' => JenisAntrean::MJKN,
            'tanggal' => now()->toDateString(),
            'nomor_urut' => 1,
            'kode' => 'UJ-001',
            'status' => StatusAntrean::Menunggu,
            'jumlah_panggil' => 0,
            'waktu_antri' => now(),
            'waktu_diambil' => now(),
        ];
    }

    public function nonMjkn(): static
    {
        return $this->state(fn (array $attributes) => [
            'jenis' => JenisAntrean::NonMjkn,
        ]);
    }

    public function berstatus(StatusAntrean $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
