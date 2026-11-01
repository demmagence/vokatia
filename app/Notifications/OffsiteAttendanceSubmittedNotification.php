<?php

namespace App\Notifications;

use App\Models\Attendance;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi untuk Mentor: siswa melakukan presensi dinas luar (di luar radius).
 */
class OffsiteAttendanceSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Attendance $attendance,
        private readonly string $studentName,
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
        return [
            'title' => 'Presensi dinas luar perlu verifikasi',
            'message' => "{$this->studentName} presensi {$this->attendance->distance_in_meters} m dari lokasi: \"{$this->attendance->notes}\"",
            'url' => route('mentor.attendances.index'),
            'icon' => 'location',
        ];
    }
}
