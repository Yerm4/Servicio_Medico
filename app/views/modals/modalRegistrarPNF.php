<?php $modalId = 'modalRegistrarPNF'; $modalTitulo = 'Registrar Nuevo PNF'; $modalClase = ''; $modalCardClase = ''; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = true; include __DIR__ . '/partials/modal-inicio.php'; ?>
        <form id="formRegistrarPNF" class="form-configuracion-flex">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <label for="nombre_pnf" class="form-card__label col-flexible"><span class="texto-label-negrita">Nombre del PNF</span>
                    <input type="text" class="form-card__input" id="nombre_pnf" name="nombre_pnf" required minlength="4" maxlength="100" pattern="^[a-zA-ZñÑáéíóúÁÉÍÓÚ\s\(\)]+$" title="Solo se permiten letras y espacios. Mínimo 4 caracteres."placeholder="Ej. Informática">
                </label>

            <div class="form-card__button-grid class-margin-top-10">
                <button type="button" class="form-card__button form-card__button--danger" data-cerrar-modal>Cancelar</button>
                <button type="submit" class="form-card__button">Guardar PNF</button>
            </div>
        </form>
    </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>