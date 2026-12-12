<?php
if (empty($_SESSION["cedula"])) {
    header("Location: login");
    exit;
}

$titulo = "Reporte de Morbilidad";
include_once __DIR__ . "/layout/header.php";
?>

<main class="app-layout" id="main-content" tabindex="-1">
    <?php include_once __DIR__ . "/layout/sidebar.php"; ?>

    <section class="main-section report-page">
        <div class="page-head">
            <h1 class="page-title" id="reporteTitulo">Reporte de morbilidad</h1>
            <p class="page-intro">Genera el resumen de consultas por período.</p>
        </div>

        <form class="report-filter-form" action="./morbilidad" method="POST" target="_blank" id="formReporteMorbilidad" aria-labelledby="reporteTitulo">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="form" value="generar_reporte_morbilidad">

            <div class="report-filter-controls">
                <fieldset class="report-period-group">
                    <legend class="section-title">Período del reporte</legend>
                    <p class="section-description">Rango de fechas requerido.</p>
                    <div class="report-filter-dates">
                        <label class="form-card__label" for="reporte_fecha_inicio">Fecha de inicio
                            <input type="date" id="reporte_fecha_inicio" name="fecha_inicio" class="form-card__input" required>
                        </label>
                        <label class="form-card__label" for="reporte_fecha_fin">Fecha de fin
                            <input type="date" id="reporte_fecha_fin" name="fecha_fin" class="form-card__input" required>
                        </label>
                    </div>
                </fieldset>

                <section class="report-optional-filters" aria-labelledby="reporteFiltrosTitulo">
                    <h2 class="section-title" id="reporteFiltrosTitulo">Filtros opcionales</h2>
                    <p class="section-description">Sin selección: todos.</p>
                    <p class="section-description" id="reporte_filtros_estado" role="status" aria-live="polite">Cargando opciones de filtros…</p>
                    <div class="report-filter-error" id="reporte_filtros_error" role="alert" hidden></div>

                    <fieldset class="report-filter-group">
                        <legend>Tipos de beneficiario</legend>
                        <p class="section-description">Sin selección: todos.</p>
                        <div class="report-filter-options" id="reporte_tipos"></div>
                    </fieldset>

                    <div class="report-filter-location-grid">
                        <fieldset class="report-filter-group">
                            <legend>Núcleos</legend>
                            <p class="section-description">Sin selección: todos.</p>
                            <div class="report-filter-options" id="reporte_nucleos"></div>
                        </fieldset>
                        <fieldset class="report-filter-group">
                            <legend>PNF</legend>
                            <p class="section-description">Sin selección: todos.</p>
                            <div class="report-filter-options" id="reporte_pnfs"></div>
                        </fieldset>
                    </div>
                </section>
            </div>

            <div class="report-filter-footer">
                <button type="submit" class="form-card__button" id="reporte_generar">Generar reporte</button>
            </div>
        </form>
    </section>
</main>

    <script src="assets/script/reportes.js" defer></script>
