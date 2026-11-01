<?php

namespace App\Notifications;

use App\Models\Journal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi untuk Mentor: siswa bimbingannya mengirim/merevisi jurnal.
 */
class JournalSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Journal $journal,
        private readonly string $studentName,
        private readonly bool $isResubmission = false,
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
        $verb = $this->isResubmission ? 'mengirim ulang revisi' : 'mengirim';

        return [
            'title' => $this->isResubmission ? 'Revisi jurnal masuk' : 'Jurnal baru menunggu validasi',
            'message' => "{$this->studentName} {$verb} jurnal tanggal {$this->journal->date->translatedFormat('d M Y')}.",
            'url' => route('mentor.journals.index'),
            'icon' => 'journal',
        ];
    }
}
