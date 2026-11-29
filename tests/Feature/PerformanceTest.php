<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung jumlah query yang dijalankan saat membuka sebuah halaman.
 */
function countQueries(Closure $callback): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    $total = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $total;
}

beforeEach(function () {
    // Data demo lengkap (24 siswa) agar N+1 benar-benar terlihat bila ada.
    $this->seed(DatabaseSeeder::class);

    // Lazy loading melempar exception: setiap N+1 akan langsung menggagalkan test.
    Model::preventLazyLoading();
});

it('membuka dashboard setiap peran tanpa lazy loading dengan jumlah query terbatas', function (string $email, string $route, int $maxQueries) {
    $user = User::where('email', $email)->firstOrFail();

    $queries = countQueries(fn () => $this->actingAs($user)->get(route($route))->assertOk());

    expect($queries)->toBeLessThanOrEqual($maxQueries);
})->with([
    'admin' => ['admin@vokatia.test', 'admin.dashboard', 30],
    'guru' => ['guru@vokatia.test', 'teacher.dashboard', 25],
    'mentor' => ['mentor@vokatia.test', 'mentor.dashboard', 25],
    'siswa' => ['siswa@vokatia.test', 'student.home', 25],
]);

it('membuka halaman-halaman daftar & analitik tanpa lazy loading', function (string $email, string $route) {
    $this->actingAs(User::where('email', $email)->firstOrFail())->get(route($route))->assertOk();
})->with([
    ['admin@vokatia.test', 'admin.users.index'],
    ['admin@vokatia.test', 'admin.internships.index'],
    ['admin@vokatia.test', 'admin.companies.index'],
    ['admin@vokatia.test', 'admin.competencies.index'],
    ['admin@vokatia.test', 'admin.reports.index'],
    ['admin@vokatia.test', 'admin.activity-logs.index'],
    ['admin@vokatia.test', 'map'],
    ['mentor@vokatia.test', 'mentor.journals.index'],
    ['mentor@vokatia.test', 'mentor.attendances.index'],
    ['siswa@vokatia.test', 'student.attendance.index'],
    ['siswa@vokatia.test', 'student.journals.index'],
    ['siswa@vokatia.test', 'student.competencies.index'],
    ['siswa@vokatia.test', 'notifications.index'],
    ['siswa@vokatia.test', 'profile.edit'],
]);

it('membuka halaman detail siswa tanpa lazy loading', function () {
    $mentor = User::where('email', 'mentor@vokatia.test')->firstOrFail();
    $internship = $mentor->mentoredInternships()->firstOrFail();

    $this->actingAs($mentor)->get(route('internships.show', $internship))->assertOk()->assertSee('Radar Kesenjangan Kompetensi');
});

it('jumlah query dashboard guru tidak bertambah seiring jumlah siswa', function () {
    $teacher = User::where('email', 'guru@vokatia.test')->firstOrFail();
    $baseline = countQueries(fn () => $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk());

    // Tambah 6 siswa bimbingan baru: jumlah query harus tetap sama.
    foreach (range(1, 6) as $ignored) {
        $internship = makeInternship();
        $internship->update(['teacher_id' => $teacher->id]);
    }

    $after = countQueries(fn () => $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk());

    expect($after)->toBe($baseline);
});

it('mengekspor CSV ber-BOM UTF-8 dengan delimiter titik koma', function () {
    $admin = User::where('email', 'admin@vokatia.test')->firstOrFail();

    $content = $this->actingAs($admin)->get(route('admin.reports.recap'))->assertOk()->streamedContent();

    expect($content)->toStartWith("\xEF\xBB\xBF")
        ->and($content)->toContain('NIS;Nama;Kelas');
});
