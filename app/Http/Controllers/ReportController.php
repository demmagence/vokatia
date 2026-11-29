<?php

namespace App\Http\Controllers;

use App\Models\Internship;
use App\Services\ReportService;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    /**
     * Mengunduh rekap PKL siswa (PDF). Hak akses mengikuti InternshipPolicy::view.
     */
    public function __invoke(Internship $internship, ReportService $reports): Response
    {
        $this->authorize('view', $internship);

        return $reports->studentRecapPdf($internship);
    }
}
