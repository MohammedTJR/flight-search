document.addEventListener("DOMContentLoaded", function () {
    // En móvil las fechas no caben: deja a la vista el día elegido
    const fechas = document.querySelector(".fr-dates");
    const activa = fechas?.querySelector(".is-active");
    if (activa) {
        fechas.scrollLeft += activa.getBoundingClientRect().left - fechas.getBoundingClientRect().left
            - (fechas.clientWidth - activa.offsetWidth) / 2;
    }

    const { priceData, priceLevel, priceRange } = window.flightPrices;

    // Nivel de precio (la API lo devuelve en inglés): etiqueta en español, color y modificador de estilo
    const niveles = {
        low: { texto: "Bajo", clase: "is-low" },
        typical: { texto: "Habitual", clase: "is-typical" },
        high: { texto: "Alto", clase: "is-high" },
    };
    const nivel = niveles[String(priceLevel).toLowerCase()];
    const color = "#006591";
    const euros = n => n.toLocaleString("es-ES", { useGrouping: "always" });

    const priceLevelElement = document.getElementById("priceLevel");
    if (priceLevelElement) {
        if (nivel) {
            priceLevelElement.textContent = nivel.texto.toLowerCase();
            const pill = document.getElementById("priceLevelPill");
            if (pill) pill.classList.add(nivel.clase);
        } else {
            priceLevelElement.textContent = priceLevel;
        }
    }

    // Muestra el rango de precios o un mensaje si no hay datos
    const priceRangeElement = document.getElementById("priceRange");
    if (priceRangeElement) {
        priceRangeElement.textContent = priceRange.length === 2 ?
            `${euros(priceRange[0])} – ${euros(priceRange[1])}` : "No disponible";
    }

    const canvas = document.getElementById("priceChart");
    if (!canvas || priceData.length === 0) {
        return; // Sin gráfico o sin datos de precios
    }

    // Formatea las fechas de los datos de precios
    const labels = priceData.map(entry => {
        const date = new Date(entry[0] * 1000);
        return date.toLocaleDateString("es-ES", { day: "numeric", month: "short" });
    });
    const prices = priceData.map(entry => entry[1]);

    const ctx = canvas.getContext("2d");

    new Chart(ctx, {
        type: "line",
        data: {
            labels: labels,
            datasets: [{
                label: "Precio histórico (€)",
                data: prices,
                borderColor: color,
                backgroundColor: "rgba(0, 101, 145, 0.08)",
                borderWidth: 2,
                pointRadius: 0,
                pointHoverRadius: 5,
                tension: 0.35,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: "index" },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: "#060d19",
                    padding: 10,
                    displayColors: false,
                    callbacks: { label: item => `${euros(item.parsed.y)} €` }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { maxTicksLimit: 8, color: "#56657a" }
                },
                y: {
                    grid: { color: "#e2e8f0" },
                    ticks: { color: "#56657a", callback: value => `${euros(value)} €` }
                }
            }
        }
    });
});
