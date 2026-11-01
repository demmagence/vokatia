<?php

namespace App\Notifications;

use App\Enums\JournalStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi untuk Siswa: jurnalnya disetujui atau diminta revisi oleh Mentor.
 */
class JournalReviewedNotification extends Notification
{
    use Queueable;

    /**
     * @param  int  $count  Jumlah jurnal yang diproses sekaligus (bulk-approve)
     */
    public function __construct(
        private readonly JournalStatus $status,
        private readonly int $count,
        private readonly string $mentorName,
        private readonly ?string $feedback = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $approved = $this->status === JournalStatus::Approved;

        return [
            'title' => $approved ? 'Jurnal disetujui' : 'Jurnal perlu revisi',
            'message' => $approved
                ? "{$this->mentorName} menyetujui {$this->count} jurnal Anda. Progres kompetensi telah diperbarui."
                : "{$this->mentorName} meminta revisi: \"{$this->feedback}\"",
            'url' => route('student.journals.index'),
            'icon' => $approved ? 'check' : 'alert',
        ];
    }
}
