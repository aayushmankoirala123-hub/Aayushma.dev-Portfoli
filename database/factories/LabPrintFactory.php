<?php

namespace Database\Factories;

use App\Models\LabPrint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LabPrint>
 */
class LabPrintFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'report' => 'Database lab',
            'copies' => 1,
            'request_key' => fake()->sha256(),
            'code' => LabPrint::newCode(),
            'discount_percent' => config('lab_prints.discount_percent'),
            'expires_at' => now()->addDays(config('lab_prints.valid_days')),
        ];
    }
}
