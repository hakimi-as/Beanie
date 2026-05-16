<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'desc' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 5, 20),
            'quantity' => 20,
            'img' => null,
            'category' => 'hot',
            'is_special' => false,
        ];
    }
}
