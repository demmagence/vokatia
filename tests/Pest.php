<?php

use App\Models\Company;
use App\Models\Competency;
use App\Models\Department;
use App\Models\Internship;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Konfigurasi Pest
|--------------------------------------------------------------------------
*/

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Helper
|--------------------------------------------------------------------------
*/

/**
 * Membuat skenario PKL lengkap: jurusan + CP, perusahaan, siswa, guru, dan mentor.
 *
 * @param  array<string, mixed>  $companyAttributes
 */
function makeInternship(array $companyAttributes = [], int $competencies = 3): Internship
{
    $department = Department::factory()->create();
    Competency::factory()->count($competencies)->for($department)->create(['target_hours' => 40]);

    $company = Company::factory()->create($companyAttributes);
    $profile = StudentProfile::factory()->for($department)->create();

    return Internship::factory()
        ->create([
            'student_id' => $profile->user_id,
            'company_id' => $company->id,
            'mentor_id' => User::factory()->mentor($company)->create()->id,
        ])
        ->load(['student.studentProfile', 'company', 'mentor', 'teacher']);
}

/**
 * Daftar ID CP milik jurusan siswa pada penempatan tertentu.
 *
 * @return array<int, int>
 */
function competencyIdsFor(Internship $internship): array
{
    return Competency::query()
        ->where('department_id', $internship->student->studentProfile->department_id)
        ->orderBy('id')
        ->pluck('id')
        ->all();
}
