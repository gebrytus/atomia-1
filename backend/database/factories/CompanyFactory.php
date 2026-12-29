<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'code' => strtoupper(Str::random(8)),
            'timezone' => 'Asia/Jakarta',
            'dispatch_time' => '04:00:00',
            'pull_ahead_cutoff_time' => '15:00:00',
            'report_deadline_time' => '17:00:00',
            'dispute_window_hours' => 48,
            'is_active' => true,
        ];
    }
}
