<?php

namespace App\Enums;

/**
 * Status penempatan PKL siswa.
 */
enum InternshipStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Label bahasa Indonesia untuk ditampilkan pada UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Active => 'Berjalan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Kelas warna Tailwind untuk badge status.
     */
    public function color(): string
    {
        return match ($this) {
            self::Active => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Completed => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::Cancelled => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }
}
