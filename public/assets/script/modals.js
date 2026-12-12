window.cerrarModalConAnimacion = async (modal, returnValue) => {
    if (!modal?.open || modal.classList.contains('is-closing')) return;
    if (returnValue !== undefined) modal.returnValue = returnValue;

    modal.classList.add('is-closing');
    const animaciones = modal.getAnimations?.()
        .filter((animacion) => animacion.playState === 'running') || [];

    if (animaciones.length > 0) {
        let temporizador;
        await Promise.race([
            Promise.allSettled(animaciones.map((animacion) => animacion.finished)),
            new Promise((resolver) => {
                temporizador = window.setTimeout(resolver, 500);
            })
        ]);
        if (temporizador !== undefined) window.clearTimeout(temporizador);
    }

    if (!modal.open) {
        modal.classList.remove('is-closing');
        return;
    }

    modal.classList.remove('is-closing');
    modal.close();
};

document.addEventListener('DOMContentLoaded', () => {
    // Marcas de requerido
    document.querySelectorAll('.modal-crud .form-card__label').forEach((label) => {
        if (!label.querySelector('input[required], select[required], textarea[required]')) return;
        const marca = document.createElement('span');
        marca.className = 'campo-requerido';
        marca.setAttribute('aria-hidden', 'true');
        marca.textContent = ' *';
        let primero = null;
        for (const nodo of label.childNodes) {
            if (nodo.nodeType === 1 || (nodo.nodeType === 3 && nodo.textContent.trim())) { primero = nodo; break; }
        }
        if (primero && primero.nodeType === 1) {
            primero.appendChild(marca);
        } else if (primero && primero.nodeType === 3 && primero.textContent.trim()) {
            const envoltura = document.createElement('span');
            envoltura.textContent = primero.textContent.replace(/\s+$/, '');
            envoltura.appendChild(marca);
            label.replaceChild(envoltura, primero);
        }
    });

    const modales = document.querySelectorAll('.modal-crud');
    const menuCuenta = document.querySelector('.top-menu__account');

    modales.forEach((modal) => {
        modal.addEventListener('cancel', (event) => {
            event.preventDefault();
            window.cerrarModalConAnimacion(modal);
        });
    });

    menuCuenta?.addEventListener('toggle', () => {
        if (menuCuenta.open) {
            menuCuenta.classList.remove('is-closing');
            return;
        }

        menuCuenta.classList.add('is-closing');
        const panel = menuCuenta.querySelector('.avatar__menu');
        const animaciones = panel?.getAnimations()
            .filter((animacion) => animacion.playState === 'running') || [];
        if (animaciones.length === 0) {
            menuCuenta.classList.remove('is-closing');
            return;
        }

        Promise.allSettled(animaciones.map((animacion) => animacion.finished)).then(() => {
            if (!menuCuenta.open) menuCuenta.classList.remove('is-closing');
        });
    });

    document.addEventListener('click', (event) => {
        const boton = event.target.closest('[data-modal]:not([name="modalBotonCerrar"])');
        if (boton) {
            event.preventDefault();
            const modalAbrir = document.getElementById(boton.dataset.modal);

            if (modalAbrir && !modalAbrir.open) {
                try {
                    modalAbrir.showModal();
                } catch (error) {
                    console.error('Error al abrir modal:', error);
                }
            }
        }

        const botonCerrar = event.target.closest('[data-cerrar-modal], [name="modalBotonCerrar"]');
        if (!botonCerrar) return;

        event.preventDefault();
        const modal = botonCerrar.closest('dialog')
            || document.getElementById(botonCerrar.dataset.modal);
        window.cerrarModalConAnimacion(modal);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.getAttribute('method')?.toLowerCase() !== 'dialog') {
            return;
        }

        const modal = form.closest('dialog');
        if (!modal) return;

        event.preventDefault();
        window.cerrarModalConAnimacion(modal, event.submitter?.value ?? '');
    }, true);

    if (!('closedBy' in HTMLDialogElement.prototype)) {
        modales.forEach((modal) => {
            let pointerDownOutside = false;
            const isOutside = (event) => {
                const rect = modal.getBoundingClientRect();
                return (
                    event.clientX < rect.left ||
                    event.clientX > rect.right ||
                    event.clientY < rect.top ||
                    event.clientY > rect.bottom
                );
            };

            modal.addEventListener('pointerdown', (event) => {
                pointerDownOutside = isOutside(event);
            });
            modal.addEventListener('pointerup', (event) => {
                if (pointerDownOutside && isOutside(event)) {
                    window.cerrarModalConAnimacion(modal);
                }
                pointerDownOutside = false;
            });
            modal.addEventListener('pointercancel', () => {
                pointerDownOutside = false;
            });
        });
    }
});
