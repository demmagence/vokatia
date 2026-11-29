<?php

namespace App\Http\Controllers;

use App\Models\Internship;
use App\Services\AssessmentService;
use App\Services\AttendanceService;
use App\Services\CompetencyAnalyticsService;
use App\Services\InternshipHealthService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Detail monitoring satu siswa PKL untuk Admin, Guru Pembimbing, dan Mentor Industri.
 */
class InternshipDetailController extends Controller
{
    public function __construct(
        private readonly CompetencyAnalyticsService $analytics,
        private readonly InternshipHealthService $health,
        private readonly AttendanceService $attendance,
        private readonly AssessmentService $assessments,
    ) {}

    /**
     * Menampilkan Skor Kesehatan, Radar Chart skill-gap, kalender presensi, dan jurnal siswa.
     */
    public function __invoke(Request $request, Internship $internship): View
    {
        $this->authorize('view', $internship);

        $internship->load(['student.studentProfile.department', 'company', 'teacher', 'mentor']);

        $month = CarbonImmutable::parse($request->query('month', now()->format('Y-m')).'-01');

        return view('internships.show', [
            'internship' => $internship,
            'health' => $this->health->scoreFor($internship),
            'progress' => $this->analytics->progressFor($internship),
            'radar' => $this->analytics->radarChartData($internship),
            'recommendations' => $this->analytics->recommendationsFor($internship),
            'calendar' => $this->attendance->monthCalendar($internship, $month),
            'summary' => $this->assessments->summary($internship),
            'journals' => $internship->journals()
                ->with('competencies:id,code')
                ->latest('date')
                ->paginate(10)
                ->withQueryString(),
        ]);
    }
}
