<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\Internship;
use App\Models\Journal;
use App\Services\DashboardAnalyticsService;
use App\Services\InternshipHealthService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard Mentor: KPI, daftar siswa bimbingan dengan Skor Kesehatan, dan antrean jurnal.
     */
    public function __invoke(Request $request, DashboardAnalyticsService $dashboard, InternshipHealthService $health): View
    {
        $mentor = $request->user();

        $students = Internship::query()
            ->active()
            ->forMentor($mentor)
            ->with([
                'student:id,name,avatar_path',
                'student.studentProfile:id,user_id,department_id,class_name',
                'student.studentProfile.department:id,code',
            ])
            ->withCount(['journals as pending_journals_count' => fn ($query) => $query->pending()])
            ->get();

        return view('mentor.dashboard', [
            'summary' => $dashboard->mentorSummary($mentor),
            'students' => $students,
            'scores' => $health->scoresFor($students),
            'trend' => $dashboard->attendanceTrend(10, $students->modelKeys()),
            'pendingJournals' => Journal::query()
                ->pending()
                ->whereIn('internship_id', $students->modelKeys())
                ->with('internship:id,student_id', 'internship.student:id,name')
                ->oldest('date')
                ->limit(5)
                ->get(['id', 'internship_id', 'date', 'title', 'duration_hours']),
        ]);
    }
}
