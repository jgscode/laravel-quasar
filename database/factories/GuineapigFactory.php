<?php

namespace Database\Factories;

use App\Models\Guineapig;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Guineapig> */
class GuineapigFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
        ];
    }
}
