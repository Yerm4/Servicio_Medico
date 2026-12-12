<?php $modalId = 'modalActualizarPNF'; $modalTitulo = 'Actualizar PNF'; $modalClase = ''; $modalCardClase = ''; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = true; include __DIR__ . '/partials/modal-inicio.php'; ?>
        <form id="formActualizarPNF" class="form-configuracion-flex">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                
                
                <input type="hidden" name="id_pnf" id="edit_id_pnf">

                <label for="edit_nombre_pnf" class="form-card__label col-flexible"><span class="texto-label-negrita">Nombre del PNF</span>
                    <input 
                        type="text" 
                        class="form-card__input" 
                        id="edit_nombre_pnf" 
                        name="nombre_pnf" 
                        required 
                        minlength="4" 
                        maxlength="100" 
                        pattern="^[a-zA-ZñÑáéíóúÁÉÍÓÚ\s\(\)]+$" 
                        title="Solo se permiten letras y espacios. Mínimo 4 caracteres."
                        placeholder="Ej. PNF en Informática"
                    >
                </label>

            <div class="form-card__button-grid class-margin-top-10">
                <button type="button" class="form-card__button form-card__button--danger" data-cerrar-modal>Cancelar</button>
                <button type="submit" class="form-card__button">Guardar Cambios</button>
            </div>
        </form>
    </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>