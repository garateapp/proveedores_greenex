<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ConfiguracionParametro>
 */
class ConfiguracionParametroFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clave' => fake()->unique()->slug(),
            'valor' => fake()->randomFloat(2, 1000, 100000),
            'descripcion' => fake()->sentence(),
            'vigente_desde' => now()->toDateString(),
            'vigente_hasta' => null,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the parameter is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
