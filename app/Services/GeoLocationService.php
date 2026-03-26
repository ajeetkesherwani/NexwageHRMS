<?php

namespace App\Services;

/**
 * GeoLocationService
 *
 * Provides geo-distance calculations using the Haversine formula
 * and basic GPS spoofing detection heuristics.
 */
class GeoLocationService
{
    private const EARTH_RADIUS_METERS = 6371000;

    /**
     * Calculate distance in meters between two GPS coordinates.
     */
    public function distanceInMeters(
        float $lat1, float $lng1,
        float $lat2, float $lng2
    ): float {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_METERS * $c;
    }

    /**
     * Check if employee coordinates are within allowed radius of office.
     */
    public function isWithinRadius(
        float $empLat, float $empLng,
        float $officeLat, float $officeLng,
        int $radiusMeters
    ): bool {
        $distance = $this->distanceInMeters($empLat, $empLng, $officeLat, $officeLng);
        return $distance <= $radiusMeters;
    }

    /**
     * Basic GPS spoofing detection heuristics.
     * Returns array with 'suspicious' (bool) and 'reason' (string|null).
     *
     * Detections:
     *  - Coordinates are exactly (0,0) — typical mock device default
     *  - Coordinates are out of real-world range
     *  - Precision looks fake (too many identical decimal places)
     */
    public function detectSpoofing(float $lat, float $lng): array
    {
        // 1. Null island (0,0)
        if (abs($lat) < 0.001 && abs($lng) < 0.001) {
            return ['suspicious' => true, 'reason' => 'Null island coordinates (GPS mock detected)'];
        }

        // 2. Out of real range
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return ['suspicious' => true, 'reason' => 'Coordinates out of valid range'];
        }

        // 3. Suspiciously round numbers (e.g. 28.000000, 77.000000 = likely fake)
        $latDecimals = strlen(rtrim(substr(strval($lat), strpos(strval($lat), '.') + 1), '0'));
        $lngDecimals = strlen(rtrim(substr(strval($lng), strpos(strval($lng), '.') + 1), '0'));

        if ($latDecimals <= 2 && $lngDecimals <= 2) {
            return ['suspicious' => true, 'reason' => 'Suspiciously round GPS coordinates'];
        }

        return ['suspicious' => false, 'reason' => null];
    }
}
