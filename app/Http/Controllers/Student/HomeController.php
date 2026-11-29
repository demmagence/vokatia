<?php

namespace App\Http\Controllers\Student;

use App\Enums\JournalStatus;
use App\Services\AttendanceService;
use App\Services\CompetencyAnalyticsService;
use App\Services\InternshipHealthService;
use App\Services\JournalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends StudentController
{
    /**
     * Beranda siswa: status presensi hari ini, countdown Anti-Rapel, Skor Kesehatan, dan rekomendasi CP.
     */
    public function index(
        Request $request,
        AttendanceService $attendance,
        JournalService $journals,
        InternshipHealthService $health,
        CompetencyAnalyticsService $analytics,
    ): View {
        $internship = $this->internship($request);

        $journalStats = $internship->journals()
            ->toBase()
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) AS total, SUM(duration_hours) AS hours')
            ->get()
            ->keyBy('status');

        return view('student.home', [
            'internship' => $internship,
            'today' => $attendance->today($internship),
            'window' => $journals->submissionWindow($internship),
            'health' => $health->scoreFor($internship),
            'recommendations' => $analytics->recommendationsFor($internship, 2),
            'approvedHours' => (float) ($journalStats->get(JournalStatus::Approved->value)->hours ?? 0),
            'pendingCount' => (int) ($journalStats->get(JournalStatus::Pending->value)->total ?? 0),
            'revisionCount' => (int) ($journalStats->get(JournalStatus::Revision->value)->total ?? 0),
        ]);
    }
}
