{{-- Chat en vivo (Tawk.to): compartido por el centro de ayuda y las preguntas frecuentes.
     No se carga nada de Tawk.to (ni sus cookies) hasta que el usuario pulsa el botón del chat. --}}
@if (config('services.tawk.property_id') && config('services.tawk.widget_id'))
    <script>
        var Tawk_API = window.Tawk_API || {}, Tawk_LoadStart;

        (function () {
            let state = 'idle'; // idle → loading → ready

            window.openChat = function (button) {
                if (state === 'ready') {
                    Tawk_API.maximize();
                    return;
                }
                if (state === 'loading') return;
                state = 'loading';

                const label = button.textContent;
                button.disabled = true;
                button.textContent = 'Abriendo chat…';

                const script = document.createElement('script');
                const timer = setTimeout(fail, 15000);

                function restore() {
                    clearTimeout(timer);
                    button.disabled = false;
                    button.textContent = label;
                }

                function fail() {
                    if (state !== 'loading') return;
                    state = 'idle';
                    restore();
                    script.remove();
                    FlyLowToast.danger({
                        title: 'No se ha podido abrir el chat',
                        description: 'Prueba otra vez o escríbenos a info@flylow.es.'
                    });
                }

                @auth
                    // Para que quien atiende el chat sepa con quién habla
                    Tawk_API.visitor = {
                        name: @json(Auth::user()->name),
                        email: @json(Auth::user()->email)
                    };
                @endauth

                Tawk_API.onLoad = function () {
                    state = 'ready';
                    restore();
                    Tawk_API.maximize();
                };

                // Si el aviso de cookies sigue abierto, la burbuja sale por encima y no tapa sus botones
                const banner = document.getElementById('cookiesBanner');
                const offset = 20 + (banner ? banner.offsetHeight : 0);
                Tawk_API.customStyle = {
                    visibility: {
                        desktop: { position: 'br', xOffset: 20, yOffset: offset },
                        mobile: { position: 'br', xOffset: 12, yOffset: offset }
                    }
                };

                Tawk_LoadStart = new Date();
                script.async = true;
                script.src = @json('https://embed.tawk.to/' . config('services.tawk.property_id') . '/' . config('services.tawk.widget_id'));
                script.charset = 'UTF-8';
                script.setAttribute('crossorigin', '*');
                script.onerror = fail;
                document.head.appendChild(script);
            };
        })();
    </script>
@endif
