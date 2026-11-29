<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Internship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'internship_id' => Internship::factory(),
            'date' => now()->toDateString(),
            'check_in' => '07:55:00',
            'check_out' => '16:05:00',
            'distance_in_meters' => 20,
            'status' => AttendanceStatus::Present,
        ];
    }

    /**
     * State presensi dengan status tertentu.
     */
    public function status(AttendanceStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
