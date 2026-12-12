
<?php $modalId = 'modalActualizarUsuario'; $modalTitulo = 'Actualizar Datos'; $modalClase = 'modal-crud--amplia'; $modalCardClase = ''; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = true; include __DIR__ . '/partials/modal-inicio.php'; ?>
    
    <form id="formActualizarUsuario" class="form-card__form--registrar-usuarios">
        <div class="form-card__form--grid">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            
            <label for="edit_cedula" class="form-card__label">Cédula de Identidad
                <input type="tel" class="form-card__input" id="edit_cedula" name="cedula" readonly required>
            </label>

            <label for="edit_nombre" class="form-card__label">Nombre
                <input type="text" class="form-card__input" id="edit_nombre" name="nombre" required>
            </label>

            <label for="edit_apellido" class="form-card__label">Apellido
                <input type="text" class="form-card__input" id="edit_apellido" name="apellido" required>
            </label>

            <label for="edit_tipo" class="form-card__label">Tipo de Usuario
                <select class="form-card__select" id="edit_tipo" name="tipo" required>
                    <option value="" disabled>Seleccione...</option>
                    <?php 
                    
                    foreach ($tipos as $tipo): 
                    ?>
                        <option value="<?php echo e($tipo['id_tipo']); ?>"><?php echo e($tipo['nombre_tipo']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label for="edit_fecha_nacimiento" class="form-card__label">Fecha de Nacimiento
                <input type="date" class="form-card__input" id="edit_fecha_nacimiento" name="fecha_nacimiento" required>
            </label>

            <label for="edit_tlfprincipal" class="form-card__label">Teléfono Principal
                <input type="tel" class="form-card__input" id="edit_tlfprincipal" name="tlfprincipal" required>
            </label>

            <label for="edit_nombre_contacto_emergencia" class="form-card__label">Nombre del Contacto de Emergencia
                <input type="text" class="form-card__input" id="edit_nombre_contacto_emergencia" name="nombre_contacto_emergencia" required>
            </label>

            <label for="edit_tlfemergencia" class="form-card__label">Teléfono de Emergencia
                <input type="tel" class="form-card__input" id="edit_tlfemergencia" name="tlfemergencia" required>
            </label>
            
            <label for="edit_direccion" class="form-card__label">Dirección
                <input type="text" class="form-card__input" id="edit_direccion" name="direccion" required>
            </label>

            <label for="edit_rol" class="form-card__label">Rol de Acceso
                <select class="form-card__select" id="edit_rol" name="rol" required>
                    <?php 
                    foreach ($rolesList as $rolOpt): 
                    ?>
                        <option value="<?= e($rolOpt['id_rol']) ?>"><?= e($rolOpt['nombre_rol']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label for="edit_contrasena" class="form-card__label">Contraseña
                <input type="password" class="form-card__input" id="edit_contrasena" name="contrasena" minlength="8" maxlength="64" autocomplete="new-password" placeholder="Déjala vacía para no cambiarla">
            </label>

            <label for="edit_contrasena_confirmar" class="form-card__label">Confirmar contraseña
                <input type="password" class="form-card__input" id="edit_contrasena_confirmar" name="contrasena_confirmar" maxlength="64" autocomplete="new-password">
            </label>

            <label for="edit_nucleo" class="form-card__label">Núcleo
                <select class="form-card__select" id="edit_nucleo" name="nucleo_id">
                    <option value="">No aplica / Seleccione...</option>
                    <?php if (!empty($nucleos)): ?>
                        <?php foreach ($nucleos as $n): ?>
                            <option value="<?= $n['id_nucleo'] ?>"><?= e($n['nombre_nucleo']) ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </label>

            <label for="edit_pnf" class="form-card__label">PNF (Carrera)
                <select class="form-card__select" id="edit_pnf" name="pnf_id" disabled>
                    <option value="">No aplica / Seleccione...</option>
                </select>
            </label>
        </div>
        <div class="form-card__label class-margin-top-10">
            <span>Sexo</span>
            <label><input type="radio" name="sexo" id="edit_sexo_m" value="1" required> Masculino</label>
            <label><input type="radio" name="sexo" id="edit_sexo_f" value="2"> Femenino</label>
        </div>

        <div class="form-card__button-grid class-margin-top-15">
            <button type="submit" class="form-card__button">Guardar Cambios</button>
        </div>
    </form>
</div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>