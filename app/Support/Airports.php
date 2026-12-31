<?php

namespace App\Support;

use App\Models\Airport;

/**
 * Aeropuertos con la ciudad y el país en español. La tabla está en inglés; las traducciones
 * y los ajustes están en resources/data/aeropuertos.php.
 */
class Airports
{
    private static ?array $data = null;
    private static array $cities = [];

    /**
     * Lista compacta para el buscador:
     * [código, ciudad, aeropuerto, país, latitud, longitud, otros nombres, orden]
     */
    public static function forSearch(): array
    {
        $data = self::data();
        $order = array_flip($data['principales']);

        return Airport::whereNotNull('iata')
            ->whereNotIn('iata', $data['cerrados'])
            ->get(['iata', 'name', 'city', 'country', 'latitude', 'longitude'])
            ->map(fn($a) => $a->only(['iata', 'name', 'city', 'country', 'latitude', 'longitude']))
            ->concat($data['nuevos'])
            ->unique('iata')
            ->map(function ($a) use ($data, $order) {
                // Bases aéreas y helipuertos salen los últimos, salvo los que tienen vuelos regulares
                $secondary = preg_match('/heliport|air base|airfield|seaplane/i', $a['name'] ?? '') ? 9000 : 5000;

                return [
                    $a['iata'],
                    self::translateCity($a),
                    self::shortName($a['name'] ?? ''),
                    $data['paises'][$a['country']] ?? $a['country'],
                    round((float) $a['latitude'], 3),
                    round((float) $a['longitude'], 3),
                    trim(implode(' ', [$a['city'], $a['country'], $data['alias'][$a['iata']] ?? ''])),
                    $order[$a['iata']] ?? $secondary,
                ];
            })
            ->sortBy(7)
            ->values()
            ->all();
    }

    /**
     * Ciudad en español de un código de aeropuerto; si no se conoce, el propio código.
     */
    public static function city(?string $iata): string
    {
        $iata = strtoupper((string) $iata);

        if (!preg_match('/^[A-Z]{3}$/', $iata)) {
            return $iata ?: '—';
        }

        return self::$cities[$iata] ??= (function () use ($iata) {
            $airport = collect(self::data()['nuevos'])->firstWhere('iata', $iata)
                ?? Airport::where('iata', $iata)->first()?->only(['iata', 'city', 'country']);

            return $airport ? self::translateCity($airport) : $iata;
        })();
    }

    private static function translateCity(array $airport): string
    {
        return self::data()['ciudades'][$airport['iata']]
            ?? $airport['city']
            ?? $airport['iata'];
    }

    /**
     * "London Heathrow Airport" → "London Heathrow"
     */
    private static function shortName(string $name): string
    {
        return trim(preg_replace('/\s+(International\s+)?Airport\b.*$/iu', '', $name)) ?: $name;
    }

    private static function data(): array
    {
        return self::$data ??= require resource_path('data/aeropuertos.php');
    }
}
