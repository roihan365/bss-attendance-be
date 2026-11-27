<?php

namespace App\Services;

use App\Models\User;
use App\Models\WorkLocation;

class GeofenceService
{
    /**
     * Evaluate whether user's coordinates are within any of their employee's assigned active work locations.
     *
     * @return array{
     *     allowed: bool,
     *     is_flexible: bool,
     *     work_location: WorkLocation|null,
     *     distance_meters: int|null,
     *     is_out_of_range: bool
     * }
     */
    public function evaluate(User $user, float $latitude, float $longitude): array
    {
        $employee = $user->employee;

        if ($employee && $employee->is_flexible_location) {
            return [
                'allowed' => true,
                'is_flexible' => true,
                'work_location' => null,
                'distance_meters' => null,
                'is_out_of_range' => false,
            ];
        }

        $locations = $user->activeWorkLocations();

        if ($locations->isEmpty()) {
            return [
                'allowed' => true,
                'is_flexible' => false,
                'work_location' => null,
                'distance_meters' => null,
                'is_out_of_range' => false,
            ];
        }

        $nearestLocation = null;
        $minDistance = null;
        $matchedLocation = null;

        foreach ($locations as $location) {
            $distance = $location->distanceTo($latitude, $longitude);

            if ($minDistance === null || $distance < $minDistance) {
                $minDistance = $distance;
                $nearestLocation = $location;
            }

            if ($distance <= $location->radius_meters && $matchedLocation === null) {
                $matchedLocation = $location;
            }
        }

        if ($matchedLocation !== null) {
            $matchedDistance = $matchedLocation->distanceTo($latitude, $longitude);

            return [
                'allowed' => true,
                'is_flexible' => false,
                'work_location' => $matchedLocation,
                'distance_meters' => $matchedDistance,
                'is_out_of_range' => false,
            ];
        }

        return [
            'allowed' => false,
            'is_flexible' => false,
            'work_location' => $nearestLocation,
            'distance_meters' => $minDistance,
            'is_out_of_range' => true,
        ];
    }
}
