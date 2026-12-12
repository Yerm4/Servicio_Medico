<?php $modalId = 'modalRegistrarCondicion'; $modalTitulo = 'Registrar Condición'; $modalClase = ''; $modalCardClase = ''; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = true; include __DIR__ . '/partials/modal-inicio.php'; ?>
                <form id="formRegistrarCondicion" class="form-configuracion-flex">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    
                    <label class="form-card__label col-flexible">
                        <span class="texto-label-negrita">Nombre de la Condición</span>
                        <input type="text" name="nombre_condicion" required class="form-card__input">
                    </label>
                    
                    <label class="form-card__label col-flexible">
                        <span class="texto-label-negrita">Descripción</span>
                        <input type="text" name="descripcion_condicion" class="form-card__input">
                    </label>
                    
                    <div class="form-card__button-grid class-margin-top-10">
                        <button type="button" class="form-card__button form-card__button--danger" data-cerrar-modal>Cancelar</button>
                        <button type="submit" class="form-card__button">Registrar Condición</button>
                    </div>
                </form>
            </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>