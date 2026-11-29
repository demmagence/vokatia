<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Seeder utama Vokatia: menghasilkan data demo realistis selama ±1 bulan PKL.
 *
 * Jalankan: php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed tetap agar data acak selalu identik di setiap instalasi (mudah direproduksi saat demo).
     */
    private const RANDOM_SEED = 2027;

    public function run(): void
    {
        mt_srand(self::RANDOM_SEED);

        // Bersihkan file demo & cache progres kompetensi dari seeding sebelumnya.
        Storage::disk('public')->deleteDirectory('journals/demo');
        Storage::disk('public')->deleteDirectory('attendances/demo');
        Cache::flush();

        $this->call([
            DepartmentSeeder::class,
            CompanySeeder::class,
            UserSeeder::class,
            InternshipSeeder::class,
            InteractionSeeder::class,
        ]);

        $this->printDemoAccounts();
    }

    /**
     * Menampilkan akun demo di terminal setelah seeding selesai.
     */
    private function printDemoAccounts(): void
    {
        $this->command?->newLine();
        $this->command?->info('Data demo Vokatia siap. Semua akun memakai kata sandi: password');
        $this->command?->table(['Peran', 'Email'], [
            ['Admin Pokja PKL', 'admin@vokatia.test'],
            ['Guru Pembimbing', 'guru@vokatia.test'],
            ['Mentor Industri', 'mentor@vokatia.test'],
            ['Siswa PKL', 'siswa@vokatia.test'],
        ]);
    }
}
