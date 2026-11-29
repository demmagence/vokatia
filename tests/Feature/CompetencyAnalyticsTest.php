<?php

use App\Enums\JournalStatus;
use App\Models\Journal;
use App\Services\CompetencyAnalyticsService;
use App\Services\InternshipHealthService;
use Illuminate\Support\Facades\DB;

it('hanya menghitung jam dari jurnal yang disetujui dan tetap menampilkan CP bernilai nol', function () {
    $internship = makeInternship(competencies: 4);
    [$a, $b] = competencyIdsFor($internship);

    $approved = Journal::factory()->approved()->create(['internship_id' => $internship->id, 'date' => now()->subDays(3)]);
    $approved->competencies()->attach([$a => ['hours' => 5], $b => ['hours' => 2]]);

    $pending = Journal::factory()->create(['internship_id' => $internship->id, 'date' => now()->subDays(2)]);
    $pending->competencies()->attach([$a => ['hours' => 6]]);

    $progress = app(CompetencyAnalyticsService::class)->progressFor($internship);

    expect($progress)->toHaveCount(4)
        ->and($progress->firstWhere('id', $a)->achieved_hours)->toEqual(5.0)
        ->and($progress->firstWhere('id', $b)->achieved_hours)->toEqual(2.0)
        ->and($progress->where('achieved_hours', 0.0))->toHaveCount(2);
});

it('menyusun data radar chart dalam persen terhadap target', function () {
    $internship = makeInternship(competencies: 2);
    [$a] = competencyIdsFor($internship);

    $journal = Journal::factory()->approved()->create(['internship_id' => $internship->id]);
    $journal->competencies()->attach([$a => ['hours' => 10]]);

    $radar = app(CompetencyAnalyticsService::class)->radarChartData($internship);

    // Target CP di helper = 40 jam, sehingga 10 jam = 25%. Urutan CP mengikuti kode (acak di factory).
    expect($radar['actual'])->toEqualCanonicalizing([25.0, 0.0])
        ->and($radar['labels'])->toHaveCount(2);
});

it('menghitung skor kesehatan banyak siswa dengan jumlah query konstan (bebas N+1)', function () {
    $internships = collect(range(1, 5))->map(fn () => makeInternship());

    DB::enableQueryLog();
    $scores = app(InternshipHealthService::class)->scoresFor($internships);
    $queries = count(DB::getQueryLog());

    expect($scores)->toHaveCount(5)
        ->and($queries)->toBe(3)
        ->and($scores->first()->score)->toBeBetween(0, 100);
});

it('menolak status selain approved dihitung pada ringkasan ketercapaian', function () {
    $internship = makeInternship();
    [$a] = competencyIdsFor($internship);

    $journal = Journal::factory()->create(['internship_id' => $internship->id, 'status' => JournalStatus::Revision]);
    $journal->competencies()->attach([$a => ['hours' => 8]]);

    $summary = app(CompetencyAnalyticsService::class)->achievementSummary([$internship->id]);

    expect((float) $summary->get($internship->id)->achieved_hours)->toBe(0.0);
});
