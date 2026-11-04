<?php

namespace Database\Factories;

use App\Models\Loket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loket>
 */
class LoketFactory extends Factory
{
    protected $model = Loket::class;

    public function definition(): array
    {
        $kode = strtoupper(fake()->unique()->lexify('?'));

        return [
            'kode' => $kode,
            'nama' => 'Loket '.$kode,
            'aktif' => true,
        ];
    }
}
