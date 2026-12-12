$(document).ready(() => {

    const tablaNucleos = new DataTable('#tablaNucleos', {
        autoFill: false,
        searching: false,    
        paging: false,     
        info: false,        
        lengthChange: false,
        ordering: false,
        layout: {
            topStart: 'search',
            topEnd: null
        },
        language: {
        search: '',
        searchPlaceholder: 'Buscar núcleo…',
        zeroRecords: 'No se encontraron núcleos',
        emptyTable: 'No hay datos disponibles'
    }
});
    configurarEtiquetaBusquedaDataTable(tablaNucleos, 'Buscar núcleos');

    const tablaPnfs = new DataTable('#tablaPnfs', {
        autoFill: false,
        searching: false,    
        paging: false,     
        info: false,        
        lengthChange: false,
        ordering: false,
        layout: {
            topStart: 'search',
            topEnd: null
        },
        language: {
        search: '',
        searchPlaceholder: 'Buscar PNF…',
        zeroRecords: 'No se encontraron pnfs',
        emptyTable: 'No hay datos disponibles'
    }
    });
    configurarEtiquetaBusquedaDataTable(tablaPnfs, 'Buscar programas nacionales de formación');
    
    async function apiFetch(url, options = {}) {
        const csrfToken = $('input[name="csrf_token"]').first().val() || $('meta[name="csrf-token"]').attr('content') || '';
        const response = await fetch(url, {
            method: options.method || 'GET',
            headers: {
                'Content-Type': 'application/json; charset=utf-8',
                'X-CSRF-TOKEN': csrfToken,
                ...(options.headers || {})
            },
            body: options.data ? JSON.stringify(options.data) : undefined,
            keepalive: true
        });
        const responseJSON = await response.json().catch(() => null);
        if (!response.ok) {
            throw { status: response.status, statusText: response.statusText, responseJSON };
        }
        return responseJSON;
    }

let snapshotEdicionPnf = null;
    let snapshotEdicionNucleo = null;

    // Creaciones diferidas
    const creacionesPendientes = new Set();

    function reaplicarCreacionesPendientes() {
        for (const reg of creacionesPendientes) {
            const tbody = document.getElementById(reg.tbodyId);
            if (tbody && !reg.fila.isConnected) tbody.appendChild(reg.fila);
        }
    }

    function invalidarTabla(selector) {
        if (DataTable.isDataTable(selector)) {
            new DataTable.Api(selector).rows().invalidate('dom').draw(false);
        }
    }

    const configurarFormularioPNF = (idForm, idModal, msgExito, metodo) => {
    const $form = $(`#${idForm}`);
    if ($form.length === 0) return; 

    $form.on('submit', async function (e) {
        e.preventDefault();
        $(this).find('[data-modal-feedback]').remove();

        const datos = Object.fromEntries(new FormData(this).entries());
        const $modal = $(`#${idModal}`);

        if (metodo === 'POST') {
            const filaOptimista = document.createElement('tr');
            filaOptimista.className = 'app-table__row-body';
            filaOptimista.innerHTML = `<td>•</td><td>${escaparHtml(datos.nombre_pnf || '')}</td><td><div class="acciones-flex"><button type="button" class="form-card__button btn-accion-tabla" title="Editar PNF" aria-label="Editar PNF" disabled><svg style="pointer-events:none" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></button><button type="button" class="form-card__button form-card__button--danger btn-accion-tabla" title="Eliminar PNF" aria-label="Eliminar PNF" disabled><svg style="pointer-events:none" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2m3 0-1 13a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1L6 7M10 11v6M14 11v6"/></svg></button></div></td>`;
            document.getElementById('tabla-pnf-body')?.appendChild(filaOptimista);
            invalidarTabla('#tablaPnfs');
            const registroCreacion = { tbodyId: 'tabla-pnf-body', fila: filaOptimista };
            creacionesPendientes.add(registroCreacion);
            this.reset();
            if ($modal.length > 0) {
                await window.cerrarModalConAnimacion($modal.get(0));
            }
            mostrarNotificacion(msgExito, 'success', {
                accion: 'Revertir',
                iconoAccion: 'revertir',
                mensajeProcesando: 'Confirmando registro…',
                alEjecutar: async () => {
                    creacionesPendientes.delete(registroCreacion);
                    filaOptimista.remove();
                    invalidarTabla('#tablaPnfs');
                },
                alExpirar: async () => {
                    try {
                        const result = await apiFetch('api/pnfs', { method: 'POST', data: datos });
                        if (result.status !== 'ok') throw new Error(result.message || 'No se pudo registrar el PNF.');
                        creacionesPendientes.delete(registroCreacion);
                        await refrescarContenedor('tabla-pnf-body', false);
                        reaplicarCreacionesPendientes();
                        invalidarTabla('#tablaPnfs');
                    } catch (error) {
                        creacionesPendientes.delete(registroCreacion);
                        filaOptimista.remove();
                        invalidarTabla('#tablaPnfs');
                        throw new Error(error.responseJSON?.message || error.message || 'No se pudo registrar el PNF.');
                    }
                }
            });
            return;
        }

        try {
            const result = await apiFetch('api/pnfs', {
                method: metodo,
                data: datos
            });

            if (result.status === 'ok') {
                this.reset();

                if ($modal.length > 0) { 
                    await window.cerrarModalConAnimacion($modal.get(0));
                }
                await refrescarContenedor('tabla-pnf-body');
                const revertPnf = (metodo === 'PUT' && snapshotEdicionPnf) ? { ...snapshotEdicionPnf, csrf_token: datos.csrf_token } : null;
                mostrarNotificacion(result.message || msgExito, 'success', revertPnf ? {
                    accion: 'Revertir',
                    iconoAccion: 'revertir',
                    mensajeProcesando: 'Revirtiendo cambio…',
                    alEjecutar: async () => {
                        await apiFetch('api/pnfs', { method: 'PUT', data: revertPnf });
                        await refrescarContenedor('tabla-pnf-body');
                    }
                } : undefined);
            } else {
                mostrarErrorEnFormulario(this, result.message || "Ocurrió un error.");
            }

        } catch (error) {
            console.error("Error en PNF:", error);
            const mensajeError = error.responseJSON?.message || "Ocurrió un error al procesar el PNF.";
            mostrarErrorEnFormulario(this, mensajeError);
        }
    });
};

configurarFormularioPNF('formRegistrarPNF', 'modalRegistrarPNF', "¡PNF registrado con éxito!", 'POST');
configurarFormularioPNF('formActualizarPNF', 'modalActualizarPNF', "¡PNF actualizado con éxito!", 'PUT');

    const configurarFormularioNucleo = (idForm, idModal, msgExito, metodo) => { 
    const $form = $(`#${idForm}`);
    if ($form.length === 0) return; 

    $form.on('submit',  async function (e) {
        e.preventDefault();
        $(this).find('[data-modal-feedback]').remove();

        const datos = Object.fromEntries(new FormData(this).entries());
        const $modal = $(`#${idModal}`);

        if (metodo === 'POST') {
            const filaOptimista = document.createElement('tr');
            filaOptimista.className = 'app-table__row-body';
            filaOptimista.innerHTML = `<td>•</td><td>${escaparHtml(datos.nombre_nucleo || '')}</td><td><div class="acciones-flex"><button type="button" class="form-card__button btn-accion-tabla" title="Editar núcleo" aria-label="Editar núcleo" disabled><svg style="pointer-events:none" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></button><button type="button" class="form-card__button form-card__button--danger btn-accion-tabla" title="Eliminar núcleo" aria-label="Eliminar núcleo" disabled><svg style="pointer-events:none" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2m3 0-1 13a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1L6 7M10 11v6M14 11v6"/></svg></button></div></td>`;
            document.getElementById('cuerpoTablaNucleos')?.appendChild(filaOptimista);
            invalidarTabla('#tablaNucleos');
            const registroCreacion = { tbodyId: 'cuerpoTablaNucleos', fila: filaOptimista };
            creacionesPendientes.add(registroCreacion);
            this.reset();
            if ($modal.length > 0) {
                await window.cerrarModalConAnimacion($modal.get(0));
            }
            mostrarNotificacion(msgExito, 'success', {
                accion: 'Revertir',
                iconoAccion: 'revertir',
                mensajeProcesando: 'Confirmando registro…',
                alEjecutar: async () => {
                    creacionesPendientes.delete(registroCreacion);
                    filaOptimista.remove();
                    invalidarTabla('#tablaNucleos');
                },
                alExpirar: async () => {
                    try {
                        const result = await apiFetch('api/nucleos', { method: 'POST', data: datos });
                        if (result.status !== 'ok') throw new Error(result.message || 'No se pudo registrar el núcleo.');
                        creacionesPendientes.delete(registroCreacion);
                        await refrescarContenedor('cuerpoTablaNucleos', false);
                        reaplicarCreacionesPendientes();
                        invalidarTabla('#tablaNucleos');
                    } catch (error) {
                        creacionesPendientes.delete(registroCreacion);
                        filaOptimista.remove();
                        invalidarTabla('#tablaNucleos');
                        throw new Error(error.responseJSON?.message || error.message || 'No se pudo registrar el núcleo.');
                    }
                }
            });
            return;
        }

        try {
            const result = await apiFetch('api/nucleos', {
                method: metodo,
                data: datos
            });

            if (result.status === 'ok') {
                this.reset();

                if ($modal.length > 0) {
                    await window.cerrarModalConAnimacion($modal.get(0));
                }
                await refrescarContenedor('cuerpoTablaNucleos');
                const revertNucleo = (metodo === 'PUT' && snapshotEdicionNucleo) ? { ...snapshotEdicionNucleo, csrf_token: datos.csrf_token } : null;
                mostrarNotificacion(result.message || msgExito, 'success', revertNucleo ? {
                    accion: 'Revertir',
                    iconoAccion: 'revertir',
                    mensajeProcesando: 'Revirtiendo cambio…',
                    alEjecutar: async () => {
                        await apiFetch('api/nucleos', { method: 'PUT', data: revertNucleo });
                        await refrescarContenedor('cuerpoTablaNucleos');
                    }
                } : undefined);
            } else {
                mostrarErrorEnFormulario(this, result.message || "Ocurrio un error.")
            }
        } catch (error) {
            console.error("Error en Nucleo:", error);
            const mensajeError = error.responseJSON?.message || "Ocurrio un error al procesar el nucleo.";
            mostrarErrorEnFormulario(this, mensajeError);
        }
    });
    };
    
    configurarFormularioNucleo('formRegistrarNucleo', 'modalRegistrarNucleo', "¡Núcleo registrado con éxito!", 'POST');
    configurarFormularioNucleo('formActualizarNucleo', 'modalActualizarNucleo', "¡Núcleo actualizado con éxito!", 'PUT');

    // Eliminaciones académicas

$(document).on('click', '[name="eliminarNucleo"]', async function (e) {
    e.preventDefault();

    const $btn = $(this);
    const idNucleo = $btn.data('id');

    if (!await confirmarAccion('¿Seguro que deseas eliminar este núcleo?', {
        titulo: 'Eliminar núcleo',
        confirmar: 'Eliminar',
        peligrosa: true
    })) return;

    const fila = $btn.closest('tr')[0];
    if (!fila) return;
    const restaurarFila = window.retirarFilaConReversion(fila);
    mostrarNotificacion("¡Núcleo eliminado con éxito!", 'success', {
        accion: 'Revertir',
        iconoAccion: 'revertir',
        alEjecutar: async () => restaurarFila(),
        mensajeProcesando: 'Confirmando eliminación…',
        alExpirar: async () => {
            try {
                const result = await apiFetch(`api/nucleos/${idNucleo}`, { method: 'DELETE' });
                if (result.status !== 'ok') {
                    throw new Error(result.message || 'Error al eliminar el núcleo.');
                }
            } catch (error) {
                throw new Error(error.responseJSON?.message || error.message || 'Error al eliminar el núcleo.');
            }
        }
    });
});

$(document).on('click', '[name="eliminarPnf"]', async function (e) {
    e.preventDefault();

    const $btn = $(this);
    const idPnf = $btn.data('id');

    if (!await confirmarAccion('¿Seguro que deseas eliminar este PNF?', {
        titulo: 'Eliminar PNF',
        confirmar: 'Eliminar',
        peligrosa: true
    })) return;

    const fila = $btn.closest('tr')[0];
    if (!fila) return;
    const restaurarFila = window.retirarFilaConReversion(fila);
    mostrarNotificacion("¡PNF eliminado con éxito!", 'success', {
        accion: 'Revertir',
        iconoAccion: 'revertir',
        alEjecutar: async () => restaurarFila(),
        mensajeProcesando: 'Confirmando eliminación…',
        alExpirar: async () => {
            try {
                const result = await apiFetch(`api/pnfs/${idPnf}`, { method: 'DELETE' });
                if (result.status !== 'ok') {
                    throw new Error(result.message || 'Error al eliminar el PNF.');
                }
            } catch (error) {
                throw new Error(error.responseJSON?.message || error.message || 'Error al eliminar el PNF.');
            }
        }
    });
});

async function refrescarContenedor(idContenedor, desplazar = true) {
    try {
        const html = await $.get(window.location.href);
        const $doc = $(html);

        const $nuevoElem = $doc.find(`#${idContenedor}`);
        const $actualElem = $(`#${idContenedor}`);

        if ($nuevoElem.length && $actualElem.length) {
            $actualElem.html($nuevoElem.html());
            const $tabla = $actualElem.closest('table').length ? $actualElem.closest('table') : $actualElem;
            if (desplazar) $tabla[0]?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    } catch (err) {
        console.error(`Error al refrescar #${idContenedor}:`, err);
    }
}

    function mostrarErrorEnFormulario(formulario, mensaje) {
        mostrarNotificacion(mensaje, 'error');
    }

    $(document).on('click', '[data-modal="modalRegistrarPNF"]', function (e) {
        e.preventDefault();
        const modal = $('#modalRegistrarPNF')[0];
        if (modal) {
            modal.showModal();
        }
    });

    $(document).on('click', '[data-modal="modalRegistrarNucleo"]', function (e) {
        e.preventDefault();
        const modal = $('#modalRegistrarNucleo')[0];
        if (modal) {
            modal.showModal();
        }
    });

    $(document).on('click', '.editar-pnf', function (e) {
        e.preventDefault();
        const $btn = $(this);
        const modalEditar = $('#modalActualizarPNF')[0];

        if (modalEditar) {
            $('#edit_id_pnf').val($btn.data('id'));
            $('#edit_nombre_pnf').val($btn.data('nombre') || '');
            snapshotEdicionPnf = { id_pnf: $btn.data('id'), nombre_pnf: $btn.data('nombre') || '' };
            modalEditar.showModal();
        }
    });

    $(document).on('click', '.editar-nucleo', function (e) {
        e.preventDefault();
        const $btn = $(this);
        const modalEditar = $('#modalActualizarNucleo')[0];

        if (modalEditar) {
            $('#edit_id_nucleo').val($btn.data('id'));
            $('#edit_nombre_nucleo').val($btn.data('nombre') || '');
            snapshotEdicionNucleo = { id_nucleo: $btn.data('id'), nombre_nucleo: $btn.data('nombre') || '' };
            modalEditar.showModal();
        }
    });

    $('dialog').on('close', function () {
        $(this).find('[data-modal-feedback]').remove();
    });
    $(document).on('input', '#buscarNucleoInput', (e) => {
        tablaNucleos.search(e.target.value).draw();
    });
    $(document).on('input', '#buscarPnfInput', (e) => {
        tablaPnfs.search(e.target.value).draw();
    });
});