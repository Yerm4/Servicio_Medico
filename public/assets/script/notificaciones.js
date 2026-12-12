document.addEventListener('DOMContentLoaded', () => {
    const region = document.getElementById('toast-region');
    const dialog = document.getElementById('confirm-dialog');
    const tituloConfirmacion = document.getElementById('confirm-title');
    const mensajeConfirmacion = document.getElementById('confirm-message');
    const botonConfirmar = document.getElementById('confirm-accept');
    const textoBotonConfirmar = botonConfirmar?.querySelector('[data-confirm-label]');
    const focosAnteriores = new WeakMap();
    const temporizadoresToast = new WeakMap();
    const diferidosPendientes = new Set();
    let resolverConfirmacion = null;

    if (region && !('showPopover' in HTMLElement.prototype)) {
        region.removeAttribute('popover');
    }
    if (region && typeof document.ariaNotify === 'function') {
        region.setAttribute('aria-live', 'off');
    }

    function programarCierre(notificacion) {
        const estado = temporizadoresToast.get(notificacion);
        if (!estado || estado.motivosPausa.size || estado.procesando || notificacion.classList.contains('is-leaving')) return;
        if (estado.restante <= 0) {
            void procesarExpiracion(notificacion);
            return;
        }

        estado.inicio = performance.now();
        estado.temporizador = window.setTimeout(
            () => {
                estado.temporizador = null;
                estado.restante = 0;
                void procesarExpiracion(notificacion);
            },
            estado.restante
        );
    }

    function pausarCierre(notificacion, motivo) {
        const estado = temporizadoresToast.get(notificacion);
        if (!estado || estado.procesando || estado.motivosPausa.has(motivo)) return;

        if (estado.motivosPausa.size === 0 && estado.temporizador !== null) {
            window.clearTimeout(estado.temporizador);
            estado.restante = Math.max(0, estado.restante - (performance.now() - estado.inicio));
            estado.temporizador = null;
        }
        estado.motivosPausa.add(motivo);
        notificacion.classList.add('is-paused');
    }

    function reanudarCierre(notificacion, motivo) {
        const estado = temporizadoresToast.get(notificacion);
        if (!estado) return;

        estado.motivosPausa.delete(motivo);
        if (estado.motivosPausa.size === 0) {
            notificacion.classList.remove('is-paused');
            programarCierre(notificacion);
        }
    }

    async function procesarExpiracion(notificacion) {
        const estado = temporizadoresToast.get(notificacion);
        if (!estado || estado.procesando || notificacion.classList.contains('is-leaving')) return;
        if (estado.motivosPausa.size) {
            programarCierre(notificacion);
            return;
        }

        if (typeof estado.alExpirar !== 'function') {
            cerrarNotificacion(notificacion, false);
            return;
        }

        estado.procesando = true;
        notificacion.classList.add('is-processing');
        notificacion.setAttribute('aria-busy', 'true');
        if (estado.accion) {
            estado.accion.disabled = true;
            estado.accion.setAttribute('aria-busy', 'true');
        }
        notificacion.querySelector('.toast__message').textContent = estado.mensajeProcesando;

        try {
            await estado.alExpirar();
            cerrarNotificacion(notificacion, false);
        } catch (error) {
            let errorRestauracion = null;
            try {
                await estado.alEjecutar?.();
            } catch (errorUndo) {
                errorRestauracion = errorUndo;
                console.error('No se pudo restaurar la vista después de cancelar la acción:', errorUndo);
            }

            const mensajeError = error instanceof Error ? error.message : String(error);
            const detalleRestauracion = errorRestauracion
                ? ' La vista no pudo restaurarse; actualiza la página para verificar el estado.'
                : '';
            mostrarNotificacion(`No se pudo completar la acción: ${mensajeError}.${detalleRestauracion}`, 'error');
            cerrarNotificacion(notificacion, false);
        }
    }

    function cerrarNotificacion(notificacion, devolverFoco, destinoFoco = null) {
        if (notificacion.classList.contains('is-leaving')) return;
        diferidosPendientes.delete(notificacion);

        const estado = temporizadoresToast.get(notificacion);
        if (estado && estado.temporizador !== null) {
            window.clearTimeout(estado.temporizador);
            estado.temporizador = null;
        }

        const focoAnterior = focosAnteriores.get(notificacion);
        const teniaFoco = notificacion.contains(document.activeElement);
        let cierreFinalizado = false;

        const finalizarCierre = () => {
            if (cierreFinalizado) return;
            cierreFinalizado = true;
            notificacion.remove();

            if (devolverFoco && teniaFoco) {
                const destino = destinoFoco?.isConnected && destinoFoco.getClientRects().length
                    ? destinoFoco
                    : region?.querySelector('.toast:not(.is-leaving) .toast__close')
                    || (focoAnterior?.isConnected ? focoAnterior : null);
                destino?.focus({ preventScroll: true });
            }

            if (region?.childElementCount) return;
            if (region && 'hidePopover' in region) {
                region.hidePopover();
            } else {
                region?.classList.remove('is-visible');
            }
        };

        notificacion.classList.add('is-leaving');
        const animaciones = notificacion.getAnimations?.()
            .filter((animacion) => animacion.playState === 'running') || [];
        if (animaciones.length === 0) {
            finalizarCierre();
            return;
        }

        const temporizadorSalida = window.setTimeout(finalizarCierre, 300);
        Promise.allSettled(animaciones.map((animacion) => animacion.finished)).then(() => {
            window.clearTimeout(temporizadorSalida);
            finalizarCierre();
        });
    }

    function mostrarToast(mensaje, tipo, opciones = {}) {
        if (!region) return;

        const duracion = Number.isFinite(opciones.duracion)
            ? Math.max(0, opciones.duracion)
            : 6000;
        const notificacion = document.createElement('article');
        notificacion.className = `toast toast--${tipo}${typeof opciones.alExpirar === 'function' ? ' toast--deferred' : ''}`;
        focosAnteriores.set(notificacion, document.activeElement);
        temporizadoresToast.set(notificacion, {
            restante: duracion,
            inicio: 0,
            temporizador: null,
            motivosPausa: new Set(),
            alExpirar: opciones.alExpirar,
            alEjecutar: opciones.alEjecutar,
            mensajeProcesando: opciones.mensajeProcesando || 'Aplicando el cambio…',
            accion: null,
            procesando: false
        });
        if (typeof opciones.alExpirar === 'function') {
            diferidosPendientes.add(notificacion);
        }
        notificacion.style.setProperty('--toast-duration', `${duracion}ms`);

        const texto = document.createElement('p');
        texto.className = 'toast__message';
        texto.textContent = String(mensaje);

        const cerrar = document.createElement('button');
        cerrar.type = 'button';
        cerrar.className = 'toast__close';
        cerrar.setAttribute('aria-label', 'Cerrar notificación');
        cerrar.textContent = '×';
        cerrar.hidden = typeof opciones.alExpirar === 'function';
        cerrar.addEventListener('click', () => cerrarNotificacion(notificacion, true));
        notificacion.appendChild(texto);

        notificacion.addEventListener('pointerenter', () => pausarCierre(notificacion, 'puntero'));
        notificacion.addEventListener('pointerleave', () => reanudarCierre(notificacion, 'puntero'));
        notificacion.addEventListener('focusin', () => pausarCierre(notificacion, 'foco'));
        notificacion.addEventListener('focusout', (evento) => {
            if (!notificacion.contains(evento.relatedTarget)) {
                reanudarCierre(notificacion, 'foco');
            }
        });

        if (opciones.accion && typeof opciones.alEjecutar === 'function') {
            const accion = document.createElement('button');
            accion.type = 'button';
            accion.className = 'toast__action';
            if (opciones.iconoAccion === 'revertir') {
                const icono = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                icono.setAttribute('viewBox', '0 0 24 24');
                icono.setAttribute('aria-hidden', 'true');
                icono.classList.add('toast__action-icon');

                const trazo = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                trazo.setAttribute('d', 'M9 14 4 9l5-5M4 9h10a6 6 0 0 1 0 12h-2');
                icono.appendChild(trazo);
                accion.appendChild(icono);
            }
            const etiquetaAccion = document.createElement('span');
            etiquetaAccion.textContent = opciones.accion;
            accion.appendChild(etiquetaAccion);
            accion.addEventListener('click', async () => {
                const estado = temporizadoresToast.get(notificacion);
                if (estado?.alExpirar) {
                    pausarCierre(notificacion, 'accion');
                    accion.disabled = true;
                    accion.setAttribute('aria-busy', 'true');
                    try {
                        const destinoFoco = await estado.alEjecutar();
                        estado.alExpirar = null;
                        estado.alEjecutar = null;
                        cerrarNotificacion(notificacion, true, destinoFoco);
                    } catch (error) {
                        mostrarNotificacion(error instanceof Error ? error.message : String(error), 'error');
                        accion.disabled = false;
                        accion.removeAttribute('aria-busy');
                        reanudarCierre(notificacion, 'accion');
                    }
                    return;
                }

                accion.disabled = true;
                accion.setAttribute('aria-busy', 'true');
                try {
                    await opciones.alEjecutar();
                    cerrarNotificacion(notificacion, true);
                } catch (error) {
                    mostrarNotificacion(error instanceof Error ? error.message : String(error), 'error');
                    accion.disabled = false;
                    accion.removeAttribute('aria-busy');
                }
            });
            temporizadoresToast.get(notificacion).accion = accion;
            notificacion.appendChild(accion);
        }

        notificacion.appendChild(cerrar);
        const progreso = document.createElement('div');
        progreso.className = 'toast__progress';
        progreso.setAttribute('aria-hidden', 'true');
        const rellenoProgreso = document.createElement('span');
        rellenoProgreso.className = 'toast__progress-fill';
        progreso.appendChild(rellenoProgreso);
        notificacion.appendChild(progreso);
        region.appendChild(notificacion);

        if ('showPopover' in region) {
            if (!region.matches(':popover-open')) region.showPopover();
        } else {
            region.classList.add('is-visible');
        }

        programarCierre(notificacion);

        if (typeof document.ariaNotify === 'function') {
            const accionDisponible = opciones.accion ? ' Acciones disponibles.' : '';
            document.ariaNotify(`${String(mensaje)}${accionDisponible}`);
        }
    }

    function animarFilaRestaurada(fila) {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        fila.classList.add('table-row-undo-enter');
        window.setTimeout(() => fila.classList.remove('table-row-undo-enter'), 450);
    }

    function encontrarControlFila(fila) {
        return fila.querySelector('button:not(:disabled), a[href], input:not(:disabled)');
    }

    window.retirarFilaConReversion = (fila) => {
        if (!(fila instanceof HTMLTableRowElement)) {
            throw new TypeError('Se requiere una fila de tabla para retirarla temporalmente.');
        }

        const tabla = fila.closest('table');
        const esDataTable = tabla
            && typeof DataTable === 'function'
            && DataTable.isDataTable(tabla);
        const instancia = esDataTable ? new DataTable.Api(tabla) : null;
        const filaDataTable = instancia?.row(fila);
        const datosFila = filaDataTable?.data();
        const indiceFila = filaDataTable?.index();
        let registroRetiro = null;
        if (filaDataTable && typeof indiceFila === 'number') {
            const configInicial = instancia.settings()[0];
            const posicionVista = configInicial?.displayMaster?.indexOf(indiceFila);
            const claveDe = (datos) => {
                try { return JSON.stringify(datos); } catch { return String(datos); }
            };
            if (typeof posicionVista === 'number' && posicionVista >= 0) {
                const clavesSiguientes = [];
                for (let d = 1; d <= 3 && posicionVista + d < configInicial.displayMaster.length; d++) {
                    clavesSiguientes.push(claveDe(configInicial.data[configInicial.displayMaster[posicionVista + d]]?.data));
                }
                registroRetiro = {
                    clavesSiguientes,
                    clavePrevia: posicionVista > 0
                        ? claveDe(configInicial.data[configInicial.displayMaster[posicionVista - 1]]?.data)
                        : null
                };
            }
        }
        const paginaOriginal = instancia?.page.info().page;
        let paginaTrasRetiro = paginaOriginal;
        const padre = fila.parentElement;
        const siguiente = fila.nextSibling;

        if (instancia && typeof datosFila === 'undefined') {
            throw new Error('No se pudieron guardar los datos de la fila para revertirla.');
        }

        if (filaDataTable) {
            filaDataTable.remove().draw(false);
            paginaTrasRetiro = instancia.page.info().page;
        } else {
            if (!padre) throw new Error('La fila ya no pertenece a una tabla.');
            fila.remove();
        }

        let restaurada = false;
        return () => {
            if (restaurada) return null;
            restaurada = true;

            if (filaDataTable) {
                const filaAgregada = instancia.row.add(datosFila);

                // Reposicionar filas sin ordenamiento
                const configuracion = instancia.settings()[0];
                if (
                    configuracion
                    && !configuracion.features.ordering
                    && typeof indiceFila === 'number'
                    && Array.isArray(configuracion.displayMaster)
                ) {
                    const indiceNuevo = filaAgregada.index();
                    const posicionActual = configuracion.displayMaster.indexOf(indiceNuevo);
                    if (posicionActual !== -1) {
                        const claveDe = (datos) => {
                            try { return JSON.stringify(datos); } catch { return String(datos); }
                        };
                        const buscarPosicionPorClave = (clave) => {
                            for (let p = 0; p < configuracion.displayMaster.length; p++) {
                                if (claveDe(configuracion.data[configuracion.displayMaster[p]]?.data) === clave) return p;
                            }
                            return -1;
                        };
                        let destino = -1;
                        if (registroRetiro) {
                            for (const claveVecina of registroRetiro.clavesSiguientes) {
                                const posVecina = buscarPosicionPorClave(claveVecina);
                                if (posVecina !== -1) { destino = posVecina; break; }
                            }
                            if (destino === -1 && registroRetiro.clavePrevia) {
                                const posPrevia = buscarPosicionPorClave(registroRetiro.clavePrevia);
                                if (posPrevia !== -1) destino = posPrevia + 1;
                            }
                        }
                        configuracion.displayMaster.splice(posicionActual, 1);
                        configuracion.displayMaster.splice(
                            destino === -1 ? configuracion.displayMaster.length : Math.min(destino, configuracion.displayMaster.length),
                            0,
                            indiceNuevo
                        );
                    }
                }
                instancia.draw(false);

                if (
                    paginaOriginal !== paginaTrasRetiro
                    && instancia.page.info().page === paginaTrasRetiro
                ) {
                    instancia.page(paginaOriginal).draw(false);
                }
                const nodo = filaAgregada.node();
                if (!nodo?.isConnected) return null;
                animarFilaRestaurada(nodo);
                return encontrarControlFila(nodo);
            }

            padre.insertBefore(fila, siguiente?.parentNode === padre ? siguiente : null);
            animarFilaRestaurada(fila);
            return encontrarControlFila(fila);
        };
    };

    function recuperarPausas() {
        region?.querySelectorAll('.toast').forEach((notificacion) => {
            const estado = temporizadoresToast.get(notificacion);
            if (!estado) return;
            if (estado.motivosPausa.has('documento')) reanudarCierre(notificacion, 'documento');
            if (estado.motivosPausa.has('puntero') && !notificacion.matches(':hover')) reanudarCierre(notificacion, 'puntero');
            if (estado.motivosPausa.has('foco') && !notificacion.contains(document.activeElement)) reanudarCierre(notificacion, 'foco');
        });
    }

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) recuperarPausas();
    });

    window.addEventListener('focus', recuperarPausas);

    // Salida de página: confirmar eliminaciones diferidas pendientes
    window.addEventListener('pagehide', () => {
        diferidosPendientes.forEach((notificacion) => {
            const estado = temporizadoresToast.get(notificacion);
            if (!estado || estado.procesando || typeof estado.alExpirar !== 'function') return;
            const alExpirar = estado.alExpirar;
            estado.alExpirar = null;
            estado.alEjecutar = null;
            void alExpirar();
        });
        diferidosPendientes.clear();
    });

    window.mostrarNotificacion = (mensaje, tipo = 'success', opciones = {}) => {
        const dialogoAbierto = document.querySelector('dialog:modal');
        if (dialogoAbierto) {
            let feedback = dialogoAbierto.querySelector('[data-modal-feedback]');
            if (!feedback) {
                feedback = document.createElement('p');
                feedback.className = 'modal-feedback';
                feedback.dataset.modalFeedback = '';
                feedback.setAttribute('role', tipo === 'error' ? 'alert' : 'status');
                const formulario = dialogoAbierto.querySelector('form');
                (formulario || dialogoAbierto).prepend(feedback);
            }
            feedback.textContent = String(mensaje);
            feedback.setAttribute('role', tipo === 'error' ? 'alert' : 'status');
            return;
        }

        mostrarToast(mensaje, tipo === 'error' ? 'error' : 'success', opciones);
    };

    window.confirmarAccion = (mensaje, opciones = {}) => {
        if (!dialog || dialog.open || typeof resolverConfirmacion === 'function') {
            return Promise.resolve(false);
        }

        tituloConfirmacion.textContent = opciones.titulo || 'Confirmar acción';
        mensajeConfirmacion.textContent = mensaje;
        textoBotonConfirmar.textContent = opciones.confirmar || 'Confirmar';

        const confirmacionDiferida = Promise.withResolvers();
        resolverConfirmacion = confirmacionDiferida.resolve;
        try {
            dialog.showModal();
        } catch (error) {
            resolverConfirmacion = null;
            confirmacionDiferida.reject(error);
        }
        return confirmacionDiferida.promise;
    };

    dialog?.addEventListener('close', () => {
        const confirmar = dialog.returnValue === 'confirm';
        dialog.returnValue = '';
        resolverConfirmacion?.(confirmar);
        resolverConfirmacion = null;
    });
});
