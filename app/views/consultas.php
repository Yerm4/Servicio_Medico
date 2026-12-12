<?php

if (empty($_SESSION["cedula"])) {
    header("Location: login");
    exit;
}

$titulo = "Consultas";
include_once __DIR__."/layout/header.php";
?>

<main class="app-layout" id="main-content" tabindex="-1">
    <?php include_once __DIR__."/layout/sidebar.php"; ?>

    <section class="main-section">
        <div class="page-head">
            <h1 class="page-title">Consultas</h1>
        </div>
        <div class="table-container">
            <div class="cabecera-tabla-global">
                <h2 class="section-title" id="consultas-recientes-heading">Consultas recientes</h2>
                <p class="page-intro" id="consultas-intro">Registra consultas y revísalas.</p>
                <div class="buscador-caja">
                    <div class="main-section__box transition" id="main-section-box"></div>
                </div>
                <?php if (!empty($permisosUsuario['realizar_consulta'])): ?>
                    <button type="button" name="openModal" data-modal="modalRegistrarConsulta" class="form-card__button form-card__button--fit btn-iniciar-consulta">Iniciar</button>
                <?php endif; ?>
            </div>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="consultas-recientes-heading" aria-describedby="consultas-intro">
            <table id="tablaRegistrosConsultas" class="app-table">
                <caption class="visually-hidden">Consultas recientes</caption>
                <thead>
                    <tr class="app-table__row-head">
                        <th scope="col" class="app-table__th">Fecha</th>
                        <th scope="col" class="app-table__th">Paciente</th>
                        <th scope="col" class="app-table__th">Motivo</th>
                        <th scope="col" class="app-table__th">Síntomas</th>
                        <th scope="col" class="app-table__th">Diagnóstico (CIE-10)</th>
                        <th scope="col" class="app-table__th">Acciones</th>
                    </tr>
                </thead>
                <tbody id="cuerpoTablaConsultas">
                    <tr><td colspan="6">Cargando consultas…</td></tr>
                </tbody>
            </table>
            </div>
        </div>
    </section>

    <!-- Modales vinculados a la vista -->
    <?php include_once __DIR__."/modals/modalRegistrarConsulta.php"; ?>
    <?php include_once __DIR__."/modals/modalActualizarConsulta.php"; ?>
    <?php include_once __DIR__."/modals/modalVerDetallesConsulta.php"; ?>
    <?php include_once __DIR__."/modals/modalBuscarConsulta.php"; ?>

    <script>
        const ES_MEDICO_O_DIRECTOR = <?= !empty($permisosUsuario['modificar_consulta']) ? 'true' : 'false' ?>;
    </script>
</main>

    <script src="assets/script/gestion.js" defer></script>