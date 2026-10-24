<?php

namespace App\Enums;

/**
 * Status presensi harian siswa PKL.
 */
enum AttendanceStatus: string
{
    case Present = 'present';
    case Late = 'late';
    case Offsite = 'offsite';
    case Permit = 'permit';
    case Sick = 'sick';
    case Absent = 'absent';

    /**
     * Label bahasa Indonesia untuk ditampilkan pada UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Late => 'Terlambat',
            self::Offsite => 'Dinas Luar',
            self::Permit => 'Izin',
            self::Sick => 'Sakit',
            self::Absent => 'Alpa',
        };
    }

    /**
     * Kelas warna Tailwind untuk badge status.
     */
    public function color(): string
    {
        return match ($this) {
            self::Present => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Late => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Offsite => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::Permit => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            self::Sick => 'bg-slate-100 text-slate-700 ring-slate-500/20',
            self::Absent => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }

    /**
     * Warna sel kalender/heatmap presensi.
     */
    public function calendarColor(): string
    {
        return match ($this) {
            self::Present => 'bg-emerald-500 text-white',
            self::Late => 'bg-amber-400 text-white',
            self::Offsite => 'bg-sky-500 text-white',
            self::Permit => 'bg-violet-400 text-white',
            self::Sick => 'bg-slate-400 text-white',
            self::Absent => 'bg-rose-500 text-white',
        };
    }

    /**
     * Status yang dianggap "hadir bekerja" sehingga siswa boleh mengisi jurnal.
     *
     * @return array<int, self>
     */
    public static function journalEligible(): array
    {
        return [self::Present, self::Late, self::Offsite];
    }

    /**
     * Nilai string dari status yang dianggap hadir (untuk query whereIn).
     *
     * @return array<int, string>
     */
    public static function presentValues(): array
    {
        return array_map(fn (self $status) => $status->value, self::journalEligible());
    }
}
