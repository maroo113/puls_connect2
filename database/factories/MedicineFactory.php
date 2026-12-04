<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Medicine;
use App\Models\Pharmacy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medicine>
 */
class MedicineFactory extends Factory
{
    protected $model = Medicine::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'دواء '.fake()->unique()->word();

        return [
            'pharmacy_id' => Pharmacy::factory(),
            'name' => $name,
            'active' => $name,
            'quantity' => fake()->numberBetween(0, 40),
            'price' => fake()->randomFloat(2, 5, 200),
        ];
    }

    public function lowStock(): static
    {
        return $this->state(fn (): array => ['quantity' => 2]);
    }
}
