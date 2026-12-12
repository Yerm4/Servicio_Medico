document.addEventListener('DOMContentLoaded', () => {
    const cuerpoTabla = document.getElementById('cuerpoTablaUsuarios');
    const modalActualizar = document.getElementById('modalActualizarUsuario');
    const modalDetallesUsuario = document.getElementById('modalDetallesUsuario');
    const editNucleoField = document.getElementById('edit_nucleo');
    const editPnfField = document.getElementById('edit_pnf');
    const formActualizar = document.getElementById('formActualizarUsuario');
    const signupForm = document.getElementById('registroUsuarioForm');
    const selectNucleoRegistro = document.getElementById('nucleo_id');
    const selectPnfRegistro = document.getElementById('pnf_id');
    let tablaUsuarios = null;
    let snapshotEdicionUsuario = null;
    const creacionesPendientesUsuario = new Set();
    const cambiosPendientesEstado = new Map();

    function aplicarCambiosPendientesEstado() {
        if (!tablaUsuarios) return;

        tablaUsuarios.rows({ page: 'current' }).every(function () {
            const usuario = this.data();
            const cambio = cambiosPendientesEstado.get(String(usuario.cedula));
            const fila = this.node();
            if (!fila) return;

            if (!cambio) {
                if (fila.classList.contains('is-pending-status')) {
                    fila.classList.remove('is-pending-status');
                    fila.querySelectorAll('button:disabled').forEach((boton) => {
                        boton.disabled = false;
                    });
                    if (fila.cells[4]) {
                        fila.cells[4].innerHTML = Number(usuario.activo) === 1
                            ? '<span class="user-status user-status--active">Activo</span>'
                            : '<span class="user-status user-status--inactive">Inactivo</span>';
                    }
                }
                return;
            }

            fila.classList.add('is-pending-status');
            if (fila.cells[4]) {
                fila.cells[4].innerHTML = cambio.activo === 1
                    ? '<span class="user-status user-status--active">Activo</span>'
                    : '<span class="user-status user-status--inactive">Inactivo</span>';
            }
            fila.querySelectorAll('button').forEach((boton) => {
                boton.disabled = true;
            });
        });
    }

    if (cuerpoTabla && typeof DataTable === 'function') {
        tablaUsuarios = new DataTable('#tablaRegistros', {
            processing: true,
            serverSide: true,
            searchDelay: 300,
            ajax: {
                url: 'api/users/listado',
                type: 'GET',
                dataSrc: 'data'
            },
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            searching: true,
            order: [[0, 'desc']],
            language: {
                processing: 'Procesando...',
                search: '',
                searchPlaceholder: 'Buscar por cédula o nombre completo…',
                lengthMenu: '_MENU_ por página',
                info: '_START_-_END_ de _TOTAL_',
                infoEmpty: 'Sin resultados',
                zeroRecords: 'Sin resultados',
                emptyTable: 'No hay datos disponibles',
                paginate: {
                    first: 'Primero',
                    previous: 'Anterior',
                    next: 'Siguiente',
                    last: 'Último'
                }
            },
            columns: [
                {
                    data: 'cedula',
                    name: 'cedula',
                    className: 'ci-column',
                    render: (value, type) => type === 'display'
                        ? `<span class="ci-value">${escaparHtml(formatearCedula(value))}</span>`
                        : value
                },
                { data: 'nombre', name: 'nombre', render: (value) => escaparHtml(value) },
                { data: 'apellido', name: 'apellido', render: (value) => escaparHtml(value) },
                { data: 'nombre_tipo', name: 'nombre_tipo', render: (value, type, row) => escaparHtml(value || row.tipo || '') },
                {
                    data: 'activo',
                    name: 'activo',
                    render: (value) => Number(value) === 1
                        ? '<span class="user-status user-status--active">Activo</span>'
                        : '<span class="user-status user-status--inactive">Inactivo</span>'
                },
                {
                    data: 'cedula',
                    name: 'acciones',
                    orderable: false,
                    searchable: false,
                    render: (value, type, row) => {
                        if (type !== 'display') return value;
                        if (row.__pendiente) return `<div class="acciones-flex"><button type="button" class="form-card__button btn-accion-tabla" title="Ver usuario" aria-label="Ver usuario" disabled>${SVG_DETALLES}</button><button type="button" class="form-card__button btn-accion-tabla" title="Editar usuario" aria-label="Editar usuario" disabled>${SVG_EDITAR}</button><button type="button" class="form-card__button form-card__button--danger btn-accion-tabla" title="Desactivar usuario" aria-label="Desactivar usuario" disabled>${SVG_DESACTIVAR}</button></div>`;
                        if (Number(row.activo) !== 1) {
                            return `<div class="acciones-flex"><button class="reactivar-usuario form-card__button btn-activar-usuario btn-accion-tabla" title="Reactivar usuario" aria-label="Reactivar usuario con cédula ${escaparHtml(value)}" data-id="${escaparHtml(value)}">${SVG_ACTIVAR}</button></div>`;
                        }
                        return `<div class="acciones-flex"><button class="consultar-usuario form-card__button btn-accion-tabla" title="Ver usuario" aria-label="Ver usuario con cédula ${escaparHtml(value)}" data-id="${escaparHtml(value)}">${SVG_DETALLES}</button><button class="editar-usuario form-card__button btn-accion-tabla" title="Editar usuario" aria-label="Editar usuario con cédula ${escaparHtml(value)}" data-id="${escaparHtml(value)}">${SVG_EDITAR}</button><button class="eliminar-usuario form-card__button form-card__button--danger btn-accion-tabla" title="Desactivar usuario" aria-label="Desactivar usuario con cédula ${escaparHtml(value)}" data-id="${escaparHtml(value)}">${SVG_DESACTIVAR}</button></div>`;
                    }
                }
            ]
        });

        tablaUsuarios.on('draw', aplicarCambiosPendientesEstado);
        configurarEtiquetaBusquedaDataTable(tablaUsuarios, 'Buscar usuarios');
        const buscadorCaja = document.querySelector('.buscador-caja');
        const buscador = tablaUsuarios.table().container().querySelector('.dt-search');
        if (buscadorCaja && buscador) {
            buscadorCaja.appendChild(buscador);
            const buscadorInput = buscador.querySelector('input');
            if (buscadorInput) {
                buscadorInput.placeholder = 'Buscar por cédula o nombre completo…';
                formatearCedulaBusqueda(buscadorInput);
                agregarBotonLimpiarBusqueda(buscadorInput);
                registrarAtajoBusqueda(buscadorInput);
            }
        }

    }

    const SVG_EDITAR = `<svg style="pointer-events:none" width="24" height="24" viewBox="0 0 24 24" fill="none"><path fill-rule="evenodd" clip-rule="evenodd" d="M15.9087 3.87352C16.4681 3.31421 17.2266 3 18.0176 3C18.4093 3 18.7971 3.07714 19.1589 3.22702C19.5208 3.3769 19.8495 3.59658 20.1265 3.87352C20.4034 4.15046 20.6231 4.47924 20.773 4.84108C20.9229 5.20292 21 5.59074 21 5.98239C21 6.37404 20.9229 6.76186 20.773 7.1237C20.6231 7.48554 20.4034 7.81432 20.1265 8.09126L19.0231 9.19466C18.6326 9.58519 17.9994 9.58519 17.6089 9.19467L14.8053 6.39114C14.4148 6.00062 14.4148 5.36745 14.8053 4.97693L15.9087 3.87352ZM13.3911 7.80536C13.0006 7.41483 12.3674 7.41483 11.9769 7.80536L5.01084 14.7714C4.37004 15.4122 3.91545 16.2151 3.69566 17.0943L3.02986 19.7575C2.94467 20.0982 3.04452 20.4587 3.2929 20.7071C3.54128 20.9555 3.90177 21.0553 4.24254 20.9701L6.90572 20.3043C7.78488 20.0846 8.58778 19.63 9.22857 18.9892L16.1946 12.0231C16.5852 11.6326 16.5852 10.9994 16.1946 10.6089L13.3911 7.80536Z" fill="currentColor"/><path fill-rule="evenodd" clip-rule="evenodd" d="M12 20C12 19.4477 12.4477 19 13 19L20 19C20.5523 19 21 19.4477 21 20C21 20.5523 20.5523 21 20 21L13 21C12.4477 21 12 20.5523 12 20Z" fill="currentColor"/></svg>`;
    const SVG_DETALLES = `<svg style="pointer-events:none" width="24" height="24" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="13" r="2" stroke="currentColor" stroke-linejoin="round"/><path d="M12 7.5C7.69517 7.5 4.47617 11.0833 3.39473 12.4653C3.14595 12.7832 3.14595 13.2168 3.39473 13.5347C4.47617 14.9167 7.69517 18.5 12 18.5C16.3048 18.5 19.5238 14.9167 20.6053 13.5347C20.8541 13.2168 20.8541 12.7832 20.6053 12.4653C19.5238 11.0833 16.3048 7.5 12 7.5Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>`;
    const SVG_DESACTIVAR = `<svg style="pointer-events:none" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="M7.05 5.64a8.5 8.5 0 1 0 9.9 0" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><path d="M12 3v9" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>`;
    const SVG_ACTIVAR = `<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="currentColor"><path d="M7.05 5.64a8.5 8.5 0 1 0 9.9 0" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><path d="M12 3v9" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>`;

    function escaparHtml(valor) {
        return String(valor ?? '').replace(/[&<>"']/g, (caracter) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[caracter]);
    }

    async function apiFetch(url, options = {}) {
        const method = (options.method || "GET").toUpperCase();
        const headers = new Headers(options.headers || {});
        // Token CSRF
        if (!["GET", "HEAD", "OPTIONS"].includes(method)) {
            const csrfToken = document.querySelector('input[name="csrf_token"]')?.value
                || document.querySelector('meta[name="csrf-token"]')?.content
                || "";
            if (csrfToken) headers.set("X-CSRF-TOKEN", csrfToken);
        }
        const response = await fetch(url, { ...options, headers, keepalive: true });
        const result = await response.json().catch(() => null);

        if (!response.ok || !result || result.status !== "ok") {
            const errorMsg = result?.message || `${response.status}: ${response.statusText}`;
            throw new Error(errorMsg);
        }
        return result;
    }

    function calcularEdadJS(fechaNacimiento) {
        if (!fechaNacimiento?.trim()) return "No registrado";
        const [year, month, day] = fechaNacimiento.split('-').map(Number);
        if (!year || !month || !day) return "Fecha inválida";

        const actual = new Date();
        const nacimiento = new Date(year, month - 1, day);
        if (nacimiento > actual) return "Fecha inválida";

        let edad = actual.getFullYear() - nacimiento.getFullYear();
        const mes = actual.getMonth() - nacimiento.getMonth();
        if (mes < 0 || (mes === 0 && actual.getDate() < nacimiento.getDate())) {
            edad--;
        }
        return edad;
    }

    async function cargarPnfsPorNucleo(idNucleo, selectPnfElement, pnfSeleccionado = null) {
        if (!selectPnfElement) return;

        selectPnfElement.innerHTML = '<option value="">No aplica / Seleccione...</option>';
        selectPnfElement.disabled = true;

        if (!idNucleo) return;

        try {
            const result = await apiFetch(`api/nucleos/pnfs/${idNucleo}`);
            const pnfs = result.data;

            if (Array.isArray(pnfs) && pnfs.length > 0) {
                selectPnfElement.disabled = false;
                pnfs.forEach(pnf => {
                    const opt = document.createElement('option');
                    opt.value = pnf.id_pnf;
                    opt.textContent = pnf.nombre_pnf;
                    if (pnfSeleccionado && String(pnf.id_pnf) === String(pnfSeleccionado)) {
                        opt.selected = true;
                    }
                    selectPnfElement.appendChild(opt);
                });
            }
        } catch (error) {
            console.error("Error al cargar PNFs por núcleo:", error);
        }
    }

    if (cuerpoTabla) {
        cuerpoTabla.addEventListener('click', async (e) => {
            const btnEditar = e.target.closest('.editar-usuario');
            const btnConsultar = e.target.closest('.consultar-usuario');
            const btnCambiarEstado = e.target.closest('.eliminar-usuario, .reactivar-usuario');

            if (btnEditar) {
                e.preventDefault();
                const cedula = btnEditar.getAttribute('data-id');

                try {
                    const result = await apiFetch(`api/users/buscar/${cedula}`);
                    const usuario = result.data[0];

                    snapshotEdicionUsuario = {
                        cedula: usuario.cedula,
                        nombre: usuario.nombre || '',
                        apellido: usuario.apellido || '',
                        tipo: usuario.tipo,
                        fecha_nacimiento: usuario.fecha_nacimiento || '',
                        tlfprincipal: usuario.tlfprincipal || '',
                        nombre_contacto_emergencia: usuario.nombre_contacto_emergencia || '',
                        tlfemergencia: usuario.tlfemergencia || '',
                        direccion: usuario.direccion || '',
                        rol: usuario.rol,
                        nucleo_id: usuario.nucleo_id || '',
                        pnf_id: usuario.pnf_id || '',
                        sexo: usuario.sexo
                    };

                    document.getElementById('edit_cedula').value = formatearCedula(usuario.cedula);
                    document.getElementById('edit_nombre').value = usuario.nombre || '';
                    document.getElementById('edit_apellido').value = usuario.apellido || '';
                    document.getElementById('edit_tipo').value = usuario.tipo;
                    document.getElementById('edit_fecha_nacimiento').value = usuario.fecha_nacimiento || '';
                    document.getElementById('edit_tlfprincipal').value = usuario.tlfprincipal || '';
                    document.getElementById('edit_nombre_contacto_emergencia').value = usuario.nombre_contacto_emergencia || '';
                    document.getElementById('edit_tlfemergencia').value = usuario.tlfemergencia || '';
                    document.getElementById('edit_direccion').value = usuario.direccion || '';

                    const editRolField = document.getElementById('edit_rol');
                    if (editRolField && usuario.rol !== undefined) {
                        editRolField.value = usuario.rol;
                    }

                    if (editNucleoField && editPnfField) {
                        editNucleoField.value = usuario.nucleo_id || '';
                        cargarPnfsPorNucleo(usuario.nucleo_id, editPnfField, usuario.pnf_id);
                    }

                    if (usuario.sexo == 1) document.getElementById('edit_sexo_m').checked = true;
                    if (usuario.sexo == 2) document.getElementById('edit_sexo_f').checked = true;

                    modalActualizar?.showModal();
                } catch (error) {
                    console.error("Error al cargar usuario para edicion:", error);
                }
                return;
            }

            if (btnConsultar) {
                e.preventDefault();
                const cedula = btnConsultar.getAttribute('data-id');
            
                try {
                    const result = await apiFetch(`api/users/buscar/${cedula}`);
                    const usuario = result.data[0];
            
                    document.getElementById('det_usr_cedula').textContent = usuario.cedula
                        ? formatearCedula(usuario.cedula)
                        : 'N/A';
                    document.getElementById('det_usr_nombre').textContent = usuario.nombre || '';
                    document.getElementById('det_usr_apellido').textContent = usuario.apellido || '';
                    document.getElementById('det_usr_tipo').textContent = usuario.nombre_tipo || (usuario.tipo === 0 ? "Estudiante" : "Docente");
                    document.getElementById('det_usr_fecha_nacimiento').textContent = usuario.fecha_nacimiento || 'No registrada';
                    document.getElementById('det_usr_edad').textContent = calcularEdadJS(usuario.fecha_nacimiento);
                    document.getElementById('det_usr_sexo').textContent = usuario.sexo == 1 ? "Masculino" : (usuario.sexo == 2 ? "Femenino" : "No especificado");
                    document.getElementById('det_usr_tlfprincipal').textContent = usuario.tlfprincipal || 'No registrado';
                    document.getElementById('det_usr_tlfemergencia').textContent = usuario.tlfemergencia || 'No registrado';
                    document.getElementById('det_usr_contacto').textContent = usuario.nombre_contacto_emergencia || 'No registrado';
                    document.getElementById('det_usr_direccion').textContent = usuario.direccion || 'No registrada';
                    document.getElementById('det_usr_nucleo').textContent = usuario.nombre_nucleo || "No asignado";
                    document.getElementById('det_usr_pnf').textContent = usuario.nombre_pnf || "No asignado";
            
                    modalDetallesUsuario?.showModal();
                } catch (error) {
                    console.error("Error al consultar detalles:", error);
                }
                return;
            }

            if (btnCambiarEstado) {
                e.preventDefault();
                const cedulaUsuario = btnCambiarEstado.getAttribute('data-id');
                const claveUsuario = String(cedulaUsuario);
                if (cambiosPendientesEstado.has(claveUsuario)) return;
                const estaActivo = btnCambiarEstado.classList.contains('eliminar-usuario');
                const aceptado = await confirmarAccion(
                    `${estaActivo ? '¿Deseas desactivar' : '¿Deseas reactivar'} al usuario con C.I. ${formatearCedula(cedulaUsuario)}?`,
                    {
                        titulo: estaActivo ? 'Desactivar usuario' : 'Reactivar usuario',
                        confirmar: estaActivo ? 'Desactivar' : 'Reactivar',
                        peligrosa: estaActivo
                    }
                );
                if (!aceptado) return;

                const nuevoEstado = estaActivo ? 0 : 1;
                cambiosPendientesEstado.set(claveUsuario, { activo: nuevoEstado });
                aplicarCambiosPendientesEstado();
                mostrarNotificacion(
                    estaActivo ? 'Usuario desactivado con éxito.' : 'Usuario reactivado con éxito.',
                    'success',
                    {
                        accion: 'Revertir',
                        iconoAccion: 'revertir',
                        alEjecutar: async () => {
                            cambiosPendientesEstado.delete(claveUsuario);
                            tablaUsuarios?.ajax.reload(null, false);
                        },
                        alExpirar: async () => {
                            await apiFetch(`api/users/${cedulaUsuario}/estado`, {
                                method: 'PATCH',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ activo: nuevoEstado })
                            });
                            cambiosPendientesEstado.delete(claveUsuario);
                            tablaUsuarios?.ajax.reload(null, false);
                        },
                        mensajeProcesando: 'Confirmando estado…'
                    }
                );
            }
        });
    }

    if (formActualizar) {
        formActualizar.addEventListener('submit', async (e) => {
            e.preventDefault();
            const datos = Object.fromEntries(new FormData(formActualizar).entries());
            const contrasenaCambiada = !!datos.contrasena;
            if (contrasenaCambiada && datos.contrasena !== datos.contrasena_confirmar) {
                mostrarNotificacion("Las contraseñas no coinciden.", "error");
                return;
            }
            if (!contrasenaCambiada) delete datos.contrasena;
            delete datos.contrasena_confirmar;
            const revertPayload = snapshotEdicionUsuario ? { ...snapshotEdicionUsuario, csrf_token: datos.csrf_token } : null;

            try {
                await apiFetch("api/users", {
                    method: "PUT",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(datos)
                });

                await window.cerrarModalConAnimacion(modalActualizar);
                tablaUsuarios?.ajax.reload(null, false);
                mostrarNotificacion(contrasenaCambiada ? "Datos y contraseña actualizados correctamente" : "Datos del usuario actualizados correctamente", "success", revertPayload ? {
                    accion: 'Revertir',
                    iconoAccion: 'revertir',
                    mensajeProcesando: 'Revirtiendo cambio…',
                    alEjecutar: async () => {
                        await apiFetch("api/users", {
                            method: "PUT",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify(revertPayload)
                        });
                        tablaUsuarios?.ajax.reload(null, false);
                    }
                } : undefined);
            } catch (error) {
                mostrarNotificacion("Error al actualizar: " + error.message, "error");
            }
        });
    }

    if (signupForm) {
        signupForm.addEventListener("submit", async (e) => {
            e.preventDefault();
            const datos = Object.fromEntries(new FormData(signupForm).entries());

            // Alta diferida solo desde el panel admin (nunca en auto-registro público)
            if (tablaUsuarios) {
                const datosFila = {
                    cedula: (datos.cedula || '').replace(/\D/g, ''),
                    nombre: datos.nombre || '',
                    apellido: datos.apellido || '',
                    nombre_tipo: document.querySelector('#tipo option:checked')?.textContent?.trim() || '',
                    activo: 1,
                    __pendiente: true
                };
                const registroCreacion = { datos: datosFila, fila: null };
                registroCreacion.fila = tablaUsuarios.row.add(datosFila).draw(false);
                creacionesPendientesUsuario.add(registroCreacion);
                signupForm.reset();
                await window.cerrarModalConAnimacion(document.getElementById("modalRegistrarUsuario"));
                mostrarNotificacion("Usuario registrado con éxito", "success", {
                    accion: 'Revertir',
                    iconoAccion: 'revertir',
                    mensajeProcesando: 'Confirmando registro…',
                    alEjecutar: async () => {
                        creacionesPendientesUsuario.delete(registroCreacion);
                        registroCreacion.fila?.remove().draw(false);
                    },
                    alExpirar: async () => {
                        try {
                            await apiFetch("api/users", {
                                method: "POST",
                                headers: { "Content-Type": "application/json" },
                                body: JSON.stringify(datos)
                            });
                            creacionesPendientesUsuario.delete(registroCreacion);
                            tablaUsuarios.ajax.reload(null, false, () => {
                                for (const reg of creacionesPendientesUsuario) {
                                    reg.fila = tablaUsuarios.row.add(reg.datos).draw(false);
                                }
                            });
                        } catch (error) {
                            creacionesPendientesUsuario.delete(registroCreacion);
                            registroCreacion.fila?.remove().draw(false);
                            throw new Error(error.message || "No se pudo registrar el usuario.");
                        }
                    }
                });
                return;
            }

            try {
                const result = await apiFetch("api/users", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(datos)
                });

                signupForm.reset();
                await window.cerrarModalConAnimacion(document.getElementById("modalRegistrarUsuario"));
                mostrarNotificacion("¡Usuario registrado! Redireccionando…", "success");
                window.setTimeout(() => { window.location.href = result.redirect || "perfil"; }, 1000);
            } catch (error) {
                mostrarNotificacion("Error al registrar: " + error.message, "error");
            }
        });
    }

    if (editNucleoField && editPnfField) {
        editNucleoField.addEventListener("change", () => {
            cargarPnfsPorNucleo(editNucleoField.value, editPnfField);
        });
    }

    if (selectNucleoRegistro && selectPnfRegistro) {
        selectNucleoRegistro.addEventListener('change', () => {
            cargarPnfsPorNucleo(selectNucleoRegistro.value, selectPnfRegistro);
        });
    }
});

