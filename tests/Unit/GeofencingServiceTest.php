<?php

use App\Models\Company;
use App\Services\GeofencingService;

beforeEach(function () {
    $this->geofencing = new GeofencingService;
});

it('menghitung jarak nol untuk titik yang sama', function () {
    expect($this->geofencing->distanceInMeters(-6.8206, 107.1425, -6.8206, 107.1425))->toBe(0.0);
});

it('menghitung 1 derajat lintang sekitar 111.195 meter (Haversine)', function () {
    // 2πR / 360 dengan R = 6.371 km.
    expect($this->geofencing->distanceInMeters(0, 0, 1, 0))->toEqualWithDelta(111_194.93, 0.5);
});

it('menghitung jarak Cianjur ke Bandung dalam rentang yang wajar', function () {
    // Alun-alun Cianjur ke Gedung Sate (garis lurus sekitar 51 km).
    $distance = $this->geofencing->distanceInMeters(-6.8206, 107.1425, -6.9025, 107.6188);

    expect($distance)->toBeGreaterThan(50_000)->toBeLessThan(54_000);
});

it('menyatakan posisi di dalam radius termasuk tepat di batas radius', function () {
    $company = new Company(['latitude' => -6.8206, 'longitude' => 107.1425, 'radius_meters' => 100]);

    // Geser ±100 m ke utara (100 / 111.194,93 derajat).
    $edge = $this->geofencing->evaluate($company, -6.8206 + (99.9 / 111_194.93), 107.1425);
    $outside = $this->geofencing->evaluate($company, -6.8206 + (150 / 111_194.93), 107.1425);

    expect($edge->withinRadius)->toBeTrue()
        ->and($outside->withinRadius)->toBeFalse()
        ->and($outside->overflowMeters())->toBe(50);
});
