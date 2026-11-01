<?php

namespace App\Services;

use App\Data\GeofenceResult;
use App\Models\Company;

/**
 * Smart Geofencing: menghitung jarak siswa ke lokasi industri di sisi server.
 *
 * Perhitungan dilakukan di server (bukan di browser) agar status presensi
 * tidak dapat dimanipulasi hanya dengan mengubah kode JavaScript.
 */
class GeofencingService
{
    /**
     * Jari-jari rata-rata bumi dalam meter (IUGG).
     */
    public const EARTH_RADIUS_METERS = 6_371_000;

    /**
     * Menghitung jarak dua titik koordinat di permukaan bumi menggunakan Haversine Formula.
     *
     * Rumus: a = sin²(Δφ/2) + cos φ1 · cos φ2 · sin²(Δλ/2)
     *        d = 2R · atan2(√a, √(1−a))
     *
     * @param  float  $lat1  Lintang titik asal (derajat)
     * @param  float  $lng1  Bujur titik asal (derajat)
     * @param  float  $lat2  Lintang titik tujuan (derajat)
     * @param  float  $lng2  Bujur titik tujuan (derajat)
     * @return float Jarak dalam meter
     */
    public function distanceInMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($deltaLng / 2) ** 2;

        return self::EARTH_RADIUS_METERS * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Mengevaluasi apakah koordinat siswa berada di dalam radius geofence perusahaan.
     *
     * @param  Company  $company  Perusahaan tempat PKL (titik pusat & radius)
     * @param  float  $latitude  Lintang posisi siswa
     * @param  float  $longitude  Bujur posisi siswa
     */
    public function evaluate(Company $company, float $latitude, float $longitude): GeofenceResult
    {
        $distance = $this->distanceInMeters(
            $latitude,
            $longitude,
            $company->latitude,
            $company->longitude,
        );

        return new GeofenceResult(
            distanceMeters: $distance,
            radiusMeters: $company->radius_meters,
            withinRadius: $distance <= $company->radius_meters,
        );
    }
}
