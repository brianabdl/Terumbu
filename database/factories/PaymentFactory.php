<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Instalment;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'instalment_id' => Instalment::factory(),
            'amount' => 10_000_000,
            'paid_on' => now()->toDateString(),
            'method' => PaymentMethod::Transfer,
            'recorded_by_name' => fake()->firstName().' (Admin)',
            'created_at' => now(),
        ];
    }
}
