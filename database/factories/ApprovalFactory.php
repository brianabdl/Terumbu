<?php

namespace Database\Factories;

use App\Models\Approval;
use App\Models\Client;
use App\Models\Stage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Approval>
 */
class ApprovalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stage_id' => Stage::factory()->completed()->state(['requires_approval' => true]),
            'client_id' => Client::factory(),
            'statement' => 'Saya menyetujui Gambar kerja untuk proyek Rumah tinggal Cempaka.',
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'decided_at' => now(),
        ];
    }
}
