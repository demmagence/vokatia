<?php

use App\Enums\UserRole;
use App\Models\Journal;
use App\Models\User;

/**
 * Satu route perwakilan untuk setiap area peran.
 */
dataset('role_routes', [
    'admin' => ['admin.dashboard', UserRole::Admin],
    'guru' => ['teacher.dashboard', UserRole::Teacher],
    'mentor' => ['mentor.dashboard', UserRole::Mentor],
    'siswa' => ['student.journals.index', UserRole::Student],
]);

it('mengarahkan tamu ke halaman login', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with('role_routes');

it('menolak peran lain dengan HTTP 403 (Role-Based Middleware)', function (string $route, UserRole $owner) {
    foreach (UserRole::cases() as $role) {
        if ($role === $owner) {
            continue;
        }

        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route($route))
            ->assertForbidden();
    }
})->with('role_routes');

it('mencegah mentor melihat detail siswa milik mentor lain (anti-IDOR)', function () {
    $internship = makeInternship();
    $otherMentor = User::factory()->mentor()->create();

    $this->actingAs($otherMentor)
        ->get(route('internships.show', $internship))
        ->assertForbidden();

    $this->actingAs($internship->mentor)
        ->get(route('internships.show', $internship))
        ->assertOk();
});

it('mencegah siswa membuka jurnal milik siswa lain', function () {
    $journal = Journal::factory()->create(['internship_id' => makeInternship()->id]);
    $otherStudent = makeInternship()->student;

    $this->actingAs($otherStudent)
        ->get(route('student.journals.show', $journal))
        ->assertForbidden();
});

it('memasang security header pada respons', function () {
    $this->get(route('login'))
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});
