<?php

namespace Database\Factories;

use App\Enums\JenisPanggilan;
use App\Models\Antrean;
use App\Models\Loket;
use App\Models\Panggilan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Panggilan>
 */
class PanggilanFactory extends Factory
{
    protected $model = Panggilan::class;

    public function definition(): array
    {
        return [
            'antrean_id' => Antrean::factory(),
            'loket_id' => Loket::factory(),
            'nomor_urut' => fake()->numberBetween(1, 999),
            'jumlah_panggil' => 1,
            'jenis' => JenisPanggilan::Panggil,
            'waktu' => now(),
        ];
    }
}
