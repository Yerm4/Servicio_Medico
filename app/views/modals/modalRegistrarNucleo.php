<?php $modalId = 'modalRegistrarNucleo'; $modalTitulo = 'Registrar Nuevo Núcleo'; $modalClase = ''; $modalCardClase = ''; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = true; include __DIR__ . '/partials/modal-inicio.php'; ?>
        <form id="formRegistrarNucleo" class="form-configuracion-flex">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                
                
                <label for="nombre_nucleo" class="form-card__label col-flexible"><span class="texto-label-negrita">Nombre del Núcleo</span>
                    <input 
                        type="text" 
                        class="form-card__input" 
                        id="nombre_nucleo" 
                        name="nombre_nucleo" 
                        required 
                        minlength="4" 
                        maxlength="100" 
                        pattern="^[a-zA-ZñÑáéíóúÁÉÍÓÚ\s\(\)]+$" 
                        title="Solo se permiten letras y espacios. Mínimo 4 caracteres."
                        placeholder="Ej. Núcleo Crespo"
                    >
                </label>

            <div class="form-card__button-grid class-margin-top-10">
                <button type="button" class="form-card__button form-card__button--danger" data-cerrar-modal>Cancelar</button>
                <button type="submit" class="form-card__button">Guardar Núcleo</button>
            </div>
        </form>
    </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>