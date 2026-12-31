<?php

use App\Support\Itinerary;

function vuelo(int $precio, string ...$numeros): array
{
    return [
        'price' => $precio,
        'flights' => array_map(fn($numero) => ['flight_number' => $numero], $numeros),
    ];
}

test('la clave lleva los números de todos los tramos', function () {
    expect(Itinerary::key(vuelo(338, 'UX 1093', 'TP 209')))->toBe('UX1093-TP209')
        ->and(Itinerary::key(vuelo(412, 'IB 6253')))->toBe('IB6253')
        ->and(Itinerary::key([]))->toBe('');
});

test('distingue dos vuelos que comparten el primer tramo', function () {
    $vuelos = [vuelo(338, 'UX 1093', 'TP 209'), vuelo(611, 'UX 1093', 'TP 999'), vuelo(90, 'UX 1093')];

    expect(Itinerary::find($vuelos, 'UX1093-TP999')['price'])->toBe(611)
        ->and(Itinerary::find($vuelos, 'UX1093-TP209')['price'])->toBe(338)
        ->and(Itinerary::find($vuelos, 'UX 1093')['price'])->toBe(90);
});

test('si no está exactamente ese vuelo no devuelve otro', function () {
    expect(Itinerary::find([vuelo(338, 'UX 1093', 'TP 209')], 'UX1093'))->toBeNull()
        ->and(Itinerary::find([vuelo(338)], ''))->toBeNull();
});
