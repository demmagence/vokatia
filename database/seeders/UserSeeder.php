<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Department;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Akun 4 peran: admin, guru, mentor (per perusahaan), dan 24 siswa berpersona.
 *
 * Seluruh akun memakai kata sandi "password". Akun berawalan admin@/guru@/mentor@/siswa@
 * dipakai oleh tombol 1-Click Demo Quick Login.
 */
class UserSeeder extends Seeder
{
    /**
     * Guru pembimbing (indeks dipakai pada daftar siswa).
     *
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    public const TEACHERS = [
        ['Dra. Euis Komalasari, M.Pd.', 'guru@vokatia.test', '197203151998022003'],
        ['Asep Saepudin, S.Kom.', 'asep.saepudin@vokatia.test', '198508122010011014'],
        ['Neneng Hasanah, S.Pd.', 'neneng.hasanah@vokatia.test', '198911042014022007'],
        ['Dedi Mulyadi, S.T.', 'dedi.mulyadi@vokatia.test', '198102272006041011'],
    ];

    /**
     * Mentor industri per perusahaan (kunci dari CompanySeeder::COMPANIES).
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const MENTORS = [
        'pplg_cianjur' => ['Rizal Firmansyah', 'mentor@vokatia.test'],
        'pplg_bandung' => ['Anggi Pratama Nugraha', 'anggi.pratama@parahyangan.test'],
        'tjkt_cianjur' => ['Hendra Gunawan', 'hendra.gunawan@mitrajaringan.test'],
        'tjkt_bandung' => ['Yudi Supriatna', 'yudi.supriatna@priangantel.test'],
        'akl_cianjur' => ['Siti Rahmawati, S.E.', 'siti.rahmawati@sauyunan.test'],
        'akl_bandung' => ['Lina Marlina, S.E., Ak.', 'lina.marlina@kapwirasuta.test'],
    ];

    /**
     * Siswa: [nama, jurusan, perusahaan, indeks guru, persona].
     *
     * Persona menentukan pola data aktivitas (lihat InternshipSeeder::PERSONAS).
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: int, 4: string}>
     */
    public const STUDENTS = [
        ['Raka Aditya Pratama', 'PPLG', 'pplg_cianjur', 0, 'demo'],
        ['Salsabila Putri Nuraini', 'PPLG', 'pplg_cianjur', 0, 'diligent'],
        ['Fajar Ramadhan', 'PPLG', 'pplg_cianjur', 1, 'late'],
        ['Dimas Prasetyo', 'PPLG', 'pplg_cianjur', 0, 'risk'],
        ['Nabila Zahra Aulia', 'PPLG', 'pplg_bandung', 1, 'diligent'],
        ['Muhammad Rizky Maulana', 'PPLG', 'pplg_bandung', 1, 'pending'],
        ['Intan Permata Sari', 'PPLG', 'pplg_bandung', 0, 'late'],
        ['Galih Saputra', 'PPLG', 'pplg_bandung', 1, 'risk'],
        ['Ilham Nurhidayat', 'TJKT', 'tjkt_cianjur', 2, 'offsite'],
        ['Rangga Wijaya', 'TJKT', 'tjkt_cianjur', 2, 'diligent'],
        ['Agus Setiawan', 'TJKT', 'tjkt_cianjur', 0, 'risk'],
        ['Wulan Sari Dewi', 'TJKT', 'tjkt_cianjur', 2, 'late'],
        ['Bayu Firmansyah', 'TJKT', 'tjkt_bandung', 3, 'offsite'],
        ['Yoga Pratama Putra', 'TJKT', 'tjkt_bandung', 3, 'pending'],
        ['Fikri Hakim', 'TJKT', 'tjkt_bandung', 2, 'diligent'],
        ['Dewi Lestari', 'TJKT', 'tjkt_bandung', 3, 'late'],
        ['Siti Aisyah Rahmah', 'AKL', 'akl_cianjur', 3, 'diligent'],
        ['Rina Septiani', 'AKL', 'akl_cianjur', 0, 'pending'],
        ['Putri Ayu Lestari', 'AKL', 'akl_cianjur', 3, 'late'],
        ['Eka Nurjanah', 'AKL', 'akl_cianjur', 3, 'risk'],
        ['Anisa Fitriani', 'AKL', 'akl_bandung', 2, 'diligent'],
        ['Mega Wulandari', 'AKL', 'akl_bandung', 1, 'offsite'],
        ['Tiara Kusumawati', 'AKL', 'akl_bandung', 2, 'late'],
        ['Hana Safitri', 'AKL', 'akl_bandung', 1, 'pending'],
    ];

    public function run(): void
    {
        // Hash dibuat sekali lalu dipakai ulang agar seeding cepat (bcrypt sengaja lambat).
        $password = Hash::make('password');

        User::create([
            'name' => 'Admin Pokja PKL',
            'email' => 'admin@vokatia.test',
            'password' => $password,
            'role' => UserRole::Admin,
            'phone' => '081320001001',
        ]);

        foreach (self::TEACHERS as $index => [$name, $email, $nip]) {
            User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => UserRole::Teacher,
                'nip' => $nip,
                'phone' => sprintf('0813200020%02d', $index + 1),
            ]);
        }

        $companies = Company::query()->pluck('id', 'name');

        foreach (self::MENTORS as $companyKey => [$name, $email]) {
            User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => UserRole::Mentor,
                'company_id' => $companies[CompanySeeder::COMPANIES[$companyKey]['name']],
                'phone' => '0857'.mt_rand(10000000, 99999999),
            ]);
        }

        $departments = Department::query()->pluck('id', 'code');
        $sequence = [];

        foreach (self::STUDENTS as [$name, $departmentCode, , , $persona]) {
            $sequence[$departmentCode] = ($sequence[$departmentCode] ?? 0) + 1;

            $student = User::create([
                'name' => $name,
                'email' => $persona === 'demo' ? 'siswa@vokatia.test' : $this->studentEmail($name),
                'password' => $password,
                'role' => UserRole::Student,
            ]);

            StudentProfile::create([
                'user_id' => $student->id,
                'department_id' => $departments[$departmentCode],
                'nis' => sprintf('2324%s%03d', array_search($departmentCode, array_keys(DepartmentSeeder::DEPARTMENTS), true) + 1, $sequence[$departmentCode]),
                'class_name' => sprintf('XII %s %d', $departmentCode, $sequence[$departmentCode] <= 4 ? 1 : 2),
                'phone' => '0896'.mt_rand(10000000, 99999999),
            ]);
        }
    }

    /**
     * Email siswa dari dua kata pertama nama, mis. "salsabila.putri@siswa.vokatia.test".
     */
    private function studentEmail(string $name): string
    {
        $words = array_slice(explode(' ', Str::lower($name)), 0, 2);

        return implode('.', $words).'@siswa.vokatia.test';
    }
}
