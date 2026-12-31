@extends('plantilla')

@section('titulo_pagina', 'Mis vuelos | FlyLow')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/content.css') }}?v={{ filemtime(public_path('css/content.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/tracking.css') }}?v={{ filemtime(public_path('css/tracking.css')) }}">
@endsection

@section('contenido')
    @php
        $total = $trackedFlights->count();
        $conPosicion = $trackedFlights->filter(fn($f) => !empty($f->position_data))->count();
        $ultima = $trackedFlights->max('last_checked_at');

        // Punto cardinal (8 vientos) para un rumbo en grados
        $cardinal = fn($g) => ['N', 'NE', 'E', 'SE', 'S', 'SO', 'O', 'NO'][((int) round($g / 45)) % 8];
    @endphp

    <div class="tk-wrap">
        <header class="tk-head">
            <div>
                <h1>Mis vuelos</h1>
                @if($total > 0)
                    <p>{{ $total === 1 ? '1 vuelo' : "{$total} vuelos" }}, {{ $conPosicion }} con posición. Última actualización: {{ $ultima ? $ultima->locale('es')->diffForHumans() : '—' }}.</p>
                @else
                    <p>Sigue la posición, la altitud y la velocidad de un vuelo.</p>
                @endif
            </div>
            <a href="{{ route('flight.tracking.form') }}" class="ct-btn ct-btn--primary">Añadir vuelo</a>
        </header>

        @if(session('success'))
            <div class="tk-alert tk-alert--ok"><i class="fas fa-circle-check"></i>{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="tk-alert tk-alert--error"><i class="fas fa-triangle-exclamation"></i>{{ session('error') }}</div>
        @endif

        @if($trackedFlights->isEmpty())
            <div class="tk-empty ct-card">
                <h2>No tienes vuelos en seguimiento</h2>
                <p>Añade un vuelo por su número (por ejemplo, D84451) para ver su posición y su ruta.</p>
                <a href="{{ route('flight.tracking.form') }}" class="ct-btn ct-btn--primary">Añadir un vuelo</a>
            </div>
        @else

            <div class="tk-list" id="flightsAccordion">
                @foreach($trackedFlights as $flight)
                    @php
                        $d = $flight->flight_data ?? [];
                        $pos = $flight->position_data;
                        $ended = !empty($d['flight_ended']);
                        $enTierra = !empty($pos['on_ground']);
                        // Si hubo una posición pero ahora no hay señal, la posición es la última conocida
                        $estado = $ended ? 'Aterrizado' : ($pos ? ($enTierra ? 'En tierra' : 'En ruta') : 'Sin señal');
                        $estadoClase = $ended ? 'is-ended' : ($pos ? 'is-live' : 'is-none');
                        $origen = $d['orig_iata'] ?? $d['orig_icao'] ?? 'N/A';
                        $destino = $d['dest_iata'] ?? $d['dest_icao'] ?? 'N/A';
                    @endphp
                    <article class="tk-flight {{ $loop->first ? 'is-open' : '' }}">
                        <button class="tk-flight-head {{ $loop->first ? '' : 'collapsed' }}" type="button"
                            data-bs-toggle="collapse" data-bs-target="#collapse{{ $flight->id }}"
                            aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="collapse{{ $flight->id }}">
                            <span class="tk-title">
                                <strong>{{ $flight->flight_number }}</strong>
                                <span>{{ $origen }} → {{ $destino }}</span>
                            </span>
                            <span class="tk-status {{ $estadoClase }}">{{ $estado }}</span>
                            <span class="tk-updated">Actualizado {{ $flight->last_checked_at->locale('es')->diffForHumans() }}</span>
                            <i class="fas fa-chevron-down tk-chevron"></i>
                        </button>

                        <div id="collapse{{ $flight->id }}" class="collapse {{ $loop->first ? 'show' : '' }}"
                            data-bs-parent="#flightsAccordion">
                            <div class="tk-flight-body">
                                {{-- Ruta --}}
                                <div class="tk-route">
                                    <div class="tk-route-end">
                                        <small>Origen</small>
                                        <strong>{{ $origen }}</strong>
                                        @if(!empty($d['orig_name']))<span>{{ $d['orig_name'] }}</span>@endif
                                        @if(!empty($d['datetime_takeoff']))
                                            <span>Despegue: {{ \Carbon\Carbon::parse($d['datetime_takeoff'])->format('d/m H:i') }} UTC</span>
                                        @endif
                                    </div>
                                    <i class="fas fa-arrow-right tk-route-mid" role="img" aria-label="a"></i>
                                    <div class="tk-route-end tk-route-end--right">
                                        <small>Destino</small>
                                        <strong>{{ $destino }}</strong>
                                        @if(!empty($d['dest_name']))<span>{{ $d['dest_name'] }}</span>@endif
                                        @if(!empty($d['datetime_landed']))
                                            <span>Aterrizaje: {{ \Carbon\Carbon::parse($d['datetime_landed'])->format('d/m H:i') }} UTC</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="tk-cols">
                                    <section>
                                        <h2>Avión</h2>
                                        <dl class="tk-dl">
                                            <div><dt>Aerolínea</dt><dd>{{ $d['operating_as'] ?? 'N/A' }}</dd></div>
                                            <div><dt>Tipo de avión</dt><dd>{{ $d['type'] ?? 'N/A' }}</dd></div>
                                            <div><dt>Matrícula</dt><dd>{{ $d['reg'] ?? 'N/A' }}</dd></div>
                                            <div><dt>Indicativo</dt><dd>{{ $d['callsign'] ?? 'N/A' }}</dd></div>
                                        </dl>
                                        @if(!empty($d['via_registration']) && !empty($d['reg']))
                                            <p class="tk-hint-note">El vuelo no está en el aire ahora.
                                                Se muestra el avión {{ $d['reg'] }}, que lo operó la última vez
                                                @if(!empty($d['current_callsign']))y que ahora vuela como {{ $d['current_callsign'] }}@endif.</p>
                                        @endif
                                    </section>

                                    <section>
                                        <h2>Posición</h2>
                                        @if($pos)
                                            <dl class="tk-dl">
                                                <div><dt>Zona</dt><dd>{{ $pos['address'] ?? 'No disponible' }}</dd></div>
                                                <div><dt>Altitud</dt><dd>{{ number_format(round(($pos['alt'] ?? 0) * 0.3048), 0, ',', '.') }} m <span>({{ number_format($pos['alt'] ?? 0, 0, ',', '.') }} ft)</span></dd></div>
                                                <div><dt>Velocidad</dt><dd>{{ round(($pos['gspeed'] ?? 0) * 1.852) }} km/h <span>({{ $pos['gspeed'] ?? 0 }} nudos)</span></dd></div>
                                                <div><dt>Rumbo</dt><dd>{{ $cardinal($pos['track'] ?? 0) }} <span>({{ $pos['track'] ?? 0 }}°)</span></dd></div>
                                                <div><dt>Hora del dato</dt><dd>{{ \Carbon\Carbon::parse($pos['timestamp'])->format('d/m/Y H:i') }}</dd></div>
                                            </dl>
                                        @else
                                            <div class="tk-warn">Ahora mismo no hay señal ADS-B de este vuelo: aún no ha despegado, ya aterrizó o no hay cobertura. Pulsa «Actualizar» cuando esté volando.</div>
                                        @endif
                                    </section>
                                </div>

                                <div class="tk-actions">
                                    <form action="{{ route('flight.tracking.refresh', $flight->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="tk-btn">Actualizar</button>
                                    </form>
                                    {{-- El radar se abre centrado en el avión y con su ficha abierta --}}
                                    <a href="{{ route('radar', array_filter([
                                        'icao24' => $d['icao24'] ?? null,
                                        'callsign' => $d['current_callsign'] ?? $d['callsign'] ?? null,
                                        'lat' => $pos['lat'] ?? null,
                                        'lon' => $pos['lon'] ?? null,
                                    ], fn($v) => $v !== null)) }}" class="tk-btn tk-btn--dark">Ver en el radar</a>
                                    <form action="{{ route('flight.tracking.destroy', $flight->id) }}" method="POST"
                                        data-confirm="Dejarás de ver su posición, altitud y velocidad en «Mis vuelos». Podrás volver a añadirlo cuando quieras."
                                        data-confirm-title="¿Dejar de seguir el vuelo {{ $flight->flight_number }}?"
                                        data-confirm-ok="Sí, dejar de seguir"
                                        data-confirm-cancel="Conservar vuelo"
                                        data-confirm-variant="destructive"
                                        data-confirm-ctx-title="Vuelo {{ $flight->flight_number }}{{ !empty($d['callsign']) ? ' (' . $d['callsign'] . ')' : '' }}"
                                        data-confirm-ctx-sub="{{ $origen }} → {{ $destino }}{{ !empty($d['operating_as']) ? ' · ' . $d['operating_as'] : '' }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tk-btn tk-btn--danger">Dejar de seguir</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
