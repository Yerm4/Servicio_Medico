<?php $modalId = 'modalDetallesUsuario'; $modalTitulo = 'Detalles del Usuario'; $modalClase = 'modal-crud--media'; $modalCardClase = 'modal-detalles-ancho'; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = false; include __DIR__ . '/partials/modal-inicio.php'; ?>
        
        <div class="modal-detalles-contenedor-datos">
            <div><strong>Cédula:</strong> <span id="det_usr_cedula"></span></div>
            <div><strong>Nombre:</strong> <span id="det_usr_nombre"></span></div>
            <div><strong>Apellido:</strong> <span id="det_usr_apellido"></span></div>
            <div><strong>Tipo:</strong> <span id="det_usr_tipo"></span></div>
            <div><strong>Fecha de Nacimiento:</strong> <span id="det_usr_fecha_nacimiento"></span></div>
            <div><strong>Edad:</strong> <span id="det_usr_edad"></span></div>
            <div><strong>Sexo:</strong> <span id="det_usr_sexo"></span></div>
            <div><strong>Teléfono Principal:</strong> <span id="det_usr_tlfprincipal"></span></div>
            <div><strong>Teléfono Emergencia:</strong> <span id="det_usr_tlfemergencia"></span></div>
            <div><strong>Contacto de Emergencia:</strong> <span id="det_usr_contacto"></span></div>
            <div><strong>Dirección:</strong> <span id="det_usr_direccion"></span></div>
            <div><strong>Núcleo:</strong> <span id="det_usr_nucleo"></span></div>
            <div><strong>PNF:</strong> <span id="det_usr_pnf"></span></div>
        </div>
        
        <div class="contenedor-btn-der class-margin-top-20">
            <button type="button" class="form-card__button btn-crear-rol" data-cerrar-modal>Cerrar</button>
        </div>
    </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>