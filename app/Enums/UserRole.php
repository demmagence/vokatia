<?php

namespace App\Enums;

/**
 * Peran pengguna di dalam sistem Vokatia.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Mentor = 'mentor';
    case Student = 'student';

    /**
     * Label bahasa Indonesia untuk ditampilkan pada UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin Pokja PKL',
            self::Teacher => 'Guru Pembimbing',
            self::Mentor => 'Mentor Industri',
            self::Student => 'Siswa PKL',
        };
    }

    /**
     * Nama route halaman utama yang dituju setelah login sesuai peran.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Teacher => 'teacher.dashboard',
            self::Mentor => 'mentor.dashboard',
            self::Student => 'student.home',
        };
    }

    /**
     * Kelas warna Tailwind untuk badge peran.
     */
    public function color(): string
    {
        return match ($this) {
            self::Admin => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            self::Teacher => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::Mentor => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Student => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        };
    }
}
