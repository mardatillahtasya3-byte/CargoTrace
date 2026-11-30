<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalApiService
{
    /**
     * Fetch current weather conditions for given coordinates using Open-Meteo API.
     * Includes graceful fallback if offline or request fails.
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        try {
            $response = Http::timeout(3)
                ->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                    'timezone' => 'auto',
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $current = $data['current'] ?? [];

                $weatherCode = $current['weather_code'] ?? 0;
                $description = $this->interpretWeatherCode($weatherCode);

                return [
                    'success' => true,
                    'provider' => 'Open-Meteo',
                    'temperature' => $current['temperature_2m'] ?? null,
                    'humidity' => $current['relative_humidity_2m'] ?? null,
                    'wind_speed' => $current['wind_speed_10m'] ?? null,
                    'condition' => $description,
                    'weather_code' => $weatherCode,
                    'is_adverse' => $weatherCode >= 51, // Rain, snow, storm
                ];
            }

            Log::warning("Open-Meteo API error response: {$response->status()}");
        } catch (Throwable $e) {
            Log::info("Open-Meteo API call unavailable (using fallback): {$e->getMessage()}");
        }

        // Graceful fallback for offline / sandbox mode
        return [
            'success' => false,
            'provider' => 'Offline Fallback',
            'temperature' => 28.5,
            'humidity' => 70,
            'wind_speed' => 12.0,
            'condition' => 'Clear / Moderate Sea State (Fallback)',
            'weather_code' => 0,
            'is_adverse' => false,
            'note' => 'External weather service was unreachable or offline; displayed estimated fallback parameters.',
        ];
    }

    /**
     * Geocode a city, port, or address string into coordinates using Open-Meteo Geocoding API.
     * Includes graceful timeout/error handling and deterministic offline fallback.
     */
    public function geocodeLocation(string $query): array
    {
        $cleanQuery = trim($query);
        if ($cleanQuery === '') {
            return [
                'success' => false,
                'provider' => 'Validation',
                'results' => [],
                'message' => 'Query cannot be empty.',
            ];
        }

        try {
            $response = Http::timeout(3)
                ->get('https://geocoding-api.open-meteo.com/v1/search', [
                    'name' => $cleanQuery,
                    'count' => 5,
                    'language' => 'en',
                    'format' => 'json',
                ]);

            if ($response->successful()) {
                $results = $response->json('results', []);
                $mapped = collect($results)->map(fn ($r) => [
                    'name' => $r['name'] ?? $cleanQuery,
                    'city' => $r['name'] ?? $cleanQuery,
                    'country' => $r['country'] ?? 'Unknown',
                    'country_code' => strtoupper($r['country_code'] ?? 'XX'),
                    'latitude' => round((float) ($r['latitude'] ?? 0), 6),
                    'longitude' => round((float) ($r['longitude'] ?? 0), 6),
                    'timezone' => $r['timezone'] ?? 'UTC',
                ])->values()->all();

                return [
                    'success' => count($mapped) > 0,
                    'provider' => 'Open-Meteo Geocoding',
                    'results' => $mapped,
                ];
            }

            Log::warning("Open-Meteo Geocoding API error: {$response->status()}");
        } catch (Throwable $e) {
            Log::info("Open-Meteo Geocoding unavailable (using fallback): {$e->getMessage()}");
        }

        // Deterministic fallback catalog for major global logistics hubs
        $fallbackHubs = [
            'jakarta' => ['name' => 'Jakarta', 'city' => 'Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -6.1018, 'longitude' => 106.8833, 'timezone' => 'Asia/Jakarta'],
            'surabaya' => ['name' => 'Surabaya', 'city' => 'Surabaya', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -7.1993, 'longitude' => 112.7303, 'timezone' => 'Asia/Jakarta'],
            'singapore' => ['name' => 'Singapore', 'city' => 'Singapore', 'country' => 'Singapore', 'country_code' => 'SG', 'latitude' => 1.2644, 'longitude' => 103.8400, 'timezone' => 'Asia/Singapore'],
            'rotterdam' => ['name' => 'Rotterdam', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'country_code' => 'NL', 'latitude' => 51.9054, 'longitude' => 4.4666, 'timezone' => 'Europe/Amsterdam'],
            'hamburg' => ['name' => 'Hamburg', 'city' => 'Hamburg', 'country' => 'Germany', 'country_code' => 'DE', 'latitude' => 53.5323, 'longitude' => 9.9847, 'timezone' => 'Europe/Berlin'],
            'los angeles' => ['name' => 'Los Angeles', 'city' => 'Los Angeles', 'country' => 'United States', 'country_code' => 'US', 'latitude' => 33.7432, 'longitude' => -118.2673, 'timezone' => 'America/Los_Angeles'],
            'sydney' => ['name' => 'Sydney', 'city' => 'Sydney', 'country' => 'Australia', 'country_code' => 'AU', 'latitude' => -33.9744, 'longitude' => 151.2183, 'timezone' => 'Australia/Sydney'],
            'melbourne' => ['name' => 'Melbourne', 'city' => 'Melbourne', 'country' => 'Australia', 'country_code' => 'AU', 'latitude' => -37.8396, 'longitude' => 144.9136, 'timezone' => 'Australia/Melbourne'],
            'tokyo' => ['name' => 'Tokyo', 'city' => 'Tokyo', 'country' => 'Japan', 'country_code' => 'JP', 'latitude' => 35.6192, 'longitude' => 139.7797, 'timezone' => 'Asia/Tokyo'],
        ];

        $lower = strtolower($cleanQuery);
        $matched = [];
        foreach ($fallbackHubs as $key => $hub) {
            if (str_contains($lower, $key) || str_contains($key, $lower)) {
                $matched[] = $hub;
            }
        }

        return [
            'success' => count($matched) > 0,
            'provider' => 'Offline Fallback',
            'results' => $matched,
            'note' => 'External geocoding service unreachable; returned offline port/hub catalog match.',
        ];
    }

    /**
     * Map WMO weather interpretation code to readable description.
     */
    protected function interpretWeatherCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear sky',
            $code >= 1 && $code <= 3 => 'Mainly clear, partly cloudy',
            $code >= 45 && $code <= 48 => 'Fog and depositing rime fog',
            $code >= 51 && $code <= 55 => 'Drizzle (Light to dense)',
            $code >= 61 && $code <= 65 => 'Rain (Slight to heavy)',
            $code >= 71 && $code <= 77 => 'Snow fall',
            $code >= 80 && $code <= 82 => 'Rain showers',
            $code >= 95 => 'Thunderstorm',
            default => 'Fair weather',
        };
    }
}
