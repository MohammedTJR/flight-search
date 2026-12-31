<?php

namespace App\Models;

use App\Support\Itinerary;
use Illuminate\Database\Eloquent\Model;

class FavoriteFlight extends Model
{
    protected $fillable = [
        'user_id',
        'flight_id',
        'origin',
        'destination',
        'departure_date',
        'price',
        'airline',
        'flight_details',
        'search_params',
        'adults',
        'children',
        'infants_in_seat',
        'infants_on_lap'
    ];

    protected $casts = [
        'departure_date' => 'date:Y-m-d',
        'flight_details' => 'array',
        'search_params' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Clave con todos los tramos del vuelo guardado (los favoritos antiguos solo
     * tienen el primer número en flight_id, así que manda el detalle).
     */
    public function itineraryKey(): string
    {
        return Itinerary::key($this->flight_details ?? [])
            ?: Itinerary::key(['flights' => [['flight_number' => $this->flight_id]]]);
    }

    /**
     * Favorito que un usuario ya tiene de este vuelo, si lo hay.
     */
    public static function findFor(User $user, array $flight): ?self
    {
        $time = $flight['flights'][0]['departure_airport']['time'] ?? null;

        if (!$time) {
            return null;
        }

        return self::where('user_id', $user->id)
            ->whereDate('departure_date', date('Y-m-d', strtotime($time)))
            ->get()
            ->first(fn($favorite) => $favorite->itineraryKey() === Itinerary::key($flight));
    }
}