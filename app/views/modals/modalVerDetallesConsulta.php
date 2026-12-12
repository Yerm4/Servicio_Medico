<?php $modalId = 'modalVerDetallesConsulta'; $modalTitulo = 'Detalles de la consulta'; $modalClase = 'modal-crud--media'; $modalCardClase = 'modal-detalles-ancho'; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = false; include __DIR__ . '/partials/modal-inicio.php'; ?>
        
        <div class="modal-detalles-contenedor-datos">
            <div><strong>Fecha:</strong> <span id="det_fecha"></span></div>
            <div><strong>Paciente:</strong> <span id="det_paciente"></span></div>
            <div><strong>Médico Tratante:</strong> <span id="det_medico"></span></div>
            <div><strong>Motivo de Visita:</strong> <span id="det_motivo"></span></div>
            <div><strong>Observaciones:</strong> <span id="det_observaciones"></span></div>
            <div><strong>Medicamento Suministrado:</strong> <span id="det_medicamento"></span></div>
            <div><strong>Síntomas:</strong> <span id="det_sintomas"></span></div>
            <div><strong>Diagnósticos (CIE-10):</strong> <div id="det_diagnosticos" class="modal-detalles-diagnosticos-box"></div></div>
        </div>
        
        <div class="contenedor-btn-der class-margin-top-20">
            <button type="button" class="form-card__button btn-crear-rol" data-cerrar-modal>Cerrar</button>
        </div>
    </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>