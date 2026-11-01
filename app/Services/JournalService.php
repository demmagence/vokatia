<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Competency;
use App\Models\Internship;
use App\Models\Journal;
use App\Notifications\JournalSubmittedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Logika pengisian jurnal harian siswa beserta aturan Anti-Rapel.
 */
class JournalService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * Jumlah hari toleransi pengisian jurnal (H+N), diatur di config/vokatia.php.
     */
    public function windowDays(): int
    {
        return (int) config('vokatia.journal_window_days');
    }

    /**
     * Memvalidasi apakah siswa masih boleh mengisi jurnal untuk tanggal tertentu.
     *
     * Aturan Anti-Rapel:
     * 1. Tanggal tidak boleh di masa depan.
     * 2. Tanggal maksimal H-2 dari hari ini (jendela waktu dapat diatur di config/vokatia.php).
     * 3. Tanggal harus berada di dalam periode PKL.
     * 4. Hanya satu jurnal per hari per penempatan PKL.
     * 5. Harus ada presensi valid (Hadir/Terlambat/Dinas Luar) pada tanggal tersebut.
     *
     * @throws BusinessRuleException Jika salah satu aturan dilanggar
     */
    public function assertCanSubmit(Internship $internship, CarbonImmutable $date): void
    {
        $date = $date->startOfDay();
        $today = now()->startOfDay();
        $window = $this->windowDays();

        if ($date->gt($today)) {
            throw new BusinessRuleException('Jurnal tidak dapat diisi untuk tanggal yang akan datang.');
        }

        if ($date->lt($today->subDays($window))) {
            throw new BusinessRuleException(
                "Batas pengisian jurnal tanggal {$date->translatedFormat('d F Y')} sudah terkunci. "
                ."Jurnal hanya dapat diisi maksimal H+{$window} dari tanggal kegiatan (aturan Anti-Rapel)."
            );
        }

        if ($date->lt($internship->start_date) || $date->gt($internship->end_date)) {
            throw new BusinessRuleException('Tanggal jurnal berada di luar periode PKL Anda.');
        }

        if ($internship->journals()->where('date', $date->toDateString())->exists()) {
            throw new BusinessRuleException('Jurnal untuk tanggal ini sudah ada. Satu hari hanya boleh memiliki satu jurnal.');
        }

        $hasValidAttendance = $internship->attendances()
            ->where('date', $date->toDateString())
            ->whereIn('status', AttendanceStatus::presentValues())
            ->exists();

        if (! $hasValidAttendance) {
            throw new BusinessRuleException(
                'Tidak ada presensi valid (Hadir/Terlambat/Dinas Luar) pada tanggal ini. '
                .'Jurnal hanya dapat diisi untuk hari Anda bekerja.'
            );
        }
    }

    /**
     * Menyimpan jurnal baru beserta alokasi jam ke setiap CP secara atomik.
     *
     * @param  array{date: string, title: string, description: string, duration_hours: float|string, competencies: array<int, array{id: int|string, hours: float|string}>}  $data
     *
     * @throws BusinessRuleException Jika melanggar aturan Anti-Rapel atau alokasi jam tidak valid
     */
    public function submit(Internship $internship, array $data, ?UploadedFile $evidence = null): Journal
    {
        $internship->loadMissing(['student.studentProfile', 'mentor']);
        $date = CarbonImmutable::parse($data['date']);

        $this->assertCanSubmit($internship, $date);

        $allocations = $this->normalizeAllocations(
            $data['competencies'],
            (float) $data['duration_hours'],
            $internship->student->studentProfile->department_id,
        );

        $evidencePath = $evidence?->store('journals/'.$date->format('Y/m'), 'public');

        try {
            $journal = DB::transaction(function () use ($internship, $data, $date, $evidencePath, $allocations) {
                $journal = $internship->journals()->create([
                    'date' => $date->toDateString(),
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'duration_hours' => $data['duration_hours'],
                    'evidence_path' => $evidencePath,
                    'status' => JournalStatus::Pending,
                    'submitted_at' => now(),
                ]);

                $journal->competencies()->attach($allocations);

                return $journal;
            });
        } catch (UniqueConstraintViolationException) {
            $this->deleteFile($evidencePath);

            throw new BusinessRuleException('Jurnal untuk tanggal ini sudah ada. Satu hari hanya boleh memiliki satu jurnal.');
        }

        $internship->mentor->notify(new JournalSubmittedNotification($journal, $internship->student->name));
        $this->logger->log($internship->student, 'journal.submitted', $journal, 'Mengirim jurnal harian');

        return $journal;
    }

    /**
     * Memperbarui jurnal (pending atau revisi) dan mengembalikannya ke antrean validasi Mentor.
     *
     * @param  array{title: string, description: string, duration_hours: float|string, competencies: array<int, array{id: int|string, hours: float|string}>}  $data
     *
     * @throws BusinessRuleException Jika jurnal sudah tidak dapat diubah
     */
    public function update(Journal $journal, array $data, ?UploadedFile $evidence = null): Journal
    {
        $journal->loadMissing(['internship.student.studentProfile', 'internship.mentor']);
        $internship = $journal->internship;

        if (! $this->canEdit($journal)) {
            throw new BusinessRuleException('Jurnal ini sudah tidak dapat diubah (sudah disetujui atau melewati batas waktu).');
        }

        $wasRevision = $journal->status === JournalStatus::Revision;
        $allocations = $this->normalizeAllocations(
            $data['competencies'],
            (float) $data['duration_hours'],
            $internship->student->studentProfile->department_id,
        );

        $oldEvidence = $journal->evidence_path;
        $newEvidence = $evidence?->store('journals/'.$journal->date->format('Y/m'), 'public');

        DB::transaction(function () use ($journal, $data, $allocations, $newEvidence, $oldEvidence) {
            $journal->update([
                'title' => $data['title'],
                'description' => $data['description'],
                'duration_hours' => $data['duration_hours'],
                'evidence_path' => $newEvidence ?? $oldEvidence,
                'status' => JournalStatus::Pending,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            $journal->competencies()->sync($allocations);
        });

        if ($newEvidence !== null) {
            $this->deleteFile($oldEvidence);
        }

        if ($wasRevision) {
            $internship->mentor->notify(new JournalSubmittedNotification($journal, $internship->student->name, isResubmission: true));
        }

        $this->logger->log($internship->student, $wasRevision ? 'journal.resubmitted' : 'journal.updated', $journal,
            $wasRevision ? 'Mengirim ulang jurnal hasil revisi' : 'Memperbarui jurnal');

        return $journal;
    }

    /**
     * Menentukan apakah jurnal masih dapat diubah oleh siswa.
     *
     * - Pending  : selama tanggal jurnal masih di dalam jendela H+2.
     * - Revision : maksimal N hari sejak Mentor meminta revisi.
     * - Approved : terkunci permanen.
     */
    public function canEdit(Journal $journal): bool
    {
        return match ($journal->status) {
            JournalStatus::Pending => $journal->date->gte(now()->startOfDay()->subDays($this->windowDays())),
            JournalStatus::Revision => now()->lte($this->revisionDeadline($journal)),
            JournalStatus::Approved => false,
        };
    }

    /**
     * Batas akhir perbaikan jurnal berstatus revisi.
     */
    public function revisionDeadline(Journal $journal): ?CarbonImmutable
    {
        return $journal->reviewed_at
            ?->toImmutable()
            ->addDays((int) config('vokatia.revision_window_days'))
            ->endOfDay();
    }

    /**
     * Menyusun status jendela pengisian jurnal (H, H-1, H-2) untuk countdown Anti-Rapel.
     *
     * Hanya memakai dua query (jurnal & presensi dalam rentang tanggal), bukan satu query per hari.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function submissionWindow(Internship $internship): Collection
    {
        $today = now()->startOfDay();
        $window = $this->windowDays();

        $dates = collect(range(0, $window))
            ->map(fn (int $offset) => $today->subDays($offset))
            ->filter(fn (CarbonImmutable $date) => $date->betweenIncluded($internship->start_date, $internship->end_date))
            ->values();

        if ($dates->isEmpty()) {
            return collect();
        }

        $range = [$dates->last()->toDateString(), $today->toDateString()];

        // toBase() mengambil nilai mentah (tanpa cast enum) agar bisa dipakai sebagai lookup.
        $journals = $internship->journals()->whereBetween('date', $range)->toBase()->pluck('status', 'date');
        $attendances = $internship->attendances()->whereBetween('date', $range)->toBase()->pluck('status', 'date');

        return $dates->map(function (CarbonImmutable $date) use ($journals, $attendances, $window) {
            $key = $date->toDateString();
            $attendance = AttendanceStatus::tryFrom((string) ($attendances[$key] ?? ''));
            $journal = JournalStatus::tryFrom((string) ($journals[$key] ?? ''));
            $deadline = $date->addDays($window)->endOfDay();

            return [
                'date' => $date,
                'attendance_status' => $attendance,
                'journal_status' => $journal,
                'can_submit' => $journal === null && in_array($attendance, AttendanceStatus::journalEligible(), true),
                'deadline' => $deadline,
                'hours_left' => (int) max(0, now()->diffInHours($deadline)),
            ];
        });
    }

    /**
     * Memvalidasi dan menormalkan alokasi jam per CP.
     *
     * Aturan: CP tidak duplikat, setiap porsi jam > 0, total porsi = durasi jurnal,
     * dan seluruh CP harus milik jurusan siswa.
     *
     * @param  array<int, array{id: int|string, hours: float|string}>  $items
     * @return array<int, array{hours: float}> Format siap pakai untuk attach()/sync()
     *
     * @throws BusinessRuleException
     */
    public function normalizeAllocations(array $items, float $durationHours, int $departmentId): array
    {
        $ids = array_map(fn (array $item) => (int) $item['id'], $items);

        if (count($ids) !== count(array_unique($ids))) {
            throw new BusinessRuleException('Setiap Capaian Pembelajaran hanya boleh dipilih satu kali.');
        }

        $allocations = collect($items)->mapWithKeys(fn (array $item) => [
            (int) $item['id'] => round((float) $item['hours'], 1),
        ]);

        if ($allocations->contains(fn (float $hours) => $hours <= 0)) {
            throw new BusinessRuleException('Porsi jam setiap Capaian Pembelajaran harus lebih dari 0.');
        }

        $total = round($allocations->sum(), 1);

        if (abs($total - round($durationHours, 1)) > 0.05) {
            throw new BusinessRuleException(
                "Total jam per Capaian Pembelajaran ({$total} jam) harus sama dengan durasi jurnal ({$durationHours} jam)."
            );
        }

        $validCount = Competency::query()
            ->where('department_id', $departmentId)
            ->whereIn('id', $allocations->keys())
            ->count();

        if ($validCount !== $allocations->count()) {
            throw new BusinessRuleException('Terdapat Capaian Pembelajaran yang bukan milik jurusan Anda.');
        }

        return $allocations->map(fn (float $hours) => ['hours' => $hours])->all();
    }

    /**
     * Menghapus file dari disk publik bila ada.
     */
    private function deleteFile(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }
}
