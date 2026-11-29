<?php

namespace App\Http\Controllers\Mentor;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mentor\VerifyAttendanceRequest;
use App\Models\Attendance;
use App\Models\Internship;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceVerificationController extends Controller
{
    /**
     * Daftar presensi dinas luar yang menunggu verifikasi + riwayat verifikasi terakhir.
     */
    public function index(Request $request): View
    {
        $internshipIds = Internship::query()->forMentor($request->user())->pluck('id');
        $relations = ['internship:id,student_id,company_id', 'internship.student:id,name,avatar_path', 'internship.company:id,name'];

        return view('mentor.attendances', [
            'pending' => Attendance::query()
                ->whereIn('internship_id', $internshipIds)
                ->where('status', AttendanceStatus::Offsite)
                ->whereNull('verified_at')
                ->with($relations)
                ->latest('date')
                ->get(),
            'history' => Attendance::query()
                ->whereIn('internship_id', $internshipIds)
                ->whereNotNull('verified_at')
                ->with($relations)
                ->latest('verified_at')
                ->limit(10)
                ->get(),
        ]);
    }

    /**
     * Menyetujui atau menolak presensi dinas luar.
     */
    public function verify(VerifyAttendanceRequest $request, Attendance $attendance, AttendanceService $service): RedirectResponse
    {
        $approved = $request->validated('decision') === 'approve';
        $service->verifyOffsite($request->user(), $attendance, $approved, $request->validated('note'));

        return back()->with('success', $approved
            ? 'Presensi dinas luar disetujui.'
            : 'Presensi dinas luar ditolak dan dicatat sebagai Alpa.');
    }
}
