<?php

namespace App\Services;

use App\Data\GeofenceResult;
use App\Enums\AttendanceStatus;
use App\Enums\InternshipStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Internship;
use App\Models\User;
use App\Notifications\OffsiteAttendanceSubmittedNotification;
use App\Notifications\OffsiteAttendanceVerifiedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Logika presensi harian siswa berbasis Smart Geofencing.
 */
class AttendanceService
{
    public function __construct(
        private readonly GeofencingService $geofencing,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * Mengambil presensi hari ini untuk sebuah penempatan (null bila belum presensi).
     */
    public function today(Internship $internship): ?Attendance
    {
        // Kolom bertipe DATE dibandingkan langsung (bukan whereDate) agar index unique tetap terpakai.
        return $internship->attendances()
            ->where('date', now()->toDateString())
            ->first();
    }

    /**
     * Pratinjau jarak siswa ke lokasi industri tanpa menyimpan presensi.
     * Dipakai UI untuk menentukan apakah form dinas luar perlu ditampilkan.
     */
    public function preview(Internship $internship, float $latitude, float $longitude): GeofenceResult
    {
        return $this->geofencing->evaluate($internship->loadMissing('company')->company, $latitude, $longitude);
    }

    /**
     * Memproses presensi masuk (check-in) siswa.
     *
     * Alur penentuan status:
     * 1. Di dalam radius & sebelum batas toleransi  -> Hadir (present).
     * 2. Di dalam radius & melewati batas toleransi -> Terlambat (late).
     * 3. Di luar radius -> wajib alasan + foto selfie -> Dinas Luar (offsite),
     *    berstatus "menunggu verifikasi" hingga Mentor memvalidasi.
     *
     * @param  string|null  $notes  Alasan dinas luar (wajib bila di luar radius)
     * @param  UploadedFile|null  $photo  Foto selfie bukti (wajib bila di luar radius)
     *
     * @throws BusinessRuleException Jika periode PKL tidak aktif, sudah presensi, atau data dinas luar tidak lengkap
     */
    public function checkIn(
        Internship $internship,
        float $latitude,
        float $longitude,
        ?string $notes = null,
        ?UploadedFile $photo = null,
    ): Attendance {
        $internship->loadMissing(['company', 'mentor', 'student']);
        $now = now();

        $this->assertInternshipIsRunning($internship, $now);

        if ($this->today($internship) !== null) {
            throw new BusinessRuleException('Anda sudah melakukan presensi masuk hari ini.');
        }

        $geofence = $this->geofencing->evaluate($internship->company, $latitude, $longitude);

        if ($geofence->withinRadius) {
            $status = $this->isLate($internship->company, $now) ? AttendanceStatus::Late : AttendanceStatus::Present;
        } else {
            $this->assertOffsiteDataIsComplete($geofence, $notes, $photo);
            $status = AttendanceStatus::Offsite;
        }

        try {
            $attendance = $internship->attendances()->create([
                'date' => $now->toDateString(),
                'check_in' => $now->format('H:i:s'),
                'lat_in' => $latitude,
                'lng_in' => $longitude,
                'distance_in_meters' => $geofence->roundedDistance(),
                'status' => $status,
                'notes' => $status === AttendanceStatus::Offsite ? $notes : null,
                'photo_path' => $status === AttendanceStatus::Offsite
                    ? $photo->store('attendances/'.$now->format('Y/m'), 'public')
                    : null,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Pengaman race condition (mis. tombol ditekan dua kali bersamaan).
            throw new BusinessRuleException('Anda sudah melakukan presensi masuk hari ini.');
        }

        if ($status === AttendanceStatus::Offsite) {
            $internship->mentor->notify(new OffsiteAttendanceSubmittedNotification($attendance, $internship->student->name));
        }

        $this->logger->log($internship->student, 'attendance.check_in', $attendance, "Presensi masuk: {$status->label()}", [
            'distance_meters' => $geofence->roundedDistance(),
        ]);

        return $attendance;
    }

    /**
     * Memproses presensi pulang (check-out) siswa.
     *
     * Check-out juga divalidasi radius, kecuali bila presensi hari itu berstatus Dinas Luar.
     *
     * @throws BusinessRuleException Jika belum check-in, sudah check-out, atau berada di luar radius
     */
    public function checkOut(Internship $internship, float $latitude, float $longitude): Attendance
    {
        $internship->loadMissing('company');
        $attendance = $this->today($internship);

        if ($attendance === null || $attendance->check_in === null) {
            throw new BusinessRuleException('Anda belum melakukan presensi masuk hari ini.');
        }

        if ($attendance->check_out !== null) {
            throw new BusinessRuleException('Anda sudah melakukan presensi pulang hari ini.');
        }

        $geofence = $this->geofencing->evaluate($internship->company, $latitude, $longitude);

        if (! $geofence->withinRadius && $attendance->status !== AttendanceStatus::Offsite) {
            throw new BusinessRuleException(
                "Presensi pulang harus dilakukan di lokasi industri. Anda berada {$geofence->overflowMeters()} m di luar radius.",
                $geofence->toArray(),
            );
        }

        $attendance->update([
            'check_out' => now()->format('H:i:s'),
            'lat_out' => $latitude,
            'lng_out' => $longitude,
            'distance_out_meters' => $geofence->roundedDistance(),
        ]);

        return $attendance;
    }

    /**
     * Verifikasi presensi dinas luar oleh Mentor Industri.
     *
     * Dibungkus DB::transaction + lockForUpdate agar dua Mentor/dua klik tidak
     * memproses presensi yang sama secara bersamaan. Bila ditolak, status berubah
     * menjadi Alpa sehingga otomatis memengaruhi Skor Kesehatan PKL siswa.
     *
     * @throws BusinessRuleException Jika presensi bukan dinas luar atau sudah diverifikasi
     */
    public function verifyOffsite(User $mentor, Attendance $attendance, bool $approved, ?string $note = null): Attendance
    {
        $attendance = DB::transaction(function () use ($mentor, $attendance, $approved, $note) {
            /** @var Attendance $locked */
            $locked = Attendance::query()->lockForUpdate()->findOrFail($attendance->id);

            if (! $locked->isPendingVerification()) {
                throw new BusinessRuleException('Presensi ini sudah diverifikasi sebelumnya.');
            }

            $locked->update([
                'status' => $approved ? AttendanceStatus::Offsite : AttendanceStatus::Absent,
                'notes' => $note ? trim($locked->notes."\n[Mentor] ".$note) : $locked->notes,
                'verified_by' => $mentor->id,
                'verified_at' => now(),
            ]);

            $this->logger->log($mentor, $approved ? 'attendance.offsite_approved' : 'attendance.offsite_rejected', $locked,
                $approved ? 'Menyetujui presensi dinas luar' : 'Menolak presensi dinas luar');

            return $locked;
        });

        $attendance->load('internship.student');
        $attendance->internship->student->notify(new OffsiteAttendanceVerifiedNotification($attendance, $approved));

        return $attendance;
    }

    /**
     * Menandai Alpa untuk setiap penempatan aktif yang tidak memiliki presensi
     * pada hari kerja tertentu. Dijalankan terjadwal setiap malam.
     *
     * @return int Jumlah presensi Alpa yang dibuat
     */
    public function markAbsentFor(CarbonImmutable $date): int
    {
        if ($date->isWeekend()) {
            return 0;
        }

        $day = $date->toDateString();

        $internshipIds = Internship::query()
            ->active()
            ->where('start_date', '<=', $day)
            ->where('end_date', '>=', $day)
            ->whereDoesntHave('attendances', fn ($query) => $query->where('date', $day))
            ->pluck('id');

        $timestamp = now();

        Attendance::insert($internshipIds->map(fn (int $id) => [
            'internship_id' => $id,
            'date' => $day,
            'status' => AttendanceStatus::Absent->value,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ])->all());

        return $internshipIds->count();
    }

    /**
     * Menyusun kalender presensi bulanan (grid Senin-Minggu) untuk tampilan kalender berwarna.
     *
     * Seluruh status satu bulan diambil dalam satu query lalu dipetakan ke grid tanggal.
     *
     * @return array{month: CarbonImmutable, weeks: array<int, array<int, array<string, mixed>>>, counts: array<string, int>}
     */
    public function monthCalendar(Internship $internship, CarbonImmutable $month): array
    {
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        $statuses = $internship->attendances()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->toBase()
            ->pluck('status', 'date');

        $weeks = [];
        $today = now()->startOfDay();
        $gridStart = $start->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $end->endOfWeek(CarbonImmutable::SUNDAY);

        for ($date = $gridStart; $date->lte($gridEnd); $date = $date->addDay()) {
            $weeks[intdiv($gridStart->diffInDays($date), 7)][] = [
                'date' => $date,
                'in_month' => $date->month === $month->month,
                'in_period' => $date->betweenIncluded($internship->start_date, $internship->end_date),
                'is_today' => $date->equalTo($today),
                'status' => AttendanceStatus::tryFrom((string) ($statuses[$date->toDateString()] ?? '')),
            ];
        }

        $counts = collect(AttendanceStatus::cases())
            ->mapWithKeys(fn (AttendanceStatus $status) => [
                $status->value => $statuses->filter(fn ($value) => $value === $status->value)->count(),
            ])
            ->all();

        return ['month' => $start, 'weeks' => $weeks, 'counts' => $counts];
    }

    /**
     * Menentukan apakah waktu presensi melewati jam masuk + toleransi perusahaan.
     */
    public function isLate(Company $company, CarbonImmutable $time): bool
    {
        $deadline = $time
            ->setTimeFromTimeString($company->work_start_time)
            ->addMinutes($company->late_tolerance_minutes);

        return $time->greaterThan($deadline);
    }

    /**
     * Memastikan penempatan PKL aktif dan tanggal hari ini berada di dalam periodenya.
     *
     * @throws BusinessRuleException
     */
    private function assertInternshipIsRunning(Internship $internship, CarbonImmutable $now): void
    {
        $today = $now->startOfDay();

        if ($internship->status !== InternshipStatus::Active
            || $today->lt($internship->start_date)
            || $today->gt($internship->end_date)) {
            throw new BusinessRuleException('Presensi hanya dapat dilakukan selama periode PKL aktif.');
        }
    }

    /**
     * Presensi di luar radius wajib menyertakan alasan dan foto selfie.
     *
     * @throws BusinessRuleException Berisi flag requires_offsite_reason untuk UI
     */
    private function assertOffsiteDataIsComplete(GeofenceResult $geofence, ?string $notes, ?UploadedFile $photo): void
    {
        if (filled($notes) && $photo !== null) {
            return;
        }

        throw new BusinessRuleException(
            "Anda berada {$geofence->overflowMeters()} m di luar radius lokasi PKL. Isi alasan dinas luar dan unggah foto selfie.",
            [...$geofence->toArray(), 'requires_offsite_reason' => true],
        );
    }
}
