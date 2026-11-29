<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentProfile>
 */
class StudentProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'department_id' => Department::factory(),
            'nis' => fake()->unique()->numerify('2324######'),
            'class_name' => 'XII '.fake()->randomElement(['A', 'B', 'C']),
            'phone' => fake()->numerify('08##########'),
        ];
    }
}
