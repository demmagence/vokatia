<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Journal;
use App\Models\User;
use App\Notifications\JournalReviewedNotification;
use App\Notifications\JournalSubmittedNotification;
use App\Notifications\OffsiteAttendanceSubmittedNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Notifikasi in-app dan audit trail yang konsisten dengan data aktivitas hasil seeding.
 */
class InteractionSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedActivityLogs();
        $this->seedNotifications();
    }

    /**
     * Log persetujuan jurnal (dikelompokkan per mentor per hari) dan log masuk sistem.
     */
    private function seedActivityLogs(): void
    {
        $batches = DB::table('journals as j')
            ->join('internships as i', 'i.id', '=', 'j.internship_id')
            ->where('j.status', JournalStatus::Approved->value)
            ->groupBy('i.mentor_id', DB::raw('DATE(j.reviewed_at)'))
            ->selectRaw('i.mentor_id, DATE(j.reviewed_at) AS day, COUNT(*) AS total, MAX(j.reviewed_at) AS last_at')
            ->get();

        $rows = $batches->map(fn (object $batch) => [
            'user_id' => $batch->mentor_id,
            'action' => 'journal.approved',
            'subject_type' => null,
            'subject_id' => null,
            'description' => "Menyetujui {$batch->total} jurnal",
            'properties' => json_encode(['count' => (int) $batch->total]),
            'ip_address' => '10.10.1.'.mt_rand(10, 250),
            'created_at' => $batch->last_at,
        ]);

        $revisions = DB::table('journals as j')
            ->join('internships as i', 'i.id', '=', 'j.internship_id')
            ->where('j.status', JournalStatus::Revision->value)
            ->get(['j.id', 'i.mentor_id', 'j.reviewed_at', 'j.mentor_feedback'])
            ->map(fn (object $journal) => [
                'user_id' => $journal->mentor_id,
                'action' => 'journal.revision_requested',
                'subject_type' => (new Journal)->getMorphClass(),
                'subject_id' => $journal->id,
                'description' => 'Meminta revisi jurnal',
                'properties' => json_encode(['feedback' => $journal->mentor_feedback]),
                'ip_address' => '10.10.1.'.mt_rand(10, 250),
                'created_at' => $journal->reviewed_at,
            ]);

        $logins = User::query()->get(['id'])->map(fn (User $user) => [
            'user_id' => $user->id,
            'action' => 'auth.login',
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->id,
            'description' => 'Masuk ke sistem',
            'properties' => null,
            'ip_address' => '192.168.1.'.mt_rand(2, 250),
            'created_at' => now()->subHours(mt_rand(1, 72)),
        ]);

        foreach ($rows->concat($revisions)->concat($logins)->chunk(200) as $chunk) {
            ActivityLog::insert($chunk->values()->all());
        }
    }

    /**
     * Notifikasi untuk akun demo agar lonceng notifikasi langsung berisi saat presentasi.
     */
    private function seedNotifications(): void
    {
        $mentor = User::query()->where('email', 'mentor@vokatia.test')->firstOrFail();
        $student = User::query()->where('email', 'siswa@vokatia.test')->firstOrFail();

        Journal::query()
            ->pending()
            ->whereHas('internship', fn ($query) => $query->where('mentor_id', $mentor->id))
            ->with('internship.student:id,name')
            ->latest('date')
            ->limit(3)
            ->get()
            ->each(fn (Journal $journal) => $mentor->notify(new JournalSubmittedNotification($journal, $journal->internship->student->name)));

        Attendance::query()
            ->where('status', AttendanceStatus::Offsite)
            ->whereNull('verified_at')
            ->whereHas('internship', fn ($query) => $query->where('mentor_id', $mentor->id))
            ->with('internship.student:id,name')
            ->limit(2)
            ->get()
            ->each(fn (Attendance $attendance) => $mentor->notify(new OffsiteAttendanceSubmittedNotification($attendance, $attendance->internship->student->name)));

        $student->notify(new JournalReviewedNotification(JournalStatus::Approved, 5, $mentor->name));

        $revision = Journal::query()
            ->where('status', JournalStatus::Revision)
            ->whereHas('internship', fn ($query) => $query->where('student_id', $student->id))
            ->latest('reviewed_at')
            ->first();

        if ($revision) {
            $student->notify(new JournalReviewedNotification(JournalStatus::Revision, 1, $mentor->name, $revision->mentor_feedback));
        }
    }
}
