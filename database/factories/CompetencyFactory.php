<?php

namespace Database\Factories;

use App\Models\Competency;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Competency>
 */
class CompetencyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'code' => fake()->unique()->bothify('CP-###??'),
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(),
            'target_hours' => 40,
        ];
    }
}
