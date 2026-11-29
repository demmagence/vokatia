<?php

namespace App\Services;

use App\Data\HealthScore;
use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Models\Internship;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Skor Kesehatan PKL (0-100): indikator dini siswa yang berisiko gagal PKL.
 *
 * Komponen & bobot (dapat diatur di config/vokatia.php):
 * - Kehadiran          : hari hadir / hari kerja yang telah berjalan
 * - Ketepatan Waktu    : hadir tepat waktu / (tepat waktu + terlambat)
 * - Disiplin Jurnal    : jurnal terisi / hari hadir yang jendela H+2-nya sudah tertutup
 * - Rasio Persetujuan  : jurnal disetujui / (disetujui + revisi)
 * - Ketercapaian CP    : capaian jam CP / target proporsional terhadap waktu berjalan
 */
class InternshipHealthService
{
    public function __construct(private readonly CompetencyAnalyticsService $analytics) {}

    /**
     * Menghitung Skor Kesehatan untuk banyak penempatan sekaligus.
     *
     * Bebas N+1: berapa pun jumlah siswa, hanya dibutuhkan 3 query agregasi
     * (presensi, jurnal, dan ketercapaian CP) yang di-GROUP BY internship_id.
     *
     * @param  Collection<int, Internship>  $internships
     * @return Collection<int, HealthScore> Di-key berdasarkan internship_id
     */
    public function scoresFor(Collection $internships): Collection
    {
        if ($internships->isEmpty()) {
            return collect();
        }

        $ids = $internships->pluck('id')->all();
        $today = now()->startOfDay();
        $closedBefore = $today->subDays((int) config('vokatia.journal_window_days'))->toDateString();

        $attendance = $this->attendanceStats($ids, $today->toDateString(), $closedBefore);
        $journals = $this->journalStats($ids, $closedBefore);
        $competency = $this->analytics->achievementSummary($ids);

        return $internships->mapWithKeys(fn (Internship $internship) => [
            $internship->id => $this->calculate(
                $internship,
                $attendance->get($internship->id),
                $journals->get($internship->id),
                $competency->get($internship->id),
                $today,
            ),
        ]);
    }

    /**
     * Menghitung Skor Kesehatan untuk satu penempatan.
     */
    public function scoreFor(Internship $internship): HealthScore
    {
        return $this->scoresFor(collect([$internship]))->first();
    }

    /**
     * Menghitung jumlah hari kerja (Senin-Jumat) dalam rentang tanggal inklusif.
     */
    public function workingDaysBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        if ($to->lt($from)) {
            return 0;
        }

        $days = 0;

        for ($date = $from; $date->lte($to); $date = $date->addDay()) {
            $days += $date->isWeekday() ? 1 : 0;
        }

        return $days;
    }

    /**
     * Statistik presensi per penempatan hingga kemarin (presensi hari ini belum final).
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, object>
     */
    private function attendanceStats(array $ids, string $today, string $closedBefore): Collection
    {
        $present = AttendanceStatus::presentValues();
        $placeholders = implode(', ', array_fill(0, count($present), '?'));

        return DB::table('attendances')
            ->whereIn('internship_id', $ids)
            ->where('date', '<', $today)
            ->groupBy('internship_id')
            ->select('internship_id')
            ->selectRaw("SUM(CASE WHEN status IN ({$placeholders}) THEN 1 ELSE 0 END) AS present_days", $present)
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS on_time_days', [AttendanceStatus::Present->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS late_days', [AttendanceStatus::Late->value])
            ->selectRaw(
                "SUM(CASE WHEN status IN ({$placeholders}) AND date < ? THEN 1 ELSE 0 END) AS closed_present_days",
                [...$present, $closedBefore],
            )
            ->get()
            ->keyBy('internship_id');
    }

    /**
     * Statistik jurnal per penempatan.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, object>
     */
    private function journalStats(array $ids, string $closedBefore): Collection
    {
        return DB::table('journals')
            ->whereIn('internship_id', $ids)
            ->groupBy('internship_id')
            ->select('internship_id')
            ->selectRaw('SUM(CASE WHEN date < ? THEN 1 ELSE 0 END) AS closed_journals', [$closedBefore])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS approved', [JournalStatus::Approved->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS revision', [JournalStatus::Revision->value])
            ->get()
            ->keyBy('internship_id');
    }

    /**
     * Menggabungkan statistik menjadi skor berbobot dan kategori.
     */
    private function calculate(
        Internship $internship,
        ?object $attendance,
        ?object $journals,
        ?object $competency,
        CarbonImmutable $today,
    ): HealthScore {
        $lastCountedDay = $today->subDay()->min($internship->end_date);
        $workingDays = $this->workingDaysBetween($internship->start_date, $lastCountedDay);

        $onTime = (int) ($attendance->on_time_days ?? 0);
        $late = (int) ($attendance->late_days ?? 0);
        $approved = (int) ($journals->approved ?? 0);
        $revision = (int) ($journals->revision ?? 0);

        $elapsed = $internship->elapsedRatio($today);
        $achievedRatio = $this->ratio((float) ($competency->achieved_hours ?? 0), (float) ($competency->target_hours ?? 0));

        $components = [
            'attendance' => $this->ratio((int) ($attendance->present_days ?? 0), $workingDays),
            'punctuality' => $this->ratio($onTime, $onTime + $late),
            'journal_discipline' => $this->ratio((int) ($journals->closed_journals ?? 0), (int) ($attendance->closed_present_days ?? 0)),
            'approval' => $this->ratio($approved, $approved + $revision),
            'competency' => $elapsed > 0 ? round(min(1, $achievedRatio / $elapsed), 4) : 1.0,
        ];

        $weights = config('vokatia.health_weights');
        $score = 0.0;

        foreach ($components as $key => $value) {
            $score += $value * $weights[$key];
        }

        $score = (int) round($score);

        return new HealthScore($score, $this->categorize($score), $components);
    }

    /**
     * Menentukan kategori berdasarkan ambang di konfigurasi.
     */
    private function categorize(int $score): string
    {
        $thresholds = config('vokatia.health_thresholds');

        return match (true) {
            $score >= $thresholds['healthy'] => HealthScore::HEALTHY,
            $score >= $thresholds['warning'] => HealthScore::WARNING,
            default => HealthScore::RISK,
        };
    }

    /**
     * Rasio aman (0.0 - 1.0). Bila penyebut 0 (belum ada data), dianggap sempurna
     * agar siswa yang baru mulai PKL tidak langsung dicap berisiko.
     */
    private function ratio(int|float $numerator, int|float $denominator): float
    {
        return $denominator <= 0 ? 1.0 : round(min(1, $numerator / $denominator), 4);
    }
}
