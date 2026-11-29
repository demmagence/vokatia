<?php

namespace Database\Factories;

use App\Enums\JournalStatus;
use App\Models\Internship;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Journal>
 */
class JournalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'internship_id' => Internship::factory(),
            'date' => now()->toDateString(),
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'duration_hours' => 6,
            'status' => JournalStatus::Pending,
            'submitted_at' => now(),
        ];
    }

    /**
     * State jurnal yang sudah disetujui mentor.
     */
    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => JournalStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }
}
