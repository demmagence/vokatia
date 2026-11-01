<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\User;

/**
 * Otorisasi tingkat data untuk presensi.
 */
class AttendancePolicy
{
    /**
     * Hanya Mentor pembimbing yang boleh memverifikasi presensi dinas luar siswanya.
     */
    public function verify(User $user, Attendance $attendance): bool
    {
        return $user->role === UserRole::Mentor
            && $attendance->loadMissing('internship')->internship->mentor_id === $user->id;
    }
}
