@extends('plantilla')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/detalles.css') }}?v={{ filemtime(public_path('css/detalles.css')) }}">
@endsection

@section('titulo_pagina', 'Detalle del vuelo | FlyLow')

@section('contenido')
    @php
        $segmentos = array_values($flight['flights'] ?? []);
        $primero = $segmentos[0] ?? [];
        $ultimo = $segmentos ? $segmentos[count($segmentos) - 1] : [];
        $escalas = array_values($flight['layovers'] ?? []);

        $fmtDur = fn($m) => intdiv((int) $m, 60) . 'h ' . str_pad((int) $m % 60, 2, '0', STR_PAD_LEFT) . 'min';
        $fmtHora = fn($t) => $t ? date('H:i', strtotime($t)) : '—';
        $fmtDia = fn($t) => $t
            ? str_replace('.', '', \Carbon\Carbon::parse($t)->locale('es')->translatedFormat('j M Y'))
            : '';

        $origen = $primero['departure_airport'] ?? [];
        $destino = $ultimo['arrival_airport'] ?? [];
        $aerolineas = collect($segmentos)->pluck('airline')->filter()->unique()->values();
        $numeroVuelo = $primero['flight_number'] ?? 'N/A';
        $logo = $flight['airline_logo'] ?? ($primero['airline_logo'] ?? null);

        if (count($escalas) === 0) {
            $resumenEscalas = 'Directo';
        } elseif (count($escalas) === 1) {
            $resumenEscalas = '1 en ' . ($escalas[0]['id'] ?? $escalas[0]['name'] ?? '—')
                . (isset($escalas[0]['duration']) ? ' (' . $fmtDur($escalas[0]['duration']) . ')' : '');
        } else {
            $resumenEscalas = count($escalas) . ': ' . collect($escalas)->map(fn($e) => $e['id'] ?? $e['name'] ?? '—')->implode(', ');
        }

        $carbono = $flight['carbon_emissions'] ?? null;

        // Una opción puede ser un solo billete o varios que se compran por separado
        $opciones = collect($bookingOptions ?? [])->map(function ($o) {
            $billetes = collect(empty($o['together']) ? [$o['departing'] ?? null, $o['returning'] ?? null] : [$o['together']])
                ->filter(fn($b) => !empty($b['book_with']) || isset($b['price']))->values();
            $precios = $billetes->pluck('price')->filter(fn($p) => $p !== null);

            return ['billetes' => $billetes, 'total' => $billetes->isNotEmpty() && $precios->count() === $billetes->count() ? $precios->sum() : null];
        })->filter(fn($o) => $o['billetes']->isNotEmpty())->values();
        $precioMinOpcion = $opciones->pluck('total')->filter()->min();

        $esFavorito = request()->routeIs('favorites.details');
        $yaNoAparece = $yaNoAparece ?? false;
        $pasajeros = $pasajeros ?? null;
        $clave = \App\Support\Itinerary::key($flight);
        $numeros = collect($segmentos)->pluck('flight_number')->filter()->values();
        $ciudadOrigen = \App\Support\Airports::city($origen['id'] ?? null);
        $ciudadDestino = \App\Support\Airports::city($destino['id'] ?? null);

        $paramsBusqueda = collect($busqueda ?? [])->filter(fn($v) => $v !== null)->all();
        $urlResultados = $paramsBusqueda ? route('flights', $paramsBusqueda) : route('home');
    @endphp

    <div class="dt-wrap">
        <div id="alert-area">
            @if ($yaNoAparece)
                <div class="alert alert-warning" role="alert">
                    <strong>Este vuelo ya no aparece en la búsqueda.</strong> Puede haberse agotado o haber cambiado.
                    Estos son los datos y el precio que guardaste.
                </div>
            @endif
            @if(session()->has('price_changed'))
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <strong>¡El precio ha cambiado!</strong> El precio anterior era {{ number_format((float) session('price_changed')['old_price'], 0, ',', '.') }} €
                    y ahora es {{ number_format((float) session('price_changed')['new_price'], 0, ',', '.') }} €.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
        </div>

        @if ($esFavorito)
            <a href="{{ route('favorites.show') }}" class="dt-back"><i class="fas fa-arrow-left"></i>Volver a favoritos</a>
        @else
            <a href="{{ $urlResultados }}" class="dt-back" data-back><i class="fas fa-arrow-left"></i>Volver a los resultados</a>
        @endif

        <header class="dt-head">
            <div>
                <h1><span>{{ $ciudadOrigen }}</span> <i class="fas fa-arrow-right" role="img" aria-label="a"></i> <span>{{ $ciudadDestino }}</span></h1>
                <p class="dt-airline">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="" width="28" height="28">
                    @endif
                    <span><strong>{{ $aerolineas->implode(' + ') ?: 'Aerolínea no disponible' }}</strong>, {{ $numeros->count() > 1 ? 'vuelos' : 'vuelo' }} {{ $numeros->map(fn($n) => str_replace(' ', "\u{00A0}", $n))->implode(' y ') ?: $numeroVuelo }}</span>
                </p>
            </div>
            <div class="dt-total">
                <strong class="dt-price">{{ isset($flight['price']) ? number_format($flight['price'], 0, ',', '.') . ' €' : 'Precio no disponible' }}</strong>
                {{-- El precio de Google Flights es el total de la búsqueda, no por pasajero --}}
                @if ($pasajeros)
                    <small>{{ $pasajeros === 1 ? 'para 1 pasajero' : "en total para {$pasajeros} pasajeros" }}</small>
                @endif
            </div>
        </header>

        <div class="dt-actions">
            @if ($opciones->isNotEmpty())
                <a href="#reservas" class="dt-btn dt-btn--primary">Ver opciones de reserva</a>
            @endif
            @auth
                @php
                    $favorite = \App\Models\FavoriteFlight::findFor(auth()->user(), $flight);

                    $isFavorite = !is_null($favorite);
                    $favoriteId = $isFavorite ? $favorite->id : null;
                @endphp

                <form id="favorite-form" method="POST"
                    data-add="{{ route('favorites.add') }}" data-remove="{{ route('favorites.remove', '__ID__') }}"
                    action="{{ $isFavorite ? route('favorites.remove', $favoriteId) : route('favorites.add') }}">
                    @csrf
                    @if($isFavorite)
                        @method('DELETE')
                    @endif

                    <input type="hidden" name="flight_id" value="{{ $clave }}">
                    <input type="hidden" name="origin" value="{{ $flight['flights'][0]['departure_airport']['id'] ?? '' }}">
                    <input type="hidden" name="destination"
                        value="{{ $flight['flights'][count($flight['flights']) - 1]['arrival_airport']['id'] ?? '' }}">
                    <input type="hidden" name="departure_date"
                        value="{{ date('Y-m-d', strtotime($flight['flights'][0]['departure_airport']['time'] ?? '')) }}">
                    <input type="hidden" name="price" value="{{ $flight['price'] ?? 0 }}">
                    <input type="hidden" name="airline" value="{{ $flight['flights'][0]['airline'] ?? '' }}">

                    <input type="hidden" name="flight_details" value="{{ json_encode($flight) }}">
                    <input type="hidden" name="search_params" value="{{ json_encode(session('search_params', [])) }}">
                    <input type="hidden" name="adults" value="{{ session('search_params.adults', 1) }}">
                    <input type="hidden" name="children" value="{{ session('search_params.children', 0) }}">
                    <input type="hidden" name="infants_in_seat" value="{{ session('search_params.infants_in_seat', 0) }}">
                    <input type="hidden" name="infants_on_lap" value="{{ session('search_params.infants_on_lap', 0) }}">

                    <button type="button" onclick="toggleFavorite(this)"
                        class="dt-btn {{ $isFavorite ? 'dt-btn--danger' : '' }}">
                        <i class="{{ $isFavorite ? 'fas' : 'far' }} fa-heart"></i>
                        {{ $isFavorite ? 'Quitar de favoritos' : 'Guardar como favorito' }}
                    </button>
                </form>
            @else
                <a href="{{ route('flight.save', ['id' => $clave] + $paramsBusqueda) }}" class="dt-btn">
                    <i class="far fa-heart"></i>Iniciar sesión y guardar
                </a>
            @endauth
            @if ($numeros->isNotEmpty())
                <a href="{{ route('flight.tracking.form', ['vuelo' => str_replace(' ', '', $numeros[0])]) }}" class="dt-btn">Seguir el {{ $numeros[0] }} en Mis vuelos</a>
            @endif
        </div>

        {{-- Resumen --}}
        <dl class="dt-facts">
            <div><dt>Salida</dt><dd>{{ $fmtHora($origen['time'] ?? null) }}, {{ $fmtDia($origen['time'] ?? null) }}</dd></div>
            <div><dt>Llegada</dt><dd>{{ $fmtHora($destino['time'] ?? null) }}, {{ $fmtDia($destino['time'] ?? null) }}</dd></div>
            <div><dt>Duración</dt><dd>{{ $fmtDur($flight['total_duration'] ?? 0) }}</dd></div>
            <div><dt>Escalas</dt><dd>{{ $resumenEscalas }}</dd></div>
        </dl>

        {{-- Itinerario --}}
        <section class="dt-section">
            <div class="dt-section-head">
                <h2>Itinerario</h2>
                <span>Horas locales de cada aeropuerto</span>
            </div>

            <ol class="dt-timeline">
                @foreach ($segmentos as $i => $segmento)
                    <li>
                        <div class="dt-leg">
                            <div class="dt-stop">
                                <time>{{ $fmtHora($segmento['departure_airport']['time'] ?? null) }}</time>
                                <b>{{ $segmento['departure_airport']['name'] ?? 'N/A' }} ({{ $segmento['departure_airport']['id'] ?? 'N/A' }})</b>
                                <small>{{ $fmtDia($segmento['departure_airport']['time'] ?? null) }}</small>
                            </div>
                            <div class="dt-leg-info">
                                <p><strong>{{ $segmento['airline'] ?? 'N/A' }} {{ $segmento['flight_number'] ?? '' }}</strong>, {{ $fmtDur($segmento['duration'] ?? 0) }} de vuelo{{ !empty($segmento['overnight']) ? ' (nocturno)' : '' }}</p>
                                <p>{{ collect([$segmento['airplane'] ?? null, !empty($segmento['travel_class']) ? 'clase ' . $segmento['travel_class'] : null])->filter()->implode(', ') }}</p>
                                @php
                                    // Google ya incluye el espacio para las piernas entre los extras
                                    $extras = collect($segmento['extensions'] ?? []);
                                    if ($extras->isEmpty() && !empty($segmento['legroom'])) {
                                        $extras->push('Espacio para las piernas: ' . $segmento['legroom']);
                                    }
                                @endphp
                                @if ($extras->isNotEmpty())<p>{{ $extras->implode(' · ') }}</p>@endif
                            </div>
                            <div class="dt-stop">
                                <time>{{ $fmtHora($segmento['arrival_airport']['time'] ?? null) }}</time>
                                <b>{{ $segmento['arrival_airport']['name'] ?? 'N/A' }} ({{ $segmento['arrival_airport']['id'] ?? 'N/A' }})</b>
                                <small>{{ $fmtDia($segmento['arrival_airport']['time'] ?? null) }}</small>
                            </div>
                        </div>

                        @if (isset($escalas[$i]) && $i < count($segmentos) - 1)
                            @php $escala = $escalas[$i]; @endphp
                            <p class="dt-layover"><strong>Escala de {{ $fmtDur($escala['duration'] ?? 0) }}</strong>
                                en {{ $escala['name'] ?? ($escala['id'] ?? '') }}{{ !empty($escala['overnight']) ? ', con noche incluida' : '' }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Opciones de reserva --}}
        @if ($opciones->isNotEmpty())
            <section class="dt-section" id="reservas">
                <div class="dt-section-head">
                    <h2>Opciones de reserva</h2>
                    <span>{{ $opciones->count() }} {{ $opciones->count() === 1 ? 'opción' : 'opciones' }}</span>
                </div>

                <div class="dt-booking">
                    @foreach ($opciones as $i => $opcion)
                        @php $separados = $opcion['billetes']->count() > 1; @endphp
                        <div class="dt-offer">
                            @if ($separados)
                                <p class="dt-offer-note"><strong>Billetes por separado{{ $opcion['total'] !== null ? ': ' . number_format($opcion['total'], 0, ',', '.') . ' € en total' : '' }}.</strong>
                                    Tienes que hacer las {{ $opcion['billetes']->count() }} reservas.</p>
                            @endif

                            @foreach ($opcion['billetes'] as $j => $o)
                                @php
                                    $precioOpcion = $o['price'] ?? null;
                                    $mejor = $opciones->count() > 1 && !$separados && $precioOpcion !== null && $precioOpcion === $precioMinOpcion;
                                    $url = $o['booking_request']['url'] ?? null;
                                    $postFields = [];
                                    parse_str($o['booking_request']['post_data'] ?? '', $postFields);
                                    $telefono = $o['booking_phone'] ?? null;
                                @endphp
                                <div class="dt-option">
                                    <div class="dt-option-provider">
                                        @if (!empty($o['airline_logos']))
                                            <img src="{{ $o['airline_logos'][0] }}" alt="" width="32" height="32" loading="lazy">
                                        @endif
                                        <div>
                                            <strong>{{ $o['book_with'] ?? 'Vendedor sin identificar' }}</strong>
                                            @if (isset($o['option_title']))<small>{{ $o['option_title'] }}</small>@endif
                                            @if ($separados && !empty($o['marketed_as']))<small>{{ implode(', ', (array) $o['marketed_as']) }}</small>@endif
                                        </div>
                                    </div>

                                    <div class="dt-option-details">
                                        {{ collect($o['extensions'] ?? [])->merge($o['baggage_prices'] ?? [])->implode(' · ') }}
                                    </div>

                                    <div class="dt-option-price">
                                        @if ($mejor)<small class="dt-best">Mejor precio</small>@endif
                                        @if ($precioOpcion !== null)
                                            <strong>{{ number_format($precioOpcion, 0, ',', '.') }} €</strong>
                                        @else
                                            <span>Precio en su web</span>
                                        @endif
                                        @if (isset($o['local_prices']))
                                            <small>
                                                @foreach ($o['local_prices'] as $localPrice)
                                                    {{ $localPrice['currency'] }} {{ $localPrice['price'] }}
                                                @endforeach
                                            </small>
                                        @endif
                                    </div>

                                    <div class="dt-option-action">
                                        @if ($url)
                                            <form method="{{ $postFields ? 'POST' : 'GET' }}" action="{{ $url }}" target="_blank"
                                                id="bookingForm_{{ $i }}_{{ $j }}">
                                                @foreach ($postFields as $name => $value)
                                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                                @endforeach
                                                <button type="submit" class="dt-btn dt-btn--primary">Reservar</button>
                                            </form>
                                        @elseif ($telefono)
                                            <a href="tel:{{ preg_replace('/[^+0-9]/', '', $telefono) }}" class="dt-btn">Llamar</a>
                                            <small>{{ $telefono }}</small>
                                        @else
                                            <small>Sin enlace: reserva en su web</small>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </section>
        @elseif (!$yaNoAparece)
            <section class="dt-section" id="reservas">
                <div class="dt-section-head"><h2>Opciones de reserva</h2></div>
                <p class="dt-co2">Ahora mismo no tenemos enlaces para reservar este vuelo.
                    @if ($aerolineas->isNotEmpty() && $numeros->isNotEmpty())
                        Búscalo en la web de {{ $aerolineas->implode(' o ') }} con {{ $numeros->count() > 1 ? 'los números' : 'el número' }}
                        <strong>{{ $numeros->implode(' y ') }}</strong>.
                    @endif
                </p>
            </section>
        @endif

        {{-- Emisiones de CO₂ --}}
        @if (!empty($carbono['this_flight']))
            @php
                $esteVuelo = (int) $carbono['this_flight'];
                $tipico = (int) ($carbono['typical_for_this_route'] ?? 0);
                $diferencia = $carbono['difference_percent'] ?? null;
            @endphp
            <section class="dt-section">
                <div class="dt-section-head"><h2>Emisiones de CO₂</h2></div>
                <p class="dt-co2">
                    Este vuelo emite unos <strong>{{ number_format($esteVuelo / 1000, 0, ',', '.') }} kg</strong>.
                    @if ($diferencia !== null && $tipico > 0)
                        @if ((int) $diferencia === 0)
                            Es lo habitual en esta ruta.
                        @else
                            Es un <span class="{{ $diferencia < 0 ? 'is-good' : 'is-bad' }}">{{ abs($diferencia) }} % {{ $diferencia < 0 ? 'menos' : 'más' }}</span>
                            que la media de la ruta ({{ number_format($tipico / 1000, 0, ',', '.') }} kg).
                        @endif
                    @endif
                </p>
            </section>
        @endif

        <p class="dt-help">¿Dudas con las reservas o los precios? Consulta las <a href="{{ route('faq') }}">preguntas frecuentes</a>.</p>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('js/details.js') }}?v={{ filemtime(public_path('js/details.js')) }}"></script>
@endsection
