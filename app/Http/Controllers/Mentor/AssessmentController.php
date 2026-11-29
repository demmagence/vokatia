<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mentor\AssessmentRequest;
use App\Models\Internship;
use App\Services\AssessmentService;
use App\Services\CompetencyAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    /**
     * Form penilaian akhir per CP. Progres jam ditampilkan sebagai acuan objektif bagi mentor.
     */
    public function edit(Internship $internship, CompetencyAnalyticsService $analytics): View
    {
        $this->authorize('assess', $internship);

        $internship->load(['student:id,name', 'student.studentProfile.department:id,code,name']);

        return view('mentor.assessment', [
            'internship' => $internship,
            'progress' => $analytics->progressFor($internship),
            'scores' => $internship->assessments()->pluck('score', 'competency_id'),
        ]);
    }

    /**
     * Menyimpan penilaian akhir & menerbitkan kode sertifikat.
     */
    public function update(AssessmentRequest $request, Internship $internship, AssessmentService $assessments): RedirectResponse
    {
        $assessments->submit(
            $request->user(),
            $internship,
            $request->validated('scores'),
            (int) $request->validated('attitude_score'),
            $request->validated('final_notes'),
        );

        return redirect()->route('internships.show', $internship)
            ->with('success', 'Penilaian akhir tersimpan. Sertifikat kompetensi siswa kini dapat diunduh.');
    }
}
