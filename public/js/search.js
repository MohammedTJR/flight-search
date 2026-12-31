// Buscador de la portada: sugerencias de aeropuerto, pasajeros, fecha y comprobaciones.
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("flight-form");
    if (!form) return;

    const MAX_RESULTS = 8;
    const plain = text => String(text).normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().trim();
    const byId = id => document.getElementById(id);

    // ------------------------------------------------------------------ Aeropuertos
    // La lista se pide al entrar en un campo (o ya, si hay una búsqueda que recuperar)
    let airportsPromise = null;

    function loadAirports() {
        if (!airportsPromise) {
            airportsPromise = fetch("/airports", { headers: { Accept: "application/json" } })
                .then(response => {
                    if (!response.ok) throw new Error("HTTP " + response.status);
                    return response.json();
                })
                .then(rows => rows.map(([iata, city, name, country, lat, lon, other, order]) => {
                    const airport = { iata, city, name, country, lat, lon, order };
                    airport.plainCity = plain(city);
                    airport.words = plain([city, name, country, other].join(" ")).split(/[^a-z0-9]+/);
                    airport.text = " " + airport.words.join(" ") + " ";
                    return airport;
                }))
                .catch(error => {
                    airportsPromise = null; // para poder reintentarlo
                    throw error;
                });
        }
        return airportsPromise;
    }

    // Todas las palabras escritas tienen que ser el comienzo de alguna palabra del aeropuerto
    function findAirports(airports, query) {
        const text = plain(query);
        const terms = text.split(/[^a-z0-9]+/).filter(Boolean);
        if (terms.length === 0) return [];
        const code = text.toUpperCase();

        return airports
            .filter(a => a.iata === code || terms.every(t => a.text.includes(" " + t)))
            .map(a => {
                let score = 3;
                if (a.iata === code) score = 0;
                else if (a.plainCity === text) score = 1;
                else if (a.plainCity.startsWith(text)) score = 2;
                // Un aeropuerto importante pesa más que el parecido exacto con un sitio pequeño
                const main = a.order < 5000 ? 0 : a.order;
                return { a, rank: score === 0 ? 0 : main + score * 1000 + (a.order < 5000 ? a.order : 0) };
            })
            .sort((x, y) => x.rank - y.rank)
            .slice(0, MAX_RESULTS)
            .map(item => item.a);
    }

    const airportLabel = a => `${a.city} (${a.iata})`;

    function airportField(id) {
        const input = byId(id);
        const code = byId(id + "_code");
        const list = byId(id + "-dropdown");
        const status = byId(id + "-status");
        const error = byId(id + "-error");
        let options = [];
        let active = -1;
        let request = 0;

        function setError(message) {
            error.textContent = message || "";
            error.hidden = !message;
            input.setAttribute("aria-invalid", message ? "true" : "false");
        }

        function close() {
            list.hidden = true;
            active = -1;
            input.setAttribute("aria-expanded", "false");
            input.removeAttribute("aria-activedescendant");
        }

        function setActive(index) {
            active = index;
            Array.from(list.querySelectorAll('[role="option"]')).forEach((node, i) => {
                const on = i === active;
                node.setAttribute("aria-selected", on ? "true" : "false");
                if (on) {
                    input.setAttribute("aria-activedescendant", node.id);
                    node.scrollIntoView({ block: "nearest" });
                }
            });
        }

        function choose(airport) {
            input.value = airportLabel(airport);
            code.value = airport.iata;
            status.textContent = "";
            setError("");
            close();
            form.dispatchEvent(new CustomEvent("airportchange"));
        }

        function message(text) {
            const node = document.createElement("p");
            node.className = "ac-message";
            node.textContent = text;
            list.replaceChildren(node);
            list.hidden = false;
            active = -1;
            input.setAttribute("aria-expanded", "false");
            input.removeAttribute("aria-activedescendant");
            status.textContent = text;
        }

        function render() {
            list.replaceChildren(...options.map((airport, i) => {
                const node = document.createElement("div");
                node.id = `${id}-option-${i}`;
                node.className = "ac-option";
                node.setAttribute("role", "option");
                const main = document.createElement("strong");
                main.textContent = airportLabel(airport);
                const sub = document.createElement("span");
                sub.textContent = plain(airport.name) === airport.plainCity
                    ? airport.country
                    : `${airport.name}, ${airport.country}`;
                node.append(main, sub);
                // mousedown: el campo no llega a perder el foco
                node.addEventListener("mousedown", e => e.preventDefault());
                node.addEventListener("click", () => choose(airport));
                return node;
            }));
            list.hidden = false;
            input.setAttribute("aria-expanded", "true");
            status.textContent = options.length === 1 ? "1 aeropuerto" : `${options.length} aeropuertos`;
            setActive(0);
        }

        async function search() {
            const query = input.value;
            const current = ++request;
            if (!plain(query)) {
                close();
                status.textContent = "";
                return;
            }
            try {
                const airports = await loadAirports();
                if (current !== request || document.activeElement !== input) return;
                options = findAirports(airports, query);
                if (options.length) render();
                else message(`No hay ningún aeropuerto que coincida con «${query.trim()}».`);
            } catch (e) {
                if (current === request) message("No se ha podido cargar la lista de aeropuertos. Inténtalo de nuevo.");
            }
        }

        // Da por bueno lo escrito si es un código o el nombre exacto de una ciudad
        async function resolve() {
            if (code.value || !plain(input.value)) return;
            const typed = plain(input.value);
            const airports = await loadAirports().catch(() => []);
            const first = findAirports(airports, input.value)[0];
            if (first && !code.value && (plain(first.iata) === typed || first.plainCity === typed)) choose(first);
        }

        input.addEventListener("focus", () => {
            loadAirports().catch(() => { });
            if (code.value) input.select();
        });
        input.addEventListener("input", () => {
            // Al teclear deja de valer el aeropuerto elegido antes
            code.value = "";
            setError("");
            form.dispatchEvent(new CustomEvent("airportchange"));
            search();
        });
        input.addEventListener("keydown", e => {
            const open = !list.hidden && options.length > 0 && active >= 0;
            if (e.key === "ArrowDown" || e.key === "ArrowUp") {
                e.preventDefault();
                if (!open) { if (!code.value) search(); return; }
                const step = e.key === "ArrowDown" ? 1 : -1;
                setActive((active + step + options.length) % options.length);
            } else if (e.key === "Enter" && open) {
                e.preventDefault();
                choose(options[active]);
            } else if (e.key === "Tab" && open) {
                choose(options[active]);
            } else if (e.key === "Escape" && !list.hidden) {
                e.preventDefault();
                close();
            }
        });
        input.addEventListener("blur", () => {
            request++;
            close();
            resolve();
        });

        return { input, code, choose, setError, resolve, close };
    }

    const departure = airportField("departure");
    const arrival = airportField("arrival");
    const fields = [departure, arrival];

    // «Modificar búsqueda» trae solo los códigos: se completa el nombre
    if (departure.code.value || arrival.code.value) {
        loadAirports().then(airports => {
            fields.forEach(field => {
                if (!field.code.value) return;
                const airport = airports.find(a => a.iata === field.code.value);
                if (airport) field.choose(airport);
                else { field.code.value = ""; field.input.value = ""; }
            });
        }).catch(() => { });
    }

    byId("swap-airports").addEventListener("click", function () {
        [departure.input.value, arrival.input.value] = [arrival.input.value, departure.input.value];
        [departure.code.value, arrival.code.value] = [arrival.code.value, departure.code.value];
        fields.forEach(field => { field.setError(""); field.close(); });
        form.dispatchEvent(new CustomEvent("airportchange"));
    });

    // ------------------------------------------------------------------ Ubicación (solo si se pide)
    const locate = byId("use-location");

    function distance(lat1, lon1, lat2, lon2) {
        const rad = Math.PI / 180;
        const a = Math.sin((lat2 - lat1) * rad / 2) ** 2 +
            Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.sin((lon2 - lon1) * rad / 2) ** 2;
        return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)); // km
    }

    function nearest(airports, lat, lon) {
        const sorted = airports
            .map(a => ({ a, km: distance(lat, lon, a.lat, a.lon) }))
            .sort((x, y) => x.km - y.km);
        // Mejor un aeropuerto con vuelos regulares algo más lejos que un aeródromo al lado
        const main = sorted.find(item => item.a.order < 5000);
        return main && main.km <= 200 ? main.a : sorted[0].a;
    }

    if (!navigator.geolocation) locate.hidden = true;
    const syncLocate = () => { if (navigator.geolocation) locate.hidden = departure.code.value !== ""; };
    form.addEventListener("airportchange", syncLocate);
    syncLocate();

    locate.addEventListener("click", function () {
        const text = locate.textContent;
        const typedBefore = departure.input.value;
        locate.disabled = true;
        locate.textContent = "Buscando…";
        const done = () => { locate.disabled = false; locate.textContent = text; };

        navigator.geolocation.getCurrentPosition(async position => {
            try {
                const airports = await loadAirports();
                // Si mientras tanto has escrito un origen, se respeta
                if (departure.input.value === typedBefore) {
                    departure.choose(nearest(airports, position.coords.latitude, position.coords.longitude));
                    arrival.input.focus();
                }
            } catch (e) {
                departure.setError("No se ha podido cargar la lista de aeropuertos. Inténtalo de nuevo.");
            }
            done();
        }, () => {
            departure.setError("No hemos podido usar tu ubicación. Escribe la ciudad o el aeropuerto.");
            done();
        }, { timeout: 10000, maximumAge: 600000 });
    });

    // ------------------------------------------------------------------ Fecha
    const dateInput = byId("departure_date");
    const localDate = days => {
        const d = new Date();
        d.setDate(d.getDate() + days);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
    };
    dateInput.min = localDate(0);
    if (!dateInput.value || dateInput.value < dateInput.min) dateInput.value = localDate(1);

    // ------------------------------------------------------------------ Pasajeros
    const pax = ["adultos", "ninos", "bebes_asiento", "bebes_regazo"].map(byId);
    const [adults, children, seatInfants, lapInfants] = pax;
    const travelClass = byId("travel_class");
    const count = input => parseInt(input.value, 10) || 0;
    const total = () => pax.reduce((sum, input) => sum + count(input), 0);
    const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`;

    function refreshPassengers() {
        byId("passengers-summary").textContent =
            `${plural(total(), "pasajero", "pasajeros")} · ${travelClass.options[travelClass.selectedIndex].text}`;

        document.querySelector(".pax-trigger").title = [
            plural(count(adults), "adulto", "adultos"),
            count(children) && plural(count(children), "niño", "niños"),
            count(seatInfants) && plural(count(seatInfants), "bebé con asiento", "bebés con asiento"),
            count(lapInfants) && plural(count(lapInfants), "bebé en regazo", "bebés en regazo")
        ].filter(Boolean).join(", ");
    }

    // Los botones del desplegable la llaman con onclick
    window.updateQuantity = function (id, delta, event) {
        if (event) event.stopPropagation(); // que el clic no cierre el desplegable

        const input = byId(id);
        const value = count(input) + delta;
        if (value < parseInt(input.min, 10) || value > parseInt(input.max, 10)) return;

        const before = input.value;
        input.value = value;

        if (total() > 9) {
            input.value = before;
            FlyLowToast.warning({ title: "Límite de pasajeros", description: "El número máximo de pasajeros es 9." });
        } else if (count(lapInfants) > count(adults)) {
            input.value = before;
            FlyLowToast.warning({
                title: "Un adulto por cada bebé en regazo",
                description: "Añade otro adulto o elige «Bebés con asiento»."
            });
        }
        refreshPassengers();
    };

    window.actualizarPasajeros = function () {
        // Bootstrap no se expone como global, así que se cierra con su propio botón
        const trigger = document.querySelector(".pax-trigger");
        if (trigger.classList.contains("show")) trigger.click();
        trigger.focus();
    };

    travelClass.addEventListener("change", refreshPassengers);
    refreshPassengers();

    // ------------------------------------------------------------------ Envío
    form.addEventListener("submit", function (e) {
        const missing = [];
        if (!departure.code.value) {
            departure.setError(departure.input.value.trim() ? "Elige un aeropuerto de la lista." : "Escribe de dónde sales.");
            missing.push(departure);
        }
        if (!arrival.code.value) {
            arrival.setError(arrival.input.value.trim() ? "Elige un aeropuerto de la lista." : "Escribe a dónde vas.");
            missing.push(arrival);
        }
        if (missing.length === 0 && departure.code.value === arrival.code.value) {
            arrival.setError("Es el mismo aeropuerto que el origen.");
            missing.push(arrival);
        }
        if (missing.length) {
            e.preventDefault();
            missing[0].input.focus();
        } else if (!dateInput.reportValidity()) {
            e.preventDefault(); // el navegador explica qué le pasa a la fecha
        }
    });
});
