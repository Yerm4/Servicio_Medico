<?php $modalId = 'modalEditarRol'; $modalTitulo = 'Editar Rol'; $modalClase = ''; $modalCardClase = ''; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = true; include __DIR__ . '/partials/modal-inicio.php'; ?>
                <form id="formEditarRol" class="form-configuracion-flex">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="id_rol" id="edit_id_rol">
                    
                    <label class="form-card__label col-flexible">
                        <span class="texto-label-negrita">Nombre del Rol</span>
                        <input type="text" name="nombre_rol" id="edit_nombre_rol" required class="form-card__input">
                    </label>
                    
                    <label class="form-card__label col-flexible">
                        <span class="texto-label-negrita">Descripción</span>
                        <input type="text" name="descripcion_rol" id="edit_descripcion_rol" class="form-card__input">
                    </label>
                    
                    <div class="form-card__button-grid class-margin-top-10">
                        <button type="button" class="form-card__button form-card__button--danger" data-cerrar-modal>Cancelar</button>
                        <button type="submit" class="form-card__button">Guardar Cambios</button>
                    </div>
                </form>
            </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>