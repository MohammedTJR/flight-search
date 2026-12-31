@extends('plantilla')

@section('titulo_pagina', 'Preguntas Frecuentes | FlyLow - Comparador de vuelos')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/content.css') }}?v={{ filemtime(public_path('css/content.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/faq.css') }}?v={{ filemtime(public_path('css/faq.css')) }}">
@endsection

@section('contenido')
    <section class="ct-hero">
        <div class="ct-wrap">
            <ol class="ct-crumbs">
                <li><a href="{{ route('home') }}">Inicio</a></li>
                <li><a href="{{ route('help') }}">Centro de ayuda</a></li>
                <li>FAQ</li>
            </ol>
            <h1 class="ct-title">Preguntas frecuentes</h1>
            <p class="ct-lead">Precios, alertas, seguimiento de vuelos y tu cuenta</p>

            <div class="faq-search ct-card">
                <div class="faq-search-box">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="search" id="faqSearch" placeholder="Busca «precios» o «contraseña»"
                        autocomplete="off" aria-label="Buscar en las preguntas frecuentes">
                </div>
                <div class="faq-filters" role="group" aria-label="Filtrar por tema">
                    <span>Filtro rápido:</span>
                    <button type="button" class="is-active" data-filter="all">Todas</button>
                    <button type="button" data-filter="comparacion">Vuelos</button>
                    <button type="button" data-filter="favoritos">Alertas</button>
                    <button type="button" data-filter="tracker">Flight Tracker</button>
                    <button type="button" data-filter="cuenta">Cuenta</button>
                    <button type="button" data-filter="pagos">Pagos</button>
                </div>
            </div>
        </div>
    </section>

    <div class="ct-wrap ct-body">
        <div class="ct-layout">
            <aside class="ct-side">
                <nav class="ct-card ct-toc" aria-label="Índice temático">
                    <div class="ct-toc-head">Temas</div>
                    <ol>
                        <li><a href="#comparacion"><i class="fas fa-right-left n"></i>Comparación de vuelos</a></li>
                        <li><a href="#favoritos"><i class="far fa-heart n"></i>Favoritos y alertas</a></li>
                        <li><a href="#tracker"><i class="fas fa-plane n"></i>Flight Tracker</a></li>
                        <li><a href="#cuenta"><i class="far fa-user n"></i>Cuenta de usuario</a></li>
                        <li><a href="#pagos"><i class="far fa-credit-card n"></i>Reservas y pagos</a></li>
                    </ol>
                </nav>

                <div class="ct-note">
                    <strong><i class="fas fa-graduation-cap me-1"></i>Proyecto Fin de Ciclo (PFC)</strong>
                    Esta aplicación combina <b>funcionalidades reales implementadas</b>, <b>características planificadas para
                    desarrollo futuro</b> y <b>elementos ficticios</b> con fines demostrativos. Algunos de los datos
                    mostrados son simulados y no representan servicios reales.
                </div>
            </aside>

            <main class="faq-main">
                {{-- Comparación --}}
                <section id="comparacion" class="faq-module" data-module="comparacion">
                    <header class="faq-module-head">
                        <h2>Comparación de Vuelos</h2>
                    </header>
                    <div class="faq-list" id="accordionComparacion">
                        <article class="faq-item">
                            <button class="faq-q collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseComp1" aria-expanded="false">
                                <span class="t">¿De dónde salen los precios?</span><i class="fas fa-chevron-down"></i>
                            </button>
                            <div id="collapseComp1" class="collapse" data-bs-parent="#accordionComparacion">
                                <div class="faq-a">
                                    <p>Los consultamos en el momento en que buscas. En los resultados puedes:</p>
                                    <ul>
                                        <li>Comparar vuelos de distintas aerolíneas con su precio en euros</li>
                                        <li>Filtrar por escalas, aerolínea y hora de salida</li>
                                        <li>Abrir un vuelo para ver con quién puedes reservarlo y a qué precio</li>
                                    </ul>
                                    <div class="faq-callout"><i class="fas fa-chart-line"></i>Cuando hay datos, también verás el rango de precio habitual y el histórico de la ruta. No hacemos predicciones.</div>
                                </div>
                            </div>
                        </article>

                        <article class="faq-item">
                            <button class="faq-q collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseComp2" aria-expanded="false">
                                <span class="t">¿Por qué veo precios diferentes al finalizar la reserva?</span><i class="fas fa-chevron-down"></i>
                            </button>
                            <div id="collapseComp2" class="collapse" data-bs-parent="#accordionComparacion">
                                <div class="faq-a">
                                    <p>Esto puede ocurrir porque:</p>
                                    <ol>
                                        <li>Algunas aerolíneas actualizan precios en tiempo real</li>
                                        <li>Hay cargos adicionales (equipaje, asientos) no incluidos inicialmente</li>
                                        <li>La tarifa exacta ya no está disponible</li>
                                    </ol>
                                    <div class="faq-callout"><i class="fas fa-rotate"></i>El precio definitivo es el que veas en la web de la aerolínea o agencia al reservar.</div>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                {{-- Favoritos --}}
                <section id="favoritos" class="faq-module" data-module="favoritos">
                    <header class="faq-module-head">
                        <h2>Favoritos y Alertas</h2>
                    </header>
                    <div class="faq-list" id="accordionFavoritos">
                        <article class="faq-item">
                            <button class="faq-q collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFav1" aria-expanded="false">
                                <span class="t">¿Cómo funcionan las alertas de precio?</span><i class="fas fa-chevron-down"></i>
                            </button>
                            <div id="collapseFav1" class="collapse" data-bs-parent="#accordionFavoritos">
                                <div class="faq-a">
                                    <div class="faq-cols">
                                        <div>
                                            <h3>Cómo activarlas</h3>
                                            <ol>
                                                <li>Inicia sesión y guarda un vuelo en Favoritos</li>
                                                <li>En «Mi cuenta», pulsa «Configurar» en las preferencias</li>
                                                <li>Activa las alertas de precios y elige la frecuencia</li>
                                            </ol>
                                        </div>
                                        <div>
                                            <h3>Cuándo te avisamos</h3>
                                            <ul>
                                                <li>Revisamos los precios cada 4 horas</li>
                                                <li>Te escribimos si el precio cambia, tanto si baja como si sube</li>
                                                <li>Puedes recibirlas al momento, una vez al día o una vez por semana</li>
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="faq-callout"><i class="fas fa-bell"></i>Los avisos llegan por correo. Cuando pasa la fecha del vuelo, lo quitamos de tus favoritos.</div>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                {{-- Flight Tracker --}}
                <section id="tracker" class="faq-module" data-module="tracker">
                    <header class="faq-module-head">
                        <h2>Flight Tracker</h2>
                    </header>
                    <div class="faq-list" id="accordionTracker">
                        <article class="faq-item">
                            <button class="faq-q collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTrack1" aria-expanded="false">
                                <span class="t">¿De dónde salen los datos del radar?</span><i class="fas fa-chevron-down"></i>
                            </button>
                            <div id="collapseTrack1" class="collapse" data-bs-parent="#accordionTracker">
                                <div class="faq-a">
                                    <p>De las señales ADS-B que emiten los propios aviones. Si uno vuela por una zona sin cobertura, puede no aparecer.</p>
                                    <div class="faq-cols">
                                        <div class="faq-box">
                                            <h3><i class="fas fa-satellite-dish"></i>Fuentes</h3>
                                            <ul>
                                                <li>OpenSky Network: posiciones del mapa</li>
                                                <li>adsbdb: origen y destino</li>
                                                <li>adsb.lol: posición de «Mis vuelos»</li>
                                            </ul>
                                        </div>
                                        <div class="faq-box">
                                            <h3><i class="far fa-clock"></i>Actualización</h3>
                                            <ul>
                                                <li>El radar se actualiza cada 60 segundos</li>
                                                <li>En «Mis vuelos», actualizas tú cada vuelo</li>
                                                <li>No mostramos retrasos ni cancelaciones</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                {{-- Cuenta --}}
                <section id="cuenta" class="faq-module" data-module="cuenta">
                    <header class="faq-module-head">
                        <h2>Cuenta de Usuario</h2>
                    </header>
                    <div class="faq-list" id="accordionCuenta">
                        <article class="faq-item">
                            <button class="faq-q collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCuenta1" aria-expanded="false">
                                <span class="t">¿Cómo cambio mi contraseña?</span><i class="fas fa-chevron-down"></i>
                            </button>
                            <div id="collapseCuenta1" class="collapse" data-bs-parent="#accordionCuenta">
                                <div class="faq-a">
                                    <p>Para cambiar tu contraseña:</p>
                                    <ol>
                                        <li>Entra en «Mi cuenta» y pulsa «Editar perfil»</li>
                                        <li>Baja hasta «Seguridad y cambio de contraseña»</li>
                                        <li>Escribe la contraseña actual y la nueva</li>
                                        <li>Pulsa «Cambiar contraseña»</li>
                                    </ol>
                                    <div class="faq-callout"><i class="fas fa-shield-halved"></i><span>Debe tener al menos 8 caracteres. Si no recuerdas la actual, cierra sesión y <a href="{{ route('password.request') }}">recupérala por correo</a>.</span></div>
                                </div>
                            </div>
                        </article>

                        <article class="faq-item">
                            <button class="faq-q collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCuenta2" aria-expanded="false">
                                <span class="t">¿Cómo elimino mi cuenta?</span><i class="fas fa-chevron-down"></i>
                            </button>
                            <div id="collapseCuenta2" class="collapse" data-bs-parent="#accordionCuenta">
                                <div class="faq-a">
                                    <p>Escríbenos a <a href="mailto:info@flylow.es">info@flylow.es</a> desde el correo de tu cuenta y pídenos que la eliminemos.</p>
                                    <div class="faq-callout faq-callout--warn"><i class="fas fa-triangle-exclamation"></i>No se puede deshacer: se borran tus datos, favoritos y alertas.</div>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                {{-- Pagos --}}
                <section id="pagos" class="faq-module" data-module="pagos">
                    <header class="faq-module-head">
                        <h2>Reservas y Pagos</h2>
                    </header>
                    <div class="faq-list" id="accordionPagos">
                        <article class="faq-item">
                            <button class="faq-q collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePagos1" aria-expanded="false">
                                <span class="t">¿Puedo pagar mi vuelo en FlyLow?</span><i class="fas fa-chevron-down"></i>
                            </button>
                            <div id="collapsePagos1" class="collapse" data-bs-parent="#accordionPagos">
                                <div class="faq-a">
                                    <p>No. FlyLow compara vuelos, pero no los vende. Al pulsar «Reservar» te llevamos a la web de la aerolínea o agencia, y allí pagas con los métodos que acepte.</p>
                                </div>
                            </div>
                        </article>

                        <article class="faq-item">
                            <button class="faq-q collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePagos2" aria-expanded="false">
                                <span class="t">¿Cómo obtengo un recibo o factura?</span><i class="fas fa-chevron-down"></i>
                            </button>
                            <div id="collapsePagos2" class="collapse" data-bs-parent="#accordionPagos">
                                <div class="faq-a">
                                    <p>Pídela a la aerolínea o agencia con la que reservaste. FlyLow no te cobra nada, así que no emite facturas.</p>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                <div class="faq-empty ct-card" id="faqEmpty" hidden>
                    <i class="fas fa-magnifying-glass"></i>
                    <h2>No hay preguntas que coincidan</h2>
                    <p>Prueba con otro término o consulta el <a href="{{ route('help') }}">Centro de ayuda</a>.</p>
                </div>

                <section class="ct-cta">
                    <h2>¿Sigues con dudas?</h2>
                    <p>Escríbenos y te ayudamos.
                        @if (config('services.tawk.property_id') && config('services.tawk.widget_id'))
                            Al abrir el chat se carga Tawk.to, que usa sus propias cookies.
                        @endif
                    </p>
                    <div class="ct-cta-actions">
                        <a href="mailto:info@flylow.es" class="ct-btn ct-btn--primary">Enviar correo</a>
                        @if (config('services.tawk.property_id') && config('services.tawk.widget_id'))
                            <button type="button" class="ct-btn" onclick="openChat(this)">Abrir chat</button>
                        @endif
                    </div>
                </section>
            </main>
        </div>
    </div>
@endsection

@section('scripts')
    @include('partials.tawk')
    <script src="{{ asset('js/faq.js') }}?v={{ filemtime(public_path('js/faq.js')) }}"></script>
@endsection
