<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\SupplyRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplyRequest>
 */
class SupplyRequestFactory extends Factory
{
    protected $model = SupplyRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pharmacy_id' => Pharmacy::factory(),
            'medicine_id' => Medicine::factory(),
            'quantity' => fake()->numberBetween(5, 60),
            'status' => SupplyRequest::STATUS_PENDING,
            'request_date' => now()->toDateString(),
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn (): array => ['status' => SupplyRequest::STATUS_ACCEPTED]);
    }
}
