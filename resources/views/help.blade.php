@extends('plantilla')

@section('titulo_pagina', 'Centro de Ayuda | FlyLow - Comparador de vuelos')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/content.css') }}?v={{ filemtime(public_path('css/content.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/help.css') }}?v={{ filemtime(public_path('css/help.css')) }}">
@endsection

@section('contenido')
    <section class="ct-hero hp-hero">
        <div class="ct-wrap">
            <h1 class="ct-title">Centro de ayuda</h1>
            <p class="ct-lead">Guías para buscar vuelos, guardar favoritos y usar el radar</p>

            <form class="hp-search" id="helpSearchForm" role="search">
                <i class="fas fa-magnifying-glass"></i>
                <input type="search" id="helpSearch" placeholder="¿Cómo podemos ayudarte?" autocomplete="off"
                    aria-label="Buscar ayuda">
                <button type="submit">Buscar</button>
            </form>
            <p class="hp-no-results" id="helpNoResults" hidden>No hemos encontrado ninguna guía con ese término. Prueba con
                «favoritos», «filtros» o «radar».</p>
        </div>
    </section>

    <div class="ct-wrap ct-body hp-body">
        {{-- Categorías --}}
        <div class="hp-cats">
            <a href="#buscar-vuelos" class="hp-cat ct-card">
                <h2>Buscar vuelos</h2>
                <p>Aprende a encontrar las mejores ofertas y comparar precios</p>
            </a>
            <a href="#favoritos" class="hp-cat ct-card">
                <h2>Favoritos</h2>
                <p>Guarda tus vuelos favoritos y recibe alertas de precio</p>
            </a>
            <a href="#tracker" class="hp-cat ct-card">
                <h2>Flight Tracker</h2>
                <p>Sigue aviones en tiempo real sobre el mapa</p>
            </a>
        </div>

        <h2 class="hp-section-title">Guías de uso</h2>

        {{-- Buscar vuelos --}}
        <section class="hp-guide ct-card" id="buscar-vuelos">
            <header class="hp-guide-head">
                <h3>Cómo buscar y comparar vuelos</h3>
            </header>

            <div class="hp-two">
                <div>
                    <h4>1. Búsqueda básica</h4>
                    <p>Sigue estos pasos para encontrar vuelos:</p>
                    <ol>
                        <li>Escribe el origen y el destino</li>
                        <li>Elige la fecha de salida</li>
                        <li>Indica los pasajeros y la clase</li>
                        <li>Pulsa «Buscar vuelos»</li>
                    </ol>
                    <div class="hp-tip"><i class="far fa-lightbulb"></i>
                        <span>Desde los resultados puedes pasar a cualquiera de los <strong>tres días anteriores o posteriores</strong>.</span>
                    </div>
                </div>
                <div>
                    <h4>2. Filtros</h4>
                    <p>Puedes refinar tus resultados con:</p>
                    <ul>
                        <li><strong>Aerolíneas:</strong> Elige qué compañías quieres ver</li>
                        <li><strong>Escalas:</strong> Directo, una escala, o dos o más</li>
                        <li><strong>Hora de salida:</strong> Marca la franja que te viene bien</li>
                    </ul>
                </div>
            </div>

            <div class="hp-cards">
                <div class="hp-mini">
                    <h5>¿Solo vuelos directos?</h5>
                    <p>Marca «Solo directo» antes de buscar y no verás vuelos con escalas.</p>
                </div>
                <div class="hp-mini">
                    <h5>Antes de pagar</h5>
                    <p>Revisa el equipaje y las condiciones en la web de la aerolínea o agencia.</p>
                </div>
            </div>
        </section>

        {{-- Favoritos --}}
        <section class="hp-guide ct-card" id="favoritos">
            <header class="hp-guide-head">
                <h3>Gestión de vuelos favoritos</h3>
            </header>

            <div class="hp-two hp-two--media">
                <div>
                    <h4>Guardar vuelos</h4>
                    <p>Para guardar un vuelo en tus favoritos:</p>
                    <ol>
                        <li>Inicia sesión y busca un vuelo</li>
                        <li>En los resultados, haz clic en el icono <i class="far fa-heart hp-heart"></i> junto al vuelo que te
                            interese</li>
                        <li>Accede a tu sección de <a href="{{ route('favorites.show') }}">Favoritos</a> para ver todos tus
                            vuelos guardados</li>
                    </ol>
                </div>
                <img src="{{ asset('img/favoritos-demo.png') }}" alt="Guardar favoritos" class="hp-shot" loading="lazy">
            </div>

            <h4>Alertas de precio</h4>
            <p>Te escribimos por correo cuando cambia el precio de un vuelo guardado, tanto si baja como si sube:</p>
            <ul>
                <li>Revisamos los precios cada 4 horas</li>
                <li>En las preferencias de <a href="{{ route('profile.show') }}">Mi cuenta</a> puedes activar o desactivar las alertas</li>
                <li>También eliges si las recibes al momento, una vez al día o una vez por semana</li>
            </ul>
            <div class="hp-tip"><i class="fas fa-circle-info"></i>
                <span>Vienen activadas por defecto, con un aviso al día como máximo por vuelo.</span>
            </div>
        </section>

        {{-- Flight Tracker --}}
        <section class="hp-guide hp-guide--dark" id="tracker">
            <header class="hp-guide-head">
                <h3>Flight Tracker: seguimiento de aviones en tiempo real</h3>
            </header>

            <div class="hp-two">
                <div>
                    <h4>¿Qué es nuestro Flight Tracker?</h4>
                    <p>Un mapa en directo que te permite:</p>
                    <ul>
                        <li><strong>Seguir aviones en vuelo</strong> en tiempo real</li>
                        <li>Ver <strong>datos de vuelo</strong>: altitud, velocidad, rumbo y, si se conoce, la ruta</li>
                        <li>Guardar un vuelo en <strong>Mis vuelos</strong> y consultar por dónde va</li>
                    </ul>
                    <a href="{{ route('radar') }}" class="hp-dark-btn"><i class="fas fa-satellite-dish"></i>Abrir el radar en vivo</a>
                </div>
                <figure class="hp-shot-dark">
                    <img src="{{ asset('img/flight-radar-demo.webp') }}" alt="Radar de FlyLow con aviones sobre la península ibérica" loading="lazy">
                    <figcaption>El radar con aviones sobre la península ibérica</figcaption>
                </figure>
            </div>

            <h4>Cómo usar el Flight Tracker</h4>
            <div class="hp-steps">
                <div class="hp-step">
                    <span class="num">1</span>
                    <h5>Buscar un avión</h5>
                    <p>Busca entre los aviones de la zona que estás viendo por:</p>
                    <ul>
                        <li>Indicativo de vuelo o «callsign» (ej.: IBE1234)</li>
                        <li>Código ICAO24 del avión</li>
                    </ul>
                </div>
                <div class="hp-step">
                    <span class="num">2</span>
                    <h5>Moverte por el mapa</h5>
                    <p>Claves del mapa:</p>
                    <ul>
                        <li>Cada icono es un avión y apunta hacia donde vuela</li>
                        <li>Pulsa uno para ver sus datos</li>
                        <li>Mueve el mapa para cargar otra zona</li>
                    </ul>
                </div>
            </div>

            <h4>Más opciones</h4>
            <div class="hp-steps hp-steps--3">
                <div class="hp-step">
                    <h5>Seguir un avión</h5>
                    <p>El mapa se mueve con el avión que has seleccionado.</p>
                </div>
                <div class="hp-step">
                    <h5>Cambiar el mapa</h5>
                    <p>Elige entre estándar, satélite, topográfico y oscuro.</p>
                </div>
                <div class="hp-step">
                    <h5>Mis vuelos</h5>
                    <p>Añade un número de vuelo, como IB1234, y consulta por dónde va.</p>
                </div>
            </div>

            <div class="hp-source"><i class="fas fa-circle-info"></i>
                <span><strong>Fuente de datos:</strong> señales ADS-B de los aviones, a través de OpenSky Network, adsb.lol y
                    adsbdb. Puede haber zonas sin cobertura.</span>
            </div>
        </section>

        {{-- Contacto --}}
        <section class="hp-contact">
            <div class="hp-contact-head">
                <h2>¿No encuentras lo que buscas?</h2>
                <p>Escríbenos y te ayudamos.</p>
            </div>
            <div class="hp-contact-grid">
                @if (config('services.tawk.property_id') && config('services.tawk.widget_id'))
                    <div class="hp-contact-card ct-card">
                        <h3>Chat en vivo</h3>
                        <p>Conversa con nuestro equipo para resolver dudas de búsqueda o de la interfaz. Al abrirlo se
                            carga Tawk.to, que usa sus propias cookies.</p>
                        <button type="button" class="hp-contact-btn is-primary" onclick="openChat(this)">Iniciar chat</button>
                    </div>
                @endif
                <div class="hp-contact-card ct-card">
                    <h3>Correo</h3>
                    <p>Escríbenos tus sugerencias o cualquier incidencia que encuentres.</p>
                    <strong class="mono">info@flylow.es</strong>
                    <a href="mailto:info@flylow.es" class="hp-contact-btn">Enviar correo</a>
                </div>
            </div>
        </section>

        <div class="ct-project">
            <i class="fas fa-circle-info"></i>
            <div>
                <h2>Nota importante sobre este proyecto</h2>
                <p>Esta aplicación forma parte de un Proyecto de Fin de Ciclo (PFC). El contenido combina
                    <strong>funcionalidades reales implementadas</strong>, <strong>características planificadas para
                        desarrollo futuro</strong> y <strong>elementos ficticios</strong> con fines demostrativos.
                    Algunos de los datos mostrados son simulados y no representan servicios reales.</p>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @include('partials.tawk')
    <script src="{{ asset('js/help.js') }}?v={{ filemtime(public_path('js/help.js')) }}"></script>
@endsection
