// Detalle del vuelo: guardar o quitar de favoritos y volver a los resultados.

// Motivo en palabras corrientes; el error técnico no le sirve a quien está mirando vuelos
function favoriteError(status) {
    switch (status) {
        case 401:
        case 419:
            return "Tu sesión ha caducado. Recarga la página y vuelve a iniciar sesión.";
        case 403:
            return "Primero tienes que verificar tu correo. Busca el mensaje que te enviamos al registrarte.";
        case 404:
            return "Este favorito ya no existe. Recarga la página.";
        default:
            return "Inténtalo de nuevo en un momento. El vuelo sigue como estaba.";
    }
}

function paintFavorite(form, button, isFavorite, id) {
    let method = form.querySelector('input[name="_method"]');

    if (isFavorite) {
        form.action = form.dataset.remove.replace("__ID__", id);
        if (!method) {
            method = document.createElement("input");
            method.type = "hidden";
            method.name = "_method";
            method.value = "DELETE";
            form.prepend(method);
        }
    } else {
        form.action = form.dataset.add;
        if (method) method.remove();
    }

    button.classList.toggle("dt-btn--danger", isFavorite);
    button.innerHTML = isFavorite
        ? '<i class="fas fa-heart"></i> Quitar de favoritos'
        : '<i class="far fa-heart"></i> Guardar como favorito';
}

// La llama el botón con onclick
async function toggleFavorite(button) {
    const form = button.closest("form");
    const removing = form.querySelector('input[name="_method"]') !== null;
    const original = button.innerHTML;

    button.disabled = true;
    button.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${removing ? "Quitando…" : "Guardando…"}`;

    try {
        const response = await fetch(form.action, {
            method: "POST", // Laravel lee el método real de _method
            headers: {
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                "Accept": "application/json"
            },
            body: new FormData(form)
        });
        const data = await response.json().catch(() => ({}));

        // 409: ya estaba guardado (por ejemplo, desde otra pestaña)
        if (!response.ok && !(response.status === 409 && data.is_favorite)) {
            throw Object.assign(new Error("HTTP " + response.status), { status: response.status });
        }

        // En el detalle de un favorito, al quitarlo ya no hay nada que ver aquí
        if (!data.is_favorite && location.pathname.startsWith("/favorites/")) {
            location.href = "/favorites";
            return;
        }

        paintFavorite(form, button, data.is_favorite, data.id);
        FlyLowToast.success({
            title: data.is_favorite ? "Guardado en favoritos" : "Quitado de favoritos",
            description: data.is_favorite ? "Lo tienes en «Favoritos», en el menú." : ""
        });
    } catch (error) {
        console.error("Favoritos:", error);
        button.innerHTML = original;
        FlyLowToast.danger({
            title: removing ? "No se ha podido quitar" : "No se ha podido guardar",
            description: favoriteError(error.status),
            duration: 10000
        });
    } finally {
        button.disabled = false;
    }
}

// Si vienes de los resultados se vuelve atrás, sin repetir la búsqueda; si no, el enlace la abre
document.querySelector("[data-back]")?.addEventListener("click", function (e) {
    let from = null;
    try {
        from = new URL(document.referrer);
    } catch (err) { /* sin página anterior */ }

    if (from && from.origin === location.origin && from.pathname === "/flights" && history.length > 1) {
        e.preventDefault();
        history.back();
    }
});
