<?php

use App\Enums\JournalStatus;
use App\Models\Journal;
use App\Models\User;
use App\Services\CompetencyAnalyticsService;
use App\Services\JournalReviewService;

beforeEach(function () {
    $this->internship = makeInternship();
    [$first, $second] = competencyIdsFor($this->internship);
    $this->competencyId = $first;

    $this->journals = collect(range(1, 3))->map(function (int $day) use ($first, $second) {
        $journal = Journal::factory()->create([
            'internship_id' => $this->internship->id,
            'date' => now()->subDays($day)->toDateString(),
            'duration_hours' => 6,
        ]);
        $journal->competencies()->attach([$first => ['hours' => 4], $second => ['hours' => 2]]);

        return $journal;
    });
});

it('menyetujui banyak jurnal sekaligus (bulk-approve)', function () {
    $this->actingAs($this->internship->mentor)
        ->post(route('mentor.journals.approve'), ['journal_ids' => $this->journals->pluck('id')->all()])
        ->assertSessionHas('success');

    expect(Journal::where('status', JournalStatus::Approved)->count())->toBe(3)
        ->and(Journal::whereNotNull('reviewed_by')->count())->toBe(3)
        ->and($this->internship->student->notifications()->count())->toBe(1);
});

it('tidak menyetujui ulang jurnal yang sudah disetujui (cegah double-approve)', function () {
    $service = app(JournalReviewService::class);
    $ids = $this->journals->pluck('id')->all();

    expect($service->approve($this->internship->mentor, $ids))->toBe(3)
        ->and($service->approve($this->internship->mentor, $ids))->toBe(0);
});

it('mengabaikan jurnal milik siswa bimbingan mentor lain', function () {
    $otherMentor = User::factory()->mentor()->create();

    expect(app(JournalReviewService::class)->approve($otherMentor, $this->journals->pluck('id')->all()))->toBe(0)
        ->and(Journal::where('status', JournalStatus::Pending)->count())->toBe(3);
});

it('menginvalidasi cache sehingga progres kompetensi langsung bertambah setelah approve', function () {
    $analytics = app(CompetencyAnalyticsService::class);

    expect($analytics->progressFor($this->internship)->firstWhere('id', $this->competencyId)->achieved_hours)->toEqual(0.0);

    app(JournalReviewService::class)->approve($this->internship->mentor, $this->journals->pluck('id')->all());

    // 3 jurnal x 4 jam pada CP pertama.
    expect($analytics->progressFor($this->internship)->firstWhere('id', $this->competencyId)->achieved_hours)->toEqual(12.0);
});

it('mewajibkan catatan saat meminta revisi dan hanya untuk mentor pembimbing', function () {
    $journal = $this->journals->first();

    $this->actingAs(User::factory()->mentor()->create())
        ->post(route('mentor.journals.revision', $journal), ['feedback' => 'Tolong lengkapi deskripsi.'])
        ->assertForbidden();

    $this->actingAs($this->internship->mentor)
        ->post(route('mentor.journals.revision', $journal), ['feedback' => ''])
        ->assertSessionHasErrors('feedback');

    $this->actingAs($this->internship->mentor)
        ->post(route('mentor.journals.revision', $journal), ['feedback' => 'Tolong lengkapi deskripsi kegiatan.'])
        ->assertSessionHas('success');

    expect($journal->fresh()->status)->toBe(JournalStatus::Revision);
});
