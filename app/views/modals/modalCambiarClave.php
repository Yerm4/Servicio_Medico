<?php $modalId = 'modalCambiarClave'; $modalTitulo = 'Crea tu contraseña'; $modalClase = ''; $modalCardClase = ''; $modalCerradoPor = 'none'; $modalCierre = false; $modalNotaRequerido = true; include __DIR__ . '/partials/modal-inicio.php'; ?>
        <form id="formCambiarClaveForzado" class="form-configuracion-flex">
            <label class="form-card__label col-flexible"><span class="texto-label-negrita">Nueva contraseña</span>
                <input type="password" name="nueva" class="form-card__input" required minlength="8" maxlength="64" autocomplete="new-password">
            </label>
            <label class="form-card__label col-flexible"><span class="texto-label-negrita">Confirmar contraseña</span>
                <input type="password" name="confirmar" class="form-card__input" required minlength="8" maxlength="64" autocomplete="new-password">
            </label>
            <div class="form-card__button-grid class-margin-top-10">
                <button type="submit" class="form-card__button">Guardar contraseña</button>
            </div>
        </form>
    </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>
