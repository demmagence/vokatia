<?php

namespace Database\Factories;

use App\Enums\InternshipStatus;
use App\Models\Company;
use App\Models\Internship;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Internship>
 */
class InternshipFactory extends Factory
{
    /**
     * Membuat penempatan lengkap: siswa (beserta profil), perusahaan, guru, dan mentor.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => fn () => StudentProfile::factory()->create()->user_id,
            'company_id' => Company::factory(),
            'teacher_id' => User::factory()->teacher(),
            'mentor_id' => fn (array $attributes) => User::factory()
                ->mentor(Company::find($attributes['company_id']))
                ->create()
                ->id,
            'start_date' => now()->subDays(30)->toDateString(),
            'end_date' => now()->addDays(60)->toDateString(),
            'status' => InternshipStatus::Active,
        ];
    }
}
