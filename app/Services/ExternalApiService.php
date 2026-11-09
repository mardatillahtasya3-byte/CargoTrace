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
