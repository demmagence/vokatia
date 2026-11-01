<?php

namespace App\Data;

/**
 * Skor Kesehatan PKL (0-100) beserta rincian komponennya.
 */
final readonly class HealthScore
{
    public const HEALTHY = 'healthy';

    public const WARNING = 'warning';

    public const RISK = 'risk';

    /**
     * @param  array<string, float>  $components  Nilai tiap komponen dalam skala 0.0 - 1.0
     */
    public function __construct(
        public int $score,
        public string $category,
        public array $components,
    ) {}

    /**
     * Label kategori berbahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this->category) {
            self::HEALTHY => 'Sehat',
            self::WARNING => 'Perlu Perhatian',
            default => 'Berisiko',
        };
    }

    /**
     * Kelas warna Tailwind untuk badge kategori.
     */
    public function color(): string
    {
        return match ($this->category) {
            self::HEALTHY => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::WARNING => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            default => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }

    /**
     * Warna garis/indikator skor (untuk progress ring).
     */
    public function strokeColor(): string
    {
        return match ($this->category) {
            self::HEALTHY => 'text-emerald-500',
            self::WARNING => 'text-amber-500',
            default => 'text-rose-500',
        };
    }

    public function isAtRisk(): bool
    {
        return $this->category === self::RISK;
    }

    /**
     * Label komponen untuk ditampilkan pada rincian skor.
     *
     * @return array<string, string>
     */
    public static function componentLabels(): array
    {
        return [
            'attendance' => 'Kehadiran',
            'punctuality' => 'Ketepatan Waktu',
            'journal_discipline' => 'Disiplin Jurnal',
            'approval' => 'Rasio Persetujuan',
            'competency' => 'Ketercapaian CP',
        ];
    }
}
