document.addEventListener("DOMContentLoaded", () => {
    const csrfToken = document.querySelector('input[name="csrf_token"]')?.value
        || document.querySelector('meta[name="csrf-token"]')?.content || "";
    let debeCambiarClave = MI_USUARIO_DEBE_CAMBIAR_CLAVE === true;

    const apiCuenta = async (url, method, datos) => {
        const respuesta = await fetch(url, {
            method,
            headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": csrfToken },
            body: JSON.stringify(datos)
        });
        const resultado = await respuesta.json().catch(() => null);
        if (!respuesta.ok || !resultado || resultado.status !== "ok") {
            throw new Error(resultado?.message || "Error al guardar");
        }
        return resultado;
    };

    const enviarCambioClave = async (form, datos) => {
        await apiCuenta("api/users/me/password", "PATCH", datos);
        debeCambiarClave = false;
        form.reset();
        const modalForzado = document.getElementById("modalCambiarClave");
        if (modalForzado?.open) await window.cerrarModalConAnimacion(modalForzado);
        mostrarNotificacion("Contraseña actualizada.", "success");
    };

    const modalForzado = document.getElementById("modalCambiarClave");
    modalForzado?.addEventListener("cancel", (evento) => {
        if (debeCambiarClave) evento.preventDefault();
    });
    if (debeCambiarClave && modalForzado && !modalForzado.open) {
        modalForzado.showModal();
    }

    document.getElementById("formCambiarClaveForzado")?.addEventListener("submit", async (evento) => {
        evento.preventDefault();
        const form = evento.currentTarget;
        const datos = Object.fromEntries(new FormData(form).entries());
        if (datos.nueva !== datos.confirmar) {
            mostrarNotificacion("Las contraseñas no coinciden.", "error");
            return;
        }
        try {
            await enviarCambioClave(form, { nueva: datos.nueva });
        } catch (error) {
            mostrarNotificacion(error.message, "error");
        }
    });

    document.getElementById("formMiContrasena")?.addEventListener("submit", async (evento) => {
        evento.preventDefault();
        const form = evento.currentTarget;
        const datos = Object.fromEntries(new FormData(form).entries());
        if (datos.nueva !== datos.confirmar) {
            mostrarNotificacion("Las contraseñas no coinciden.", "error");
            return;
        }
        try {
            await enviarCambioClave(form, datos);
        } catch (error) {
            mostrarNotificacion(error.message, "error");
        }
    });

    document.getElementById("formMiCuenta")?.addEventListener("submit", async (evento) => {
        evento.preventDefault();
        const form = evento.currentTarget;
        try {
            await apiCuenta("api/users/me", "PUT", Object.fromEntries(new FormData(form).entries()));
            mostrarNotificacion("Datos actualizados.", "success");
        } catch (error) {
            mostrarNotificacion(error.message, "error");
        }
    });
});
