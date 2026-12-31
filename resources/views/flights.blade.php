@extends('plantilla')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/flights.css') }}?v={{ filemtime(public_path('css/flights.css')) }}">
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endsection

@section('titulo_pagina', 'Resultados | FlyLow')

@section('contenido')
    @php
        $categorias = [
            'Opciones destacadas' => $flights ?? [],
            'Otros vuelos' => $other_flights ?? [],
        ];

        if (empty($flights)) {
            $categorias = ['Vuelos' => $other_flights ?? []];
        }

        $noHayVuelos = empty($flights) && empty($other_flights);

        $fmtDuracion = function ($minutos) {
            return intdiv((int) $minutos, 60) . 'h ' . str_pad((int) $minutos % 60, 2, '0', STR_PAD_LEFT) . 'min';
        };

        // Parámetros de búsqueda que se conservan al cambiar de fecha
        $params = request()->only([
            'departure', 'arrival', 'trip_type', 'adults', 'children',
            'infants_in_seat', 'infants_on_lap', 'travel_class', 'stops',
        ]);
        $fechaBase = \Carbon\Carbon::parse(request('date'));
        $urlModificar = route('home', $params + ['date' => $fechaBase->format('Y-m-d')]);
        $ciudadOrigen = \App\Support\Airports::city(request('departure'));
        $ciudadDestino = \App\Support\Airports::city(request('arrival'));

        // Fechas en español sin los puntos de las abreviaturas ("mié 21 oct")
        $fmtFecha = fn($d, $formato) => str_replace('.', '', $d->copy()->locale('es')->translatedFormat($formato));

        $clases = [1 =>'Económica', 2 => 'Económica Premium', 3 => 'Business', 4 => 'Primera clase'];
        $claseTexto = $clases[(int) request('travel_class', 1)] ?? 'Económica';
        $pasajeros = (int) request('adults', 1) + (int) request('children', 0)
            + (int) request('infants_in_seat', 0) + (int) request('infants_on_lap', 0);

        // Vuelos con al menos un segmento, para estadísticas y filtros
        $todos = collect(array_merge($flights ?? [], $other_flights ?? []))
            ->filter(fn($f) => isset($f['flights'][0]))->values();
        $precioMin = $todos->filter(fn($f) => isset($f['price']))->min('price');
        $duracionMin = $todos->filter(fn($f) => isset($f['total_duration']))->min('total_duration');

        $masBarato = $todos->filter(fn($f) => isset($f['price']))->sortBy('price')->first();
        $masRapido = $todos->filter(fn($f) => isset($f['total_duration']))->sortBy('total_duration')->first();
        $salidaTemprana = $todos->filter(fn($f) => isset($f['flights'][0]['departure_airport']['time']))
            ->sortBy(fn($f) => $f['flights'][0]['departure_airport']['time'])->first();

        // Aerolíneas disponibles con su precio mínimo (para el filtro)
        $aerolineas = [];
        foreach ($todos as $f) {
            $nombre = $f['flights'][0]['airline'] ?? 'Aerolínea no disponible';
            $precio = $f['price'] ?? null;
            if (!isset($aerolineas[$nombre])) {
                $aerolineas[$nombre] = $precio;
            } elseif ($precio !== null && ($aerolineas[$nombre] === null || $precio < $aerolineas[$nombre])) {
                $aerolineas[$nombre] = $precio;
            }
        }
        ksort($aerolineas);

        $hayPrecios = isset($prices['price_level']) || isset($prices['typical_price_range'])
            || !empty($prices['price_history']);
    @endphp

    {{-- Resumen de la búsqueda y selector de fechas --}}
    <section class="fr-top">
        <div class="fr-wrap">
            <div class="fr-summary">
                <div>
                    <h1 class="fr-route">
                        <span>{{ $ciudadOrigen }}</span>
                        <i class="fas fa-arrow-right" role="img" aria-label="a"></i>
                        <span>{{ $ciudadDestino }}</span>
                    </h1>
                    <p>{{ request('departure') }} – {{ request('arrival') }}, solo ida, {{ $fmtFecha($fechaBase, 'D, j M Y') }}, {{ $pasajeros }} {{ $pasajeros === 1 ? 'pasajero' : 'pasajeros' }}, {{ $claseTexto }}</p>
                </div>
                <a href="{{ $urlModificar }}" class="fr-modify">Modificar búsqueda</a>
            </div>

            <nav class="fr-dates" aria-label="Fecha de salida">
                @for ($i = -3; $i <= 3; $i++)
                    @php
                        $dia = $fechaBase->copy()->addDays($i);
                        $pasado = $dia->lt(\Carbon\Carbon::today());
                        $esActivo = $i === 0;
                    @endphp
                    @if ($pasado)
                        <span class="fr-date is-disabled">{{ $fmtFecha($dia, 'D, j M') }}</span>
                    @else
                        <a href="{{ route('flights', $params + ['date' => $dia->format('Y-m-d')]) }}"
                            class="fr-date {{ $esActivo ? 'is-active' : '' }}" @if ($esActivo) aria-current="date" @endif>{{ $fmtFecha($dia, 'D, j M') }}</a>
                    @endif
                @endfor
            </nav>
        </div>
    </section>

    <div class="fr-wrap fr-body">
        @if (isset($error))
            <div class="fr-empty" role="alert">
                <h2>No hemos podido buscar vuelos</h2>
                <p>{{ $error }}</p>
                <div class="fr-empty-actions">
                    <a href="{{ request()->fullUrl() }}" class="fr-cta">Reintentar</a>
                    <a href="{{ $urlModificar }}" class="fr-modify">Modificar búsqueda</a>
                </div>
            </div>
        @elseif ($noHayVuelos)
            <div class="fr-empty">
                <h2>No hay vuelos de {{ $ciudadOrigen }} a {{ $ciudadDestino }} ese día</h2>
                <p>Prueba con otra de las fechas de arriba{{ (int) request('stops') === 1 ? ', incluye los vuelos con escalas' : '' }} o cambia de aeropuerto.</p>
                <a href="{{ $urlModificar }}" class="fr-cta">Modificar búsqueda</a>
            </div>
        @else
            <div class="fr-layout">
                {{-- Filtros --}}
                <aside class="fr-filters">
                    <button class="fr-filters-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#filtersPanel"
                        aria-expanded="false" aria-controls="filtersPanel">
                        <span>Filtros <b id="filtersCount" hidden></b></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>

                    <div class="collapse fr-filters-panel" id="filtersPanel">
                        <div class="fr-filters-head">
                            <h2>Filtros</h2>
                            <button type="button" class="fr-reset" id="filtersReset">Restablecer</button>
                        </div>

                        <fieldset class="fr-group-filter">
                            <legend>Escalas</legend>
                            <label class="fr-check"><input type="checkbox" name="stops_filter" value="0" checked>
                                <span>Directo</span><em data-stops-info="0"></em></label>
                            <label class="fr-check"><input type="checkbox" name="stops_filter" value="1" checked>
                                <span>1 escala</span><em data-stops-info="1"></em></label>
                            <label class="fr-check"><input type="checkbox" name="stops_filter" value="2" checked>
                                <span>2+ escalas</span><em data-stops-info="2"></em></label>
                        </fieldset>

                        <fieldset class="fr-group-filter">
                            <legend>Aerolíneas</legend>
                            @foreach ($aerolineas as $nombre => $precio)
                                <div class="fr-check-row">
                                    <label class="fr-check"><input type="checkbox" name="airline_filter" value="{{ $nombre }}" checked>
                                        <span>{{ $nombre }}</span>
                                        @if ($precio !== null)<em>{{ number_format($precio, 0, ',', '.') }} €</em>@endif
                                    </label>
                                    @if (count($aerolineas) > 1)
                                        <button type="button" class="fr-only" data-only="{{ $nombre }}" aria-label="Ver solo {{ $nombre }}">Solo</button>
                                    @endif
                                </div>
                            @endforeach
                        </fieldset>

                        <fieldset class="fr-group-filter">
                            <legend>Hora de salida
                                <b id="hoursLabel">00:00 – 23:59</b>
                            </legend>
                            <div class="fr-range">
                                <label for="hourMin">Desde</label>
                                <input type="range" id="hourMin" min="0" max="23" step="1" value="0">
                            </div>
                            <div class="fr-range">
                                <label for="hourMax">Hasta</label>
                                <input type="range" id="hourMax" min="0" max="23" step="1" value="23">
                            </div>
                        </fieldset>
                    </div>
                </aside>

                {{-- Resultados --}}
                <main class="fr-results">
                    <div class="fr-head">
                        <h2 id="resultCount" aria-live="polite">{{ $todos->count() }} {{ $todos->count() === 1 ? 'vuelo encontrado' : 'vuelos encontrados' }}</h2>
                        <p>{{ $pasajeros === 1 ? 'Precio para 1 pasajero' : "Precio total para {$pasajeros} pasajeros" }}, en euros</p>
                    </div>

                    <dl class="fr-stats">
                        @if ($masBarato)
                            <div><dt>Más barato</dt><dd>{{ number_format($masBarato['price'], 0, ',', '.') }} €</dd></div>
                        @endif
                        @if ($masRapido)
                            <div><dt>Más rápido</dt><dd>{{ $fmtDuracion($masRapido['total_duration']) }}</dd></div>
                        @endif
                        @if ($salidaTemprana)
                            <div><dt>Primera salida</dt><dd>{{ date('H:i', strtotime($salidaTemprana['flights'][0]['departure_airport']['time'])) }}</dd></div>
                        @endif
                    </dl>

                    <label class="fr-sort">
                        <span>Ordenar por</span>
                        <select id="sortFlights">
                            <option value="">Recomendados</option>
                            <option value="price">Precio más bajo</option>
                            <option value="duration">Menor duración</option>
                            <option value="departure">Hora de salida</option>
                        </select>
                    </label>

                    @if ($hayPrecios)
                        @php
                            $hayHistorico = !empty($prices['price_history']);
                            [$caja, $cabecera] = $hayHistorico ? ['details', 'summary'] : ['div', 'div'];
                        @endphp
                        <{{ $caja }} class="fr-prices">
                            <{{ $cabecera }} class="fr-prices-head">
                                @if (isset($prices['price_level']))
                                    <span class="fr-level" id="priceLevelPill">Precio de la ruta: <strong id="priceLevel">{{ $prices['price_level'] }}</strong></span>
                                @endif
                                @if (isset($prices['typical_price_range']))
                                    <span>Lo habitual: <strong><span id="priceRange">{{ implode(' – ', array_map(fn($p) => number_format($p, 0, ',', '.'), $prices['typical_price_range'])) }}</span> €</strong></span>
                                @endif
                                @if ($hayHistorico)<span class="fr-prices-more"></span>@endif
                            </{{ $cabecera }}>
                            @if ($hayHistorico)
                                <div class="fr-chart"><canvas id="priceChart"></canvas></div>
                            @endif
                        </{{ $caja }}>
                    @endif

                    {{-- Al ordenar, los vuelos de todos los grupos pasan a esta lista --}}
                    <section class="fr-group" data-group data-sorted hidden>
                        <h3 class="fr-group-title">Todos los vuelos</h3>
                        <div class="fr-list"></div>
                    </section>

                    @foreach ($categorias as $titulo => $listaVuelos)
                        @if (!empty($listaVuelos))
                            <section class="fr-group" data-group>
                                <h3 class="fr-group-title">{{ $titulo }}</h3>

                                <div class="fr-list">
                                @foreach ($listaVuelos as $flight)
                                    @if (isset($flight['flights'][0]))
                                        @php
                                            $primerSegmento = $flight['flights'][0];
                                            $ultimoSegmento = end($flight['flights']);

                                            $tSalida = $primerSegmento['departure_airport']['time'] ?? null;
                                            $tLlegada = $ultimoSegmento['arrival_airport']['time'] ?? null;
                                            $horaSalida = $tSalida ? date('H:i', strtotime($tSalida)) : 'No disponible';
                                            $horaLlegada = $tLlegada ? date('H:i', strtotime($tLlegada)) : 'No disponible';
                                            $horaDecimal = $tSalida ? (int) date('G', strtotime($tSalida)) : '';

                                            // Días de diferencia entre salida y llegada
                                            $fechaSalida = $tSalida ? \Carbon\Carbon::parse($tSalida) : null;
                                            $fechaLlegada = $tLlegada ? \Carbon\Carbon::parse($tLlegada) : null;
                                            $diasDiferencia = null;
                                            if ($fechaSalida && $fechaLlegada) {
                                                $diasDiferencia = (int) $fechaSalida->copy()->startOfDay()->diffInDays($fechaLlegada->copy()->startOfDay());
                                            }

                                            $aerolinea = $primerSegmento['airline'] ?? 'Aerolínea no disponible';
                                            $numeros = collect($flight['flights'])->pluck('flight_number')->filter()->implode(' / ');
                                            $avion = collect($flight['flights'])->pluck('airplane')->filter()->unique()->implode(' / ');
                                            $escalas = $flight['layovers'] ?? [];
                                            $numEscalas = count($escalas);
                                            $precio = $flight['price'] ?? null;

                                            if ($numEscalas === 0) {
                                                $resumenEscalas = 'Directo';
                                            } elseif ($numEscalas === 1) {
                                                $e = $escalas[0];
                                                $resumenEscalas = '1 escala en ' . ($e['id'] ?? $e['name'] ?? '—')
                                                    . (isset($e['duration']) ? ' (' . $fmtDuracion($e['duration']) . ')' : '');
                                            } else {
                                                $resumenEscalas = $numEscalas . ' escalas: '
                                                    . collect($escalas)->map(fn($e) => $e['id'] ?? $e['name'] ?? '—')->implode(', ');
                                            }
                                        @endphp
                                        <a href="{{ ($clave = \App\Support\Itinerary::key($flight)) !== '' ? route('flight.show', ['id' => $clave] + $params + ['date' => $fechaBase->format('Y-m-d')]) : '#' }}"
                                            class="fr-flight"
                                            data-flight
                                            data-price="{{ $precio ?? '' }}"
                                            data-stops="{{ $numEscalas }}"
                                            data-airline="{{ $aerolinea }}"
                                            data-hour="{{ $horaDecimal }}"
                                            data-duration="{{ $flight['total_duration'] ?? '' }}"
                                            data-departure="{{ $tSalida ? strtotime($tSalida) : '' }}">
                                            <div class="fr-airline">
                                                @if (isset($primerSegmento['airline_logo']))
                                                    <img src="{{ $primerSegmento['airline_logo'] }}" alt="" width="32" height="32" loading="lazy">
                                                @else
                                                    <span class="fr-airline-fallback"><i class="fas fa-plane"></i></span>
                                                @endif
                                                <div>
                                                    <strong>{{ $aerolinea }}</strong>
                                                    @if ($numeros)<small>{{ $numeros }}</small>@endif
                                                    @if ($avion)<small>{{ $avion }}</small>@endif
                                                </div>
                                            </div>

                                            <div class="fr-times">
                                                <div class="fr-time">
                                                    <strong>{{ $horaSalida }}</strong>
                                                    <small>{{ $primerSegmento['departure_airport']['id'] ?? '' }}</small>
                                                </div>
                                                <div class="fr-line">
                                                    @if (isset($flight['total_duration']))
                                                        <span class="fr-line-duration">{{ $fmtDuracion($flight['total_duration']) }}</span>
                                                    @endif
                                                    <span class="fr-line-bar"></span>
                                                    <span class="fr-line-stops {{ $numEscalas === 0 ? 'is-direct' : '' }}">{{ $resumenEscalas }}</span>
                                                </div>
                                                <div class="fr-time fr-time--end">
                                                    <strong>{{ $horaLlegada }}
                                                        @if ($diasDiferencia > 0)
                                                            <sup title="{{ $diasDiferencia === 1 ? 'Llega al día siguiente' : "Llega {$diasDiferencia} días después" }}">+{{ $diasDiferencia }}</sup>
                                                        @endif
                                                    </strong>
                                                    <small>{{ $ultimoSegmento['arrival_airport']['id'] ?? '' }}</small>
                                                </div>
                                            </div>

                                            <div class="fr-buy">
                                                @if ($precio !== null && $precio === $precioMin)
                                                    <span class="fr-tag">El más barato</span>
                                                @elseif (isset($flight['total_duration']) && $flight['total_duration'] === $duracionMin)
                                                    <span class="fr-tag">El más rápido</span>
                                                @endif
                                                @if ($precio === null)
                                                    <strong class="fr-price fr-price--na">Precio no disponible</strong>
                                                @else
                                                    <strong class="fr-price">{{ number_format($precio, 0, ',', '.') }} €</strong>
                                                @endif
                                                <span class="fr-select">Ver vuelo</span>
                                            </div>
                                        </a>
                                    @endif
                                @endforeach
                                </div>
                            </section>
                        @endif
                    @endforeach

                    <div class="fr-empty fr-empty--filters" id="filtersEmpty" hidden>
                        <h2>Ningún vuelo coincide con los filtros</h2>
                        <button type="button" class="fr-cta" id="filtersEmptyReset">Restablecer filtros</button>
                    </div>
                </main>
            </div>
        @endif
    </div>

    @section('scripts')
        <script>
            window.flightPrices = {
                priceData: @json($prices['price_history'] ?? []),
                priceLevel: @json($prices['price_level'] ?? 'No disponible'),
                priceRange: @json($prices['typical_price_range'] ?? [])
            };
        </script>
        <script src="{{ asset('js/flight.js') }}?v={{ filemtime(public_path('js/flight.js')) }}"></script>
        <script src="{{ asset('js/flights-filters.js') }}?v={{ filemtime(public_path('js/flights-filters.js')) }}"></script>
    @endsection

@endsection
