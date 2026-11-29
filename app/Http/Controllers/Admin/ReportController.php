<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AttendanceExportRequest;
use App\Models\Internship;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    /**
     * Pusat laporan: ekspor CSV massal dan unduh rekap PDF per siswa.
     */
    public function index(): View
    {
        return view('admin.reports', [
            'internships' => Internship::query()
                ->active()
                ->with(['student:id,name', 'company:id,name'])
                ->get(['id', 'student_id', 'company_id', 'assessed_at'])
                ->sortBy('student.name')
                ->values(),
            'defaultFrom' => now()->startOfMonth()->toDateString(),
            'defaultTo' => now()->toDateString(),
        ]);
    }

    public function recap(): StreamedResponse
    {
        return $this->reports->recapCsv();
    }

    public function attendance(AttendanceExportRequest $request): StreamedResponse
    {
        return $this->reports->attendanceCsv(
            CarbonImmutable::parse($request->validated('from')),
            CarbonImmutable::parse($request->validated('to')),
        );
    }
}
