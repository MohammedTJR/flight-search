@extends('plantilla')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}?v={{ filemtime(public_path('css/profile.css')) }}">
@endsection

@section('titulo_pagina', 'Mi Perfil - FlyLow')

@section('contenido')
    @php
        $generos = ['male' => 'Masculino', 'female' => 'Femenino', 'other' => 'Otro', 'prefer_not_to_say' => 'Prefiero no decir'];
        $idiomas = ['es' => 'Español', 'en' => 'Inglés', 'fr' => 'Francés'];
        $monedas = ['EUR' => 'Euro (EUR €)', 'USD' => 'Dólar (USD $)', 'GBP' => 'Libra (GBP £)'];

        $totalBusquedas = $user->searchHistory()->count();
        $clasesViaje = ['economy' => 'Económica', 'premium_economy' => 'Premium Economy', 'business' => 'Business', 'first' => 'Primera clase'];
        $frecuencias = ['immediate' => 'Al momento', 'daily' => 'Una vez al día', 'weekly' => 'Una vez por semana'];
        $viaje = $user->travel_preferences ?? [];
        $avisos = $user->notification_preferences ?? [];
        $vacio = fn($texto = 'Sin rellenar') => new \Illuminate\Support\HtmlString('<span class="is-empty">' . $texto . '</span>');
    @endphp

    <div class="pf-page">
        <section class="pf-hero">
            <div class="pf-wrap pf-hero-inner">
                <img class="pf-avatar" src="{{ $user->avatar ?? asset('img/default-avatar.png') }}" alt="Foto de perfil" width="80" height="80">

                <div class="pf-hero-info">
                    <h1>{{ $user->name }}</h1>
                    <p>{{ $user->email }}{{ $user->email_verified_at ? ' (verificado)' : '' }}</p>
                    <p>Con FlyLow desde {{ $user->created_at->locale('es')->translatedFormat('F \d\e Y') }}</p>
                </div>

                <a href="{{ route('profile.edit') }}" class="pf-btn">Editar perfil</a>
            </div>
        </section>

        <div class="pf-wrap pf-body">
            @if(session('success'))
                <div class="pf-alert pf-alert--ok" role="alert"><i class="fas fa-circle-check"></i>{{ session('success') }}</div>
            @endif

            <div class="pf-grid">
                <section>
                    <div class="pf-section-head"><h2>Tus datos</h2></div>
                    <dl class="pf-dl">
                        <div><dt>Teléfono</dt><dd>{{ $user->phone ?: $vacio() }}</dd></div>
                        <div><dt>Fecha de nacimiento</dt><dd>{{ $user->birth_date ? $user->birth_date->format('d/m/Y') : $vacio() }}</dd></div>
                        <div><dt>Género</dt><dd>{{ $user->gender ? ($generos[$user->gender] ?? $user->gender) : $vacio() }}</dd></div>
                        <div><dt>País</dt><dd>{{ $user->country ? (config('countries')[$user->country] ?? $user->country) : $vacio() }}</dd></div>
                        <div><dt>Dirección</dt><dd>{{ $user->address ?: $vacio() }}</dd></div>
                        <div><dt>Idioma</dt><dd>{{ $user->language ? ($idiomas[$user->language] ?? $user->language) : $vacio() }}</dd></div>
                        <div><dt>Moneda</dt><dd>{{ $user->currency ? ($monedas[$user->currency] ?? $user->currency) : $vacio() }}</dd></div>
                    </dl>
                </section>

                <section>
                    <div class="pf-section-head">
                        <h2>Preferencias</h2>
                        <button type="button" class="pf-btn pf-btn--sm" id="openPreferencesModal">Configurar</button>
                    </div>
                    <dl class="pf-dl">
                        <div><dt>Alertas de precio</dt><dd>{{ ($avisos['price_alerts'] ?? false) ? 'Activadas' : 'Desactivadas' }}</dd></div>
                        @if ($avisos['price_alerts'] ?? false)
                            <div><dt>Frecuencia de los avisos</dt><dd>{{ $frecuencias[$avisos['alert_frequency'] ?? 'daily'] ?? 'Una vez al día' }}</dd></div>
                        @endif
                        <div><dt>Clase preferida</dt><dd>{{ $clasesViaje[$viaje['preferred_class'] ?? 'economy'] ?? 'Económica' }}</dd></div>
                        <div><dt>Vuelos directos</dt><dd>{{ ($viaje['direct_flights'] ?? false) ? 'Preferidos' : 'Sin preferencia' }}</dd></div>
                    </dl>
                </section>
            </div>

            {{-- Historial --}}
            <section class="pf-history" id="search-history" data-total="{{ $totalBusquedas }}">
                <header class="pf-history-head">
                    <h2>Búsquedas recientes</h2>
                    @if($totalBusquedas > 0)
                        <span class="pf-count"><b id="showing-count">{{ min(5, $totalBusquedas) }}</b> de {{ $totalBusquedas }}</span>
                    @endif
                </header>

                @if($totalBusquedas > 0)
                    <div id="search-history-container">
                        @include('profile.partials.search-history-items', ['searchHistory' => $user->searchHistory()->take(5)->get()])
                    </div>
                    @if($totalBusquedas > 5)
                        <div class="pf-more" id="load-more-container">
                            <button type="button" class="pf-btn" id="load-more-btn" data-page="2">
                                Ver más
                            </button>
                        </div>
                    @endif
                @else
                    <div class="pf-empty">
                        <h3>Todavía no has buscado vuelos</h3>
                        <p>Aquí podrás repetir tus últimas búsquedas.</p>
                        <a href="{{ route('home') }}" class="pf-btn pf-btn--primary">Buscar vuelos</a>
                    </div>
                @endif
            </section>
        </div>
    </div>

    {{-- Modal de preferencias --}}
    <div class="pf-modal" id="preferencesModal" role="dialog" aria-modal="true" aria-labelledby="preferencesTitle">
        <div class="pf-modal-box">
            <header class="pf-modal-head">
                <h2 id="preferencesTitle">Preferencias</h2>
                <button type="button" class="pf-modal-close" id="closePreferencesModal" aria-label="Cerrar">&times;</button>
            </header>

            <div class="pf-modal-body">
                <form id="preferencesForm" method="POST">
                    @csrf
                    <section class="pf-block">
                        <h3>Preferencias de viaje</h3>
                        <label class="pf-field-label" for="preferredClass">Clase de vuelo preferida</label>
                        <select class="pf-select" id="preferredClass" name="preferred_class">
                            <option value="economy" {{ ($user->travel_preferences['preferred_class'] ?? '') == 'economy' ? 'selected' : '' }}>Económica</option>
                            <option value="premium_economy" {{ ($user->travel_preferences['preferred_class'] ?? '') == 'premium_economy' ? 'selected' : '' }}>Premium Economy</option>
                            <option value="business" {{ ($user->travel_preferences['preferred_class'] ?? '') == 'business' ? 'selected' : '' }}>Business</option>
                            <option value="first" {{ ($user->travel_preferences['preferred_class'] ?? '') == 'first' ? 'selected' : '' }}>Primera Clase</option>
                        </select>
                        <label class="pf-switch">
                            <input type="hidden" name="direct_flights" value="0">
                            <input type="checkbox" id="directFlights" name="direct_flights" value="1"
                                {{ ($user->travel_preferences['direct_flights'] ?? false) ? 'checked' : '' }}>
                            <span class="track"></span><span class="txt">Preferir vuelos directos</span>
                        </label>
                    </section>

                    <section class="pf-block">
                        <h3>Alertas de precios</h3>
                        <label class="pf-switch">
                            <input type="hidden" name="price_alerts" value="0">
                            <input type="checkbox" id="priceAlerts" name="price_alerts" value="1"
                                {{ ($user->notification_preferences['price_alerts'] ?? false) ? 'checked' : '' }}>
                            <span class="track"></span><span class="txt">Recibir alertas de precios</span>
                        </label>
                        <label class="pf-field-label" for="alertFrequency">Frecuencia de alertas</label>
                        <select class="pf-select" id="alertFrequency" name="alert_frequency">
                            <option value="immediate" {{ ($user->notification_preferences['alert_frequency'] ?? '') == 'immediate' ? 'selected' : '' }}>Inmediatamente</option>
                            <option value="daily" {{ ($user->notification_preferences['alert_frequency'] ?? '') == 'daily' ? 'selected' : '' }}>Resumen diario</option>
                            <option value="weekly" {{ ($user->notification_preferences['alert_frequency'] ?? '') == 'weekly' ? 'selected' : '' }}>Resumen semanal</option>
                        </select>
                    </section>

                    <section class="pf-block">
                        <h3>Preferencias de cookies</h3>
                        <label class="pf-switch is-disabled">
                            <input type="checkbox" id="essentialCookies" checked disabled>
                            <span class="track"></span><span class="txt">Cookies esenciales (obligatorias)</span>
                        </label>
                        <label class="pf-switch">
                            <input type="hidden" name="analytics_cookies" value="0">
                            <input type="checkbox" id="analyticsCookies" name="analytics_cookies" value="1"
                                {{ ($user->notification_preferences['analytics_cookies'] ?? false) ? 'checked' : '' }}>
                            <span class="track"></span><span class="txt">Cookies de análisis</span>
                        </label>
                        <label class="pf-switch">
                            <input type="hidden" name="marketing_cookies" value="0">
                            <input type="checkbox" id="marketingCookies" name="marketing_cookies" value="1"
                                {{ ($user->notification_preferences['marketing_cookies'] ?? false) ? 'checked' : '' }}>
                            <span class="track"></span><span class="txt">Cookies de marketing</span>
                        </label>
                    </section>

                    <section class="pf-block">
                        <h3>Preferencias de chat</h3>
                        <label class="pf-switch">
                            <input type="hidden" name="enable_chat" value="0">
                            <input type="checkbox" id="enableChat" name="enable_chat" value="1"
                                {{ ($user->notification_preferences['enable_chat'] ?? true) ? 'checked' : '' }}>
                            <span class="track"></span><span class="txt">Habilitar chat en vivo</span>
                        </label>
                        <label class="pf-switch">
                            <input type="hidden" name="chat_notifications" value="0">
                            <input type="checkbox" id="chatNotifications" name="chat_notifications" value="1"
                                {{ ($user->notification_preferences['chat_notifications'] ?? false) ? 'checked' : '' }}>
                            <span class="track"></span><span class="txt">Recibir notificaciones del chat</span>
                        </label>
                    </section>
                </form>
            </div>

            <footer class="pf-modal-foot">
                <button type="button" class="pf-btn" id="cancelPreferences">Cancelar</button>
                <button type="button" class="pf-btn pf-btn--primary" id="savePreferences">
                    Guardar cambios
                </button>
            </footer>
        </div>
    </div>

@endsection

@section('scripts')
    <script src="{{ asset('js/profile.js') }}?v={{ filemtime(public_path('js/profile.js')) }}"></script>
@endsection
