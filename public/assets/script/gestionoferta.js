$(document).ready(() => {

    const $formRegistrarOferta = $("#formRegistrarOferta");
    const $cuerpoTablaOfertas = $("#cuerpoTablaOfertas");
    const $modalRegistrarOferta = $("#modalRegistrarOferta");
    const $selectNucleoOferta = $("#id_nucleo_oferta");
    const $seleccionarTodosPnfs = $("#seleccionarTodosPnfs");

    const tablaOfertas = new DataTable('#tablaRegistrosOfertas', {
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
            searchPlaceholder: 'Buscar oferta o núcleo…',
            emptyTable: 'No hay ofertas académicas vinculadas.',
            zeroRecords: 'No se encontraron ofertas',
            emptyTable: 'No hay datos disponibles'
        },
        columnDefs: [
            {
                targets: 0,
                defaultContent: '',
                render: function (data, type) {
                    return type === 'display'
                        ? '<span style="color: #94a3b8; padding-left: 1rem;">↳</span>'
                        : data;
                }
            }
        ],
        drawCallback: function () {
            const api = this.api();
            const tbody = document.getElementById('cuerpoTablaOfertas');
            if (!tbody) return;

            tbody.querySelectorAll('tr.tr-grupo-nucleo').forEach(tr => tr.remove());

            const rows = api.rows({ page: 'current' }).nodes();
            const nucleos = api.column(0, { page: 'current' }).data().toArray();

            const conteo = {};
            nucleos.forEach(n => {
                conteo[n] = (conteo[n] || 0) + 1;
            });

            let ultimoNucleo = null;
            nucleos.forEach((nucleo, i) => {
                if (ultimoNucleo !== nucleo) {
                    const trGrupo = document.createElement('tr');
                    trGrupo.className = 'tr-grupo-nucleo';
                    const tdGrupo = document.createElement('td');
                    const nombreNucleo = document.createElement('span');
                    const cantidadPnfs = document.createElement('span');

                    tdGrupo.colSpan = 3;
                    tdGrupo.className = 'app-table__td td-grupo-nucleo';
                    nombreNucleo.textContent = String(nucleo ?? '');
                    cantidadPnfs.className = 'td-grupo-nucleo__cantidad';
                    cantidadPnfs.textContent = `(${conteo[nucleo]} programas)`;
                    tdGrupo.append(nombreNucleo, cantidadPnfs);
                    trGrupo.appendChild(tdGrupo);
                    rows[i].parentNode.insertBefore(trGrupo, rows[i]);
                    ultimoNucleo = nucleo;
                }
            });
        }
    });

    configurarEtiquetaBusquedaDataTable(tablaOfertas, 'Buscar ofertas académicas');
    $('#buscarOfertaInput').on('input', function () {
        const termino = $(this).val().trim().toLowerCase();

        $('#cuerpoTablaOfertas tr.app-table__row-body').each(function () {
            const $fila = $(this);
            const nucleo = ($fila.attr('data-nucleo') || $fila.find('td:eq(0)').text()).toLowerCase();
            const pnf = $fila.find('td:eq(1)').text().toLowerCase();
            const coincide = !termino || nucleo.includes(termino) || pnf.includes(termino);

            $fila.toggle(coincide);
        });
    });

    async function apiFetch(url, options = {}) {
        const csrfToken = $('input[name="csrf_token"]').val() || $('meta[name="csrf-token"]').attr('content') || '';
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

    function resetearCheckboxesPnf() {
        $seleccionarTodosPnfs.prop("checked", false);
        $(".pnf-checkbox").each(function () {
            const $cb = $(this);
            const $label = $cb.closest(".pnf-checkbox-label");
            $cb.prop("checked", false).prop("disabled", false);
            $label.css("opacity", "1");
            $label.find(".pnf-badge-asignado").hide();
        });
    }

    // PNFs asignados
    $selectNucleoOferta.on("change", async function () {
        const idNucleo = $(this).val();
        resetearCheckboxesPnf();
        if (!idNucleo) return;

        try {
            const resp = await apiFetch(`api/nucleos/pnfs/${encodeURIComponent(idNucleo)}`);
            const asignados = new Set((resp.data || []).map(item => String(item.id_pnf)));

            $(".pnf-checkbox").each(function () {
                const $cb = $(this);
                const $label = $cb.closest(".pnf-checkbox-label");
                if (asignados.has(String($cb.val()))) {
                    $cb.prop("checked", true).prop("disabled", true);
                    $label.css("opacity", "0.65");
                    $label.find(".pnf-badge-asignado").show();
                }
            });
        } catch (err) {
            console.error("No se pudieron cargar los PNFs del núcleo:", err);
        }
    });

    // Selección de PNFs
    $seleccionarTodosPnfs.on("change", function () {
        const marcar = $(this).is(":checked");
        $(".pnf-checkbox:not(:disabled)").prop("checked", marcar);
    });

    $(document).on("change", ".pnf-checkbox:not(:disabled)", function () {
        const totalDisponibles = $(".pnf-checkbox:not(:disabled)").length;
        const totalMarcados = $(".pnf-checkbox:not(:disabled):checked").length;
        $seleccionarTodosPnfs.prop("checked", totalDisponibles > 0 && totalDisponibles === totalMarcados);
    });

    async function actualizarTablaOfertas() {
        try {
            const response = await $.get(window.location.href);
            const $doc = $(response);
            const filasNuevas = $doc.find("#cuerpoTablaOfertas tr.app-table__row-body").toArray();

            tablaOfertas.clear();
            if (filasNuevas.length) {
                tablaOfertas.rows.add(filasNuevas);
            }
            tablaOfertas.draw();

            const $tablaObjetivo = $cuerpoTablaOfertas.closest("table");
            if ($tablaObjetivo.length) {
                $tablaObjetivo[0].scrollIntoView({ behavior: "smooth", block: "center" });
            }
        } catch (err) {
            console.error("Error al refrescar la tabla de ofertas:", err);
        }
    }

    function mostrarAlertaOferta(mensaje, tipo = "success") {
        mostrarNotificacion(mensaje, tipo);
    }

    if ($formRegistrarOferta.length) {
        $formRegistrarOferta.on("submit", async function (e) {
            e.preventDefault();

            $formRegistrarOferta.find("[data-modal-feedback]").remove();

            const formData = new FormData(this);
            const idNucleo = formData.get("id_nucleo");
            const pnfsSeleccionados = formData.getAll("id_pnf[]");

            if (!idNucleo) {
                mostrarAlertaOferta("Debe seleccionar un núcleo.", "error");
                return;
            }

            if (pnfsSeleccionados.length === 0) {
                mostrarAlertaOferta("Debe seleccionar al menos un PNF nuevo para asignar.", "error");
                return;
            }

            const datos = {
                csrf_token: formData.get("csrf_token"),
                id_nucleo: idNucleo,
                id_pnf: pnfsSeleccionados
            };

            try {
                const result = await apiFetch("api/ofertas", {
                    method: "POST",
                    data: datos
                });

                if (result.status === "ok" || result.status === "success") {
                    this.reset();
                    resetearCheckboxesPnf();
                    if ($modalRegistrarOferta.length && typeof $modalRegistrarOferta[0].close === 'function') {
                        await window.cerrarModalConAnimacion($modalRegistrarOferta[0]);
                    }

                    await actualizarTablaOfertas();
                    mostrarAlertaOferta(result.message || "Oferta académica vinculada con éxito.", "success");
                } else {
                    mostrarAlertaOferta(result.message || "Hubo un error al registrar la oferta.", "error");
                }
            } catch (error) {
                console.error("Error:", error);
                const mensajeError = error.responseJSON?.message || error.message || "Ocurrió un error en la comunicación con el servidor.";
                mostrarAlertaOferta(mensajeError, "error");
            }
        });
    }

    if ($cuerpoTablaOfertas.length) {
        $cuerpoTablaOfertas.on("submit", "form", async function (e) {
            e.preventDefault();

            if (!await confirmarAccion("¿Seguro que desea eliminar esta oferta académica?", {
                titulo: "Eliminar oferta académica",
                confirmar: "Eliminar",
                peligrosa: true
            })) return;

            const $form = $(this);
            const formData = new FormData($form[0]);
            const datos = Object.fromEntries(formData.entries());
            const fila = $form.closest("tr")[0];
            if (!fila) return;
            const restaurarFila = window.retirarFilaConReversion(fila);

            mostrarNotificacion("¡Oferta académica eliminada con éxito!", "success", {
                accion: "Revertir",
                iconoAccion: "revertir",
                alEjecutar: async () => restaurarFila(),
                mensajeProcesando: "Confirmando eliminación…",
                alExpirar: async () => {
                    try {
                        const result = await apiFetch("api/ofertas", {
                            method: "DELETE",
                            data: datos
                        });
                        if (result.status !== "ok") {
                            throw new Error(result.message || "Hubo un error al procesar la solicitud.");
                        }
                    } catch (error) {
                        throw new Error(error.responseJSON?.message || error.message || "No se pudo eliminar la oferta académica.");
                    }
                }
            });
        });
    }
});