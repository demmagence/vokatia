<?php

namespace App\Services;

use App\Enums\InternshipStatus;
use App\Enums\JournalStatus;
use App\Models\Internship;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Competency Matrix & Skill-Gap Analyzer.
 *
 * Progres kompetensi tidak disimpan di tabel tersendiri, melainkan dihitung dari
 * jam jurnal yang sudah disetujui Mentor (single source of truth) menggunakan
 * query agregasi, lalu di-cache dan di-invalidate setiap kali ada approval baru.
 */
class CompetencyAnalyticsService
{
    /**
     * Mengambil progres jam per Capaian Pembelajaran (CP) untuk satu penempatan PKL.
     *
     * Hanya jurnal berstatus approved yang dihitung. Nilai mentah (jam tercapai) di-cache,
     * sedangkan nilai turunan (target proporsional & gap) dihitung ulang setiap pemanggilan
     * karena bergantung pada tanggal hari ini.
     *
     * @return Collection<int, object{id: int, code: string, title: string, target_hours: int, achieved_hours: float, percentage: float, expected_hours: float, gap_hours: float}>
     */
    public function progressFor(Internship $internship): Collection
    {
        $rows = Cache::remember(
            $this->cacheKey($internship->id),
            now()->addMinutes((int) config('vokatia.progress_cache_minutes')),
            fn () => $this->progressQuery($internship)->get()->map(fn (object $row) => (array) $row)->all(),
        );

        $elapsed = $internship->elapsedRatio();

        return collect($rows)->map(function (array $row) use ($elapsed) {
            $target = (int) $row['target_hours'];
            $achieved = round((float) $row['achieved_hours'], 1);
            $expected = round($target * $elapsed, 1);

            return (object) [
                'id' => (int) $row['id'],
                'code' => $row['code'],
                'title' => $row['title'],
                'target_hours' => $target,
                'achieved_hours' => $achieved,
                'percentage' => $target > 0 ? round(min(100, $achieved / $target * 100), 1) : 0.0,
                'expected_hours' => $expected,
                'gap_hours' => round(max(0, $expected - $achieved), 1),
            ];
        });
    }

    /**
     * Query agregasi progres CP: competencies LEFT JOIN (subquery jam approved milik penempatan ini).
     *
     * LEFT JOIN dipakai agar CP yang belum pernah dikerjakan tetap muncul dengan nilai 0
     * (justru CP inilah yang paling penting terlihat pada analisis kesenjangan).
     * Subquery difilter per internship_id sehingga memanfaatkan index journals(internship_id, status).
     */
    private function progressQuery(Internship $internship): Builder
    {
        $approvedHours = $this->approvedHoursSubquery()->where('j.internship_id', $internship->id);

        return DB::table('competencies as c')
            ->leftJoinSub($approvedHours, 'ah', 'ah.competency_id', '=', 'c.id')
            // Subquery: jurusan siswa diambil langsung dari student_profiles tanpa memuat relasi.
            ->where('c.department_id', function ($query) use ($internship) {
                $query->select('department_id')
                    ->from('student_profiles')
                    ->where('user_id', $internship->student_id);
            })
            ->orderBy('c.code')
            ->select('c.id', 'c.code', 'c.title', 'c.target_hours')
            ->selectRaw('COALESCE(ah.hours, 0) AS achieved_hours');
    }

    /**
     * Menyusun data Radar Chart kesenjangan kompetensi (dalam persen terhadap target).
     *
     * Dataset 1 "Target Proporsional": seberapa jauh seharusnya siswa sudah mencapai CP
     * berdasarkan waktu PKL yang telah berjalan. Dataset 2 "Capaian Aktual".
     *
     * @return array{labels: array<int, string>, titles: array<int, string>, expected: array<int, float>, actual: array<int, float>}
     */
    public function radarChartData(Internship $internship): array
    {
        $progress = $this->progressFor($internship);
        $expectedPercent = round($internship->elapsedRatio() * 100, 1);

        return [
            'labels' => $progress->pluck('code')->all(),
            'titles' => $progress->pluck('title')->all(),
            'expected' => $progress->map(fn () => $expectedPercent)->all(),
            'actual' => $progress->pluck('percentage')->all(),
        ];
    }

    /**
     * Rekomendasi Fokus Belajar: CP dengan kesenjangan terbesar terhadap target proporsional.
     *
     * @return Collection<int, object{code: string, title: string, percentage: float, gap_hours: float, message: string}>
     */
    public function recommendationsFor(Internship $internship, int $limit = 3): Collection
    {
        $remainingWeeks = $internship->remainingWeeks();

        return $this->progressFor($internship)
            ->filter(fn (object $row) => $row->gap_hours > 0 && $row->percentage < 100)
            ->sortByDesc('gap_hours')
            ->take($limit)
            ->values()
            ->map(fn (object $row) => (object) [
                'code' => $row->code,
                'title' => $row->title,
                'percentage' => $row->percentage,
                'gap_hours' => $row->gap_hours,
                'message' => "{$row->code} baru {$row->percentage}% dari target, tertinggal {$row->gap_hours} jam"
                    .($remainingWeeks > 0 ? " dengan sisa {$remainingWeeks} minggu — prioritaskan." : '.'),
            ]);
    }

    /**
     * Ringkasan ketercapaian CP untuk banyak penempatan sekaligus (dipakai Skor Kesehatan PKL).
     *
     * Satu query untuk seluruh penempatan (bebas N+1): JOIN internships -> student_profiles
     * -> competencies, LEFT JOIN subquery jam approved per (internship, competency),
     * lalu GROUP BY internship. Jam yang melebihi target CP dipotong (LEAST) agar satu CP
     * yang sangat dominan tidak menutupi CP lain yang tertinggal.
     *
     * @param  array<int, int>  $internshipIds
     * @return Collection<int, object{internship_id: int, target_hours: float, achieved_hours: float}> Di-key berdasarkan internship_id
     */
    public function achievementSummary(array $internshipIds): Collection
    {
        if ($internshipIds === []) {
            return collect();
        }

        return DB::table('internships as i')
            ->join('student_profiles as sp', 'sp.user_id', '=', 'i.student_id')
            ->join('competencies as c', 'c.department_id', '=', 'sp.department_id')
            ->leftJoinSub($this->approvedHoursSubquery(), 'ah', function ($join) {
                $join->on('ah.internship_id', '=', 'i.id')->on('ah.competency_id', '=', 'c.id');
            })
            ->whereIn('i.id', $internshipIds)
            ->groupBy('i.id')
            ->selectRaw('i.id AS internship_id')
            ->selectRaw('SUM(c.target_hours) AS target_hours')
            ->selectRaw('SUM(LEAST(COALESCE(ah.hours, 0), c.target_hours)) AS achieved_hours')
            ->get()
            ->keyBy('internship_id');
    }

    /**
     * Rata-rata ketercapaian CP per jurusan untuk seluruh siswa yang sedang PKL (dashboard Admin).
     *
     * @return Collection<int, object{code: string, name: string, students: int, achievement: float}>
     */
    public function departmentAchievement(): Collection
    {
        return DB::table('internships as i')
            ->join('student_profiles as sp', 'sp.user_id', '=', 'i.student_id')
            ->join('departments as d', 'd.id', '=', 'sp.department_id')
            ->join('competencies as c', 'c.department_id', '=', 'd.id')
            ->leftJoinSub($this->approvedHoursSubquery(), 'ah', function ($join) {
                $join->on('ah.internship_id', '=', 'i.id')->on('ah.competency_id', '=', 'c.id');
            })
            ->where('i.status', InternshipStatus::Active->value)
            ->groupBy('d.id', 'd.code', 'd.name')
            ->orderBy('d.code')
            ->select('d.code', 'd.name')
            ->selectRaw('COUNT(DISTINCT i.id) AS students')
            ->selectRaw('ROUND(SUM(LEAST(COALESCE(ah.hours, 0), c.target_hours)) / NULLIF(SUM(c.target_hours), 0) * 100, 1) AS achievement')
            ->get();
    }

    /**
     * CP dengan ketercapaian rata-rata terendah di seluruh sekolah.
     *
     * Insight untuk Pokja PKL: CP yang jarang tersentuh di industri menandakan
     * perlunya penyesuaian kurikulum atau pemilihan mitra industri (link & match).
     *
     * @return Collection<int, object{code: string, title: string, department: string, students: int, avg_hours: float, target_hours: int, achievement: float}>
     */
    public function weakestCompetencies(int $limit = 5): Collection
    {
        return DB::table('internships as i')
            ->join('student_profiles as sp', 'sp.user_id', '=', 'i.student_id')
            ->join('competencies as c', 'c.department_id', '=', 'sp.department_id')
            ->join('departments as d', 'd.id', '=', 'c.department_id')
            ->leftJoinSub($this->approvedHoursSubquery(), 'ah', function ($join) {
                $join->on('ah.internship_id', '=', 'i.id')->on('ah.competency_id', '=', 'c.id');
            })
            ->where('i.status', InternshipStatus::Active->value)
            ->groupBy('c.id', 'c.code', 'c.title', 'c.target_hours', 'd.code')
            ->select('c.code', 'c.title', 'c.target_hours', 'd.code AS department')
            ->selectRaw('COUNT(DISTINCT i.id) AS students')
            ->selectRaw('ROUND(AVG(COALESCE(ah.hours, 0)), 1) AS avg_hours')
            ->selectRaw('ROUND(AVG(LEAST(COALESCE(ah.hours, 0), c.target_hours)) / c.target_hours * 100, 1) AS achievement')
            ->orderBy('achievement')
            ->limit($limit)
            ->get();
    }

    /**
     * Menghapus cache progres CP sebuah penempatan (dipanggil setelah approval jurnal).
     */
    public function forgetProgress(int $internshipId): void
    {
        Cache::forget($this->cacheKey($internshipId));
    }

    /**
     * Subquery: total jam approved per (internship, competency).
     *
     * SELECT j.internship_id, jc.competency_id, SUM(jc.hours) AS hours
     * FROM journal_competency jc JOIN journals j ON j.id = jc.journal_id
     * WHERE j.status = 'approved' GROUP BY j.internship_id, jc.competency_id
     */
    private function approvedHoursSubquery(): Builder
    {
        return DB::table('journal_competency as jc')
            ->join('journals as j', 'j.id', '=', 'jc.journal_id')
            ->where('j.status', JournalStatus::Approved->value)
            ->groupBy('j.internship_id', 'jc.competency_id')
            ->select('j.internship_id', 'jc.competency_id')
            ->selectRaw('SUM(jc.hours) AS hours');
    }

    private function cacheKey(int $internshipId): string
    {
        return "competency-progress:{$internshipId}";
    }
}
