<?php

namespace App\Data;

/**
 * Hasil evaluasi posisi siswa terhadap geofence perusahaan.
 */
final readonly class GeofenceResult
{
    public function __construct(
        public float $distanceMeters,
        public int $radiusMeters,
        public bool $withinRadius,
    ) {}

    /**
     * Jarak yang dibulatkan ke meter terdekat untuk disimpan/ditampilkan.
     */
    public function roundedDistance(): int
    {
        return (int) round($this->distanceMeters);
    }

    /**
     * Selisih jarak di luar radius (0 bila berada di dalam radius).
     */
    public function overflowMeters(): int
    {
        return max(0, $this->roundedDistance() - $this->radiusMeters);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'distance_meters' => $this->roundedDistance(),
            'radius_meters' => $this->radiusMeters,
            'within_radius' => $this->withinRadius,
            'overflow_meters' => $this->overflowMeters(),
        ];
    }
}
