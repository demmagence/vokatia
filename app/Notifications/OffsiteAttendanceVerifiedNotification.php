<?php

namespace App\Notifications;

use App\Models\Attendance;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi untuk Siswa: presensi dinas luarnya diterima atau ditolak Mentor.
 */
class OffsiteAttendanceVerifiedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Attendance $attendance,
        private readonly bool $approved,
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
        $date = $this->attendance->date->translatedFormat('d M Y');

        return [
            'title' => $this->approved ? 'Dinas luar diterima' : 'Dinas luar ditolak',
            'message' => $this->approved
                ? "Presensi dinas luar tanggal {$date} telah diverifikasi mentor."
                : "Presensi dinas luar tanggal {$date} ditolak dan dicatat sebagai Alpa.",
            'url' => route('student.attendance.index'),
            'icon' => $this->approved ? 'check' : 'alert',
        ];
    }
}
