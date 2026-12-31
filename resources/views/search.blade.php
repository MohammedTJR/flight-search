@extends('plantilla')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/search.css') }}?v={{ filemtime(public_path('css/search.css')) }}">
@endsection

@section('titulo_pagina', 'FlyLow')

@section('contenido')
    @php
        // Datos de «Modificar búsqueda»: solo se aceptan valores válidos
        $codigo = fn($campo) => preg_match('/^[A-Za-z]{3}$/', (string) request($campo)) ? strtoupper(request($campo)) : '';
        $entero = fn($campo, $defecto, $min, $max) => max($min, min($max, (int) request($campo, $defecto)));
        $fecha = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request('date')) ? request('date') : '';
        $soloDirecto = (int) request('stops') === 1;
        $clases = [1 => 'Económica', 2 => 'Económica Premium', 3 => 'Business', 4 => 'Primera clase'];
    @endphp

    <section class="hero">
        <img src="{{ asset('img/banner.webp') }}" alt="" class="hero-scenery" width="1920" height="960" fetchpriority="high">

        <div class="hero-content">
            <h1 class="hero-title">Encuentra tu próximo vuelo al mejor precio</h1>
            <p class="hero-subtitle">Compara precios de aerolíneas y agencias. Es gratis y no necesitas registrarte.</p>
        </div>
    </section>

    <div class="search-page">
        <div class="search-card">
            @if (session('search_error'))
                <p class="search-alert" role="alert">{{ session('search_error') }}</p>
            @endif

            <form action="/flights" method="GET" id="flight-form" novalidate>
                <div class="search-toolbar">
                    <div class="pill-toggle" role="radiogroup" aria-label="Escalas">
                        <input type="radio" class="pill-toggle-input" name="stops" id="con_escalas" value="0" @checked(!$soloDirecto)>
                        <label class="pill-toggle-option" for="con_escalas">Con escalas</label>
                        <input type="radio" class="pill-toggle-input" name="stops" id="directo" value="1" @checked($soloDirecto)>
                        <label class="pill-toggle-option" for="directo">Solo directo</label>
                    </div>

                    <div class="dropdown pax">
                        <button type="button" class="pax-trigger" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                            aria-expanded="false" title="1 Adulto">
                            <i class="fas fa-users pax-icon"></i>
                            <span id="passengers-summary">1 pasajero · Económica</span>
                            <i class="fas fa-chevron-down pax-caret"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end pax-menu">
                            <div class="pax-menu-title">Pasajeros</div>

                            <div class="passenger-type">
                                <div>
                                    <strong>Adultos</strong>
                                    <span class="passenger-age">12+ años</span>
                                </div>
                                <div class="quantity-selector">
                                    <button type="button" aria-label="Menos adultos"
                                        onclick="updateQuantity('adultos', -1, event)">−</button>
                                    <input type="number" id="adultos" name="adults" value="{{ $entero('adults', 1, 1, 9) }}" min="1" max="9" readonly>
                                    <button type="button" aria-label="Más adultos"
                                        onclick="updateQuantity('adultos', 1, event)">+</button>
                                </div>
                            </div>

                            <div class="passenger-type">
                                <div>
                                    <strong>Niños</strong>
                                    <span class="passenger-age">2-11 años</span>
                                </div>
                                <div class="quantity-selector">
                                    <button type="button" aria-label="Menos niños"
                                        onclick="updateQuantity('ninos', -1, event)">−</button>
                                    <input type="number" id="ninos" name="children" value="{{ $entero('children', 0, 0, 9) }}" min="0" max="9" readonly>
                                    <button type="button" aria-label="Más niños"
                                        onclick="updateQuantity('ninos', 1, event)">+</button>
                                </div>
                            </div>

                            <div class="passenger-type">
                                <div>
                                    <strong>Bebés con asiento</strong>
                                    <span class="passenger-age">0-1 año</span>
                                </div>
                                <div class="quantity-selector">
                                    <button type="button" aria-label="Menos bebés con asiento"
                                        onclick="updateQuantity('bebes_asiento', -1, event)">−</button>
                                    <input type="number" id="bebes_asiento" name="infants_in_seat" value="{{ $entero('infants_in_seat', 0, 0, 9) }}" min="0"
                                        max="9" readonly>
                                    <button type="button" aria-label="Más bebés con asiento"
                                        onclick="updateQuantity('bebes_asiento', 1, event)">+</button>
                                </div>
                            </div>

                            <div class="passenger-type">
                                <div>
                                    <strong>Bebés en regazo</strong>
                                    <span class="passenger-age">0-1 año</span>
                                </div>
                                <div class="quantity-selector">
                                    <button type="button" aria-label="Menos bebés en regazo"
                                        onclick="updateQuantity('bebes_regazo', -1, event)">−</button>
                                    <input type="number" id="bebes_regazo" name="infants_on_lap" value="{{ $entero('infants_on_lap', 0, 0, 9) }}" min="0"
                                        max="9" readonly>
                                    <button type="button" aria-label="Más bebés en regazo"
                                        onclick="updateQuantity('bebes_regazo', 1, event)">+</button>
                                </div>
                            </div>

                            <div class="pax-class">
                                <label class="field-label" for="travel_class">Clase</label>
                                <select name="travel_class" id="travel_class" class="pax-select">
                                    @foreach ($clases as $valor => $texto)
                                        <option value="{{ $valor }}" @selected($entero('travel_class', 1, 1, 4) === $valor)>{{ $texto }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="pax-footer">
                                <span>Máximo 9 pasajeros en total</span>
                                <button type="button" class="pax-apply" onclick="actualizarPasajeros()">Aplicar</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="search-grid">
                    <div class="od-block">
                        <div class="field input-container">
                            <div class="field-head">
                                <label class="field-label" for="departure"><i
                                        class="fas fa-plane-departure"></i>Origen</label>
                                <button type="button" class="field-action" id="use-location">Usar mi ubicación</button>
                            </div>
                            <input type="text" id="departure" class="field-input" placeholder="Ciudad o aeropuerto"
                                value="{{ $codigo('departure') }}" autocomplete="off" autocapitalize="off" spellcheck="false"
                                role="combobox" aria-autocomplete="list" aria-expanded="false" aria-required="true"
                                aria-controls="departure-dropdown" aria-describedby="departure-error">
                            <input type="hidden" name="departure" id="departure_code" value="{{ $codigo('departure') }}">
                            <p class="field-error" id="departure-error" hidden></p>
                            <div id="departure-dropdown" class="autocomplete-dropdown" role="listbox"
                                aria-label="Aeropuertos de origen" hidden></div>
                            <span class="visually-hidden" id="departure-status" role="status"></span>
                        </div>

                        <button type="button" id="swap-airports" class="swap-btn"
                            title="Intercambiar origen y destino" aria-label="Intercambiar origen y destino">
                            <i class="fas fa-right-left"></i>
                        </button>

                        <div class="field input-container">
                            <div class="field-head">
                                <label class="field-label" for="arrival"><i
                                        class="fas fa-plane-arrival"></i>Destino</label>
                            </div>
                            <input type="text" id="arrival" class="field-input" placeholder="Ciudad o aeropuerto"
                                value="{{ $codigo('arrival') }}" autocomplete="off" autocapitalize="off" spellcheck="false"
                                role="combobox" aria-autocomplete="list" aria-expanded="false" aria-required="true"
                                aria-controls="arrival-dropdown" aria-describedby="arrival-error">
                            <input type="hidden" name="arrival" id="arrival_code" value="{{ $codigo('arrival') }}">
                            <p class="field-error" id="arrival-error" hidden></p>
                            <div id="arrival-dropdown" class="autocomplete-dropdown" role="listbox"
                                aria-label="Aeropuertos de destino" hidden></div>
                            <span class="visually-hidden" id="arrival-status" role="status"></span>
                        </div>
                    </div>

                    <div class="field">
                        <div class="field-head">
                            <label class="field-label" for="departure_date"><i
                                    class="fas fa-calendar-day"></i>Fecha de ida</label>
                        </div>
                        <input type="date" name="date" id="departure_date" class="field-input" value="{{ $fecha }}" required>
                    </div>

                    <button type="submit" class="search-submit">
                        <i class="fas fa-magnifying-glass"></i>Buscar vuelos
                    </button>
                </div>

                <p class="search-note">Buscamos vuelos solo de ida. Para la vuelta, haz otra búsqueda.</p>
            </form>
        </div>
    </div>

    <section class="section container-fl features">
        <h2 class="section-title">Antes y después de reservar</h2>

        <ul class="feature-list">
            <li>
                <h3>Avisos de precio</h3>
                <p>Guarda un vuelo en favoritos y te escribimos cuando cambie de precio.</p>
                <a href="{{ route('favorites.show') }}">Ver mis favoritos</a>
            </li>
            <li>
                <h3>Mis vuelos</h3>
                <p>Añade tu número de vuelo y consulta por dónde va el avión.</p>
                <a href="{{ route('flight.tracking.index') }}">Seguir un vuelo</a>
            </li>
        </ul>
    </section>

    <section class="section container-fl">
        <div class="radar-teaser">
            <div class="radar-teaser-body">
                <div class="radar-teaser-copy">
                    <h2 class="radar-teaser-title">Sigue los vuelos en tiempo real sobre el mapa</h2>
                    <p class="radar-teaser-text">Consulta qué aviones están en el aire ahora mismo y sigue su posición
                        sin descargas ni instalación.</p>
                    <a href="{{ route('radar') }}" class="radar-teaser-cta">
                        Abrir el radar
                    </a>
                </div>
                <a href="{{ route('radar') }}" class="radar-teaser-visual" aria-label="Abrir el radar en vivo">
                    <img src="{{ asset('img/flight-radar-demo.webp') }}" alt="Mapa del radar con aviones sobre España"
                        width="773" height="610"
                        loading="lazy">
                </a>
            </div>
        </div>
    </section>

    <section class="section container-fl trust-section">
        <div class="trust-card">
            <div>
                <h2 class="trust-title">¿Tienes dudas?</h2>
                <p class="trust-text">Resolvemos las más habituales sobre precios, alertas y tu cuenta.</p>
            </div>
            <a href="{{ route('faq') }}" class="trust-link">Ver preguntas frecuentes</a>
        </div>
    </section>

    @section('scripts')
        <script src="{{ asset('js/search.js') }}?v={{ filemtime(public_path('js/search.js')) }}"></script>
    @endsection

@endsection
