<?php

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Models\Attendance;
use App\Models\Journal;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-18 19:00:00'));
    $this->internship = makeInternship();
    $this->student = $this->internship->student;
    $this->competencies = competencyIdsFor($this->internship);

    // Presensi valid 5 hari terakhir.
    foreach (range(0, 5) as $offset) {
        Attendance::factory()->create([
            'internship_id' => $this->internship->id,
            'date' => now()->subDays($offset)->toDateString(),
            'status' => AttendanceStatus::Present,
        ]);
    }
});

/**
 * Payload jurnal valid dengan alokasi 4 + 3 jam ke dua CP.
 *
 * @return array<string, mixed>
 */
function journalPayload(array $competencies, string $date, array $overrides = []): array
{
    return [
        'date' => $date,
        'title' => 'Membuat REST API data pelanggan',
        'description' => 'Membangun endpoint CRUD pelanggan lengkap dengan validasi dan pengujian menggunakan Postman.',
        'duration_hours' => 7,
        'competencies' => [
            ['id' => $competencies[0], 'hours' => 4],
            ['id' => $competencies[1], 'hours' => 3],
        ],
        ...$overrides,
    ];
}

it('menerima jurnal H-2 beserta alokasi jam per CP', function () {
    $this->actingAs($this->student)
        ->post(route('student.journals.store'), journalPayload($this->competencies, '2026-11-16'))
        ->assertRedirect(route('student.journals.index'))
        ->assertSessionHasNoErrors();

    $journal = Journal::with('competencies')->first();

    expect($journal->status)->toBe(JournalStatus::Pending)
        ->and($journal->competencies->sum('pivot.hours'))->toEqual(7.0)
        ->and($this->internship->mentor->notifications()->count())->toBe(1);
});

it('mengunci jurnal yang melewati batas H+2 (Anti-Rapel)', function () {
    $this->actingAs($this->student)
        ->post(route('student.journals.store'), journalPayload($this->competencies, '2026-11-15'))
        ->assertSessionHasErrors('business');

    expect(Journal::count())->toBe(0);
});

it('menolak jurnal untuk tanggal yang akan datang', function () {
    $this->actingAs($this->student)
        ->post(route('student.journals.store'), journalPayload($this->competencies, '2026-11-19'))
        ->assertSessionHasErrors('business');
});

it('menolak jurnal ganda pada tanggal yang sama', function () {
    $payload = journalPayload($this->competencies, '2026-11-18');

    $this->actingAs($this->student)->post(route('student.journals.store'), $payload)->assertSessionHasNoErrors();
    $this->actingAs($this->student)->post(route('student.journals.store'), $payload)->assertSessionHasErrors('business');

    expect(Journal::count())->toBe(1);
});

it('menolak jurnal pada hari tanpa presensi valid', function () {
    Attendance::where('date', '2026-11-17')->update(['status' => AttendanceStatus::Sick]);

    $this->actingAs($this->student)
        ->post(route('student.journals.store'), journalPayload($this->competencies, '2026-11-17'))
        ->assertSessionHasErrors('business');
});

it('menolak bila total jam CP tidak sama dengan durasi jurnal', function () {
    $this->actingAs($this->student)
        ->post(route('student.journals.store'), journalPayload($this->competencies, '2026-11-18', ['duration_hours' => 8]))
        ->assertSessionHasErrors(['business' => 'Total jam per Capaian Pembelajaran (7 jam) harus sama dengan durasi jurnal (8 jam).']);
});

it('menolak CP milik jurusan lain', function () {
    $foreign = competencyIdsFor(makeInternship());

    $this->actingAs($this->student)
        ->post(route('student.journals.store'), journalPayload($foreign, '2026-11-18'))
        ->assertSessionHasErrors('business');
});

it('mengizinkan siswa memperbaiki jurnal revisi dan mengembalikannya ke status pending', function () {
    $journal = Journal::factory()->create([
        'internship_id' => $this->internship->id,
        'date' => '2026-11-10',
        'status' => JournalStatus::Revision,
        'reviewed_at' => now()->subDay(),
        'duration_hours' => 7,
    ]);

    $this->actingAs($this->student)
        ->put(route('student.journals.update', $journal), journalPayload($this->competencies, '2026-11-10'))
        ->assertSessionHasNoErrors();

    expect($journal->fresh()->status)->toBe(JournalStatus::Pending);
});
