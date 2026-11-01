<?php

namespace App\Console\Commands;

use App\Services\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class MarkAbsentAttendances extends Command
{
    /**
     * @var string
     */
    protected $signature = 'attendance:mark-absent {date? : Tanggal (Y-m-d), default hari ini}';

    /**
     * @var string
     */
    protected $description = 'Menandai Alpa untuk siswa PKL yang tidak melakukan presensi pada hari kerja';

    /**
     * Menjalankan penandaan Alpa otomatis (dijadwalkan setiap malam pukul 23:55).
     */
    public function handle(AttendanceService $attendance): int
    {
        $date = CarbonImmutable::parse($this->argument('date') ?? now())->startOfDay();
        $count = $attendance->markAbsentFor($date);

        $this->info("{$count} presensi Alpa dicatat untuk tanggal {$date->translatedFormat('d F Y')}.");

        return self::SUCCESS;
    }
}
