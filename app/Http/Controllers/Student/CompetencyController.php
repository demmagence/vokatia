<?php

namespace App\Http\Controllers\Student;

use App\Services\AssessmentService;
use App\Services\CompetencyAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompetencyController extends StudentController
{
    /**
     * Competency Matrix siswa: Radar Chart skill-gap, progres per CP, dan rekomendasi fokus belajar.
     */
    public function index(Request $request, CompetencyAnalyticsService $analytics, AssessmentService $assessments): View
    {
        $internship = $this->internship($request);

        return view('student.competencies', [
            'internship' => $internship,
            'progress' => $analytics->progressFor($internship),
            'radar' => $analytics->radarChartData($internship),
            'recommendations' => $analytics->recommendationsFor($internship),
            'summary' => $assessments->summary($internship),
            'elapsedPercent' => round($internship->elapsedRatio() * 100),
        ]);
    }
}
