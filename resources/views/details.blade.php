@extends('plantilla')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/detalles.css') }}?v={{ filemtime(public_path('css/detalles.css')) }}">
@endsection

@section('titulo_pagina', 'Detalles del Vuelo')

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
        $opciones = collect($bookingOptions ?? []);
        $precioMinOpcion = $opciones->map(fn($o) => $o['together']['price'] ?? null)->filter()->min();
    @endphp

    <div class="dt-wrap">
        <div id="alert-area">
            @if(session()->has('price_changed'))
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <strong>¡El precio ha cambiado!</strong> El precio anterior era {{ number_format((float) session('price_changed')['old_price'], 0, ',', '.') }} €
                    y ahora es {{ number_format((float) session('price_changed')['new_price'], 0, ',', '.') }} €.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
        </div>

        <a href="javascript:history.back()" class="dt-back"><i class="fas fa-arrow-left"></i>Volver a los resultados</a>

        <header class="dt-head">
            <div>
                <h1>{{ $origen['id'] ?? '—' }} <i class="fas fa-arrow-right" aria-label="a"></i> {{ $destino['id'] ?? '—' }}</h1>
                <p class="dt-airline">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="" width="28" height="28">
                    @endif
                    <span><strong>{{ $aerolineas->implode(' + ') ?: 'Aerolínea no disponible' }}</strong>, vuelo {{ $numeroVuelo }}</span>
                </p>
            </div>
            <div class="dt-total">
                <strong class="dt-price">{{ isset($flight['price']) ? number_format($flight['price'], 0, ',', '.') . ' €' : 'Precio no disponible' }}</strong>
                {{-- El precio de Google Flights es el total de la búsqueda, no por pasajero --}}
                @if (request()->is('vuelo/*') && session()->has('search_params'))
                    @php
                        $pax = collect(['adults', 'children', 'infants_in_seat', 'infants_on_lap'])->sum(fn($k) => (int) session("search_params.$k", 0));
                    @endphp
                    <small>{{ $pax === 1 ? 'para 1 pasajero' : "en total para {$pax} pasajeros" }}</small>
                @endif
            </div>
        </header>

            <div class="dt-actions">
                @if ($opciones->isNotEmpty())
                    <a href="#reservas" class="dt-btn dt-btn--primary">Ver opciones de reserva</a>
                @endif
                @auth
                    @php
                        $favorite = auth()->user()->favoriteFlights()
                            ->where('flight_id', $flight['flights'][0]['flight_number'])
                            ->where('airline', $flight['flights'][0]['airline'] ?? '')
                            ->where('departure_date', date('Y-m-d', strtotime($flight['flights'][0]['departure_airport']['time'] ?? '')))
                            ->first();

                        $isFavorite = !is_null($favorite);
                        $favoriteId = $isFavorite ? $favorite->id : null;
                    @endphp

                    <form id="favorite-form" method="POST"
                        action="{{ $isFavorite ? route('favorites.remove', $favoriteId) : route('favorites.add') }}">
                        @csrf
                        @if($isFavorite)
                            @method('DELETE')
                        @endif

                        <input type="hidden" name="flight_id" value="{{ $flight['flights'][0]['flight_number'] }}">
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
                    <a href="{{ route('login') }}" class="dt-btn">
                        <i class="far fa-heart"></i>Guardar como favorito
                    </a>
                @endauth
                <a href="{{ route('radar') }}" class="dt-btn">Abrir el radar</a>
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
                    <span>{{ $opciones->count() }} {{ $opciones->count() === 1 ? 'proveedor' : 'proveedores' }}</span>
                </div>

                <div class="dt-booking">
                    @foreach($opciones as $option)
                        @php
                            $o = $option['together'] ?? [];
                            $precioOpcion = $o['price'] ?? null;
                        @endphp
                        <div class="dt-option">
                            <div class="dt-option-provider">
                                @if(!empty($o['airline_logos']))
                                    <img src="{{ $o['airline_logos'][0] }}" alt="" width="32" height="32" loading="lazy">
                                @endif
                                <div>
                                    <strong>{{ $o['book_with'] ?? 'Proveedor' }}</strong>
                                    @if(isset($o['option_title']))<small>{{ $o['option_title'] }}</small>@endif
                                </div>
                            </div>

                            <div class="dt-option-details">
                                {{ collect($o['extensions'] ?? [])->merge($o['baggage_prices'] ?? [])->implode(' · ') }}
                            </div>

                            <div class="dt-option-price">
                                @if ($opciones->count() > 1 && $precioOpcion !== null && $precioOpcion === $precioMinOpcion)<small class="dt-best">Mejor precio</small>@endif
                                <strong>{{ $precioOpcion !== null ? number_format($precioOpcion, 0, ',', '.') . ' €' : 'Sin precio' }}</strong>
                                @if(isset($o['local_prices']))
                                    <small>
                                        @foreach($o['local_prices'] as $localPrice)
                                            {{ $localPrice['currency'] }} {{ $localPrice['price'] }}
                                        @endforeach
                                    </small>
                                @endif
                            </div>

                            <div class="dt-option-action">
                                @if(isset($o['booking_request']['url']) && isset($o['booking_request']['post_data']))
                                    <form method="POST" action="{{ $o['booking_request']['url'] }}" target="_blank"
                                        id="bookingForm_{{ $loop->index }}">
                                        @php
                                            parse_str($o['booking_request']['post_data'], $postFields);
                                        @endphp

                                        @foreach($postFields as $name => $value)
                                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                        @endforeach

                                        <button type="submit" class="dt-btn dt-btn--primary">Reservar</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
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
