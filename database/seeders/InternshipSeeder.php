<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\InternshipStatus;
use App\Enums\JournalStatus;
use App\Models\Company;
use App\Models\Competency;
use App\Models\Internship;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Data\JournalTemplates;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Penempatan PKL beserta data aktivitas realistis selama ±1 bulan.
 *
 * Seluruh tanggal relatif terhadap hari seeding, sehingga demo selalu "segar":
 * - Periode PKL dimulai 30 hari lalu dan berakhir 60 hari ke depan.
 * - Presensi & jurnal terisi untuk setiap hari kerja hingga kemarin.
 * - Jurnal H-1 dan H-2 akun demo sengaja dikosongkan untuk mendemokan Anti-Rapel.
 * - Akun demo belum presensi hari ini agar check-in dapat dipraktikkan langsung.
 */
class InternshipSeeder extends Seeder
{
    /**
     * Parameter perilaku per persona (probabilitas 0-1, pending_days = berapa hari terakhir belum divalidasi mentor).
     *
     * @var array<string, array<string, float|int>>
     */
    public const PERSONAS = [
        'demo' => ['absent' => 0.00, 'excused' => 0.03, 'late' => 0.10, 'offsite' => 0.04, 'journal' => 1.00, 'revision' => 0.04, 'pending_days' => 6],
        'diligent' => ['absent' => 0.00, 'excused' => 0.02, 'late' => 0.04, 'offsite' => 0.02, 'journal' => 0.99, 'revision' => 0.02, 'pending_days' => 3],
        'late' => ['absent' => 0.04, 'excused' => 0.04, 'late' => 0.45, 'offsite' => 0.02, 'journal' => 0.90, 'revision' => 0.08, 'pending_days' => 4],
        'pending' => ['absent' => 0.02, 'excused' => 0.03, 'late' => 0.10, 'offsite' => 0.03, 'journal' => 0.95, 'revision' => 0.04, 'pending_days' => 14],
        'risk' => ['absent' => 0.22, 'excused' => 0.08, 'late' => 0.35, 'offsite' => 0.02, 'journal' => 0.55, 'revision' => 0.25, 'pending_days' => 5],
        'offsite' => ['absent' => 0.02, 'excused' => 0.03, 'late' => 0.10, 'offsite' => 0.28, 'journal' => 0.93, 'revision' => 0.05, 'pending_days' => 4],
    ];

    /**
     * Siswa yang sudah diberi penilaian akhir (agar fitur sertifikat dapat didemokan).
     *
     * @var array<int, string>
     */
    private const ASSESSED_STUDENTS = ['Salsabila Putri Nuraini', 'Nabila Zahra Aulia', 'Siti Aisyah Rahmah'];

    private const METERS_PER_DEGREE = 111_320;

    private CarbonImmutable $today;

    /**
     * @var array<int, array<string, mixed>>
     */
    private array $attendanceRows = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    private array $journalRows = [];

    /**
     * Alokasi CP per jurnal, di-key "internship_id|tanggal".
     *
     * @var array<string, array<int, float>>
     */
    private array $allocations = [];

    /**
     * @var array<string, array<int, string>>
     */
    private array $evidencePaths = [];

    /**
     * @var array<int, string>
     */
    private array $selfiePaths = [];

    public function run(): void
    {
        $this->today = now()->startOfDay();
        $this->evidencePaths = (new DemoImageGenerator)->evidence();
        $this->selfiePaths = (new DemoImageGenerator)->selfies();

        $internships = $this->createInternships();

        foreach ($internships as $internship) {
            $this->buildActivity($internship);
        }

        $this->persist();
        $this->seedAssessments($internships);
    }

    /**
     * Membuat penempatan PKL untuk setiap siswa sesuai pemetaan di UserSeeder.
     *
     * @return Collection<int, Internship>
     */
    private function createInternships(): Collection
    {
        $teachers = User::query()->whereIn('email', array_column(UserSeeder::TEACHERS, 1))->get()->keyBy('email');
        $mentors = User::query()->whereIn('email', array_column(UserSeeder::MENTORS, 1))->get()->keyBy('email');
        $students = User::query()->with('studentProfile.department')->whereHas('studentProfile')->get()->keyBy('name');
        $companies = Company::query()->get()->keyBy('name');

        return collect(UserSeeder::STUDENTS)->map(function (array $row) use ($teachers, $mentors, $students, $companies) {
            [$name, , $companyKey, $teacherIndex, $persona] = $row;
            $company = $companies[CompanySeeder::COMPANIES[$companyKey]['name']];

            $internship = Internship::create([
                'student_id' => $students[$name]->id,
                'company_id' => $company->id,
                'teacher_id' => $teachers[UserSeeder::TEACHERS[$teacherIndex][1]]->id,
                'mentor_id' => $mentors[UserSeeder::MENTORS[$companyKey][1]]->id,
                'start_date' => $this->today->subDays(30)->toDateString(),
                'end_date' => $this->today->addDays(60)->toDateString(),
                'status' => InternshipStatus::Active,
            ]);

            // Atribut bantu (tidak disimpan) untuk proses pembuatan aktivitas.
            $internship->setRelation('company', $company);
            $internship->setRelation('student', $students[$name]);
            $internship->persona = $persona;

            return $internship;
        });
    }

    /**
     * Membangun baris presensi & jurnal satu penempatan untuk setiap hari kerja.
     */
    private function buildActivity(Internship $internship): void
    {
        $persona = self::PERSONAS[$internship->persona];
        $department = $internship->student->studentProfile->department;
        $competencyIds = Competency::query()->where('department_id', $department->id)->orderBy('code')->pluck('id')->all();
        $weights = $this->competencyWeights(count($competencyIds), $internship->persona);
        $isDemo = $internship->persona === 'demo';
        $pendingFrom = $this->today->subDays((int) $persona['pending_days']);
        $lockedBefore = $this->today->subDays((int) config('vokatia.journal_window_days'));

        for ($date = $internship->start_date->toImmutable(); $date->lte($this->today); $date = $date->addDay()) {
            if ($date->isWeekend()) {
                continue;
            }

            $isToday = $date->equalTo($this->today);

            // Hari ini: akun demo sengaja belum presensi; siswa lain ±75% sudah check-in.
            if ($isToday && ($isDemo || $this->chance(0.25))) {
                continue;
            }

            $attendance = $this->makeAttendance($internship, $date, $persona, $department->code, $isToday);
            $this->attendanceRows[] = $attendance;

            if ($isToday || ! in_array($attendance['status'], AttendanceStatus::presentValues(), true)) {
                continue;
            }

            // Jurnal dalam jendela H+2: akun demo dikosongkan, siswa lain sebagian sudah mengisi.
            $inOpenWindow = $date->gte($lockedBefore);
            if (($inOpenWindow && ($isDemo || $this->chance(0.5))) || ! $this->chance((float) $persona['journal'])) {
                continue;
            }

            $this->makeJournal($internship, $date, $persona, $department->code, $competencyIds, $weights, $pendingFrom);
        }

        if ($isDemo) {
            $this->forceDemoRevision($internship);
        }
    }

    /**
     * Membuat satu baris presensi berdasarkan probabilitas persona.
     *
     * @param  array<string, float|int>  $persona
     * @return array<string, mixed>
     */
    private function makeAttendance(Internship $internship, CarbonImmutable $date, array $persona, string $departmentCode, bool $isToday): array
    {
        $company = $internship->company;
        $status = match (true) {
            ! $isToday && $this->chance((float) $persona['absent']) => AttendanceStatus::Absent,
            ! $isToday && $this->chance((float) $persona['excused']) => $this->chance(0.5) ? AttendanceStatus::Sick : AttendanceStatus::Permit,
            $this->chance((float) $persona['offsite']) => AttendanceStatus::Offsite,
            $this->chance((float) $persona['late']) => AttendanceStatus::Late,
            default => AttendanceStatus::Present,
        };

        $row = [
            'internship_id' => $internship->id,
            'date' => $date->toDateString(),
            'check_in' => null, 'check_out' => null, 'lat_in' => null, 'lng_in' => null, 'lat_out' => null, 'lng_out' => null,
            'distance_in_meters' => null, 'distance_out_meters' => null,
            'status' => $status->value,
            'notes' => null, 'photo_path' => null, 'verified_by' => null, 'verified_at' => null,
            'created_at' => $date->setTime(7, 30), 'updated_at' => $date->setTime(16, 0),
        ];

        if (in_array($status, [AttendanceStatus::Absent, AttendanceStatus::Permit, AttendanceStatus::Sick], true)) {
            $row['notes'] = match ($status) {
                AttendanceStatus::Permit => 'Izin keperluan keluarga (sudah konfirmasi ke mentor)',
                AttendanceStatus::Sick => 'Sakit demam, surat keterangan dokter menyusul',
                default => null,
            };

            return $row;
        }

        $start = $date->setTimeFromTimeString($company->work_start_time);
        $checkIn = $status === AttendanceStatus::Late
            ? $start->addMinutes($company->late_tolerance_minutes + mt_rand(3, 45))
            : $start->subMinutes(mt_rand(3, 25));

        $distanceIn = $status === AttendanceStatus::Offsite
            ? $company->radius_meters + mt_rand(250, 1800)
            : mt_rand(4, (int) ($company->radius_meters * 0.8));
        [$latIn, $lngIn] = $this->offsetCoordinate($company->latitude, $company->longitude, $distanceIn);

        $row = [...$row,
            'check_in' => $checkIn->format('H:i:s'),
            'lat_in' => $latIn, 'lng_in' => $lngIn,
            'distance_in_meters' => $distanceIn,
            'created_at' => $checkIn,
        ];

        if ($status === AttendanceStatus::Offsite) {
            $row['notes'] = $this->pick(JournalTemplates::OFFSITE_REASONS[$departmentCode]);
            $row['photo_path'] = $this->pick($this->selfiePaths);

            // Dinas luar 3 hari terakhir dibiarkan menunggu verifikasi mentor.
            if ($date->lt($this->today->subDays(3))) {
                $row['verified_by'] = $internship->mentor_id;
                $row['verified_at'] = $date->setTime(17, mt_rand(0, 59));
            }
        }

        if (! $isToday) {
            $checkOut = $date->setTimeFromTimeString($company->work_end_time)->addMinutes(mt_rand(0, 35));
            $distanceOut = $status === AttendanceStatus::Offsite ? $distanceIn + mt_rand(-150, 150) : mt_rand(4, (int) ($company->radius_meters * 0.8));
            [$latOut, $lngOut] = $this->offsetCoordinate($company->latitude, $company->longitude, max(1, $distanceOut));

            $row = [...$row,
                'check_out' => $checkOut->format('H:i:s'),
                'lat_out' => $latOut, 'lng_out' => $lngOut,
                'distance_out_meters' => max(1, $distanceOut),
                'updated_at' => $checkOut,
            ];
        }

        return $row;
    }

    /**
     * Membuat satu jurnal: memilih template sesuai bobot CP siswa, membagi jam, dan menentukan status validasi.
     *
     * @param  array<string, float|int>  $persona
     * @param  array<int, int>  $competencyIds
     * @param  array<int, float>  $weights
     */
    private function makeJournal(
        Internship $internship,
        CarbonImmutable $date,
        array $persona,
        string $departmentCode,
        array $competencyIds,
        array $weights,
        CarbonImmutable $pendingFrom,
    ): void {
        [$title, $description, $cpIndexes] = $this->pickTemplate($departmentCode, $weights);
        $duration = $this->pick([6.0, 7.0, 7.0, 7.5, 8.0, 8.0]);

        // Siswa disiplin mengirim di hari yang sama; persona lain kadang H+1 atau H+2.
        $delayDays = match ($internship->persona) {
            'risk' => $this->pick([0, 1, 1, 2]),
            'late' => $this->pick([0, 0, 1]),
            default => $this->chance(0.1) ? 1 : 0,
        };
        $submittedAt = $date->addDays($delayDays)->setTime(mt_rand(16, 21), mt_rand(0, 59));
        if ($submittedAt->gt(now())) {
            $submittedAt = now()->subMinutes(mt_rand(5, 120));
        }

        $status = JournalStatus::Approved;
        $feedback = $this->chance(0.3) ? $this->pick(JournalTemplates::APPROVAL_FEEDBACK) : null;
        $reviewedAt = $submittedAt->addDay()->setTime(mt_rand(9, 15), mt_rand(0, 59));

        if ($date->gte($pendingFrom)) {
            $status = JournalStatus::Pending;
            $feedback = null;
            $reviewedAt = null;
        } elseif ($this->chance((float) $persona['revision'])) {
            $status = JournalStatus::Revision;
            $feedback = $this->pick(JournalTemplates::REVISION_FEEDBACK);
        }

        if ($reviewedAt?->gt(now())) {
            $reviewedAt = now()->subMinutes(mt_rand(5, 60));
        }

        $this->journalRows[] = [
            'internship_id' => $internship->id,
            'date' => $date->toDateString(),
            'title' => $title,
            'description' => $description,
            'duration_hours' => $duration,
            'evidence_path' => $this->chance(0.45) ? $this->pick($this->evidencePaths[$departmentCode]) : null,
            'status' => $status->value,
            'mentor_feedback' => $feedback,
            'reviewed_by' => $reviewedAt ? $internship->mentor_id : null,
            'reviewed_at' => $reviewedAt,
            'submitted_at' => $submittedAt,
            'created_at' => $submittedAt,
            'updated_at' => $reviewedAt ?? $submittedAt,
        ];

        $this->allocations["{$internship->id}|{$date->toDateString()}"] = $this->splitHours(
            array_map(fn (int $index) => $competencyIds[$index], $cpIndexes),
            $duration,
        );
    }

    /**
     * Akun demo selalu memiliki satu jurnal revisi yang masih dapat diperbaiki (direview kemarin).
     */
    private function forceDemoRevision(Internship $internship): void
    {
        $candidates = array_keys(array_filter(
            $this->journalRows,
            fn (array $row) => $row['internship_id'] === $internship->id && $row['status'] === JournalStatus::Approved->value,
        ));

        if ($candidates === []) {
            return;
        }

        $key = end($candidates);
        $reviewedAt = $this->today->subDay()->setTime(10, 15);

        $this->journalRows[$key] = [...$this->journalRows[$key],
            'status' => JournalStatus::Revision->value,
            'mentor_feedback' => JournalTemplates::REVISION_FEEDBACK[0],
            'reviewed_at' => $reviewedAt,
            'updated_at' => $reviewedAt,
        ];
    }

    /**
     * Menyimpan seluruh baris secara massal (bulk insert per chunk) dalam satu transaksi.
     */
    private function persist(): void
    {
        DB::transaction(function () {
            foreach (array_chunk($this->attendanceRows, 200) as $chunk) {
                DB::table('attendances')->insert($chunk);
            }

            foreach (array_chunk($this->journalRows, 200) as $chunk) {
                DB::table('journals')->insert($chunk);
            }

            // Ambil ID jurnal yang baru dibuat untuk menyusun baris pivot journal_competency.
            $journalIds = DB::table('journals')->get(['id', 'internship_id', 'date'])
                ->mapWithKeys(fn (object $row) => ["{$row->internship_id}|{$row->date}" => $row->id]);

            $pivotRows = [];
            foreach ($this->allocations as $key => $hours) {
                foreach ($hours as $competencyId => $value) {
                    $pivotRows[] = ['journal_id' => $journalIds[$key], 'competency_id' => $competencyId, 'hours' => $value];
                }
            }

            foreach (array_chunk($pivotRows, 500) as $chunk) {
                DB::table('journal_competency')->insert($chunk);
            }
        });
    }

    /**
     * Memberikan penilaian akhir kepada beberapa siswa berprestasi agar sertifikat dapat didemokan.
     *
     * @param  Collection<int, Internship>  $internships
     */
    private function seedAssessments(Collection $internships): void
    {
        $internships
            ->filter(fn (Internship $internship) => in_array($internship->student->name, self::ASSESSED_STUDENTS, true))
            ->each(function (Internship $internship) {
                $competencyIds = Competency::query()
                    ->where('department_id', $internship->student->studentProfile->department_id)
                    ->pluck('id');

                $assessedAt = $this->today->subDay()->setTime(14, 0);

                DB::table('assessments')->insert($competencyIds->map(fn (int $id) => [
                    'internship_id' => $internship->id,
                    'competency_id' => $id,
                    'score' => mt_rand(82, 96),
                    'assessed_by' => $internship->mentor_id,
                    'created_at' => $assessedAt,
                    'updated_at' => $assessedAt,
                ])->all());

                DB::table('internships')->where('id', $internship->id)->update([
                    'attitude_score' => mt_rand(85, 95),
                    'final_notes' => 'Disiplin, komunikatif, dan cepat beradaptasi dengan budaya kerja industri.',
                    'assessed_at' => $assessedAt,
                    'certificate_code' => (string) Str::ulid(),
                ]);
            });
    }

    /**
     * Bobot minat/kesempatan per CP: setiap siswa mendapat porsi pekerjaan berbeda di industri,
     * sehingga radar chart memperlihatkan kesenjangan kompetensi yang bervariasi.
     *
     * @return array<int, float>
     */
    private function competencyWeights(int $count, string $persona): array
    {
        $weights = [];

        for ($i = 0; $i < $count; $i++) {
            $weights[$i] = mt_rand(25, 160) / 100;
        }

        // Dua CP "jarang tersentuh" untuk setiap siswa agar rekomendasi fokus belajar bermakna.
        foreach (array_rand($weights, 2) as $index) {
            $weights[$index] = $persona === 'risk' ? 0.05 : 0.15;
        }

        return $weights;
    }

    /**
     * Memilih template jurnal secara acak berbobot sesuai bobot CP siswa.
     *
     * @param  array<int, float>  $weights
     * @return array{0: string, 1: string, 2: array<int, int>}
     */
    private function pickTemplate(string $departmentCode, array $weights): array
    {
        $templates = JournalTemplates::TEMPLATES[$departmentCode];
        $scores = array_map(fn (array $template) => array_sum(array_map(fn (int $i) => $weights[$i], $template[2])), $templates);

        $roll = mt_rand() / mt_getrandmax() * array_sum($scores);
        foreach ($scores as $index => $score) {
            $roll -= $score;
            if ($roll <= 0) {
                return $templates[$index];
            }
        }

        return end($templates);
    }

    /**
     * Membagi durasi jurnal ke beberapa CP dalam kelipatan 0,5 jam (total tetap sama dengan durasi).
     *
     * @param  array<int, int>  $competencyIds
     * @return array<int, float>
     */
    private function splitHours(array $competencyIds, float $duration): array
    {
        if (count($competencyIds) === 1) {
            return [$competencyIds[0] => $duration];
        }

        $first = mt_rand(2, (int) ($duration * 2) - 2) / 2;

        return [$competencyIds[0] => $first, $competencyIds[1] => $duration - $first];
    }

    /**
     * Menggeser koordinat sejauh N meter ke arah acak (untuk posisi presensi siswa).
     *
     * @return array{0: float, 1: float}
     */
    private function offsetCoordinate(float $lat, float $lng, float $meters): array
    {
        $angle = mt_rand(0, 359) * M_PI / 180;
        $dLat = $meters * cos($angle) / self::METERS_PER_DEGREE;
        $dLng = $meters * sin($angle) / (self::METERS_PER_DEGREE * cos(deg2rad($lat)));

        return [round($lat + $dLat, 7), round($lng + $dLng, 7)];
    }

    private function chance(float $probability): bool
    {
        return mt_rand(1, 10_000) <= $probability * 10_000;
    }

    /**
     * @template T
     *
     * @param  array<int, T>  $items
     * @return T
     */
    private function pick(array $items): mixed
    {
        return $items[mt_rand(0, count($items) - 1)];
    }
}
