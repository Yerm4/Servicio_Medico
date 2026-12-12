<?php
$tGestionarUsuarios = !empty($permisosUsuario["gestionar_usuarios"]);
$tVerConsultas = !empty($permisosUsuario["ver_consultas"]);
$tGestionarRoles = !empty($permisosUsuario["gestionar_roles_permisos"]);
$tGestionarCondiciones = !empty($permisosUsuario["gestionar_condiciones"]);
$tGestionarOferta = !empty($permisosUsuario["gestionar_oferta_academica"]);
$tConfiguracion = $tGestionarRoles || $tGestionarCondiciones || $tGestionarOferta;
$tGenerarReportes = !empty($permisosUsuario["generar_reportes"]);
$tInicio = $tGestionarUsuarios || $tVerConsultas || $tGestionarRoles;
?>
<nav class="side-menu" id="side-menu-principal" aria-label="Navegación principal">
    <div class="side-menu__group side-menu__group--main">
        <p class="side-menu__group-title">
            <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            <span>Menú</span>
        </p>
        <hr>
        <?php if ($tInicio): ?>
        <a href="./inicio" id="inicio" class="side-menu__link <?= $paginaActual === 'inicio' ? 'focus' : '' ?>" <?= $paginaActual === 'inicio' ? 'aria-current="page"' : '' ?>>
            <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m3 10 9-7 9 7M5 9v11h14V9M9 20v-6h6v6"/></svg>
            <span>Inicio</span>
        </a>
        <?php endif; ?>
        <?php if ($tGestionarUsuarios): ?>
            <a href="./usuarios" id="usuario" class="side-menu__link <?= $paginaActual === 'usuarios' ? 'focus' : '' ?>" <?= $paginaActual === 'usuarios' ? 'aria-current="page"' : '' ?>>
                <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Usuarios</span>
            </a>
        <?php endif; ?>
        <?php if ($tVerConsultas): ?>
            <a href="./consultas" id="consulta" class="side-menu__link <?= $paginaActual === 'consultas' ? 'focus' : '' ?>" <?= $paginaActual === 'consultas' ? 'aria-current="page"' : '' ?>>
                <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 3h10a2 2 0 0 1 2 2v16H5V5a2 2 0 0 1 2-2ZM9 3V2h6v1M8 10h8M8 14h5M8 18h3"/></svg>
                <span>Consultas</span>
            </a>
        <?php endif; ?>
        <?php if ($tGenerarReportes): ?>
            <a
                href="./morbilidad"
                id="reporte-morbilidad"
                class="side-menu__link <?= $paginaActual === 'morbilidad' ? 'focus' : '' ?>"
                <?= $paginaActual === 'morbilidad' ? 'aria-current="page"' : '' ?>
            >
                <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 19V5M4 19h17M8 16v-4M13 16V8M18 16V5"/></svg>
                <span>Morbilidad</span>
            </a>
        <?php endif; ?>
    </div>

    <?php if ($tConfiguracion): ?>
        <div class="side-menu__group side-menu__group--settings">
            <p id="configuracion" class="side-menu__group-title">
                <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="8" cy="6" r="2"/><circle cx="16" cy="12" r="2"/><circle cx="10" cy="18" r="2"/></svg>
                <span>Configuración</span>
            </p>
            <hr>
            <?php if ($tGestionarRoles): ?>
                <a href="./configuracion#general" id="sub-tab-general" data-config-section="general" class="side-menu__link side-menu__link--sub">
                    <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 21V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v16M8 7h8M8 11h8M8 15h5M3 21h18"/></svg>
                    <span>General</span>
                </a>
                <a href="./configuracion#roles" id="sub-tab-roles" data-config-section="roles" class="side-menu__link side-menu__link--sub">
                    <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>Roles y permisos</span>
                </a>
            <?php endif; ?>
            <?php if ($tGestionarCondiciones): ?>
                <a href="./configuracion#condiciones" id="sub-tab-condiciones" data-config-section="condiciones" class="side-menu__link side-menu__link--sub">
                    <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.8 8.6c0 5.2-8.8 11-8.8 11s-8.8-5.8-8.8-11A4.6 4.6 0 0 1 12 6.1a4.6 4.6 0 0 1 8.8 2.5Z"/><path d="M3.5 12h4l2-3 3 6 2-3h6"/></svg>
                    <span>Condiciones</span>
                </a>
            <?php endif; ?>
            <?php if ($tGestionarOferta): ?>
                <a href="./configuracion#nucleos" id="sub-tab-nucleos" data-config-section="nucleos" class="side-menu__link side-menu__link--sub">
                    <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V5l7-3 7 3v16M9 9h1M14 9h1M9 13h1M14 13h1M10 21v-4h4v4"/></svg>
                    <span>Núcleos</span>
                </a>
                <a href="./configuracion#pnf" id="sub-tab-pnf" data-config-section="pnf" class="side-menu__link side-menu__link--sub">
                    <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22V5.5ZM4 6h13M8 10h8M8 14h8"/></svg>
                    <span>PNFs</span>
                </a>
                <a href="./configuracion#ofertas" id="sub-tab-ofertas" data-config-section="ofertas" class="side-menu__link side-menu__link--sub">
                    <svg class="side-menu__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg>
                    <span>Ofertas académicas</span>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</nav>