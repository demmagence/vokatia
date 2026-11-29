<?php

namespace App\Http\Controllers\Admin;

use App\Data\HealthScore;
use App\Http\Controllers\Controller;
use App\Models\Internship;
use App\Services\CompetencyAnalyticsService;
use App\Services\DashboardAnalyticsService;
use App\Services\InternshipHealthService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard analitik global Pokja PKL.
     */
    public function __invoke(
        DashboardAnalyticsService $dashboard,
        CompetencyAnalyticsService $analytics,
        InternshipHealthService $health,
    ): View {
        $internships = Internship::query()
            ->active()
            ->with(['student:id,name,avatar_path', 'company:id,name', 'teacher:id,name'])
            ->get(['id', 'student_id', 'company_id', 'teacher_id', 'start_date', 'end_date', 'status']);

        $scores = $health->scoresFor($internships);

        return view('admin.dashboard', [
            'summary' => $dashboard->adminSummary(),
            'trend' => $dashboard->attendanceTrend(14),
            'todayBreakdown' => $dashboard->todayStatusBreakdown(),
            'departments' => $analytics->departmentAchievement(),
            'weakestCompetencies' => $analytics->weakestCompetencies(),
            'leaderboard' => $dashboard->companyLeaderboard(),
            'categoryCounts' => $scores->countBy(fn (HealthScore $score) => $score->category),
            'atRisk' => $internships
                ->filter(fn (Internship $internship) => $scores->get($internship->id)->category !== HealthScore::HEALTHY)
                ->sortBy(fn (Internship $internship) => $scores->get($internship->id)->score)
                ->take(6)
                ->values(),
            'scores' => $scores,
        ]);
    }
}
