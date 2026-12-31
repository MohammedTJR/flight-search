@extends('plantilla')

@section('titulo_pagina', 'Favoritos | FlyLow')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/content.css') }}?v={{ filemtime(public_path('css/content.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/favorites.css') }}?v={{ filemtime(public_path('css/favorites.css')) }}">
@endsection

@section('contenido')
    @php
        $total = count($favorites);
        $directos = $favorites->filter(function ($f) {
            $d = $f->flight_details ?? [];
            return count($d['layovers'] ?? []) === 0;
        })->count();
    @endphp

    <div class="fv-wrap">
        <div class="fv-crumbs">
            <ol class="ct-crumbs">
                <li><a href="{{ route('profile.show') }}">Panel de usuario</a></li>
                <li>Favoritos</li>
            </ol>
        </div>

        <header class="fv-head">
            <div>
                <h1>Favoritos</h1>
                @if(auth()->user()->notification_preferences['price_alerts'] ?? false)
                    <p>Revisamos los precios cada cuatro horas y te escribimos si cambian.</p>
                @else
                    <p>Tienes las alertas de precio desactivadas. Puedes activarlas en <a href="{{ route('profile.show') }}">Mi cuenta</a>.</p>
                @endif
            </div>
            @if($total > 0)
                <a href="{{ route('home') }}" class="fv-btn fv-btn--primary">Buscar más vuelos</a>
            @endif
        </header>

        @if(session('success'))
            <div class="fv-alert fv-alert--ok"><i class="fas fa-circle-check"></i>{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="fv-alert fv-alert--error"><i class="fas fa-triangle-exclamation"></i>{{ session('error') }}</div>
        @endif

        @if($total > 0)
            <div class="fv-toolbar">
                <div class="fv-tabs" role="tablist" aria-label="Filtrar favoritos">
                    <button type="button" class="is-active" data-filter="all" role="tab" aria-selected="true">
                        Todos <span>{{ $total }}</span>
                    </button>
                    <button type="button" data-filter="direct" role="tab" aria-selected="false">
                        Vuelos directos <span>{{ $directos }}</span>
                    </button>
                </div>
                <label class="fv-sort">
                    <span>Ordenar</span>
                    <select id="fvSort">
                        <option value="recent">Añadidos recientemente</option>
                        <option value="price">Precio más bajo</option>
                        <option value="date">Fecha de salida</option>
                    </select>
                </label>
            </div>

            <div class="fv-grid" id="fvGrid">
                @foreach ($favorites as $favorite)
                    @php
                        $d = $favorite->flight_details ?? [];
                        $segmentos = $d['flights'] ?? [];
                        $primero = $segmentos[0] ?? [];
                        $ultimo = $segmentos ? $segmentos[count($segmentos) - 1] : [];
                        $escalas = count($d['layovers'] ?? []);
                        $duracion = $d['total_duration'] ?? null;
                        $horaSalida = isset($primero['departure_airport']['time']) ? substr($primero['departure_airport']['time'], 11, 5) : null;
                        $horaLlegada = isset($ultimo['arrival_airport']['time']) ? substr($ultimo['arrival_airport']['time'], 11, 5) : null;
                        $pasajeros = $favorite->adults + $favorite->children + $favorite->infants_in_seat + $favorite->infants_on_lap;
                    @endphp
                    <article class="fv-card" data-direct="{{ $escalas === 0 ? 1 : 0 }}" data-price="{{ $favorite->price }}"
                        data-date="{{ $favorite->departure_date->timestamp }}" data-created="{{ $favorite->created_at->timestamp }}">
                        <div class="fv-card__media">
                            <img src="{{ $favorite->destination_image }}" alt="{{ $favorite->destination }}" loading="lazy">
                        </div>

                        <div class="fv-card__body">
                            <div class="fv-row">
                                <h2>{{ $favorite->origin }} <i class="fas fa-arrow-right" role="img" aria-label="a"></i> {{ $favorite->destination }}</h2>
                                <strong class="fv-price">{{ number_format($favorite->price, 0, ',', '.') }} €</strong>
                            </div>
                            <div class="fv-row fv-row--sub">
                                <span>{{ str_replace('.', '', $favorite->departure_date->locale('es')->translatedFormat('D, j M Y')) }}</span>
                                <span>{{ $pasajeros === 1 ? '1 pasajero' : "total {$pasajeros} pasajeros" }}</span>
                            </div>
                            <p>
                                @if($horaSalida && $horaLlegada)<strong>{{ $horaSalida }} – {{ $horaLlegada }}</strong><br>@endif
                                {{ $favorite->airline }}@if($duracion), {{ intdiv($duracion, 60) }}h {{ str_pad($duracion % 60, 2, '0', STR_PAD_LEFT) }}min, {{ $escalas === 0 ? 'directo' : $escalas . ($escalas === 1 ? ' escala' : ' escalas') }}@endif
                            </p>
                        </div>

                        <div class="fv-card__actions">
                            <a href="{{ route('favorites.details', $favorite->id) }}" class="fv-btn fv-btn--primary">
                                Ver detalles
                            </a>
                            <form action="{{ route('favorites.remove', $favorite->id) }}" method="POST"
                                data-confirm="Dejarás de recibir los avisos de cambio de precio de este vuelo."
                                data-confirm-title="¿Eliminar este vuelo de favoritos?"
                                data-confirm-ok="Sí, eliminar vuelo"
                                data-confirm-cancel="Conservar vuelo"
                                data-confirm-variant="destructive"
                                data-confirm-ctx-title="{{ $favorite->origin }} → {{ $favorite->destination }}"
                                data-confirm-ctx-sub="{{ $favorite->airline }} · {{ $favorite->departure_date->locale('es')->translatedFormat('d M Y') }} · {{ number_format($favorite->price, 0, ',', '.') }} €">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="fv-btn fv-btn--danger">Eliminar</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <p class="fv-empty-filter" id="fvEmptyFilter" hidden>Ningún favorito cumple este filtro.</p>

            <p class="fv-note">Quitamos los vuelos de esta lista cuando pasa su fecha de salida. La frecuencia de los avisos se cambia en <a href="{{ route('profile.show') }}">Mi cuenta</a>.</p>
        @else
            <div class="fv-empty ct-card">
                <h2>No tienes vuelos favoritos</h2>
                <p>Abre un vuelo y pulsa «Guardar como favorito» para seguir su precio aquí.</p>
                <a href="{{ route('home') }}" class="ct-btn ct-btn--primary">Buscar vuelos</a>
            </div>
        @endif
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('js/favorites.js') }}?v={{ filemtime(public_path('js/favorites.js')) }}"></script>
@endsection
