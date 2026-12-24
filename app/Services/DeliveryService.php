<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DeliveryService
{
    private const RESTAURANT_LONGITUDE = 4.8933;
    private const RESTAURANT_LATITUDE = 52.3731;

    public function calculate(float $latitude, float $longitude): ?array
    {
        $url = sprintf(
            'https://router.project-osrm.org/route/v1/bike/%F,%F;%F,%F',
            self::RESTAURANT_LONGITUDE,
            self::RESTAURANT_LATITUDE,
            $longitude,
            $latitude,
        );

        $response = Http::connectTimeout(3)
            ->timeout(8)
            ->get($url, ['overview' => 'false']);

        if (! $response->successful()) {
            return null;
        }

        $distanceMeters = data_get($response->json(), 'routes.0.distance');

        if (! is_numeric($distanceMeters)) {
            return null;
        }

        $distanceKm = (float) $distanceMeters / 1000;

        if ($distanceKm > 6) {
            return [
                'distance_km' => round($distanceKm, 2),
                'delivery_fee' => null,
                'deliverable' => false,
            ];
        }

        return [
            'distance_km' => round($distanceKm, 2),
            'delivery_fee' => $distanceKm <= 3 ? 2.50 : 3.50,
            'deliverable' => true,
        ];
    }
}
