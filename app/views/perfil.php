<?php 
$titulo = "Perfil";
include __DIR__."/layout/header.php";
?>
<main class="app-layout" id="main-content" tabindex="-1">
    <?php include_once __DIR__."/layout/sidebar.php"; ?>
    
    <section class="main-section">
        <div class="buscador-caja">
            <div class="main-section__box transition" id="main-section-box"></div>
        </div>

            <div class="page-head">
                <h1 class="page-title">Mi perfil</h1>
                <p class="page-intro">Tus condiciones médicas y tu historial.</p>
            </div>
            <?php if (!empty($misCondiciones)): ?>
                <div class="condiciones-medicas-box">
                    <h2 class="section-title">Condiciones registradas</h2>
                    <div class="condiciones-medicas-lista">
                        <?php foreach ($misCondiciones as $cond): ?>
                            <span class="badge-condicion">
                                <?= e($cond['nombre_condicion'] ?? $cond['condicion'] ?? '') ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($misConsultas)): ?>
                <div class="table-container">
                    <h2 class="section-title" id="mi-historial-heading">Mi historial</h2>
                    <p id="mi-historial-description" class="section-description">Fechas, motivos, síntomas y tratamientos.</p>
                    <div class="table-scroll" tabindex="0" role="region" aria-labelledby="mi-historial-heading" aria-describedby="mi-historial-description">
                    <table class="app-table">
                        <caption class="visually-hidden">Mi historial médico</caption>
                        <thead>
                            <tr class="app-table__row-head">
                                <th scope="col" class="app-table__th">Fecha</th>
                                <th scope="col" class="app-table__th">Médico Tratante</th>
                                <th scope="col" class="app-table__th">Motivo</th>
                                <th scope="col" class="app-table__th">Síntomas</th>
                                <th scope="col" class="app-table__th">Diagnóstico (CIE-10)</th>
                                <th scope="col" class="app-table__th">Tratamiento</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($misConsultas as $c): ?>
                                <tr class="app-table__row-body">
                                    <td class="app-table__td--nowrap"><?= e(date('d/m/Y H:i', strtotime($c['fecha_consulta']))) ?></td>
                                    <td class="app-table__td"><?= e(($c['medico_nombre'] ?? '') . ' ' . ($c['medico_apellido'] ?? '')) ?></td>
                                    <td class="app-table__td">
                                        <?= e($c['motivo_de_visita']) ?>
                                        <?php if (!empty($c['observaciones'])): ?>
                                            <div class="td-paciente-sub"><strong>Obs:</strong> <?= e($c['observaciones']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="app-table__td">
                                        <?= !empty($c['sintomas']) ? e(implode(', ', $c['sintomas'])) : '<span class="texto-vacio">Ninguno</span>' ?>
                                    </td>
                                    <td class="app-table__td">
                                        <?php if (!empty($c['diagnosticos'])): ?>
                                            <?php foreach ($c['diagnosticos'] as $diag): ?>
                                                <div class="diagnostico-item-tabla">
                                                    <strong class="diagnostico-codigo"><?= e($diag['codigo_icd_diagnostico']) ?></strong> - <?= e($diag['patologia'] ?? 'Sin detalle') ?>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="texto-vacio">Sin diagnóstico</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="app-table__td"><?= e($c['medicamento_suministrado'] ?: 'Ninguno') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="contenedor-historial-vacio">
                    <p class="texto-vacio">Sin consultas registradas.</p>
                </div>
            <?php endif; ?>

        <?php if (!empty($_SESSION["registro_msg"])): ?>
            <div class="notification-banner notification-banner--<?= $_SESSION["registro_status"] ?>">
                <p><strong><?php echo e($_SESSION["registro_msg"]); unset($_SESSION["registro_msg"]); ?></strong></p>
            </div>
        <?php endif; ?>

        <section class="cuenta-seccion">
            <div class="cuenta-mitades">
            <div class="cuenta-mitad">
                <h3 class="section-title">Sus datos</h3>
            <?php
            $cedulaDigitos = preg_replace('/\D+/', '', (string)($miUsuario['cedula'] ?? ''));
            $cedulaGrupos = [];
            for ($i = strlen($cedulaDigitos); $i > 0; $i -= 3) {
                $ini = max(0, $i - 3);
                array_unshift($cedulaGrupos, substr($cedulaDigitos, $ini, $i - $ini));
            }
            $cedulaFormateada = $cedulaDigitos !== '' ? 'V-' . implode('.', $cedulaGrupos) : '';
            ?>
            <div class="cuenta-grid">
                <label class="form-card__label">Cédula
                    <input type="text" class="form-card__input" value="<?= e($cedulaFormateada) ?>" disabled>
                </label>
                <label class="form-card__label">Tipo
                    <input type="text" class="form-card__input" value="<?= e($miUsuario['nombre_tipo'] ?? '') ?>" disabled>
                </label>
                <label class="form-card__label">Fecha de nacimiento
                    <input type="text" class="form-card__input" value="<?= e($miUsuario['fecha_nacimiento'] ?? '') ?>" disabled>
                </label>
                <label class="form-card__label">Sexo
                    <input type="text" class="form-card__input" value="<?= !empty($miUsuario['sexo']) ? ((int)$miUsuario['sexo'] === 1 ? 'Masculino' : 'Femenino') : '' ?>" disabled>
                </label>
                <label class="form-card__label">Rol
                    <input type="text" class="form-card__input" value="<?= e($miUsuario['nombre_rol'] ?? '') ?>" disabled>
                </label>
                <label class="form-card__label">Núcleo
                    <input type="text" class="form-card__input" value="<?= e($miUsuario['nombre_nucleo'] ?? 'No asignado') ?>" disabled>
                </label>
                <label class="form-card__label">PNF
                    <input type="text" class="form-card__input" value="<?= e($miUsuario['nombre_pnf'] ?? 'No asignado') ?>" disabled>
                </label>
                <label class="form-card__label">Estado
                    <input type="text" class="form-card__input" value="<?= !empty($miUsuario['activo']) ? 'Activo' : 'Inactivo' ?>" disabled>
                </label>
            </div>
            <form id="formMiCuenta" class="form-configuracion-flex">
                <div class="cuenta-grid">
                    <label class="form-card__label">Nombre
                        <input type="text" class="form-card__input" name="nombre" maxlength="30" required value="<?= e($miUsuario['nombre'] ?? '') ?>">
                    </label>
                    <label class="form-card__label">Apellido
                        <input type="text" class="form-card__input" name="apellido" maxlength="30" required value="<?= e($miUsuario['apellido'] ?? '') ?>">
                    </label>
                    <label class="form-card__label">Teléfono principal
                        <input type="text" class="form-card__input" name="tlfprincipal" value="<?= e($miUsuario['tlfprincipal'] ?? '') ?>">
                    </label>
                    <label class="form-card__label">Teléfono de emergencia
                        <input type="text" class="form-card__input" name="tlfemergencia" value="<?= e($miUsuario['tlfemergencia'] ?? '') ?>">
                    </label>
                    <label class="form-card__label">Contacto de emergencia
                        <input type="text" class="form-card__input" name="nombre_contacto_emergencia" value="<?= e($miUsuario['nombre_contacto_emergencia'] ?? '') ?>">
                    </label>
                    <label class="form-card__label">Dirección
                        <input type="text" class="form-card__input" name="direccion" value="<?= e($miUsuario['direccion'] ?? '') ?>">
                    </label>
                </div>
                <button type="submit" class="form-card__button">Guardar datos</button>
            </form>
            </div>
            <div class="cuenta-mitad cuenta-mitad--clave">
                <h3 class="section-title">Contraseña</h3>
            <form id="formMiContrasena" class="form-configuracion-flex">
                <label class="form-card__label">Contraseña actual
                    <input type="password" class="form-card__input" name="actual" autocomplete="current-password">
                </label>
                <label class="form-card__label">Nueva contraseña
                    <input type="password" class="form-card__input" name="nueva" required minlength="8" maxlength="64" autocomplete="new-password">
                </label>
                <label class="form-card__label">Confirmar contraseña
                    <input type="password" class="form-card__input" name="confirmar" required minlength="8" maxlength="64" autocomplete="new-password">
                </label>
                <button type="submit" class="form-card__button">Cambiar contraseña</button>
            </form>
            </div>
            </div>
        </section>
    </section>

    <?php include_once __DIR__."/modals/modalCambiarClave.php"; ?>
    
    <script>
        const MI_USUARIO_DEBE_CAMBIAR_CLAVE = <?= !empty($miUsuario['debe_cambiar_clave']) ? 'true' : 'false' ?>;
    </script>
</main>

    <script src="assets/script/cuenta.js" defer></script>