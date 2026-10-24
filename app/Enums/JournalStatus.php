<?php

namespace App\Enums;

/**
 * Status alur verifikasi jurnal harian (Two-Way Verification).
 */
enum JournalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Revision = 'revision';

    /**
     * Label bahasa Indonesia untuk ditampilkan pada UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Validasi',
            self::Approved => 'Disetujui',
            self::Revision => 'Perlu Revisi',
        };
    }

    /**
     * Kelas warna Tailwind untuk badge status.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Approved => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Revision => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
