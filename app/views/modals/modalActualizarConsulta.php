<?php $modalId = 'modalActualizarConsulta'; $modalTitulo = 'Editar consulta'; $modalClase = 'modal-crud--amplia'; $modalCardClase = ''; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = true; include __DIR__ . '/partials/modal-inicio.php'; ?>
        
        <div id="seccion-busqueda-paciente-actualizar">
            <div class="form-card__form--grid">
                <label class="form-card__label form-card__label--relative">Buscar Paciente
                    <input type="text" id="paciente-search-actualizar" class="form-card__input" placeholder="Escriba cédula o nombre del paciente..." autocomplete="off">
                    <input type="hidden" id="cedula_paciente_actualizar">
                    <div id="pacientes-sugerencias-actualizar" class="sugerencias-box" style="display: none;"></div>
                </label>
            </div>
        </div>

        <div id="paciente-condiciones-info-actualizar" class="paciente-info-box" style="display: none;"></div>

        <div id="consultas-lista-actualizar" class="consultas-lista-scroll"></div>

        <form id="formulario-edicion-consulta" class="form-card__form--registrar-usuarios formulario-edicion-seccion" style="display: none;">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" id="edit_id_consulta" name="id_consulta">

            <h4 class="section-title">Editar Detalles de la Consulta</h4>

            <div class="form-card__form--grid">
                <label class="form-card__label form-card__label--relative">Condiciones Crónicas / Permanentes del Paciente
                    <input type="text" id="edit-condicion-search" class="form-card__input" placeholder="Buscar y añadir condición crónica..." autocomplete="off">
                    <div id="edit-condiciones-sugerencias" class="sugerencias-box" style="display: none;"></div>
                    <ul id="edit-condiciones-seleccionadas" class="lista-items-seleccionados"></ul>
                </label>

                <label for="edit_motivo_de_visita" class="form-card__label">Motivo de la Consulta
                    <textarea class="form-card__input" id="edit_motivo_de_visita" name="motivo_de_visita" required></textarea>
                </label>

                <label for="edit_observaciones" class="form-card__label">Observaciones
                    <textarea class="form-card__input" id="edit_observaciones" name="observaciones"></textarea>
                </label>

                <label for="edit_medicamento_suministrado" class="form-card__label">Medicamento Suministrado
                    <input type="text" class="form-card__input" id="edit_medicamento_suministrado" name="medicamento_suministrado" placeholder="Ej. Paracetamol 500mg">
                </label>

                <label class="form-card__label form-card__label--relative">Diagnósticos (CIE-10)
                    <input type="text" id="edit-diagnostico-search" class="form-card__input" placeholder="Buscar patología..." autocomplete="off">
                    <div id="edit-diagnosticos-sugerencias" class="sugerencias-box" style="display: none;"></div>
                    <ul id="edit-diagnosticos-seleccionados" class="lista-items-seleccionados"></ul>
                </label>

                <label class="form-card__label">Síntomas
                    <div class="sintomas-input-group">
                        <input type="text" id="edit-sintoma-input" class="form-card__input" placeholder="Ej. Fiebre, Tos" spellcheck="false">
                        <button type="button" id="btn-edit-add-sintoma" class="form-card__button">Añadir</button>
                    </div>
                    <ul id="edit-sintomas-lista" class="lista-items-seleccionados"></ul>
                </label>
            </div>

            <div class="form-card__button-grid class-margin-top-20">
                <button type="submit" class="form-card__button">Guardar Cambios</button>
            </div>
        </form>
    </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>