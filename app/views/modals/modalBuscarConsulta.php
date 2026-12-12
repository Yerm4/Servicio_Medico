<?php $modalId = 'modalBuscarConsulta'; $modalTitulo = 'Historial de consultas'; $modalClase = 'modal-crud--media'; $modalCardClase = ''; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = false; include __DIR__ . '/partials/modal-inicio.php'; ?>
        <div class="form-card__form--grid">
            <label class="form-card__label form-card__label--relative">Buscar Paciente
                <input type="text" id="paciente-search-buscar" class="form-card__input" placeholder="Escriba cédula o nombre del paciente..." autocomplete="off">
                <input type="hidden" id="cedula_paciente_buscar">
                <div id="pacientes-sugerencias-buscar" class="sugerencias-box" style="display: none;"></div>
            </label>
        </div>

        <div id="paciente-condiciones-info-buscar" class="paciente-info-box" style="display: none;"></div>

        <div id="consultas-lista-buscar" class="consultas-lista-scroll"></div>
    </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>