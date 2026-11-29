document.addEventListener("DOMContentLoaded", () => {
    const modales = document.querySelectorAll(".modal-crud");

    // Apertura de modales
    document.addEventListener("click", (event) => {
        const boton = event.target.closest("[data-modal]");
        if (boton) {
            event.preventDefault();
            const modalId = boton.dataset.modal;
            const modalAbrir = document.getElementById(modalId);
            
            if (modalAbrir) {
                try {
                    modalAbrir.showModal();
                    modalAbrir.style.opacity = "1";
                } catch (e) {
                    console.error("Error al abrir modal:", e);
                }
            }
        }
    });

    // Cierre animado
    function cerrarModalConAnimacion(modal) {
        if (!modal) return;
        modal.style.opacity = "0";
        setTimeout(() => {
            modal.close();
        }, 150);
    }

    // Cierre con backdrop
    modales.forEach(modal => {
        modal.addEventListener("click", (event) => {
            if (event.clientX === 0 && event.clientY === 0) return;

            const rect = modal.getBoundingClientRect();
            const clickAfuera = (
                event.clientX < rect.left ||
                event.clientX > rect.right ||
                event.clientY < rect.top ||
                event.clientY > rect.bottom
            );

            if (clickAfuera) {
                cerrarModalConAnimacion(modal);
            }
        });

        // Cierre con Escape
        modal.addEventListener("cancel", (e) => {    
            e.preventDefault();
            cerrarModalConAnimacion(modal);
        });
    });

    // Botones de cierre
    const botonesCerrar = document.querySelectorAll('[name="modalBotonCerrar"]');
    botonesCerrar.forEach(cerrar => {
        cerrar.addEventListener("click", () => {
            const modalId = cerrar.dataset.modal;
            const modal = document.getElementById(modalId);
            cerrarModalConAnimacion(modal);
        });
    });
});