<?php

namespace App\Support;

/**
 * Identifica un vuelo por los números de todos sus tramos. Con el primero no basta:
 * dos vuelos con escala pueden compartir el primer tramo y ser distintos.
 */
class Itinerary
{
    /**
     * Clave de un vuelo de Google Flights, apta para la URL: "UX1093-TP209".
     */
    public static function key(array $flight): string
    {
        return collect($flight['flights'] ?? [])
            ->map(fn($tramo) => preg_replace('/[^A-Z0-9]/', '', strtoupper($tramo['flight_number'] ?? '')))
            ->filter()
            ->implode('-');
    }

    /**
     * Busca en una lista de vuelos el que tiene exactamente esos tramos.
     */
    public static function find(array $flights, string $key): ?array
    {
        $key = preg_replace('/[^A-Z0-9-]/', '', strtoupper($key));

        if ($key === '') {
            return null;
        }

        return collect($flights)->first(fn($flight) => self::key($flight) === $key);
    }
}
