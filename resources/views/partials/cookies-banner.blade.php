<div class="cookies-banner fixed-bottom d-none" id="cookiesBanner" role="region" aria-label="Aviso de cookies">
    <div class="cookies-banner__inner">
        <p>Usamos las cookies necesarias para que la web funcione. El chat de ayuda (Tawk.to) añade las
            suyas solo si lo abres.</p>
        <div class="cookies-banner__actions">
            <button type="button" id="configCookies">Configurar</button>
            <button type="button" id="rejectCookies">Rechazar</button>
            <button type="button" id="acceptCookies">Aceptar</button>
        </div>
    </div>
</div>

<!-- Modal de Configuración (versión sin Bootstrap) -->
<div class="custom-modal" id="cookiesModal" role="dialog" aria-modal="true" aria-labelledby="cookiesModalTitle">
    <div class="ck-modal">
        <div class="ck-head">
            <h2 id="cookiesModalTitle">Preferencias de cookies</h2>
            <button type="button" class="ck-close" id="closeCookiesModal" aria-label="Cerrar">
                <i class="fas fa-xmark"></i>
            </button>
        </div>

        <div class="ck-body">
            <p class="ck-intro">Selecciona las cookies que deseas activar. Las cookies técnicas son necesarias para el
                funcionamiento del sitio.</p>

            <div class="ck-card">
                <span class="ck-box is-on"><i class="fas fa-check"></i></span>
                <div class="ck-card__text">
                    <div class="ck-card__title">
                        <strong>Esenciales</strong>
                        <span>Siempre activas</span>
                    </div>
                    <p>Necesarias para el funcionamiento básico del sitio, la navegación segura y el mantenimiento de
                        tu sesión. No se pueden desactivar.</p>
                </div>
            </div>

            <label class="ck-card ck-card--option" for="analyticsCookies">
                <input class="ck-check" type="checkbox" id="analyticsCookies">
                <span class="ck-box"><i class="fas fa-check"></i></span>
                <div class="ck-card__text">
                    <div class="ck-card__title">
                        <strong>Análisis</strong>
                    </div>
                    <p>Servirían para medir el uso del sitio. Ahora mismo no usamos ninguna.</p>
                </div>
            </label>

            <label class="ck-card ck-card--option" for="marketingCookies">
                <input class="ck-check" type="checkbox" id="marketingCookies">
                <span class="ck-box"><i class="fas fa-check"></i></span>
                <div class="ck-card__text">
                    <div class="ck-card__title">
                        <strong>Marketing</strong>
                    </div>
                    <p>Servirían para mostrarte publicidad. Ahora mismo no usamos ninguna.</p>
                </div>
            </label>

            <p class="ck-info">Puedes cambiarlo cuando quieras desde «Configuración de cookies», al pie de la página.</p>
        </div>

        <div class="ck-foot">
            <button type="button" class="ck-btn ck-btn--ghost" id="essentialOnlyCookies">Aceptar solo esenciales</button>
            <div class="ck-foot__main">
                <button type="button" class="ck-btn ck-btn--ghost" id="cancelCookiesModal">Cancelar</button>
                <button type="button" class="ck-btn ck-btn--primary" id="saveCookiePreferences">
                    Guardar preferencias
                </button>
            </div>
        </div>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Mostrar banner si no hay preferencias guardadas
        if (!localStorage.getItem('cookiePreferences')) {
            setTimeout(() => {
                document.getElementById('cookiesBanner').classList.remove('d-none');
            }, 1000);
        }

        // Manejar aceptar todas
        document.getElementById('acceptCookies')?.addEventListener('click', function () {
            saveCookiePreferences({
                essential: true,
                analytics: true,
                marketing: true
            });
        });

        // Manejar rechazar
        document.getElementById('rejectCookies')?.addEventListener('click', function () {
            saveCookiePreferences({
                essential: true,
                analytics: false,
                marketing: false
            });
        });

        // Abrir modal de configuración
        document.getElementById('configCookies')?.addEventListener('click', function (e) {
            e.preventDefault();
            showCookiesModal();
        });

        // Cerrar modal al hacer clic en la X
        document.getElementById('closeCookiesModal')?.addEventListener('click', function () {
            hideCookiesModal();
        });

        // Cerrar modal al hacer clic en Cancelar
        document.getElementById('cancelCookiesModal')?.addEventListener('click', function () {
            hideCookiesModal();
        });

        // Guardar preferencias personalizadas
        document.getElementById('saveCookiePreferences')?.addEventListener('click', function () {
            const preferences = {
                essential: true,
                analytics: document.getElementById('analyticsCookies').checked,
                marketing: document.getElementById('marketingCookies').checked
            };
            saveCookiePreferences(preferences);
            confirmAndClose('Preferencias guardadas');
        });

        // Aceptar solo las esenciales desde el modal
        document.getElementById('essentialOnlyCookies')?.addEventListener('click', function () {
            document.getElementById('analyticsCookies').checked = false;
            document.getElementById('marketingCookies').checked = false;
            saveCookiePreferences({
                essential: true,
                analytics: false,
                marketing: false
            });
            confirmAndClose('Solo cookies esenciales');
        });

        // Cerrar modal al hacer clic fuera del contenido
        document.getElementById('cookiesModal')?.addEventListener('click', function (e) {
            if (e.target === this) {
                hideCookiesModal();
            }
        });

        // Cerrar con Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                hideCookiesModal();
            }
        });

        // Cierra la ventana y confirma con el aviso común
        function confirmAndClose(message) {
            hideCookiesModal();
            FlyLowToast.success({ title: message });
        }

        // Función para mostrar el modal
        let releaseFocus = null;
        function showCookiesModal() {
            const modal = document.getElementById('cookiesModal');
            modal.style.display = 'flex';

            // Cargar preferencias existentes
            const preferences = JSON.parse(localStorage.getItem('cookiePreferences')) || {
                essential: true,
                analytics: false,
                marketing: false
            };

            document.getElementById('analyticsCookies').checked = preferences.analytics;
            document.getElementById('marketingCookies').checked = preferences.marketing;
            if (!releaseFocus) releaseFocus = FlyLowFocus(modal, document.getElementById('closeCookiesModal'));
        }

        // Función para ocultar el modal
        function hideCookiesModal() {
            document.getElementById('cookiesModal').style.display = 'none';
            if (releaseFocus) releaseFocus();
            releaseFocus = null;
        }

        // Lo usa el enlace «Configuración de cookies» del pie de página
        window.openCookiePreferences = showCookiesModal;

        // Función para guardar preferencias
        function saveCookiePreferences(preferences) {
            preferences.timestamp = new Date().getTime();
            localStorage.setItem('cookiePreferences', JSON.stringify(preferences));
            document.getElementById('cookiesBanner').classList.add('d-none');
        }
    });
</script>