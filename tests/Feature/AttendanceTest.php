<?php

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    // Rabu pukul 07:50 — sebelum jam masuk 08:00 (toleransi 15 menit).
    $this->travelTo(CarbonImmutable::parse('2026-11-18 07:50:00'));
    Storage::fake('public');

    $this->internship = makeInternship(['latitude' => -6.8206, 'longitude' => 107.1425, 'radius_meters' => 100]);
    $this->student = $this->internship->student;
});

it('mencatat Hadir bila di dalam radius dan tepat waktu', function () {
    $this->actingAs($this->student)
        ->postJson(route('student.attendance.check-in'), ['latitude' => -6.8207, 'longitude' => 107.1425])
        ->assertOk()
        ->assertJsonPath('status', 'present');

    expect(Attendance::first())
        ->status->toBe(AttendanceStatus::Present)
        ->distance_in_meters->toBeLessThan(20);
});

it('mencatat Terlambat bila melewati jam masuk + toleransi', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-18 08:30:00'));

    $this->actingAs($this->student)
        ->postJson(route('student.attendance.check-in'), ['latitude' => -6.8206, 'longitude' => 107.1425])
        ->assertJsonPath('status', 'late');
});

it('mewajibkan alasan dan selfie bila di luar radius', function () {
    $this->actingAs($this->student)
        ->postJson(route('student.attendance.check-in'), ['latitude' => -6.8306, 'longitude' => 107.1425])
        ->assertStatus(422)
        ->assertJsonPath('requires_offsite_reason', true)
        ->assertJsonPath('within_radius', false);

    expect(Attendance::count())->toBe(0);
});

it('mencatat Dinas Luar yang menunggu verifikasi mentor bila alasan & selfie lengkap', function () {
    $this->actingAs($this->student)
        ->withHeader('Accept', 'application/json')
        ->post(route('student.attendance.check-in'), [
            'latitude' => -6.8306,
            'longitude' => 107.1425,
            'notes' => 'Instalasi jaringan di kantor klien',
            'photo' => UploadedFile::fake()->image('selfie.jpg'),
        ])
        ->assertOk()
        ->assertJsonPath('status', 'offsite');

    $attendance = Attendance::first();

    expect($attendance->isPendingVerification())->toBeTrue();
    Storage::disk('public')->assertExists($attendance->photo_path);
    expect($this->internship->mentor->notifications()->count())->toBe(1);
});

it('menolak presensi masuk dua kali di hari yang sama', function () {
    $payload = ['latitude' => -6.8206, 'longitude' => 107.1425];

    $this->actingAs($this->student)->postJson(route('student.attendance.check-in'), $payload)->assertOk();
    $this->actingAs($this->student)->postJson(route('student.attendance.check-in'), $payload)->assertStatus(422);

    expect(Attendance::count())->toBe(1);
});

it('menolak presensi pulang dari luar radius', function () {
    $this->actingAs($this->student)->postJson(route('student.attendance.check-in'), ['latitude' => -6.8206, 'longitude' => 107.1425]);
    $this->travelTo(CarbonImmutable::parse('2026-11-18 16:05:00'));

    $this->actingAs($this->student)
        ->postJson(route('student.attendance.check-out'), ['latitude' => -6.8406, 'longitude' => 107.1425])
        ->assertStatus(422);

    $this->actingAs($this->student)
        ->postJson(route('student.attendance.check-out'), ['latitude' => -6.8206, 'longitude' => 107.1425])
        ->assertOk();

    expect(Attendance::first()->check_out)->toBe('16:05:00');
});

it('mentor menolak dinas luar sehingga status menjadi Alpa', function () {
    $attendance = Attendance::factory()->create([
        'internship_id' => $this->internship->id,
        'status' => AttendanceStatus::Offsite,
        'notes' => 'Survei lokasi',
    ]);

    $this->actingAs($this->internship->mentor)
        ->post(route('mentor.attendances.verify', $attendance), ['decision' => 'reject', 'note' => 'Tidak ada surat tugas'])
        ->assertRedirect();

    expect($attendance->fresh())
        ->status->toBe(AttendanceStatus::Absent)
        ->verified_by->toBe($this->internship->mentor_id);
});

it('menandai Alpa otomatis untuk siswa yang tidak presensi di hari kerja', function () {
    $this->artisan('attendance:mark-absent', ['date' => '2026-11-17'])->assertSuccessful();

    expect(Attendance::where('date', '2026-11-17')->value('status'))->toBe(AttendanceStatus::Absent);
});
