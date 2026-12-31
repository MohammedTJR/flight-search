<?php

namespace App\Http\Controllers;

use App\Models\Airport;
use App\Models\FavoriteFlight;
use App\Services\ApiKeyService;
use App\Support\Itinerary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\ImageService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

class FlightController extends Controller
{
    private const SEARCH_FIELDS = [
        'departure', 'arrival', 'date', 'adults', 'children',
        'infants_in_seat', 'infants_on_lap', 'travel_class', 'stops',
    ];

    protected $apiKeyService;

    public function __construct(ApiKeyService $apiKeyService)
    {
        $this->apiKeyService = $apiKeyService;
    }

    public function index()
    {
        return view('search');
    }

    public function search(Request $request)
    {
        // Sin origen ni destino no hay nada que buscar
        if (!$request->filled('departure') && !$request->filled('arrival')) {
            return redirect()->route('home');
        }

        // Se comprueba antes de consultar: una búsqueda imposible también gasta cuota
        if ($problema = $this->searchProblem($request)) {
            return redirect()
                ->route('home', $request->only(self::SEARCH_FIELDS))
                ->with('search_error', $problema);
        }

        $departure = strtoupper($request->input('departure'));
        $arrival = strtoupper($request->input('arrival'));
        $date = $request->input('date');
        $adults = (int) $request->input('adults', 1);
        $children = (int) $request->input('children', 0);
        $infants_in_seat = (int) $request->input('infants_in_seat', 0);
        $infants_on_lap = (int) $request->input('infants_on_lap', 0);
        $travel_class = (int) $request->input('travel_class', 1);
        $stops = (int) $request->input('stops', 0);

        // Obtener una API key válida usando el servicio
        $apiKey = $this->apiKeyService->getValidApiKey();

        if (!$apiKey) {
            return view('flights', [
                'flights' => [],
                'other_flights' => [],
                'prices' => [],
                'error' => 'Ahora mismo no podemos consultar los precios. Inténtalo de nuevo más tarde.'
            ]);
        }

        // Construcción de la URL para consultar la API de SerpApi (Google Flights)
        $url = "https://serpapi.com/search.json?"
            . "engine=google_flights"
            . "&departure_id={$departure}"
            . "&arrival_id={$arrival}"
            . "&outbound_date={$date}"
            . "&type=2"
            . "&currency=EUR"
            . "&hl=es"
            . "&adults={$adults}"
            . "&children={$children}"
            . "&infants_in_seat={$infants_in_seat}"
            . "&infants_on_lap={$infants_on_lap}"
            . "&travel_class={$travel_class}"
            . "&stops={$stops}"
            . "&api_key={$apiKey}";

        // Guardar parámetros de búsqueda en la sesión para usarlos después
        session()->put('search_params', [
            'adults' => $adults,
            'children' => $children,
            'infants_in_seat' => $infants_in_seat,
            'infants_on_lap' => $infants_on_lap,
            'travel_class' => $travel_class,
            'departure' => $departure,
            'arrival' => $arrival,
            'date' => $date,
            'stops' => $stops,
        ]);

        // Si el usuario está autenticado, guardar la búsqueda
        if (auth()->check()) {
            auth()->user()->searchHistory()->create([
                'origin' => $departure,
                'destination' => $arrival,
                'departure_date' => $date,
                'adults' => $adults,
                'children' => $children,
                'infants_in_seat' => $infants_in_seat,
                'infants_on_lap' => $infants_on_lap,
                'travel_class' => $travel_class,
                'stops' => $stops == 1
            ]);
        }

        try {
            // Realiza la solicitud GET a la API
            $response = Http::get($url);

            // Verifica si la respuesta es exitosa
            if ($response->successful()) {
                $data = $response->json() ?? [];

                // Verifica si hay un error relacionado con la API key
                if (
                    isset($data['error']) && (
                        strpos($data['error'], 'api_key') !== false ||
                        strpos($data['error'], 'limit') !== false ||
                        strpos($data['error'], 'quota') !== false
                    )
                ) {
                    // Si hay un error relacionado con la API key, márcarla como inválida
                    $this->apiKeyService->markKeyAsInvalid($apiKey);

                    // Intentar nuevamente con una nueva API key
                    return $this->search($request);
                }

                $flights = $data['best_flights'] ?? [];
                $other_flights = $data['other_flights'] ?? [];
                $prices = $data['price_insights'] ?? [];

                // Almacena los vuelos en la sesión
                session(['flights' => array_merge($flights, $other_flights)]);

                return view('flights', compact('flights', 'other_flights', 'prices'));
            } else {
                // Si la respuesta no es exitosa, intentar con otra API key
                $this->apiKeyService->markKeyAsInvalid($apiKey);

                // Verificar si es un error de límite de API
                if ($response->status() == 429) {
                    Log::warning("API key agotada: $apiKey. Intentando con otra clave.");
                    return $this->search($request);
                }

                // Otro tipo de error
                Log::error("Error en la búsqueda de vuelos: " . $response->body());
                return view('flights', [
                    'flights' => [],
                    'other_flights' => [],
                    'prices' => [],
                    'error' => 'Ahora mismo no podemos consultar los precios. Inténtalo de nuevo más tarde.'
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Excepción al buscar vuelos: " . $e->getMessage());
            return view('flights', [
                'flights' => [],
                'other_flights' => [],
                'prices' => [],
                'error' => 'Ahora mismo no podemos consultar los precios. Inténtalo de nuevo más tarde.'
            ]);
        }
    }

    /**
     * Motivo por el que una búsqueda no se puede hacer, o null si está bien.
     */
    private function searchProblem(Request $request): ?string
    {
        $validator = Validator::make($request->all(), [
            'departure' => ['required', 'regex:/^[A-Za-z]{3}$/'],
            'arrival' => ['required', 'regex:/^[A-Za-z]{3}$/'],
            // El servidor va en UTC: se admite un día de margen por la zona horaria de quien busca
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . today()->subDay()->format('Y-m-d')],
            'adults' => ['nullable', 'integer', 'between:1,9'],
            'children' => ['nullable', 'integer', 'between:0,9'],
            'infants_in_seat' => ['nullable', 'integer', 'between:0,9'],
            'infants_on_lap' => ['nullable', 'integer', 'between:0,9'],
            'travel_class' => ['nullable', 'integer', 'between:1,4'],
            'stops' => ['nullable', 'integer', 'between:0,3'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();

            return match (true) {
                $errors->has('departure') || $errors->has('arrival') => 'Elige el origen y el destino de la lista de aeropuertos.',
                $errors->has('date') => 'Elige una fecha de salida a partir de hoy.',
                default => 'Revisa los pasajeros y la clase: hay algún dato que no es válido.',
            };
        }

        $adults = (int) $request->input('adults', 1);
        $infantsOnLap = (int) $request->input('infants_on_lap', 0);
        $total = $adults + $infantsOnLap + (int) $request->input('children', 0) + (int) $request->input('infants_in_seat', 0);

        return match (true) {
            strcasecmp($request->input('departure'), $request->input('arrival')) === 0 => 'El origen y el destino son el mismo aeropuerto. Cambia uno de los dos.',
            $total > 9 => 'El número total de pasajeros no puede superar los 9.',
            $infantsOnLap > $adults => 'Cada bebé en regazo tiene que viajar con un adulto.',
            default => null,
        };
    }

    public function show(Request $request, $id)
    {
        $flight = Itinerary::find(session('flights', []), $id);

        // El vuelo solo está en la sesión de quien lo ha buscado: con un enlace compartido o
        // antiguo se ofrece repetir la búsqueda, sin lanzarla sola para no gastar cuota.
        if (!$flight) {
            $canRepeat = $request->filled(['departure', 'arrival']) && $this->searchProblem($request) === null;

            return response()->view('flight-expired', [
                'numeros' => str_replace('-', ' + ', preg_replace('/[^A-Z0-9-]/', '', strtoupper($id))),
                'busqueda' => $canRepeat ? $request->only(self::SEARCH_FIELDS) : null,
            ], 404);
        }

        $params = session('search_params', []);

        return view('details', [
            'flight' => $flight,
            'bookingOptions' => $this->getBookingOptions($flight, $params),
            'busqueda' => array_intersect_key($params, array_flip(self::SEARCH_FIELDS)),
            'pasajeros' => $this->countPassengers($params),
        ]);
    }

    /**
     * Total de pasajeros de una búsqueda, o null si no se conoce.
     */
    private function countPassengers(?array $params): ?int
    {
        return isset($params['adults'])
            ? collect($params)->only(['adults', 'children', 'infants_in_seat', 'infants_on_lap'])->sum(fn($n) => (int) $n)
            : null;
    }

    public function addFavorite(Request $request)
    {
        Log::info('Datos recibidos para guardar en favoritos:', $request->all());

        // Decodificar los campos JSON
        $request->merge([
            'flight_details' => json_decode($request->input('flight_details'), true),
            'search_params' => json_decode($request->input('search_params'), true),
        ]);

        $request->validate([
            'flight_id' => 'required',
            'origin' => 'required|size:3',
            'destination' => 'required|size:3',
            'departure_date' => 'required|date',
            'price' => 'required|numeric',
            'airline' => 'required',
            'flight_details' => 'required|array',
            'search_params' => 'required|array',
            'adults' => 'required|integer|min:1',
            'children' => 'required|integer|min:0',
            'infants_in_seat' => 'required|integer|min:0',
            'infants_on_lap' => 'required|integer|min:0',
        ]);

        $existing = FavoriteFlight::findFor(auth()->user(), $request->flight_details);

        if ($existing) {
            return response()->json([
                'message' => 'Ya tienes este vuelo en favoritos',
                'id' => $existing->id,
                'is_favorite' => true
            ], 409);
        }

        $favorite = FavoriteFlight::create([
            'user_id' => auth()->id(),
            'flight_id' => Itinerary::key($request->flight_details) ?: $request->flight_id,
            'origin' => $request->origin,
            'destination' => $request->destination,
            'departure_date' => $request->departure_date,
            'price' => $request->price,
            'airline' => $request->airline,
            'flight_details' => $request->flight_details,
            'search_params' => $request->search_params,
            'adults' => $request->adults,
            'children' => $request->children,
            'infants_in_seat' => $request->infants_in_seat,
            'infants_on_lap' => $request->infants_on_lap,
        ]);

        return response()->json([
            'id' => $favorite->id,
            'message' => 'Vuelo guardado en favoritos',
            'is_favorite' => true
        ]);
    }

    public function removeFavorite(FavoriteFlight $favoriteFlight)
    {
        if ($favoriteFlight->user_id !== auth()->id()) {
            if (request()->wantsJson()) {
                return response()->json(['error' => 'No autorizado'], 403);
            }
            abort(403);
        }

        $favoriteFlight->delete();

        if (request()->wantsJson()) {
            return response()->json([
                'message' => 'Vuelo eliminado de favoritos',
                'is_favorite' => false
            ]);
        }

        return redirect()->route('favorites.show')->with('success', 'Vuelo eliminado de favoritos');
    }

    public function showFavorites()
    {
        // Primero ejecutamos el comando de limpieza
        Artisan::call('favorites:delete-expired');
        
        // Luego obtenemos los favoritos actualizados
        $favorites = auth()->user()->favoriteFlights()->latest()->get();

        $imageService = app(ImageService::class);

        foreach ($favorites as $favorite) {
            $airport = Airport::where('iata', $favorite->destination)->first();
            $cityName = $airport ? $airport->city : $favorite->destination;
            $favorite->destination_image = $imageService->getCityImage($cityName);
        }

        return view('favorites.index', ['favorites' => $favorites]);
    }

    public function showFavoriteDetails(FavoriteFlight $favoriteFlight)
    {
        if ($favoriteFlight->user_id !== auth()->id()) {
            abort(403, 'No estás autorizado para ver este vuelo');
        }

        $apiKey = $this->apiKeyService->getValidApiKey();

        if (!$apiKey) {
            return redirect()->route('favorites.show')
                ->with('error', 'Ahora mismo no podemos consultar los precios. Inténtalo de nuevo más tarde.');
        }

        // Recuperar los parámetros de búsqueda guardados
        $searchParams = $favoriteFlight->search_params;

        if (!$searchParams) {
            return redirect()->route('favorites.show')
                ->with('error', 'No se encontraron los parámetros de búsqueda originales para este vuelo.');
        }

        // Construir la URL de búsqueda con los parámetros originales
        $url = "https://serpapi.com/search.json?"
            . "engine=google_flights"
            . "&departure_id={$favoriteFlight->origin}"
            . "&arrival_id={$favoriteFlight->destination}"
            . "&outbound_date={$favoriteFlight->departure_date->format('Y-m-d')}"
            . "&type=2"
            . "&currency=EUR"
            . "&hl=es"
            . "&adults={$searchParams['adults']}"
            . "&children={$searchParams['children']}"
            . "&infants_in_seat={$searchParams['infants_in_seat']}"
            . "&infants_on_lap={$searchParams['infants_on_lap']}"
            . "&travel_class={$searchParams['travel_class']}"
            . "&stops=0"
            . "&api_key={$apiKey}";

        try {
            // Realizar la consulta a la API
            $response = Http::get($url);

            if ($response->successful()) {
                $data = $response->json() ?? [];

                // Combinar todos los vuelos
                $allFlights = array_merge($data['best_flights'] ?? [], $data['other_flights'] ?? []);

                // El mismo vuelo, con todos sus tramos
                $flight = Itinerary::find($allFlights, $favoriteFlight->itineraryKey());

                // Si ya no aparece no se enseña otro en su lugar: se ven los datos guardados
                if (!$flight) {
                    if (empty($favoriteFlight->flight_details['flights'])) {
                        return redirect()->route('favorites.show')
                            ->with('error', 'Este vuelo ya no aparece en la búsqueda de esa ruta y fecha.');
                    }

                    return view('details', [
                        'flight' => ['price' => (float) $favoriteFlight->price] + $favoriteFlight->flight_details,
                        'bookingOptions' => [],
                        'pasajeros' => $this->countPassengers($searchParams),
                        'yaNoAparece' => true,
                    ]);
                }

                // Verificar si el precio ha cambiado y actualizar en la base de datos
                if (isset($flight['price']) && $flight['price'] != $favoriteFlight->price) {
                    $oldPrice = $favoriteFlight->price;
                    $favoriteFlight->price = $flight['price'];
                    $favoriteFlight->save();

                    // Enviar mensaje de cambio de precio a la vista
                    session()->flash('price_changed', [
                        'old_price' => $oldPrice,
                        'new_price' => $flight['price']
                    ]);
                }

                return view('details', [
                    'flight' => $flight,
                    'bookingOptions' => $this->getBookingOptions($flight, $searchParams),
                    'pasajeros' => $this->countPassengers($searchParams),
                ]);

            } else {
                // Si hay error de la API, intentar con otra clave
                $this->apiKeyService->markKeyAsInvalid($apiKey);

                if ($response->status() == 429) {
                    Log::warning("API key agotada: $apiKey. Intentando con otra clave.");
                    return $this->showFavoriteDetails($favoriteFlight);
                }

                Log::error("Error en la búsqueda del vuelo favorito: " . $response->body());
                return redirect()->route('favorites.show')
                    ->with('error', 'Ahora mismo no podemos consultar los precios. Inténtalo de nuevo más tarde.');
            }
        } catch (\Exception $e) {
            Log::error("Excepción al buscar vuelo favorito: " . $e->getMessage());
            return redirect()->route('favorites.show')
                ->with('error', 'Ahora mismo no podemos consultar los precios. Inténtalo de nuevo más tarde.');
        }
    }

    private function getBookingOptions(array $flight, array $params): array
    {
        if (empty($flight['booking_token'])) {
            return [];
        }

        $apiKey = $this->apiKeyService->getValidApiKey();
        if (!$apiKey) {
            return [];
        }

        $first = $flight['flights'][0] ?? [];
        $last = collect($flight['flights'] ?? [])->last() ?? [];
        $departureId = $first['departure_airport']['id'] ?? '';
        $arrivalId = $last['arrival_airport']['id'] ?? '';
        $departureTime = $first['departure_airport']['time'] ?? '';

        if (empty($departureId) || empty($arrivalId) || empty($departureTime)) {
            Log::error("Datos insuficientes para booking options: " . json_encode([
                'departure_id' => $departureId,
                'arrival_id' => $arrivalId,
                'departure_time' => $departureTime
            ]));
            return [];
        }

        $query = [
            'engine' => 'google_flights',
            'type' => '2',
            'departure_id' => $departureId,
            'arrival_id' => $arrivalId,
            'outbound_date' => date('Y-m-d', strtotime($departureTime)),
            'booking_token' => $flight['booking_token'],
            'adults' => $params['adults'] ?? 1,
            'children' => $params['children'] ?? 0,
            'infants_in_seat' => $params['infants_in_seat'] ?? 0,
            'infants_on_lap' => $params['infants_on_lap'] ?? 0,
            'travel_class' => $params['travel_class'] ?? 1,
            'currency' => 'EUR',
            'hl' => 'es',
            'api_key' => $apiKey
        ];

        try {
            $response = Http::get('https://serpapi.com/search.json', $query);

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['error'])) {
                    if (
                        strpos($data['error'], 'api_key') !== false ||
                        strpos($data['error'], 'limit') !== false ||
                        strpos($data['error'], 'quota') !== false
                    ) {
                        $this->apiKeyService->markKeyAsInvalid($apiKey);
                        return $this->getBookingOptions($flight, $params); // Reintento
                    }
                }

                return $data['booking_options'] ?? [];
            } else {
                if ($response->status() == 429) {
                    $this->apiKeyService->markKeyAsInvalid($apiKey);
                    return $this->getBookingOptions($flight, $params);
                }
                Log::error("Error en booking options: " . $response->body());
                return [];
            }
        } catch (\Exception $e) {
            Log::error("Excepción en booking options: " . $e->getMessage());
            return [];
        }
    }
}