<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

/**
 * Perusahaan mitra fiktif di area Cianjur dan Bandung (koordinat jalan nyata).
 */
class CompanySeeder extends Seeder
{
    /**
     * Kunci array dipakai seeder lain untuk merujuk perusahaan.
     *
     * @var array<string, array<string, mixed>>
     */
    public const COMPANIES = [
        'pplg_cianjur' => [
            'name' => 'PT Cianjur Digital Kreatif', 'industry_sector' => 'Pengembangan Perangkat Lunak',
            'address' => 'Jl. Dr. Muwardi No. 45, Bypass', 'city' => 'Cianjur',
            'latitude' => -6.8155210, 'longitude' => 107.1361840, 'radius_meters' => 100,
            'work_start_time' => '08:00:00', 'work_end_time' => '16:00:00', 'late_tolerance_minutes' => 15,
        ],
        'pplg_bandung' => [
            'name' => 'PT Parahyangan Solusi Teknologi', 'industry_sector' => 'Software House & Konsultan TI',
            'address' => 'Jl. Dipati Ukur No. 112, Coblong', 'city' => 'Bandung',
            'latitude' => -6.8915420, 'longitude' => 107.6167130, 'radius_meters' => 120,
            'work_start_time' => '08:30:00', 'work_end_time' => '16:30:00', 'late_tolerance_minutes' => 10,
        ],
        'tjkt_cianjur' => [
            'name' => 'CV Mitra Jaringan Nusantara', 'industry_sector' => 'Internet Service Provider',
            'address' => 'Jl. Siliwangi No. 21, Sawah Gede', 'city' => 'Cianjur',
            'latitude' => -6.8236470, 'longitude' => 107.1359220, 'radius_meters' => 150,
            'work_start_time' => '08:00:00', 'work_end_time' => '16:00:00', 'late_tolerance_minutes' => 15,
        ],
        'tjkt_bandung' => [
            'name' => 'PT Priangan Telekomunikasi Andalan', 'industry_sector' => 'Telekomunikasi & Fiber Optik',
            'address' => 'Jl. Soekarno-Hatta No. 590, Sekejati', 'city' => 'Bandung',
            'latitude' => -6.9418530, 'longitude' => 107.6597780, 'radius_meters' => 200,
            'work_start_time' => '07:30:00', 'work_end_time' => '15:30:00', 'late_tolerance_minutes' => 15,
        ],
        'akl_cianjur' => [
            'name' => 'KSP Sauyunan Mandiri Cianjur', 'industry_sector' => 'Koperasi Simpan Pinjam',
            'address' => 'Jl. Abdullah bin Nuh No. 8, Pamoyanan', 'city' => 'Cianjur',
            'latitude' => -6.8183640, 'longitude' => 107.1223410, 'radius_meters' => 75,
            'work_start_time' => '08:00:00', 'work_end_time' => '15:00:00', 'late_tolerance_minutes' => 10,
        ],
        'akl_bandung' => [
            'name' => 'KAP Wirasuta & Rekan', 'industry_sector' => 'Kantor Akuntan Publik',
            'address' => 'Jl. Asia Afrika No. 81, Braga', 'city' => 'Bandung',
            'latitude' => -6.9214850, 'longitude' => 107.6070330, 'radius_meters' => 80,
            'work_start_time' => '08:00:00', 'work_end_time' => '16:00:00', 'late_tolerance_minutes' => 15,
        ],
    ];

    public function run(): void
    {
        foreach (self::COMPANIES as $attributes) {
            Company::create($attributes);
        }
    }
}
