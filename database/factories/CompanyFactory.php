<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Koordinat default berada di pusat Kota Cianjur.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'PT '.fake()->company(),
            'industry_sector' => 'Teknologi Informasi',
            'address' => fake()->streetAddress(),
            'city' => 'Cianjur',
            'latitude' => -6.8206000,
            'longitude' => 107.1425000,
            'radius_meters' => 100,
            'work_start_time' => '08:00:00',
            'work_end_time' => '16:00:00',
            'late_tolerance_minutes' => 15,
        ];
    }
}
