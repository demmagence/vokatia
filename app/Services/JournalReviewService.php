<?php

namespace App\Services;

use App\Enums\JournalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Journal;
use App\Models\User;
use App\Notifications\JournalReviewedNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Two-Way Verification: validasi jurnal siswa oleh Mentor Industri.
 */
class JournalReviewService
{
    public function __construct(
        private readonly CompetencyAnalyticsService $analytics,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * Menyetujui sekumpulan jurnal secara atomik oleh Mentor Industri.
     *
     * Seluruh proses dibungkus DB::transaction dengan penguncian baris (lockForUpdate)
     * agar jurnal yang sama tidak dapat disetujui dua kali (race condition / double-click).
     * Filter mentor_id di dalam query sekaligus menjadi lapisan otorisasi: jurnal milik
     * siswa bimbingan mentor lain otomatis diabaikan.
     *
     * Setelah commit, cache progres kompetensi siswa terkait dihapus sehingga Radar Chart
     * langsung menampilkan akumulasi jam terbaru, lalu notifikasi dikirim ke siswa.
     *
     * @param  array<int, int|string>  $journalIds
     * @return int Jumlah jurnal yang berhasil disetujui
     */
    public function approve(User $mentor, array $journalIds, ?string $feedback = null): int
    {
        /** @var Collection<int, Journal> $approved */
        $approved = DB::transaction(function () use ($mentor, $journalIds, $feedback) {
            $journals = Journal::query()
                ->whereIn('id', $journalIds)
                ->where('status', JournalStatus::Pending)
                ->whereHas('internship', fn ($query) => $query->where('mentor_id', $mentor->id))
                ->lockForUpdate()
                ->get();

            foreach ($journals as $journal) {
                $journal->update([
                    'status' => JournalStatus::Approved,
                    'mentor_feedback' => $feedback ?: $journal->mentor_feedback,
                    'reviewed_by' => $mentor->id,
                    'reviewed_at' => now(),
                ]);
            }

            if ($journals->isNotEmpty()) {
                $this->logger->log($mentor, 'journal.approved', $journals->count() === 1 ? $journals->first() : null,
                    "Menyetujui {$journals->count()} jurnal", ['journal_ids' => $journals->modelKeys()]);
            }

            return $journals;
        });

        if ($approved->isEmpty()) {
            return 0;
        }

        $approved->load('internship.student');

        // Dijalankan setelah commit: invalidasi cache progres & satu notifikasi per siswa.
        $approved->groupBy('internship_id')->each(function (Collection $journals, int $internshipId) use ($mentor) {
            $this->analytics->forgetProgress($internshipId);

            $journals->first()->internship->student->notify(
                new JournalReviewedNotification(JournalStatus::Approved, $journals->count(), $mentor->name)
            );
        });

        return $approved->count();
    }

    /**
     * Mengembalikan jurnal ke siswa untuk diperbaiki beserta umpan balik wajib.
     *
     * @throws BusinessRuleException Jika jurnal sudah tidak berstatus pending
     */
    public function requestRevision(User $mentor, Journal $journal, string $feedback): Journal
    {
        $journal = DB::transaction(function () use ($mentor, $journal, $feedback) {
            /** @var Journal $locked */
            $locked = Journal::query()->lockForUpdate()->findOrFail($journal->id);

            if ($locked->status !== JournalStatus::Pending) {
                throw new BusinessRuleException('Jurnal ini sudah divalidasi sebelumnya.');
            }

            $locked->update([
                'status' => JournalStatus::Revision,
                'mentor_feedback' => $feedback,
                'reviewed_by' => $mentor->id,
                'reviewed_at' => now(),
            ]);

            $this->logger->log($mentor, 'journal.revision_requested', $locked, 'Meminta revisi jurnal', [
                'feedback' => $feedback,
            ]);

            return $locked;
        });

        $journal->load('internship.student');
        $journal->internship->student->notify(
            new JournalReviewedNotification(JournalStatus::Revision, 1, $mentor->name, $feedback)
        );

        return $journal;
    }
}
