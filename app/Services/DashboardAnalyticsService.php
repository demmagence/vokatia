<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\InternshipStatus;
use App\Enums\JournalStatus;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Internship;
use App\Models\Journal;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Agregasi data untuk dashboard analitik Admin, Guru, dan Mentor.
 */
class DashboardAnalyticsService
{
    /**
     * KPI utama dashboard Admin.
     *
     * @return array<string, int|float>
     */
    public function adminSummary(): array
    {
        $activeInternships = Internship::query()->active()->count();

        return [
            'active_internships' => $activeInternships,
            'companies' => Company::query()->count(),
            'today_attendance_rate' => $this->todayAttendanceRate(Internship::query()->active(), $activeInternships),
            'pending_journals' => Journal::query()->pending()->count(),
            'pending_offsite' => $this->pendingOffsiteQuery()->count(),
        ];
    }

    /**
     * KPI dashboard Mentor Industri (hanya siswa bimbingannya).
     *
     * @return array<string, int|float>
     */
    public function mentorSummary(User $mentor): array
    {
        $students = Internship::query()->active()->forMentor($mentor)->count();

        return [
            'students' => $students,
            'pending_journals' => Journal::query()->pending()
                ->whereHas('internship', fn (Builder $query) => $query->forMentor($mentor))->count(),
            'pending_offsite' => $this->pendingOffsiteQuery()
                ->whereHas('internship', fn (Builder $query) => $query->forMentor($mentor))->count(),
            'today_attendance_rate' => $this->todayAttendanceRate(Internship::query()->active()->forMentor($mentor), $students),
        ];
    }

    /**
     * KPI dashboard Guru Pembimbing.
     *
     * @return array<string, int|float>
     */
    public function teacherSummary(User $teacher): array
    {
        $students = Internship::query()->active()->forTeacher($teacher)->count();

        return [
            'students' => $students,
            'companies' => Internship::query()->active()->forTeacher($teacher)->distinct()->count('company_id'),
            'today_attendance_rate' => $this->todayAttendanceRate(Internship::query()->active()->forTeacher($teacher), $students),
            'pending_journals' => Journal::query()->pending()
                ->whereHas('internship', fn (Builder $query) => $query->forTeacher($teacher))->count(),
        ];
    }

    /**
     * Tren presensi harian (hari kerja) dalam N hari terakhir, dikelompokkan per status.
     *
     * @param  array<int, int>|null  $internshipIds  Batasi ke penempatan tertentu (null = semua)
     * @return array{labels: array<int, string>, series: array<string, array<int, int>>}
     */
    public function attendanceTrend(int $days = 14, ?array $internshipIds = null): array
    {
        $from = now()->startOfDay()->subDays($days - 1);

        $rows = DB::table('attendances')
            ->where('date', '>=', $from->toDateString())
            ->when($internshipIds !== null, fn ($query) => $query->whereIn('internship_id', $internshipIds))
            ->groupBy('date')
            ->orderBy('date')
            ->select('date')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS present', [AttendanceStatus::Present->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS late', [AttendanceStatus::Late->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS offsite', [AttendanceStatus::Offsite->value])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) AS excused', [AttendanceStatus::Permit->value, AttendanceStatus::Sick->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS absent', [AttendanceStatus::Absent->value])
            ->get()
            ->keyBy('date');

        $labels = [];
        $series = ['present' => [], 'late' => [], 'offsite' => [], 'excused' => [], 'absent' => []];

        for ($date = $from; $date->lte(now()); $date = $date->addDay()) {
            if ($date->isWeekend()) {
                continue;
            }

            $row = $rows->get($date->toDateString());
            $labels[] = $date->translatedFormat('d M');

            foreach (array_keys($series) as $key) {
                $series[$key][] = (int) ($row->{$key} ?? 0);
            }
        }

        return ['labels' => $labels, 'series' => $series];
    }

    /**
     * Leaderboard perusahaan mitra berdasarkan tingkat kehadiran siswa dan jam kerja tervalidasi.
     *
     * Agregasi dilakukan per penempatan dahulu (subquery), baru kemudian per perusahaan,
     * untuk menghindari "fan-out" (baris berlipat) akibat JOIN presensi x jurnal.
     *
     * @return Collection<int, object{id: int, name: string, city: string, students: int, attendance_rate: float|null, approved_hours: float, approval_rate: float|null}>
     */
    public function companyLeaderboard(int $limit = 6): Collection
    {
        $present = AttendanceStatus::presentValues();
        $placeholders = implode(', ', array_fill(0, count($present), '?'));

        $attendancePerInternship = DB::table('attendances')
            ->groupBy('internship_id')
            ->select('internship_id')
            ->selectRaw('COUNT(*) AS total_days')
            ->selectRaw("SUM(CASE WHEN status IN ({$placeholders}) THEN 1 ELSE 0 END) AS present_days", $present);

        $journalsPerInternship = DB::table('journals')
            ->groupBy('internship_id')
            ->select('internship_id')
            ->selectRaw('COUNT(*) AS journals')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS approved', [JournalStatus::Approved->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN duration_hours ELSE 0 END) AS approved_hours', [JournalStatus::Approved->value]);

        return DB::table('companies as c')
            ->join('internships as i', 'i.company_id', '=', 'c.id')
            ->leftJoinSub($attendancePerInternship, 'a', 'a.internship_id', '=', 'i.id')
            ->leftJoinSub($journalsPerInternship, 'j', 'j.internship_id', '=', 'i.id')
            ->where('i.status', InternshipStatus::Active->value)
            ->groupBy('c.id', 'c.name', 'c.city')
            ->select('c.id', 'c.name', 'c.city')
            ->selectRaw('COUNT(i.id) AS students')
            ->selectRaw('ROUND(SUM(a.present_days) / NULLIF(SUM(a.total_days), 0) * 100, 1) AS attendance_rate')
            ->selectRaw('COALESCE(SUM(j.approved_hours), 0) AS approved_hours')
            ->selectRaw('ROUND(SUM(j.approved) / NULLIF(SUM(j.journals), 0) * 100, 1) AS approval_rate')
            ->orderByDesc('attendance_rate')
            ->orderByDesc('approved_hours')
            ->limit($limit)
            ->get();
    }

    /**
     * Data peta sebaran penempatan PKL (marker per perusahaan + jumlah siswa aktif).
     *
     * @param  User|null  $teacher  Bila diisi, hanya perusahaan tempat siswa bimbingan guru tersebut
     * @return Collection<int, array<string, mixed>>
     */
    public function placementMap(?User $teacher = null): Collection
    {
        // Tanpa type-hint: closure ini dipakai untuk whereHas (Builder) sekaligus with() (Relation).
        $scope = function ($query) use ($teacher) {
            $query->active()->when($teacher, fn ($q) => $q->forTeacher($teacher));
        };

        return Company::query()
            ->whereHas('internships', $scope)
            ->withCount(['internships as students_count' => $scope])
            ->with(['internships' => fn ($query) => $scope($query->select('id', 'company_id', 'student_id')->with('student:id,name'))])
            ->get(['id', 'name', 'address', 'city', 'industry_sector', 'latitude', 'longitude', 'radius_meters'])
            ->map(fn (Company $company) => [
                'name' => $company->name,
                'address' => $company->address,
                'city' => $company->city,
                'sector' => $company->industry_sector,
                'lat' => $company->latitude,
                'lng' => $company->longitude,
                'radius' => $company->radius_meters,
                'students_count' => $company->students_count,
                'students' => $company->internships->pluck('student.name')->all(),
            ]);
    }

    /**
     * Rekap status presensi hari ini untuk sekumpulan penempatan (untuk donut chart).
     *
     * @param  array<int, int>|null  $internshipIds
     * @return array<string, int>
     */
    public function todayStatusBreakdown(?array $internshipIds = null): array
    {
        $counts = Attendance::query()
            ->where('date', now()->toDateString())
            ->when($internshipIds !== null, fn ($query) => $query->whereIn('internship_id', $internshipIds))
            ->toBase()
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) AS total')
            ->pluck('total', 'status');

        return collect(AttendanceStatus::cases())
            ->mapWithKeys(fn (AttendanceStatus $status) => [$status->label() => (int) ($counts[$status->value] ?? 0)])
            ->all();
    }

    /**
     * Query presensi dinas luar yang belum diverifikasi.
     *
     * @return Builder<Attendance>
     */
    private function pendingOffsiteQuery(): Builder
    {
        return Attendance::query()
            ->where('status', AttendanceStatus::Offsite)
            ->whereNull('verified_at');
    }

    /**
     * Persentase penempatan yang sudah presensi hadir (hadir/terlambat/dinas luar) hari ini.
     *
     * @param  Builder<Internship>  $internships
     */
    private function todayAttendanceRate(Builder $internships, int $total): float
    {
        if ($total === 0 || CarbonImmutable::now()->isWeekend()) {
            return 0.0;
        }

        $present = Attendance::query()
            ->where('date', now()->toDateString())
            ->whereIn('status', AttendanceStatus::presentValues())
            ->whereIn('internship_id', $internships->select('id'))
            ->count();

        return round($present / $total * 100, 1);
    }
}
