document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("formReporteMorbilidad");
    if (!form) return;

    const status = document.getElementById("reporte_filtros_estado");
    const error = document.getElementById("reporte_filtros_error");
    const tiposContainer = document.getElementById("reporte_tipos");
    const nucleosContainer = document.getElementById("reporte_nucleos");
    const pnfsContainer = document.getElementById("reporte_pnfs");
    const fechaInicio = document.getElementById("reporte_fecha_inicio");
    const fechaFin = document.getElementById("reporte_fecha_fin");

    function showError(message) {
        error.textContent = message;
        error.hidden = false;
    }

    function clearError() {
        error.textContent = "";
        error.hidden = true;
    }

    function renderOptions(container, options, idKey, labelKey, name, checked = false) {
        container.replaceChildren();
        if (!Array.isArray(options) || options.length === 0) {
            const empty = document.createElement("p");
            empty.className = "report-filter-empty";
            empty.textContent = "No hay opciones disponibles.";
            container.appendChild(empty);
            return;
        }

        const fragment = document.createDocumentFragment();
        options.forEach((option) => {
            const inputId = `reporte_${name}_${option[idKey]}`;
            const label = document.createElement("label");
            const checkbox = document.createElement("input");
            const text = document.createElement("span");

            label.className = "report-filter-option";
            checkbox.type = "checkbox";
            checkbox.id = inputId;
            checkbox.name = `${name}[]`;
            checkbox.value = option[idKey];
            checkbox.checked = checked;
            text.textContent = option[labelKey];
            label.append(checkbox, text);
            fragment.appendChild(label);
        });
        container.appendChild(fragment);
    }

    async function loadOptions() {
        try {
            const response = await fetch("api/consultas/reporte-morbilidad/opciones", {
                headers: { Accept: "application/json" }
            });
            const result = await response.json();
            if (!response.ok || result.status !== "ok") {
                throw new Error(result.message || "No se pudieron cargar las opciones.");
            }

            renderOptions(tiposContainer, result.data.tipos, "id_tipo", "nombre_tipo", "tipos", true);
            renderOptions(nucleosContainer, result.data.nucleos, "id_nucleo", "nombre_nucleo", "nucleos");
            renderOptions(pnfsContainer, result.data.pnfs, "id_pnf", "nombre_pnf", "pnfs");
            status.textContent = "Filtros opcionales disponibles.";
        } catch (loadError) {
            status.textContent = "";
            showError(loadError.message || "No se pudieron cargar los filtros. Recarga la página e inténtalo de nuevo.");
        }
    }

    fechaInicio.addEventListener("change", () => {
        fechaFin.min = fechaInicio.value;
    });

    form.addEventListener("submit", (event) => {
        clearError();
        if (fechaInicio.value && fechaFin.value && fechaInicio.value > fechaFin.value) {
            event.preventDefault();
            showError("La fecha de inicio no puede ser posterior a la fecha de fin.");
            fechaInicio.focus();
            return;
        }

        status.textContent = "El reporte se abrirá en una pestaña nueva.";
    });

    loadOptions();
});
