<?php $modalId = 'modalRegistrarConsulta'; $modalTitulo = 'Registrar consulta'; $modalClase = 'modal-crud--amplia'; $modalCardClase = ''; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = true; include __DIR__ . '/partials/modal-inicio.php'; ?>
        <form class="form-card__form--registrar-usuarios">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <div class="form-card__form--grid">    
                <label class="form-card__label form-card__label--relative">Paciente (Buscar por Cédula o Nombre)
                    <input type="text" id="paciente-search" class="form-card__input" placeholder="Escriba cédula o nombre del paciente..." autocomplete="off" required>
                    <input type="hidden" id="cedula_paciente" name="cedula_paciente">
                    <div id="pacientes-sugerencias" class="sugerencias-box" style="display: none;"></div>
                </label>

                <label class="form-card__label form-card__label--relative">Condiciones Crónicas / Permanentes del Paciente
                    <input type="text" id="condicion-search" class="form-card__input" placeholder="Buscar y añadir condición crónica (ej. Asma, Diabetes)..." autocomplete="off" disabled>
                    <div id="condiciones-sugerencias" class="sugerencias-box" style="display: none;"></div>
                    <ul id="condiciones-seleccionadas" class="lista-items-seleccionados"></ul>
                </label>

                <label for="motivo_de_visita" class="form-card__label">Motivo de la Consulta
                    <textarea class="form-card__input" id="motivo_de_visita" name="motivo_de_visita" required disabled></textarea>
                </label>

                <label for="observaciones" class="form-card__label">Observaciones
                    <textarea class="form-card__input" id="observaciones" name="observaciones" disabled></textarea>
                </label>

                <label for="medicamento_suministrado" class="form-card__label">Medicamento Suministrado
                    <input type="text" class="form-card__input" id="medicamento_suministrado" name="medicamento_suministrado" placeholder="Ej. Paracetamol 500mg" disabled>
                </label>

                <label class="form-card__label form-card__label--relative">Diagnósticos (CIE-10)
                    <input type="text" id="diagnostico-search" class="form-card__input" placeholder="Escriba código o nombre de la patología..." autocomplete="off" disabled>
                    <div id="diagnosticos-sugerencias" class="sugerencias-box" style="display: none;"></div>
                    <ul id="diagnosticos-seleccionados" class="lista-items-seleccionados"></ul>
                </label>

                <label class="form-card__label">Añadir Síntomas
                    <div class="sintomas-input-group">
                        <input type="text" id="sintoma-input" class="form-card__input" placeholder="Ej. Fiebre, Tos" disabled spellcheck="false">
                        <button type="button" id="btn-add-sintoma" class="form-card__button" disabled>Añadir</button>
                    </div>
                    <ul id="sintomas-lista" class="lista-items-seleccionados"></ul>
                </label>
            </div>

            <div class="form-card__button-grid class-margin-top-20">
                <button type="reset" class="form-card__button form-card__button--danger">Limpiar Formulario</button>
                <button type="submit" id="btn-registrar-consulta-submit" class="form-card__button" disabled>Guardar en Sistema</button>
            </div>
        </form>
    </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>