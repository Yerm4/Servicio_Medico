
function unwrapApiData(response) {
    return Array.isArray(response?.data) ? response.data : (Array.isArray(response) ? response : []);
}

function formatearCedula(valor) {
    const digitos = String(valor ?? "").replace(/\D/g, "");
    if (!digitos) return "No registrada";
    return `V-${digitos.replace(/\B(?=(\d{3})+(?!\d))/g, ".")}`;
}

// Formato Patria en vivo
function formatearCedulaEnVivo(input) {
    const aplicar = () => {
        const digitos = input.value.replace(/\D/g, "").slice(0, 8);
        input.value = digitos ? formatearCedula(digitos) : "";
    };
    input.addEventListener("blur", aplicar);
    aplicar();
}

document.querySelectorAll("#inputCedula, #cedula, #edit_cedula").forEach(formatearCedulaEnVivo);

// Formato Patria en buscadores de paciente
function formatearCedulaBusqueda(input) {
    input.addEventListener("input", () => {
        const limpio = input.value.replace(/[\s.\-]/gi, "");
        if (!/^v?\d{0,8}$/i.test(limpio)) return;
        const digitos = limpio.replace(/\D/g, "").slice(0, 8);
        if (digitos) input.value = formatearCedula(digitos);
    });
}

["paciente-search", "paciente-search-actualizar", "paciente-search-buscar"].forEach((id) => {
    const el = document.getElementById(id);
    if (el) formatearCedulaBusqueda(el);
});

function animarFilasDataTable(instancia) {
    const cuerpo = instancia.table().body();
    if (!cuerpo) return;

    const animarFilas = () => {
        const filas = Array.from(cuerpo.querySelectorAll("tr"));
        filas.forEach((fila) => fila.classList.remove("datatable-row-enter"));
        if (filas.length === 0) return;

        cuerpo.getBoundingClientRect();
        filas.forEach((fila) => fila.classList.add("datatable-row-enter"));
    };

    instancia.on("draw", animarFilas);
    animarFilas();
}

function configurarEtiquetaBusquedaDataTable(instancia, etiqueta) {
    const input = instancia.table().container().querySelector(".dt-search input");
    if (input) input.setAttribute("aria-label", etiqueta);
    animarFilasDataTable(instancia);
}

// Búsqueda en tablas
function agregarBotonLimpiarBusqueda(input) {
    const buscador = input.closest(".dt-search");
    if (!buscador || buscador.querySelector(".dt-search-clear")) return;
    buscador.classList.add("dt-search-wrap");
    const boton = document.createElement("button");
    boton.type = "button";
    boton.className = "dt-search-clear";
    boton.textContent = "×";
    boton.setAttribute("aria-label", "Limpiar búsqueda");
    boton.tabIndex = -1;
    boton.addEventListener("click", () => {
        input.value = "";
        input.dispatchEvent(new Event("input", { bubbles: true }));
        input.focus();
    });
    buscador.appendChild(boton);
}

function registrarAtajoBusqueda(input) {
    document.addEventListener("keydown", (evento) => {
        if (evento.key !== "/" || evento.metaKey || evento.ctrlKey || evento.altKey) return;
        const activo = document.activeElement;
        if (activo && (activo.tagName === "INPUT" || activo.tagName === "TEXTAREA" || activo.tagName === "SELECT" || activo.isContentEditable)) return;
        evento.preventDefault();
        input.focus();
        input.select();
    });
}

// Lista de selección
function crearItemLista(texto, nombreInput, valorInput, codigo = null) {
    const li = document.createElement("li");
    li.className = "item-lista";

    const spanText = document.createElement("span");
    if (codigo) {
        const cod = document.createElement("strong");
        cod.className = "diagnostico-codigo";
        cod.textContent = codigo;
        spanText.append(cod, texto.slice(codigo.length));
    } else {
        spanText.textContent = texto;
    }
    li.appendChild(spanText);

    const hiddenInput = document.createElement("input");
    hiddenInput.type = "hidden";
    hiddenInput.name = nombreInput;
    hiddenInput.value = valorInput;
    li.appendChild(hiddenInput);

    const btnRemove = document.createElement("button");
    btnRemove.type = "button";
    btnRemove.textContent = "✖";
    btnRemove.className = "item-lista__quitar";
    btnRemove.addEventListener("click", () => li.remove());
    li.appendChild(btnRemove);

    return li;
}

// Gestión de síntomas
const btnAddSintoma = document.getElementById("btn-add-sintoma");
const sintomaInput = document.getElementById("sintoma-input");
const sintomasLista = document.getElementById("sintomas-lista");

if (btnAddSintoma && sintomaInput && sintomasLista) {
    btnAddSintoma.addEventListener("click", () => {
        const value = sintomaInput.value.trim();
        if (value === "") return;

        sintomasLista.appendChild(crearItemLista(value, "sintomas[]", value));
        sintomaInput.value = "";
    });

    sintomaInput.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
            e.preventDefault();
            if (e.isComposing || e.keyCode === 229) return;
            btnAddSintoma.click();
        }
    });
}

// Búsqueda de diagnósticos
const diagnosticoSearch = document.getElementById("diagnostico-search");
const sugerenciasBox = document.getElementById("diagnosticos-sugerencias");
const diagnosticosSeleccionados = document.getElementById("diagnosticos-seleccionados");

if (diagnosticoSearch && sugerenciasBox && diagnosticosSeleccionados) {
    let timeout = null;

    diagnosticoSearch.addEventListener("input", () => {
        clearTimeout(timeout);
        const query = diagnosticoSearch.value.trim();

        if (query.length < 2) {
            sugerenciasBox.replaceChildren();
            sugerenciasBox.style.display = "none";
            return;
        }

        timeout = setTimeout(() => {
            fetch(`api/consultas/patologias?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    data = unwrapApiData(data);
                    sugerenciasBox.replaceChildren();
                    if (data.length > 0) {
                        data.forEach(item => {
                            const div = document.createElement("div");
                            div.className = "sugerencia-item";
                            div.style.cursor = "pointer";
                            const cod = document.createElement("strong"); cod.className = "diagnostico-codigo"; cod.textContent = item.codigo_icd; div.append(cod, ` - ${item.patologia}`);
                            
                            div.addEventListener("mousedown", () => {
                                addDiagnosticoSeleccionado(item.codigo_icd, item.patologia);
                                sugerenciasBox.replaceChildren();
                                sugerenciasBox.style.display = "none";
                                diagnosticoSearch.value = "";
                            });
                            sugerenciasBox.appendChild(div);
                        });
                        sugerenciasBox.style.display = "block";
                    } else {
                        const div = document.createElement("div");
                        div.className = "sugerencia-item-empty";
                        div.textContent = "No se encontraron patologías";
                        sugerenciasBox.appendChild(div);
                        sugerenciasBox.style.display = "block";
                    }
                })
                .catch(err => {
                    console.error("Error fetching pathologies:", err);
                });
        }, 300);
    });

    document.addEventListener("click", (e) => {
        if (e.target !== diagnosticoSearch && e.target !== sugerenciasBox) {
            sugerenciasBox.style.display = "none";
        }
    });

    function addDiagnosticoSeleccionado(code, name) {
        const existingInput = diagnosticosSeleccionados.querySelector(`input[value="${code}"]`);
        if (existingInput) return;

        diagnosticosSeleccionados.appendChild(crearItemLista(`${code} - ${name}`, "diagnosticos[]", code, code));
    }
}

function addCondicionToSelectedList(listId, id, name) {
    const list = document.getElementById(listId);
    if (!list) return;
    const existingInput = list.querySelector(`input[value="${id}"]`);
    if (existingInput) return;

    list.appendChild(crearItemLista(name, "condiciones[]", id));
}

function cargarCondicionesPaciente(cedula, listId, infoDivId = null) {
    const list = listId ? document.getElementById(listId) : null;
    if (list) list.replaceChildren();

    const infoDiv = infoDivId ? document.getElementById(infoDivId) : null;
    if (infoDiv) {
        infoDiv.innerHTML = "Cargando condiciones crónicas...";
        infoDiv.style.display = "block";
    }

    if (!cedula) {
        if (infoDiv) infoDiv.style.display = "none";
        return;
    }

    return fetch(`api/condiciones/paciente/${encodeURIComponent(cedula)}`)
        .then(res => res.json())
        .then(data => {
            data = unwrapApiData(data);
            if (data.length > 0) {
                const names = data.map(item => item.condicion).join(", ");
                if (infoDiv) {
                    infoDiv.innerHTML = `<strong>Condiciones Crónicas:</strong> ${names}`;
                    infoDiv.style.display = "block";
                }
                if (list) {
                    data.forEach(item => {
                        addCondicionToSelectedList(listId, item.id, item.condicion);
                    });
                }
            } else {
                if (infoDiv) {
                    infoDiv.innerHTML = `<strong>Condiciones Crónicas:</strong> Ninguna`;
                    infoDiv.style.display = "block";
                }
            }
        })
        .catch(err => {
            console.error("Error loading patient conditions:", err);
            if (infoDiv) infoDiv.style.display = "none";
        });
}

function setupCondicionesAutocomplete(inputId, suggestionsId, listId) {
    const searchInput = document.getElementById(inputId);
    const suggestionsBox = document.getElementById(suggestionsId);
    if (!searchInput || !suggestionsBox) return;

    let timeout = null;

    searchInput.addEventListener("input", () => {
        clearTimeout(timeout);
        const query = searchInput.value.trim();

        if (query.length < 2) {
            suggestionsBox.replaceChildren();
            suggestionsBox.style.display = "none";
            return;
        }

        timeout = setTimeout(() => {
            fetch(`api/condiciones/buscar?q=${encodeURIComponent(query)}`)
                .then(res => res.json())
                .then(data => {
                    data = unwrapApiData(data);
                    suggestionsBox.replaceChildren();
                    if (data.length > 0) {
                        data.forEach(item => {
                            const div = document.createElement("div");
                            div.className = "sugerencia-item";
                            div.style.cursor = "pointer";
                            div.textContent = item.condicion;
                            div.addEventListener("mousedown", () => {
                                addCondicionToSelectedList(listId, item.id, item.condicion);
                                suggestionsBox.replaceChildren();
                                suggestionsBox.style.display = "none";
                                searchInput.value = "";
                            });
                            suggestionsBox.appendChild(div);
                        });
                        suggestionsBox.style.display = "block";
                    } else {
                        const div = document.createElement("div");
                        div.className = "sugerencia-item-empty";
                        div.textContent = "No se encontraron condiciones";
                        suggestionsBox.appendChild(div);
                        suggestionsBox.style.display = "block";
                    }
                });
        }, 300);
    });

    document.addEventListener("click", (e) => {
        if (e.target !== searchInput && e.target !== suggestionsBox) {
            suggestionsBox.style.display = "none";
        }
    });
}

// Autocomplete de pacientes
function setupPatientAutocomplete(inputId, suggestionsId, hiddenId, onSelectCallback) {
    const searchInput = document.getElementById(inputId);
    const suggestionsBox = document.getElementById(suggestionsId);
    const hiddenInput = document.getElementById(hiddenId);

    if (!searchInput || !suggestionsBox || !hiddenInput) return;

    let timeout = null;
    let justSelected = false;

    const clearIfSelected = () => {
        if (justSelected) {
            justSelected = false;
            return;
        }
        if (hiddenInput.value !== "") {
            searchInput.value = "";
            hiddenInput.value = "";
            if (onSelectCallback) onSelectCallback(null);
        }
    };

    searchInput.addEventListener("focus", clearIfSelected);
    searchInput.addEventListener("click", clearIfSelected);

    searchInput.addEventListener("input", () => {
        hiddenInput.value = "";
        if (onSelectCallback) onSelectCallback(null);
        clearTimeout(timeout);
        const query = searchInput.value.trim();

        if (query.length < 2) {
            suggestionsBox.replaceChildren();
            suggestionsBox.style.display = "none";
            return;
        }

        timeout = setTimeout(() => {
            fetch(`api/consultas/pacientes?q=${encodeURIComponent(query)}`)
                .then(res => res.json())
                .then(data => {
                    data = unwrapApiData(data);
                    suggestionsBox.replaceChildren();
                    if (data.length > 0) {
                        data.forEach(item => {
                            const div = document.createElement("div");
                            div.className = "sugerencia-item";
                            div.style.cursor = "pointer";
                            div.textContent = `${formatearCedula(item.cedula)} - ${item.nombre} ${item.apellido}`;
                            div.addEventListener("mousedown", () => {
                                justSelected = true;
                                hiddenInput.value = item.cedula;
                                searchInput.value = `${formatearCedula(item.cedula)} - ${item.nombre} ${item.apellido}`;
                                suggestionsBox.replaceChildren();
                                suggestionsBox.style.display = "none";
                                if (onSelectCallback) onSelectCallback(item.cedula);
                            });
                            suggestionsBox.appendChild(div);
                        });
                        suggestionsBox.style.display = "block";
                    } else {
                        const div = document.createElement("div");
                        div.className = "sugerencia-item-empty";
                        if (inputId === "paciente-search") {
                            div.innerHTML = `No se encontraron pacientes. <a href="#" id="crear-paciente-link" style="color: var(--color-blue, #33f); text-decoration: underline; font-weight: bold; cursor: pointer; margin-left: 5px;">¿Crear usuario?</a>`;
                            suggestionsBox.appendChild(div);
                            const link = div.querySelector("#crear-paciente-link");
                            if (link) {
                                link.addEventListener("mousedown", async (e) => {
                                    e.preventDefault();
                                    e.stopPropagation();
                                    
                                    const typedVal = searchInput.value.trim();
                                    const cedulaInput = document.getElementById("cedula");
                                    const nombreInput = document.getElementById("nombre");
                                    
                                    if (cedulaInput) cedulaInput.value = "";
                                    if (nombreInput) nombreInput.value = "";
                                    
                                    if (/^\d+$/.test(typedVal)) {
                                        if (cedulaInput) cedulaInput.value = typedVal;
                                    } else {
                                        if (nombreInput) nombreInput.value = typedVal;
                                    }
                                    
                                    const currentModal = document.getElementById("modalRegistrarConsulta");
                                    await window.cerrarModalConAnimacion(currentModal);
                                    
                                    const registerModal = document.getElementById("modalRegistrarUsuario");
                                    if (registerModal && !registerModal.open) registerModal.showModal();
                                    
                                    suggestionsBox.replaceChildren();
                                    suggestionsBox.style.display = "none";
                                });
                            }
                        } else {
                            div.textContent = "No se encontraron pacientes";
                            suggestionsBox.appendChild(div);
                        }
                        suggestionsBox.style.display = "block";
                    }
                });
        }, 300);
    });

    searchInput.addEventListener("blur", () => {
        setTimeout(() => {
            if (hiddenInput.value === "") {
                searchInput.value = "";
            }
        }, 200);
    });

    document.addEventListener("click", (e) => {
        if (e.target !== searchInput && e.target !== suggestionsBox) {
            suggestionsBox.style.display = "none";
        }
    });
}

// Registro de consultas
setupPatientAutocomplete("paciente-search", "pacientes-sugerencias", "cedula_paciente", (cedula) => {
    const condSearch = document.getElementById("condicion-search");
    const motivo = document.getElementById("motivo_de_visita");
    const obs = document.getElementById("observaciones");
    const med = document.getElementById("medicamento_suministrado");
    const sintomaInput = document.getElementById("sintoma-input");
    const btnAddSintoma = document.getElementById("btn-add-sintoma");
    const diagSearch = document.getElementById("diagnostico-search");
    const submitBtn = document.getElementById("btn-registrar-consulta-submit");

    const inputsToLock = [condSearch, motivo, obs, med, sintomaInput, btnAddSintoma, diagSearch, submitBtn];
    
    if (cedula) {
        inputsToLock.forEach(input => {
            if (input) input.disabled = false;
        });
        cargarCondicionesPaciente(cedula, "condiciones-seleccionadas");
    } else {
        inputsToLock.forEach(input => {
            if (input) input.disabled = true;
        });
        
        const condList = document.getElementById("condiciones-seleccionadas");
        if (condList) condList.replaceChildren();
        
        const sintomasLista = document.getElementById("sintomas-lista");
        if (sintomasLista) sintomasLista.replaceChildren();
        
        const diagsLista = document.getElementById("diagnosticos-seleccionados");
        if (diagsLista) diagsLista.replaceChildren();
        
        if (motivo) motivo.value = "";
        if (obs) obs.value = "";
        if (med) med.value = "";
        if (sintomaInput) sintomaInput.value = "";
        if (diagSearch) diagSearch.value = "";
    }
});
setupCondicionesAutocomplete("condicion-search", "condiciones-sugerencias", "condiciones-seleccionadas");

const registrarForm = document.querySelector("#modalRegistrarConsulta form");
if (registrarForm) {
    registrarForm.addEventListener("reset", () => {
        const condSearch = document.getElementById("condicion-search");
        const motivo = document.getElementById("motivo_de_visita");
        const obs = document.getElementById("observaciones");
        const med = document.getElementById("medicamento_suministrado");
        const sintomaInput = document.getElementById("sintoma-input");
        const btnAddSintoma = document.getElementById("btn-add-sintoma");
        const diagSearch = document.getElementById("diagnostico-search");
        const submitBtn = document.getElementById("btn-registrar-consulta-submit");

        const inputsToLock = [condSearch, motivo, obs, med, sintomaInput, btnAddSintoma, diagSearch, submitBtn];
        
        inputsToLock.forEach(input => {
            if (input) input.disabled = true;
        });
        
        const condList = document.getElementById("condiciones-seleccionadas");
        if (condList) condList.replaceChildren();
        
        const sintomasLista = document.getElementById("sintomas-lista");
        if (sintomasLista) sintomasLista.replaceChildren();
        
        const diagsLista = document.getElementById("diagnosticos-seleccionados");
        if (diagsLista) diagsLista.replaceChildren();
    });
}

// Historial de consultas
setupPatientAutocomplete("paciente-search-buscar", "pacientes-sugerencias-buscar", "cedula_paciente_buscar", (cedula) => {
    const listContainer = document.getElementById("consultas-lista-buscar");
    if (!listContainer) return;
    listContainer.replaceChildren();

    cargarCondicionesPaciente(cedula, null, "paciente-condiciones-info-buscar");

    if (!cedula) return;

    fetch(`api/consultas/paciente/${encodeURIComponent(cedula)}`)
        .then(res => res.json())
        .then(data => {
            data = unwrapApiData(data);
            if (data.length === 0) {
                listContainer.textContent = "No hay consultas registradas para este paciente.";
                return;
            }

            data.forEach(c => {
                const card = document.createElement("div");
                card.className = "form-card";
                card.style.marginTop = "10px";
                card.style.padding = "10px";
                card.style.border = "1px solid #ddd";

                let html = `<strong>Fecha:</strong> ${c.fecha_consulta}<br>`;
                html += `<strong>Médico:</strong> ${c.medico_nombre} ${c.medico_apellido} (${c.id_medico})<br>`;
                html += `<strong>Motivo:</strong> ${c.motivo_de_visita}<br>`;
                html += `<strong>Observaciones:</strong> ${c.observaciones || 'Ninguna'}<br>`;
                html += `<strong>Medicamento Suministrado:</strong> ${c.medicamento_suministrado || 'Ninguno'}<br>`;

                if (c.sintomas && c.sintomas.length > 0) {
                    html += `<strong>Síntomas:</strong> ${c.sintomas.join(', ')}<br>`;
                }
                if (c.diagnosticos && c.diagnosticos.length > 0) {
                    html += `<strong>Diagnósticos:</strong> `;
                    let diagArr = c.diagnosticos.map(d => `${d.codigo_icd_diagnostico} (${d.patologia})`);
                    html += diagArr.join(', ') + '<br>';
                }
                card.innerHTML = html;
                listContainer.appendChild(card);
            });
        });
});

// Edición de consultas
setupPatientAutocomplete("paciente-search-actualizar", "pacientes-sugerencias-actualizar", "cedula_paciente_actualizar", (cedula) => {
    const listContainer = document.getElementById("consultas-lista-actualizar");
    const editForm = document.getElementById("formulario-edicion-consulta");
    if (!listContainer) return;
    listContainer.replaceChildren();
    if (editForm) editForm.style.display = "none";

    cargarCondicionesPaciente(cedula, null, "paciente-condiciones-info-actualizar");

    if (!cedula) return;

    fetch(`api/consultas/paciente/${encodeURIComponent(cedula)}`)
        .then(res => res.json())
        .then(data => {
            data = unwrapApiData(data);
            if (data.length === 0) {
                listContainer.textContent = "No hay consultas registradas para este paciente.";
                return;
            }

            data.forEach(c => {
                const card = document.createElement("div");
                card.className = "form-card";
                card.style.marginTop = "10px";
                card.style.padding = "10px";
                card.style.border = "1px solid #ddd";

                let html = `<strong>Fecha:</strong> ${c.fecha_consulta}<br>`;
                html += `<strong>Motivo:</strong> ${c.motivo_de_visita}<br>`;
                
                const btnEdit = document.createElement("button");
                btnEdit.type = "button";
                btnEdit.className = "form-card__button";
                btnEdit.style.cursor = "pointer";
                btnEdit.style.marginTop = "8px";
                btnEdit.textContent = "Editar Consulta";
                
                btnEdit.addEventListener("click", () => {
                    loadConsultaIntoEditForm(c);
                });

                card.innerHTML = html;
                card.appendChild(btnEdit);
                listContainer.appendChild(card);
            });
        });
});

function loadConsultaIntoEditForm(c) {
    const editForm = document.getElementById("formulario-edicion-consulta");
    const editIdInput = document.getElementById("edit_id_consulta");
    const editMotivoInput = document.getElementById("edit_motivo_de_visita");
    const editObsInput = document.getElementById("edit_observaciones");
    const editMedInput = document.getElementById("edit_medicamento_suministrado");
    const editSintomasLista = document.getElementById("edit-sintomas-lista");
    const editDiagsLista = document.getElementById("edit-diagnosticos-seleccionados");
    const editCondsLista = document.getElementById("edit-condiciones-seleccionadas");

    if (!editForm) return;

    editIdInput.value = c.id;
    editMotivoInput.value = c.motivo_de_visita;
    editObsInput.value = c.observaciones;
    if (editMedInput) editMedInput.value = c.medicamento_suministrado || "";

    editSintomasLista.replaceChildren();
    editDiagsLista.replaceChildren();
    if (editCondsLista) editCondsLista.replaceChildren();

    if (c.sintomas) {
        c.sintomas.forEach(s => {
            addSintomaToEditList(s);
        });
    }

    if (c.diagnosticos) {
        c.diagnosticos.forEach(d => {
            addDiagnosticoToEditList(d.codigo_icd_diagnostico, d.patologia);
        });
    }

    window.__snapshotConsulta = {
        id_consulta: c.id,
        motivo_de_visita: c.motivo_de_visita || "",
        observaciones: c.observaciones || "",
        medicamento_suministrado: c.medicamento_suministrado || "",
        sintomas: (c.sintomas || []).slice(),
        diagnosticos: (c.diagnosticos || []).map(d => d.codigo_icd_diagnostico),
        condiciones: []
    };

    if (c.id_usuario) {
        cargarCondicionesPaciente(c.id_usuario, "edit-condiciones-seleccionadas")?.then(() => {
            window.__snapshotConsulta.condiciones = [...editCondsLista.querySelectorAll('input[name="condiciones[]"]')].map(i => i.value);
        });
    }

    editForm.style.display = "block";
}

function addSintomaToEditList(value) {
    const editSintomasLista = document.getElementById("edit-sintomas-lista");
    editSintomasLista.appendChild(crearItemLista(value, "sintomas[]", value));
}

function addDiagnosticoToEditList(code, name) {
    const editDiagsLista = document.getElementById("edit-diagnosticos-seleccionados");
    const existingInput = editDiagsLista.querySelector(`input[value="${code}"]`);
    if (existingInput) return;

    editDiagsLista.appendChild(crearItemLista(`${code} - ${name}`, "diagnosticos[]", code, code));
}

// Edición de síntomas
const btnEditAddSintoma = document.getElementById("btn-edit-add-sintoma");
const editSintomaInput = document.getElementById("edit-sintoma-input");
if (btnEditAddSintoma && editSintomaInput) {
    btnEditAddSintoma.addEventListener("click", () => {
        const val = editSintomaInput.value.trim();
        if (val !== "") {
            addSintomaToEditList(val);
            editSintomaInput.value = "";
        }
    });
    editSintomaInput.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
            e.preventDefault();
            if (e.isComposing || e.keyCode === 229) return;
            btnEditAddSintoma.click();
        }
    });
}

// Autocomplete de diagnósticos
const editDiagSearch = document.getElementById("edit-diagnostico-search");
const editDiagSugerencias = document.getElementById("edit-diagnosticos-sugerencias");
if (editDiagSearch && editDiagSugerencias) {
    let editTimeout = null;
    editDiagSearch.addEventListener("input", () => {
        clearTimeout(editTimeout);
        const query = editDiagSearch.value.trim();
        if (query.length < 2) {
            editDiagSugerencias.replaceChildren();
            editDiagSugerencias.style.display = "none";
            return;
        }
        editTimeout = setTimeout(() => {
            fetch(`api/consultas/patologias?q=${encodeURIComponent(query)}`)
                .then(res => res.json())
                .then(data => {
                    data = unwrapApiData(data);
                    editDiagSugerencias.replaceChildren();
                    if (data.length > 0) {
                        data.forEach(item => {
                            const div = document.createElement("div");
                            div.className = "sugerencia-item";
                            div.style.cursor = "pointer";
                            const cod = document.createElement("strong"); cod.className = "diagnostico-codigo"; cod.textContent = item.codigo_icd; div.append(cod, ` - ${item.patologia}`);
                            div.addEventListener("mousedown", () => {
                                addDiagnosticoToEditList(item.codigo_icd, item.patologia);
                                editDiagSugerencias.replaceChildren();
                                editDiagSugerencias.style.display = "none";
                                editDiagSearch.value = "";
                            });
                            editDiagSugerencias.appendChild(div);
                        });
                        editDiagSugerencias.style.display = "block";
                    } else {
                        const div = document.createElement("div");
                        div.className = "sugerencia-item-empty";
                        div.textContent = "No se encontraron patologías";
                        editDiagSugerencias.appendChild(div);
                        editDiagSugerencias.style.display = "block";
                    }
                });
        }, 300);
    });
    document.addEventListener("click", (e) => {
        if (e.target !== editDiagSearch && e.target !== editDiagSugerencias) {
            editDiagSugerencias.style.display = "none";
        }
    });
}

setupCondicionesAutocomplete("edit-condicion-search", "edit-condiciones-sugerencias", "edit-condiciones-seleccionadas");