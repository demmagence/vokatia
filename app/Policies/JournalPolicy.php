<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Journal;
use App\Models\User;

/**
 * Otorisasi tingkat data untuk jurnal harian.
 */
class JournalPolicy
{
    public function __construct(private readonly InternshipPolicy $internships) {}

    /**
     * Pengguna boleh melihat jurnal bila ia boleh melihat penempatan PKL pemiliknya.
     */
    public function view(User $user, Journal $journal): bool
    {
        return $this->internships->view($user, $journal->loadMissing('internship')->internship);
    }

    /**
     * Hanya siswa pemilik jurnal yang boleh mengubahnya.
     * Aturan status & jendela waktu diperiksa di JournalService.
     */
    public function update(User $user, Journal $journal): bool
    {
        return $user->role === UserRole::Student
            && $journal->loadMissing('internship')->internship->student_id === $user->id;
    }

    /**
     * Hanya Mentor pembimbing penempatan terkait yang boleh memvalidasi jurnal.
     */
    public function review(User $user, Journal $journal): bool
    {
        return $user->role === UserRole::Mentor
            && $journal->loadMissing('internship')->internship->mentor_id === $user->id;
    }
}
