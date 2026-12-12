<?php $modalId = 'modalRegistrarUsuario'; $modalTitulo = 'Registro'; $modalClase = 'modal-crud--amplia'; $modalCardClase = ''; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = true; include __DIR__ . '/partials/modal-inicio.php'; ?>
        
        <form id="registroUsuarioForm" class="form-card__form--registrar-usuarios">
            <div class="form-card__form--grid">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                
                    <label for="cedula" class="form-card__label">Cédula de Identidad
                        <input type="tel" placeholder="V-12.345.678" inputmode="numeric" class="form-card__input" id="cedula" name="cedula" value="<?= e($inputs['cedula'] ?? '') ?>" required>
                    </label>

                    <label for="tipo" class="form-card__label">Tipo de Usuario
                        <select class="form-card__select" id="tipo" name="tipo" required>
                            <?php 
                            $tipos = $tipos ?? [];
                            $t = isset($inputs['tipo']) ? (string)$inputs['tipo'] : ''; 
                            ?>
                            <option value="" <?php echo ($t === '') ? 'selected' : ''; ?> disabled>Seleccione...</option>
                            <?php 
                            foreach ($tipos as $tipo): 
                                $idTipoStr = (string)$tipo['id_tipo'];
                            ?>
                                <option value="<?php echo e($tipo['id_tipo']); ?>" <?php echo ($t === $idTipoStr) ? 'selected' : ''; ?>><?php echo e($tipo['nombre_tipo']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <label for="nombre" class="form-card__label">Nombres
                    <input placeholder="Ej. María José" type="text" class="form-card__input" id="nombre" name="nombre" value="<?= e($inputs['nombre'] ?? '') ?>" required>
                </label>
                <label for="apellido" class="form-card__label">Apellidos
                    <input type="text" placeholder="Ej. Pérez García" class="form-card__input" id="apellido" name="apellido" value="<?= e($inputs['apellido'] ?? '') ?>" required>
                </label>
                
                <label for="fecha_nacimiento" class="form-card__label">Fecha de Nacimiento
                    <input type="date" class="form-card__input" id="fecha_nacimiento" name="fecha_nacimiento" value="<?= e($inputs['fecha_nacimiento'] ?? '') ?>" required>
                </label>
                <label for="tlfprincipal" class="form-card__label">Teléfono Principal
                    <input type="text" placeholder="Ej. 0412-1234567" class="form-card__input" id="tlfprincipal" name="tlfprincipal" value="<?= e($inputs['tlfprincipal'] ?? '') ?>" required>
                </label>
                <label for="tlfemergencia" class="form-card__label">Teléfono de Emergencia
                    <input type="text" placeholder="Ej. 0424-1234567" class="form-card__input" id="tlfemergencia" name="tlfemergencia" value="<?= e($inputs['tlfemergencia'] ?? '') ?>" required>
                </label>
                <label for="nombre_contacto_emergencia" class="form-card__label">Nombre del Contacto de Emergencia
                    <input type="text" placeholder="Ej. Juan Pérez" class="form-card__input" id="nombre_contacto_emergencia" name="nombre_contacto_emergencia" value="<?= e($inputs['nombre_contacto_emergencia'] ?? '') ?>" required>
                </label>
                
                <label for="direccion" class="form-card__label">Dirección
                    <input type="text" placeholder="Ej. Calle principal, casa 12" class="form-card__input" id="direccion" name="direccion" value="<?= e($inputs['direccion'] ?? '') ?>" required>
                </label>

                <?php if (!empty($permisosUsuario['gestionar_roles_permisos'])): ?>
                <label for="rol" class="form-card__label">Rol de Acceso
                    <select class="form-card__select" id="rol" name="rol" required>
                        <?php 
                        foreach ($rolesList as $rolOpt): 
                        ?>
                            <option value="<?= e($rolOpt['id_rol']) ?>" <?= $rInput === (int)$rolOpt['id_rol'] ? 'selected' : '' ?>><?= e($rolOpt['nombre_rol']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php endif; ?>

                <?php if (empty($_SESSION['cedula'])): ?>
                <label for="contrasena" class="form-card__label">Contraseña
                    <input type="password" class="form-card__input" id="contrasena" name="contrasena" required minlength="8" maxlength="64" autocomplete="new-password">
                </label>
                <label for="contrasena_confirmar" class="form-card__label">Confirmar contraseña
                    <input type="password" class="form-card__input" id="contrasena_confirmar" name="contrasena_confirmar" required minlength="8" maxlength="64" autocomplete="new-password">
                </label>
                <?php endif; ?>

                <label for="nucleo_id" class="form-card__label">Núcleo
                    <select class="form-card__select" id="nucleo_id" name="nucleo_id">
                        <option value="" selected>No aplica / Seleccione...</option>
                        <?php if (!empty($nucleos)): ?>
                            <?php foreach ($nucleos as $n): ?>
                                <option value="<?= $n['id_nucleo'] ?>"><?= e($n['nombre_nucleo']) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </label>

                <label for="pnf_id" class="form-card__label">PNF (Carrera)
                    <select class="form-card__select" id="pnf_id" name="pnf_id" disabled>
                        <option value="" selected>No aplica / Seleccione...</option>
                    </select>
                </label>
            </div>

            <?php $s = isset($inputs['sexo']) ? (string)$inputs['sexo'] : ''; ?>
            <div class="form-card__label class-margin-top-10">
                <span>Sexo</span>
                <label><input type="radio" name="sexo" id="sexo_m" value="1" <?php echo ($s === '1') ? 'checked' : ''; ?> required> Masculino</label>
                <label><input type="radio" name="sexo" id="sexo_f" value="2" <?php echo ($s === '2') ? 'checked' : ''; ?>> Femenino</label>
            </div>
            <div class="form-card__button-grid class-margin-top-10">
            <button type="reset" class="form-card__button form-card__button--danger">Limpiar Formulario</button>
            <button type="submit" class="form-card__button">Guardar en Sistema</button>
            </div>
        </form>
    </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>