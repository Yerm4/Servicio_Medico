<?php

$titulo = "Usuarios";
include_once __DIR__."/layout/header.php";
?>


<main class="app-layout" id="main-content" tabindex="-1">
    <?php include_once __DIR__."/layout/sidebar.php"; ?>
    
    <section class="main-section">
    <div class="page-head">
        <h1 class="page-title">Usuarios</h1>
    </div>
    <div class="cabecera-tabla-global">
        <h2 class="section-title" id="usuarios-registrados-heading">Usuarios registrados</h2>
        <p class="page-intro" id="usuarios-intro">Gestiona cuentas, roles y accesos.</p>
        <div class="buscador-caja">
            <div class="main-section__box transition" id="main-section-box"></div>
        </div>
        <button type="button" name="openModal" data-modal="modalRegistrarUsuario" class="form-card__button form-card__button--fit">Registrar usuario</button>
    </div>
<div class="table-scroll" tabindex="0" role="region" aria-labelledby="usuarios-registrados-heading" aria-describedby="usuarios-intro">
<table id="tablaRegistros" class="app-table">
    <caption class="visually-hidden">Usuarios registrados</caption>
    <thead>
    <tr>
        <th scope="col" class="tabla-usuarios__title">Cédula</th>
        <th scope="col" class="tabla-usuarios__title">Nombre</th>
        <th scope="col" class="tabla-usuarios__title">Apellido</th>
        <th scope="col" class="tabla-usuarios__title">Tipo</th>
        <th scope="col" class="tabla-usuarios__title">Estado</th>
        <th scope="col" class="tabla-usuarios__title">Acciones</th>
    </tr>
    </thead>
    <tbody id="cuerpoTablaUsuarios">
        <tr><td colspan="6">Cargando usuarios…</td></tr>
    </tbody>
</table>
</div>
    </section>
    <script src="assets/script/gestionUsuario.js" defer></script>
    <!-- Modales -->
    <?php include_once __DIR__."/modals/modalRegistrarUsuario.php" ?>
    <?php include_once __DIR__."/modals/modalActualizarUsuario.php" ?>
    <?php include_once __DIR__."/modals/modalDetallesUsuario.php" ?>

</main>