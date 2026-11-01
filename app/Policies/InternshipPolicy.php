<?php

namespace App\Policies;

use App\Enums\InternshipStatus;
use App\Enums\UserRole;
use App\Models\Internship;
use App\Models\User;

/**
 * Otorisasi tingkat data untuk penempatan PKL (mencegah IDOR).
 */
class InternshipPolicy
{
    /**
     * Admin melihat semua; Guru, Mentor, dan Siswa hanya penempatan yang terkait dengannya.
     */
    public function view(User $user, Internship $internship): bool
    {
        return match ($user->role) {
            UserRole::Admin => true,
            UserRole::Teacher => $internship->teacher_id === $user->id,
            UserRole::Mentor => $internship->mentor_id === $user->id,
            UserRole::Student => $internship->student_id === $user->id,
        };
    }

    /**
     * Hanya Mentor pembimbing yang boleh memberi penilaian akhir, dan bukan untuk penempatan yang dibatalkan.
     */
    public function assess(User $user, Internship $internship): bool
    {
        return $user->role === UserRole::Mentor
            && $internship->mentor_id === $user->id
            && $internship->status !== InternshipStatus::Cancelled;
    }

    /**
     * Sertifikat hanya dapat diunduh bila penilaian akhir sudah diberikan.
     */
    public function downloadCertificate(User $user, Internship $internship): bool
    {
        return $this->view($user, $internship) && $internship->assessed_at !== null;
    }
}
