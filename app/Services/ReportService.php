<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Models\Internship;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pembuatan laporan PKL: rekap PDF per siswa dan ekspor CSV untuk Excel.
 */
class ReportService
{
    /**
     * Byte Order Mark UTF-8 agar Microsoft Excel membaca karakter dengan benar.
     */
    private const UTF8_BOM = "\xEF\xBB\xBF";

    /**
     * Pemisah kolom titik koma: format standar Excel dengan regional setting Indonesia.
     */
    private const DELIMITER = ';';

    public function __construct(
        private readonly CompetencyAnalyticsService $analytics,
        private readonly InternshipHealthService $health,
        private readonly AssessmentService $assessments,
    ) {}

    /**
     * Menyusun seluruh data rekap PKL satu siswa (dipakai halaman detail & PDF).
     *
     * @return array<string, mixed>
     */
    public function studentRecap(Internship $internship): array
    {
        $internship->loadMissing(['student.studentProfile.department', 'company', 'teacher', 'mentor']);

        $attendanceCounts = $internship->attendances()
            ->toBase()
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) AS total')
            ->pluck('total', 'status');

        return [
            'internship' => $internship,
            'schoolName' => config('vokatia.school_name'),
            'attendance' => collect(AttendanceStatus::cases())
                ->mapWithKeys(fn (AttendanceStatus $status) => [$status->label() => (int) ($attendanceCounts[$status->value] ?? 0)]),
            'progress' => $this->analytics->progressFor($internship),
            'health' => $this->health->scoreFor($internship),
            'summary' => $this->assessments->summary($internship),
            'journals' => $internship->journals()
                ->where('status', JournalStatus::Approved)
                ->with('competencies:id,code')
                ->orderBy('date')
                ->get(['id', 'internship_id', 'date', 'title', 'duration_hours']),
            'generatedAt' => now(),
        ];
    }

    /**
     * Mengunduh rekap PKL satu siswa dalam format PDF.
     */
    public function studentRecapPdf(Internship $internship): Response
    {
        $data = $this->studentRecap($internship);
        $filename = 'rekap-pkl-'.Str::slug($internship->student->name).'.pdf';

        return Pdf::loadView('reports.student-recap', $data)
            ->setPaper('a4')
            ->download($filename);
    }

    /**
     * Ekspor CSV rekap seluruh penempatan aktif (satu baris per siswa).
     *
     * Jumlah status presensi dihitung dengan withCount bersyarat (subquery per kolom),
     * Skor Kesehatan dihitung massal dalam 3 query, sehingga tidak ada N+1 Query.
     */
    public function recapCsv(): StreamedResponse
    {
        $internships = Internship::query()
            ->active()
            ->with(['student:id,name', 'student.studentProfile:id,user_id,department_id,nis,class_name',
                'student.studentProfile.department:id,code', 'company:id,name', 'teacher:id,name', 'mentor:id,name'])
            ->withCount($this->attendanceCountColumns())
            ->withCount(['journals as approved_journals' => fn (Builder $q) => $q->where('status', JournalStatus::Approved)])
            ->withSum(['journals as approved_hours' => fn (Builder $q) => $q->where('status', JournalStatus::Approved)], 'duration_hours')
            ->get();

        $scores = $this->health->scoresFor($internships);

        return $this->streamCsv('rekap-pkl-'.now()->format('Ymd').'.csv', function ($handle) use ($internships, $scores) {
            $this->writeRow($handle, ['NIS', 'Nama', 'Kelas', 'Jurusan', 'Perusahaan', 'Guru Pembimbing', 'Mentor Industri',
                'Hadir', 'Terlambat', 'Dinas Luar', 'Izin', 'Sakit', 'Alpa', 'Jurnal Disetujui', 'Jam Tervalidasi',
                'Skor Kesehatan', 'Kategori']);

            foreach ($internships as $internship) {
                $score = $scores->get($internship->id);
                $profile = $internship->student->studentProfile;

                $this->writeRow($handle, [
                    $profile?->nis, $internship->student->name, $profile?->class_name, $profile?->department?->code,
                    $internship->company->name, $internship->teacher->name, $internship->mentor->name,
                    $internship->present_count, $internship->late_count, $internship->offsite_count,
                    $internship->permit_count, $internship->sick_count, $internship->absent_count,
                    $internship->approved_journals, (float) $internship->approved_hours,
                    $score->score, $score->label(),
                ]);
            }
        });
    }

    /**
     * Ekspor CSV detail presensi dalam rentang tanggal.
     *
     * Memakai cursor() sehingga baris dibaca satu per satu dari database dan langsung
     * dikirim ke browser: pemakaian memori tetap konstan walau datanya puluhan ribu baris.
     */
    public function attendanceCsv(CarbonImmutable $from, CarbonImmutable $to): StreamedResponse
    {
        $rows = DB::table('attendances as a')
            ->join('internships as i', 'i.id', '=', 'a.internship_id')
            ->join('users as s', 's.id', '=', 'i.student_id')
            ->join('student_profiles as sp', 'sp.user_id', '=', 's.id')
            ->join('companies as c', 'c.id', '=', 'i.company_id')
            ->whereBetween('a.date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('a.date')
            ->orderBy('s.name')
            ->select('a.date', 'sp.nis', 's.name', 'c.name as company', 'a.check_in', 'a.check_out',
                'a.distance_in_meters', 'a.status', 'a.notes')
            ->cursor();

        $filename = "presensi-{$from->format('Ymd')}-{$to->format('Ymd')}.csv";

        return $this->streamCsv($filename, function ($handle) use ($rows) {
            $this->writeRow($handle, ['Tanggal', 'NIS', 'Nama', 'Perusahaan', 'Masuk', 'Pulang', 'Jarak (m)', 'Status', 'Keterangan']);

            foreach ($rows as $row) {
                $this->writeRow($handle, [
                    $row->date, $row->nis, $row->name, $row->company, $row->check_in, $row->check_out,
                    $row->distance_in_meters, AttendanceStatus::from($row->status)->label(), $row->notes,
                ]);
            }
        });
    }

    /**
     * Definisi kolom withCount untuk setiap status presensi (mis. present_count, late_count).
     *
     * @return array<string, \Closure>
     */
    private function attendanceCountColumns(): array
    {
        return collect(AttendanceStatus::cases())
            ->mapWithKeys(fn (AttendanceStatus $status) => [
                "attendances as {$status->value}_count" => fn (Builder $q) => $q->where('status', $status),
            ])
            ->all();
    }

    /**
     * Membuat respons unduhan CSV berbasis stream (ber-BOM UTF-8).
     *
     * @param  callable(resource): void  $writer
     */
    private function streamCsv(string $filename, callable $writer): StreamedResponse
    {
        return response()->streamDownload(function () use ($writer) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, self::UTF8_BOM);
            $writer($handle);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Menulis satu baris CSV dengan delimiter titik koma.
     *
     * @param  resource  $handle
     * @param  array<int, mixed>  $columns
     */
    private function writeRow($handle, array $columns): void
    {
        fputcsv($handle, $columns, self::DELIMITER, escape: '');
    }
}
