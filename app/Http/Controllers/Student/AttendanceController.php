<?php

namespace App\Http\Controllers\Student;

use App\Http\Requests\Student\CheckInRequest;
use App\Http\Requests\Student\LocationRequest;
use App\Services\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends StudentController
{
    public function __construct(private readonly AttendanceService $attendance) {}

    /**
     * Halaman presensi: peta geofence, tombol check-in/out, dan kalender riwayat bulanan.
     */
    public function index(Request $request): View
    {
        $internship = $this->internship($request);
        $month = CarbonImmutable::parse($request->query('month', now()->format('Y-m')).'-01');

        return view('student.attendance', [
            'internship' => $internship,
            'company' => $internship->company,
            'today' => $this->attendance->today($internship),
            'calendar' => $this->attendance->monthCalendar($internship, $month),
            'demoMode' => config('vokatia.demo_mode'),
        ]);
    }

    /**
     * Pratinjau jarak ke lokasi industri (dihitung di server dengan Haversine).
     */
    public function preview(LocationRequest $request): JsonResponse
    {
        $result = $this->attendance->preview(
            $this->internship($request),
            (float) $request->validated('latitude'),
            (float) $request->validated('longitude'),
        );

        return response()->json($result->toArray());
    }

    /**
     * Presensi masuk. Pelanggaran aturan dikembalikan sebagai HTTP 422 oleh BusinessRuleException.
     */
    public function checkIn(CheckInRequest $request): JsonResponse
    {
        $attendance = $this->attendance->checkIn(
            $this->internship($request),
            (float) $request->validated('latitude'),
            (float) $request->validated('longitude'),
            $request->validated('notes'),
            $request->file('photo'),
        );

        return response()->json([
            'message' => "Presensi masuk berhasil dicatat: {$attendance->status->label()} ({$attendance->distance_in_meters} m dari lokasi).",
            'status' => $attendance->status->value,
        ]);
    }

    /**
     * Presensi pulang.
     */
    public function checkOut(LocationRequest $request): JsonResponse
    {
        $attendance = $this->attendance->checkOut(
            $this->internship($request),
            (float) $request->validated('latitude'),
            (float) $request->validated('longitude'),
        );

        return response()->json([
            'message' => "Presensi pulang berhasil dicatat pukul {$attendance->check_out}.",
        ]);
    }
}
