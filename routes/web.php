<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InternshipDetailController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\Mentor;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Student;
use App\Http\Controllers\Teacher;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Route Publik
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');
Route::get('/verify/{code}', [CertificateController::class, 'verify'])->name('certificates.verify');
Route::view('/offline', 'offline')->name('offline');

/*
|--------------------------------------------------------------------------
| Autentikasi (hanya untuk tamu)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');

    // 1-Click Demo Quick Login: route hanya didaftarkan bila APP_DEMO=true.
    if (config('vokatia.demo_mode')) {
        Route::post('/demo-login/{role}', DemoLoginController::class)
            ->middleware('throttle:demo-login')
            ->name('demo.login');
    }
});

/*
|--------------------------------------------------------------------------
| Route Terautentikasi (semua peran)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');

    // Otorisasi per data ditangani InternshipPolicy (admin/guru/mentor/siswa terkait).
    Route::get('/internships/{internship}/report', ReportController::class)->name('reports.student');
    Route::get('/internships/{internship}/certificate', [CertificateController::class, 'download'])->name('certificates.download');

    /*
    |----------------------------------------------------------------------
    | Shared: Admin, Guru, Mentor
    |----------------------------------------------------------------------
    */
    Route::get('/internships/{internship}', InternshipDetailController::class)
        ->middleware('role:admin,teacher,mentor')
        ->name('internships.show');

    Route::get('/map', MapController::class)
        ->middleware('role:admin,teacher')
        ->name('map');

    /*
    |----------------------------------------------------------------------
    | Siswa PKL (mobile-first)
    |----------------------------------------------------------------------
    */
    Route::prefix('student')->name('student.')->middleware('role:student')->group(function () {
        Route::get('/', [Student\HomeController::class, 'index'])->name('home');

        Route::get('/attendance', [Student\AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/preview', [Student\AttendanceController::class, 'preview'])->name('attendance.preview');
        Route::post('/attendance/check-in', [Student\AttendanceController::class, 'checkIn'])
            ->middleware('throttle:attendance')->name('attendance.check-in');
        Route::post('/attendance/check-out', [Student\AttendanceController::class, 'checkOut'])
            ->middleware('throttle:attendance')->name('attendance.check-out');

        Route::resource('journals', Student\JournalController::class)->except('destroy');

        Route::get('/competencies', [Student\CompetencyController::class, 'index'])->name('competencies.index');
    });

    /*
    |----------------------------------------------------------------------
    | Mentor Industri
    |----------------------------------------------------------------------
    */
    Route::prefix('mentor')->name('mentor.')->middleware('role:mentor')->group(function () {
        Route::get('/', Mentor\DashboardController::class)->name('dashboard');

        Route::get('/journals', [Mentor\JournalReviewController::class, 'index'])->name('journals.index');
        Route::post('/journals/approve', [Mentor\JournalReviewController::class, 'approve'])->name('journals.approve');
        Route::post('/journals/{journal}/revision', [Mentor\JournalReviewController::class, 'revision'])->name('journals.revision');

        Route::get('/attendances', [Mentor\AttendanceVerificationController::class, 'index'])->name('attendances.index');
        Route::post('/attendances/{attendance}/verify', [Mentor\AttendanceVerificationController::class, 'verify'])->name('attendances.verify');

        Route::get('/assessments/{internship}', [Mentor\AssessmentController::class, 'edit'])->name('assessments.edit');
        Route::put('/assessments/{internship}', [Mentor\AssessmentController::class, 'update'])->name('assessments.update');
    });

    /*
    |----------------------------------------------------------------------
    | Guru Pembimbing
    |----------------------------------------------------------------------
    */
    Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
        Route::get('/', Teacher\DashboardController::class)->name('dashboard');
    });

    /*
    |----------------------------------------------------------------------
    | Admin (Pokja PKL)
    |----------------------------------------------------------------------
    */
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::resource('departments', Admin\DepartmentController::class)->except('show');
        Route::resource('competencies', Admin\CompetencyController::class)->except('show');
        Route::resource('companies', Admin\CompanyController::class)->except('show');
        Route::resource('users', Admin\UserController::class)->except('show');
        Route::resource('internships', Admin\InternshipController::class)->except(['show', 'destroy']);

        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/recap.csv', [Admin\ReportController::class, 'recap'])->name('reports.recap');
        Route::get('/reports/attendance.csv', [Admin\ReportController::class, 'attendance'])->name('reports.attendance');

        Route::get('/activity-logs', Admin\ActivityLogController::class)->name('activity-logs.index');
    });
});
