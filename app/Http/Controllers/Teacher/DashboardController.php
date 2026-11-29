<?php

namespace App\Http\Controllers\Teacher;

use App\Data\HealthScore;
use App\Http\Controllers\Controller;
use App\Models\Internship;
use App\Services\DashboardAnalyticsService;
use App\Services\InternshipHealthService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard Guru Pembimbing: monitoring seluruh siswa bimbingan lintas perusahaan,
     * diurutkan dari Skor Kesehatan terendah agar siswa berisiko langsung terlihat.
     */
    public function __invoke(Request $request, DashboardAnalyticsService $dashboard, InternshipHealthService $health): View
    {
        $teacher = $request->user();
        $filter = in_array($request->query('filter'), [HealthScore::RISK, HealthScore::WARNING, HealthScore::HEALTHY], true)
            ? $request->query('filter')
            : null;

        $internships = Internship::query()
            ->active()
            ->forTeacher($teacher)
            ->with([
                'student:id,name,avatar_path',
                'student.studentProfile:id,user_id,department_id,class_name',
                'student.studentProfile.department:id,code',
                'company:id,name,city',
            ])
            ->withCount(['journals as pending_journals_count' => fn ($query) => $query->pending()])
            ->get();

        $scores = $health->scoresFor($internships);

        $students = $internships
            ->sortBy(fn (Internship $internship) => $scores->get($internship->id)->score)
            ->when($filter, fn ($collection) => $collection->filter(
                fn (Internship $internship) => $scores->get($internship->id)->category === $filter
            ))
            ->values();

        return view('teacher.dashboard', [
            'summary' => $dashboard->teacherSummary($teacher),
            'students' => $students,
            'scores' => $scores,
            'categoryCounts' => $scores->countBy(fn (HealthScore $score) => $score->category),
            'filter' => $filter,
            'trend' => $dashboard->attendanceTrend(10, $internships->modelKeys()),
        ]);
    }
}
