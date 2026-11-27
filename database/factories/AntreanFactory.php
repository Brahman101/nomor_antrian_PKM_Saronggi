<?php

namespace Database\Factories;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\Loket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Antrean>
 */
class AntreanFactory extends Factory
{
    protected $model = Antrean::class;

    public function definition(): array
    {
        return [
            'loket_id' => null,
            'tanggal' => today(),
            'nomor_urut' => fake()->unique()->numberBetween(1, 999999),
            'status' => StatusAntrean::Menunggu,
            'jumlah_panggil' => 0,
            'waktu_antri' => now(),
            'waktu_diambil' => now(),
            'waktu_dipanggil' => null,
            'waktu_selesai' => null,
        ];
    }

    public function untukLoket(Loket $loket): static
    {
        return $this->state(fn (array $attributes) => [
            'loket_id' => $loket->id,
        ]);
    }

    public function diterbitkanOleh(Loket $loket): static
    {
        return $this->state(fn (array $attributes) => [
            'diterbitkan_oleh_loket_id' => $loket->id,
        ]);
    }

    public function berstatus(StatusAntrean $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
