<?php
if (empty($_SESSION["cedula"])) {
    header("Location: login");
    exit;
}

$titulo = "Configuración";
$tieneGestionarRolesPermisos = !empty($permisosUsuario["gestionar_roles_permisos"]);
$tieneGestionarCondiciones = !empty($permisosUsuario["gestionar_condiciones"]);
$tieneGestionarOferta = !empty($permisosUsuario["gestionar_oferta_academica"]);
include_once __DIR__."/layout/header.php";
?>

<main class="app-layout" id="main-content" tabindex="-1">
    <?php include_once __DIR__."/layout/sidebar.php"; ?>

    <section class="main-section">
        <div class="page-head">
            <h1 class="page-title" id="configuracion-titulo">Configuración</h1>
            <p class="page-intro" id="configuracion-descripcion">Accesos, catálogos y parámetros del sistema.</p>
        </div>
        <div id="seccion-configuracion" class="configuracion-container seccion-configuracion-box">
            <?php if ($tieneGestionarRolesPermisos): ?>
                <!-- Pestaña Configuración General -->
                <div id="sub-content-general" class="sub-tab-content subcontent-general-box configuracion-bloque-formulario" hidden>
                    <h2 class="section-title section-heading-src">Configuración general</h2>
                    <p id="config-general-description" class="section-description section-description-src">Rol asignado a cuentas nuevas.</p>
                    <form id="formGuardarConfiguracion" class="form-configuracion-flex" aria-describedby="config-general-description">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        
                        <label class="label-rol-defecto">
                            <span class="texto-label-negrita">Rol por defecto en registro</span>
                            <select name="rol_defecto" id="selectRolDefecto" required class="form-card__select select-rol-defecto">
                                <?php 
                                    $currentDefRol = $userModel->obtenerRolDefecto();
                                    foreach ($roles as $role): 
                                        $sel = ($role['id_rol'] == $currentDefRol) ? 'selected' : '';
                                ?>
                                    <option value="<?= e($role['id_rol']) ?>" <?= $sel ?>><?= e($role['nombre_rol']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <button type="submit" class="form-card__button btn-guardar-config">Guardar Configuración</button>
                    </form>
                </div>

                <!-- Pestaña Roles y Permisos -->
                <div id="sub-content-roles" class="sub-tab-content subcontent-roles-box" hidden>
                    <h2 class="section-title section-heading-src">Roles</h2>
                    <p class="section-description section-description-src">Crea perfiles y define sus permisos.</p>

                    <div class="contenedor-roles-registrados">
                        <div class="cabecera-tabla-global">
                            <h2 class="section-title" id="roles-registrados-heading">Roles registrados</h2>
                            <button type="button" name="openModal" data-modal="modalRegistrarRol" class="form-card__button form-card__button--fit">Crear rol</button>
                        </div>
                        <div class="table-scroll" tabindex="0" role="region" aria-labelledby="roles-registrados-heading">
                        <table id="tablaRoles" class="app-table">
                            <caption class="visually-hidden">Roles registrados</caption>
                            <thead>
                                <tr class="app-table__row-head">
                                    <th scope="col" class="sortable">ID</th>
                                    <th scope="col" class="sortable">Nombre del rol</th>
                                    <th scope="col" class="sortable">Descripción</th>
                                    <th scope="col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="cuerpoTablaRoles">
                                <?php foreach ($roles as $role): ?>
                                    <tr class="app-table__row-body">
                                        <td><?= e($role['id_rol']) ?></td>
                                        <td><strong><?= e($role['nombre_rol']) ?></strong></td>
                                        <td><?= e($role['descripcion_rol']) ?></td>
                                        <td>
                                            <div class="acciones-flex">
                                            <button type="button" class="form-card__button editar-rol btn-accion-tabla" title="Editar rol" aria-label="Editar rol" data-id="<?= e($role['id_rol']) ?>" data-nombre="<?= e($role['nombre_rol']) ?>" data-descripcion="<?= e($role['descripcion_rol']) ?>">
                                                <svg class="svg-icon-no-pointer" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="M15.9087 3.87352C16.4681 3.31421 17.2266 3 18.0176 3C18.4093 3 18.7971 3.07714 19.1589 3.22702C19.5208 3.3769 19.8495 3.59658 20.1265 3.87352C20.4034 4.15046 20.6231 4.47924 20.773 4.84108C20.9229 5.20292 21 5.59074 21 5.98239C21 6.37404 20.9229 6.76186 20.773 7.1237C20.6231 7.48554 20.4034 7.81432 20.1265 8.09126L19.0231 9.19466C18.6326 9.58519 17.9994 9.58519 17.6089 9.19467L14.8053 6.39114C14.4148 6.00062 14.4148 5.36745 14.8053 4.97693L15.9087 3.87352ZM13.3911 7.80536C13.0006 7.41483 12.3674 7.41483 11.9769 7.80536L5.01084 14.7714C4.37004 15.4122 3.91545 16.2151 3.69566 17.0943L3.02986 19.7575C2.94467 20.0982 3.04452 20.4587 3.2929 20.7071C3.54128 20.9555 3.90177 21.0553 4.24254 20.9701L6.90572 20.3043C7.78488 20.0846 8.58778 19.63 9.22857 18.9892L16.1946 12.0231C16.5852 11.6326 16.5852 10.9994 16.1946 10.6089L13.3911 7.80536Z" fill="currentColor"/><path fill-rule="evenodd" clip-rule="evenodd" d="M12 20C12 19.4477 12.4477 19 13 19L20 19C20.5523 19 21 19.4477 21 20C21 20.5523 20.5523 21 20 21L13 21C12.4477 21 12 20.5523 12 20Z" fill="currentColor"/></svg>
                                            </button>
                                            <form class="form-eliminar-inline form-eliminar-rol">
                                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                                <input type="hidden" name="id_rol" value="<?= e($role['id_rol']) ?>">
                                                <button type="submit" class="form-card__button form-card__button--danger btn-accion-tabla" title="Eliminar rol" aria-label="Eliminar rol"><svg class="svg-icon-no-pointer" width="24" height="24" viewBox="0 0 512 512" fill="currentColor" aria-hidden="true"><path d="M316.325 44.522V0H195.68l-.003 44.522H61.217v87.982h21.616c3.975 75.409 20.548 350.983 21.319 363.803L105.097 512h301.806l.944-15.694c.771-12.821 17.345-288.394 21.319-363.803h21.616V44.522H316.325zM229.069 33.391h53.866v11.13h-53.866V33.391zM375.458 478.609H136.542c-3.633-60.548-16.681-278.597-20.27-346.105h279.456c-3.588 67.503-16.637 285.551-20.27 346.105zM417.391 99.112H94.609V77.913h322.783v21.199z"/><path d="M239.304 167.947h33.391v280.031h-33.391z"/></svg></button>
                                            </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>

                    <form id="formRolesPermisos">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <h2 class="page-title" id="matriz-permisos-heading">Permisos</h2>
                        <div class="cabecera-tabla-global">
                            <p id="matriz-permisos-description" class="section-description page-intro">Marca los permisos de cada rol.</p>
                            <button type="submit" class="form-card__button form-card__button--fit">Guardar</button>
                        </div>
                        <div id="contenedorMatrizPermisos" class="table-scroll" tabindex="0" role="region" aria-labelledby="matriz-permisos-heading" aria-describedby="matriz-permisos-description">
                            <table id="tablaRolesPermisos" class="app-table">
                                <caption class="visually-hidden">Permisos</caption>
                                <thead>
                                    <tr class="app-table__row-head">
                                        <th scope="col">Permiso / Descripción</th>
                                        <?php foreach ($roles as $role): ?>
                                            <th scope="col"><?= e($role['nombre_role'] ?? $role['nombre_rol']) ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($permisos)): ?>
                                        <?php foreach ($permisos as $perm): ?>
                                            <tr class="app-table__row-body">
                                                <th scope="row">
                                                    <div><?= e($perm['nombre_permiso']) ?></div>
                                                    <small><?= e($perm['descripcion_permiso']) ?></small>
                                                </th>
                                                <?php foreach ($roles as $role): ?>
                                                    <td>
                                                        <input
                                                            type="checkbox"
                                                            name="permisos[<?= e($role['id_rol']) ?>][]"
                                                            value="<?= e($perm['id_permiso']) ?>"
                                                            aria-label="<?= e(($perm['nombre_permiso'] ?? '') . ' para ' . ($role['nombre_role'] ?? $role['nombre_rol'] ?? '')) ?>"
                                                            <?= isset($rolePermMap[$role['id_rol']][$perm['id_permiso']]) ? 'checked' : '' ?>
                                                        >
                                                    </td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($tieneGestionarCondiciones): ?>
                <!-- Pestaña Condiciones Médicas -->
                <div id="sub-content-condiciones" class="sub-tab-content subcontent-condiciones-box" hidden>
                    <div class="cabecera-tabla-global">
                        <h2 class="section-title section-heading-src" id="condiciones-registradas-heading">Condiciones médicas registradas</h2>
                        <button type="button" class="form-card__button form-card__button--fit" name="openModal" data-modal="modalRegistrarCondicion">Registrar condición</button>
                    </div>
                    <p id="condiciones-registradas-description" class="section-description section-description-src">Catálogo para asociar a pacientes.</p>
                    <div class="table-scroll" tabindex="0" role="region" aria-labelledby="condiciones-registradas-heading" aria-describedby="condiciones-registradas-description">
                    <table class="app-table" id="tablaCondiciones">
                        <caption class="visually-hidden">Condiciones médicas registradas</caption>
                        <thead>
                            <tr class="app-table__row-head">
                                <th scope="col" class="sortable">ID</th>
                                <th scope="col" class="sortable">Nombre</th>
                                <th scope="col" class="sortable">Descripción</th>
                                <th scope="col">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="cuerpoTablaCondiciones">
                            <?php if (empty($condicionesRegistradas)): ?>
                                <tr><td colspan="4" class="texto-vacio">No hay condiciones registradas.</td></tr>
                            <?php else: foreach ($condicionesRegistradas as $cond): ?>
                                <tr class="app-table__row-body">
                                    <td><?= e($cond['id']) ?></td>
                                    <td><strong><?= e($cond['nombre_condicion']) ?></strong></td>
                                    <td><?= e($cond['descripcion_condicion']) ?></td>
                                    <td>
                                        <div class="acciones-flex">
                                        <button type="button" class="form-card__button editar-condicion btn-accion-tabla" title="Editar condición" aria-label="Editar condición" data-id="<?= e($cond['id']) ?>" data-nombre="<?= e($cond['nombre_condicion']) ?>" data-descripcion="<?= e($cond['descripcion_condicion']) ?>"><svg class="svg-icon-no-pointer" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="M15.9087 3.87352C16.4681 3.31421 17.2266 3 18.0176 3C18.4093 3 18.7971 3.07714 19.1589 3.22702C19.5208 3.3769 19.8495 3.59658 20.1265 3.87352C20.4034 4.15046 20.6231 4.47924 20.773 4.84108C20.9229 5.20292 21 5.59074 21 5.98239C21 6.37404 20.9229 6.76186 20.773 7.1237C20.6231 7.48554 20.4034 7.81432 20.1265 8.09126L19.0231 9.19466C18.6326 9.58519 17.9994 9.58519 17.6089 9.19467L14.8053 6.39114C14.4148 6.00062 14.4148 5.36745 14.8053 4.97693L15.9087 3.87352ZM13.3911 7.80536C13.0006 7.41483 12.3674 7.41483 11.9769 7.80536L5.01084 14.7714C4.37004 15.4122 3.91545 16.2151 3.69566 17.0943L3.02986 19.7575C2.94467 20.0982 3.04452 20.4587 3.2929 20.7071C3.54128 20.9555 3.90177 21.0553 4.24254 20.9701L6.90572 20.3043C7.78488 20.0846 8.58778 19.63 9.22857 18.9892L16.1946 12.0231C16.5852 11.6326 16.5852 10.9994 16.1946 10.6089L13.3911 7.80536Z" fill="currentColor"/></svg></button>
                                        <form class="form-eliminar-inline form-eliminar-condicion">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                            <input type="hidden" name="id" value="<?= e($cond['id']) ?>">
                                            <button type="submit" class="form-card__button form-card__button--danger btn-accion-tabla" title="Eliminar condición" aria-label="Eliminar condición"><svg class="svg-icon-no-pointer" width="24" height="24" viewBox="0 0 512 512" fill="currentColor" aria-hidden="true"><path d="M316.325 44.522V0H195.68l-.003 44.522H61.217v87.982h21.616c3.975 75.409 20.548 350.983 21.319 363.803L105.097 512h301.806l.944-15.694c.771-12.821 17.345-288.394 21.319-363.803h21.616V44.522H316.325zM229.069 33.391h53.866v11.13h-53.866V33.391zM375.458 478.609H136.542c-3.633-60.548-16.681-278.597-20.27-346.105h279.456c-3.588 67.503-16.637 285.551-20.27 346.105zM417.391 99.112H94.609V77.913h322.783v21.199z"/><path d="M239.304 167.947h33.391v280.031h-33.391z"/></svg></button>
                                        </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($tieneGestionarOferta): ?>
                <!-- Pestaña Oferta Académica -->
                <div id="sub-content-oferta" class="sub-tab-content subcontent-oferta-box" hidden>
                    <div class="cabecera-tabla-global">
    <h2 class="section-title section-heading-src" id="ofertas-academicas-heading">Ofertas académicas</h2>
                        <button type="button" name="openModal" data-modal="modalRegistrarOferta" class="form-card__button form-card__button--fit">Registrar oferta</button>
                        <div class="dt-search">
        <label class="visually-hidden" for="buscarOfertaInput">Buscar ofertas académicas</label>
        <input type="search" id="buscarOfertaInput" placeholder="Buscar oferta…">
    </div>
</div>
<p id="ofertas-academicas-description" class="section-description section-description-src">Ofertas académicas por núcleo y PNF.</p>

<div class="table-scroll" tabindex="0" role="region" aria-labelledby="ofertas-academicas-heading" aria-describedby="ofertas-academicas-description">
<table id="tablaRegistrosOfertas" class="app-table">
    <caption class="visually-hidden">Ofertas académicas</caption>
    <thead>
        <tr class="app-table__row-head">
            <th scope="col" class="app-table__th">Núcleo</th>
            <th scope="col" class="app-table__th">Programa de Formación Nacional (PNF)</th>
            <th scope="col" class="app-table__th">Acciones</th>
        </tr>
    </thead>
    <tbody id="cuerpoTablaOfertas">
    <?php if (!empty($ofertas)): ?>
        <?php 
        $ofertasPorNucleo = [];
        foreach ($ofertas as $o) {
            $ofertasPorNucleo[$o['nombre_nucleo']][] = $o;
        }
        ?>

        <?php foreach ($ofertasPorNucleo as $nombreNucleo => $listaOfertas): ?>
            <?php foreach ($listaOfertas as $o): ?>
                <tr class="app-table__row-body" data-nucleo="<?= e($nombreNucleo) ?>">
                    <td class="app-table__td"><?= e($nombreNucleo) ?></td>
                    <td class="app-table__td"><strong><?= e($o['nombre_pnf']) ?></strong></td>
                    <td class="app-table__td">
                        <div class="acciones-flex">
                            <form class="form-eliminar-inline">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                <input type="hidden" name="id_oferta" value="<?= e($o['id_oferta'] ?? $o['id'] ?? '') ?>">
                                <input type="hidden" name="id_nucleo" value="<?= e($o['id_nucleo']) ?>">
                                <input type="hidden" name="id_pnf" value="<?= e($o['id_pnf']) ?>">
                                <button type="submit" data-id="<?= e($o['id_oferta'] ?? $o['id'] ?? '') ?>" class="form-card__button form-card__button--danger btn-accion-tabla" title="Eliminar oferta académica" aria-label="Eliminar oferta académica">
                                    <svg class="svg-icon-no-pointer" width="24" height="24" viewBox="0 0 512 512" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M316.325 44.522V0H195.68l-.003 44.522H61.217v87.982h21.616c3.975 75.409 20.548 350.983 21.319 363.803L105.097 512h301.806l.944-15.694c.771-12.821 17.345-288.394 21.319-363.803h21.616V44.522H316.325zM229.069 33.391h53.866v11.13h-53.866V33.391zM375.458 478.609H136.542c-3.633-60.548-16.681-278.597-20.27-346.105h279.456c-3.588 67.503-16.637 285.551-20.27 346.105zM417.391 99.112H94.609V77.913h322.783v21.199z"/>
                                        <path d="M239.304 167.947h33.391v280.031h-33.391z"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</tbody>
</table>
</div>
                </div>

                <!-- Pestaña Núcleos -->
                <div id="sub-content-nucleos" class="sub-tab-content subcontent-general-box configuracion-bloque-formulario" hidden>
                    <div id="sedes-carreras" class="contenedor-sedes-carreras">
                        <div class="table-container">
                            <div class="cabecera-tabla-global">
                                <h2 class="section-title section-heading-src" id="nucleos-heading">Núcleos registrados</h2>
                                <button type="button" name="openModal" data-modal="modalRegistrarNucleo" class="form-card__button form-card__button--fit">Registrar núcleo</button>
                                <div class="dt-search">
                                    <label class="visually-hidden" for="buscarNucleoInput">Buscar núcleos</label>
                                    <input type="search" id="buscarNucleoInput" placeholder="Buscar núcleo…">
                                </div>
                            </div>
                            <p id="nucleos-description" class="section-description section-description-src">Núcleos registrados en el sistema.</p>
                            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="nucleos-heading" aria-describedby="nucleos-description">
                            <table id="tablaNucleos" class="app-table">
                                <caption class="visually-hidden">Núcleos registrados</caption>
                                <thead>
                                    <tr class="app-table__row-head">
                                        <th scope="col" class="app-table__th sortable">ID</th>
                                        <th scope="col" class="app-table__th sortable">Nombre del Núcleo</th>
                                        <th scope="col" class="app-table__th">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="cuerpoTablaNucleos">
    <?php if (!empty($nucleos)): ?>
        <?php 
        usort($nucleos, function($a, $b) {
            return $b['id_nucleo'] <=> $a['id_nucleo'];
        });
        $contador = 1;
        foreach ($nucleos as $n): 
        ?>
            <tr class="app-table__row-body">
                <td class="app-table__td--nowrap"><?= $contador++ ?></td>
                <td class="app-table__td"><strong><?= e($n['nombre_nucleo']) ?></strong></td>
                
                <td class="app-table__td">
                    <div class="acciones-flex">
                        <button class="form-card__button editar-nucleo btn-add btn-accion-tabla" title="Editar núcleo" aria-label="Editar núcleo" name="openModal" data-modal="modalActualizarNucleo" data-id="<?= e($n['id_nucleo']) ?>" data-nombre="<?= e($n['nombre_nucleo']) ?>">
                            <svg class="svg-icon-no-pointer" width="30px" height="30px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M15.9087 3.87352C16.4681 3.31421 17.2266 3 18.0176 3C18.4093 3 18.7971 3.07714 19.1589 3.22702C19.5208 3.3769 19.8495 3.59658 20.1265 3.87352C20.4034 4.15046 20.6231 4.47924 20.773 4.84108C20.9229 5.20292 21 5.59074 21 5.98239C21 6.37404 20.9229 6.76186 20.773 7.1237C20.6231 7.48554 20.4034 7.81432 20.1265 8.09126L19.0231 9.19466C18.6326 9.58519 17.9994 9.58519 17.6089 9.19467L14.8053 6.39114C14.4148 6.00062 14.4148 5.36745 14.8053 4.97693L15.9087 3.87352ZM13.3911 7.80536C13.0006 7.41483 12.3674 7.41483 11.9769 7.80536L5.01084 14.7714C4.37004 15.4122 3.91545 16.2151 3.69566 17.0943L3.02986 19.7575C2.94467 20.0982 3.04452 20.4587 3.2929 20.7071C3.54128 20.9555 3.90177 21.0553 4.24254 20.9701L6.90572 20.3043C7.78488 20.0846 8.58778 19.63 9.22857 18.9892L16.1946 12.0231C16.5852 11.6326 16.5852 10.9994 16.1946 10.6089L13.3911 7.80536Z" fill="currentColor"/>
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M12 20C12 19.4477 12.4477 19 13 19L20 19C20.5523 19 21 19.4477 21 20C21 20.5523 20.5523 21 20 21L13 21C12.4477 21 12 20.5523 12 20Z" fill="currentColor"/>
                            </svg>
                        </button>
                        <button class="btn-eliminar btn-accion-tabla" title="Eliminar núcleo" aria-label="Eliminar núcleo" name="eliminarNucleo" type="submit" data-id="<?= e($n['id_nucleo']) ?>">
                            <svg class="svg-icon-no-pointer" width="30" height="30" viewBox="0 0 512 512" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                                <path d="M316.325 44.522V0H195.68l-.003 44.522H61.217v87.982h21.616c3.975 75.409 20.548 350.983 21.319 363.803L105.097 512h301.806l.944-15.694c.771-12.821 17.345-288.394 21.319-363.803h21.616V44.522H316.325zM229.069 33.391h53.866v11.13h-53.866V33.391zM375.458 478.609H136.542c-3.633-60.548-16.681-278.597-20.27-346.105h279.456c-3.588 67.503-16.637 285.551-20.27 346.105zM417.391 99.112H94.609V77.913h322.783v21.199z"/>
                                <path d="M239.304 167.947h33.391v280.031h-33.391z"/>
                            </svg>
                        </button>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="3" class="texto-vacio">Sin núcleos registrados.</td>
        </tr>
    <?php endif; ?>
</tbody>
                            </table>
                            </div>
                        </div>                
                    </div>
                </div>

                <!-- Pestaña PNFs -->
                <div id="sub-content-pnf" class="sub-tab-content subcontent-general-box configuracion-bloque-formulario" hidden>
                    <div id="contenedor-tabla-dinamica">
                        <div class="table-container">
                            <div class="cabecera-tabla-global">
                                <h2 class="section-title section-heading-src" id="pnfs-heading">Programas Nacionales de Formación</h2>
                                <button type="button" name="openModal" data-modal="modalRegistrarPNF" class="form-card__button form-card__button--fit">Registrar PNF</button>
                                <div class="dt-search">
                                    <label class="visually-hidden" for="buscarPnfInput">Buscar programas nacionales de formación</label>
                                    <input type="search" id="buscarPnfInput" placeholder="Buscar PNF…">
                                </div>
                            </div>
                            <p id="pnfs-description" class="section-description section-description-src">Programas nacionales registrados.</p>
                            
                            
                            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="pnfs-heading" aria-describedby="pnfs-description">
                            <table id="tablaPnfs" class="app-table">
                                <caption class="visually-hidden">Programas Nacionales de Formación</caption>
                                <thead>
                                    <tr class="app-table__row-head">
                                        <th scope="col" class="app-table__th sortable">ID</th>
                                        <th scope="col" class="app-table__th sortable">Nombre del PNF</th>
                                        <th scope="col" class="app-table__th">Acciones</th>
                                    </tr>
                                </thead>
                        <tbody id="tabla-pnf-body">
    <?php if (!empty($pnfs)): ?>
        <?php 
        usort($pnfs, function($a, $b) {
            return $b['id_pnf'] <=> $a['id_pnf'];
        });
        $contador = 1;
        foreach ($pnfs as $p): 
        ?>
            <tr class="app-table__row-body">
                <td class="app-table__td--nowrap"><?= $contador++ ?></td>
                <td class="app-table__td"><strong><?= e($p['nombre_pnf']) ?></strong></td>
                <td class="app-table__td">
                    <div class="acciones-flex">
                        <button class="form-card__button btn-add editar-pnf btn-accion-tabla" title="Editar PNF" aria-label="Editar PNF" name="openModal" data-modal="modalActualizarPNF" data-id="<?= e($p['id_pnf']) ?>" data-nombre="<?= e($p['nombre_pnf']) ?>">
                            <svg class="svg-icon-no-pointer" width="30px" height="30px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M15.9087 3.87352C16.4681 3.31421 17.2266 3 18.0176 3C18.4093 3 18.7971 3.07714 19.1589 3.22702C19.5208 3.3769 19.8495 3.59658 20.1265 3.87352C20.4034 4.15046 20.6231 4.47924 20.773 4.84108C20.9229 5.20292 21 5.59074 21 5.98239C21 6.37404 20.9229 6.76186 20.773 7.1237C20.6231 7.48554 20.4034 7.81432 20.1265 8.09126L19.0231 9.19466C18.6326 9.58519 17.9994 9.58519 17.6089 9.19467L14.8053 6.39114C14.4148 6.00062 14.4148 5.36745 14.8053 4.97693L15.9087 3.87352ZM13.3911 7.80536C13.0006 7.41483 12.3674 7.41483 11.9769 7.80536L5.01084 14.7714C4.37004 15.4122 3.91545 16.2151 3.69566 17.0943L3.02986 19.7575C2.94467 20.0982 3.04452 20.4587 3.2929 20.7071C3.54128 20.9555 3.90177 21.0553 4.24254 20.9701L6.90572 20.3043C7.78488 20.0846 8.58778 19.63 9.22857 18.9892L16.1946 12.0231C16.5852 11.6326 16.5852 10.9994 16.1946 10.6089L13.3911 7.80536Z" fill="currentColor"/>
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M12 20C12 19.4477 12.4477 19 13 19L20 19C20.5523 19 21 19.4477 21 20C21 20.5523 20.5523 21 20 21L13 21C12.4477 21 12 20.5523 12 20Z" fill="currentColor"/>
                            </svg>
                        </button>
                        <button class="btn-eliminar btn-accion-tabla" title="Eliminar PNF" aria-label="Eliminar PNF" name="eliminarPnf" type="submit" data-id="<?= e($p['id_pnf']) ?>">
                            <svg class="svg-icon-no-pointer" width="30" height="30" viewBox="0 0 512 512" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                                <path d="M316.325 44.522V0H195.68l-.003 44.522H61.217v87.982h21.616c3.975 75.409 20.548 350.983 21.319 363.803L105.097 512h301.806l.944-15.694c.771-12.821 17.345-288.394 21.319-363.803h21.616V44.522H316.325zM229.069 33.391h53.866v11.13h-53.866V33.391zM375.458 478.609H136.542c-3.633-60.548-16.681-278.597-20.27-346.105h279.456c-3.588 67.503-16.637 285.551-20.27 346.105zM417.391 99.112H94.609V77.913h322.783v21.199z"/>
                                <path d="M239.304 167.947h33.391v280.031h-33.391z"/>
                            </svg>
                        </button>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="3" class="texto-vacio">Sin PNFs registrados.</td>
        </tr>
    <?php endif; ?>
</tbody>
                            </table>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include_once __DIR__."/modals/modalEditarRol.php"; ?>
    <?php include_once __DIR__."/modals/modalRegistrarRol.php"; ?>
    <?php include_once __DIR__."/modals/modalEditarCondicion.php"; ?>
    <?php include_once __DIR__."/modals/modalRegistrarCondicion.php"; ?>
    <?php include_once __DIR__."/modals/modalRegistrarOferta.php"; ?>
    <?php include_once __DIR__."/modals/modalRegistrarNucleo.php"; ?>
    <?php include_once __DIR__."/modals/modalActualizarNucleo.php"; ?>
    <?php include_once __DIR__."/modals/modalRegistrarPNF.php"; ?>
    <?php include_once __DIR__."/modals/modalActualizarPNF.php"; ?>
    
    <script src="assets/script/jquery-4.0.0.min.js"></script>
    <script src="assets/script/gestionOferta.js" defer></script>
    <script src="assets/script/gestion.js" defer></script>
    <script src="assets/script/gestionPNFNucleo.js" defer></script>
    <script src="assets/script/datatables.min.js" defer></script>

</main>