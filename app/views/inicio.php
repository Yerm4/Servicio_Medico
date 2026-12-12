<?php
$titulo = "Inicio";
include_once __DIR__."/layout/header.php";
?>

<main class="app-layout" id="main-content" tabindex="-1">
    <?php include_once __DIR__."/layout/sidebar.php"; ?>

    <section class="main-section">
            <div class="dashboard-container">
                <div class="dashboard-cabecera">
                    <div class="page-head">
                        <h1 class="page-title">Panel de inicio</h1>
                        <p class="page-intro">Actividad reciente y totales del servicio.</p>
                    </div>
                    <div class="acciones-flex">
                        <?php if (!empty($permisosUsuario['realizar_consulta'])): ?>
                            <button type="button" name="openModal" data-modal="modalRegistrarConsulta" class="form-card__button form-card__button--grid-principal btn-iniciar-consulta">Iniciar</button>
                        <?php endif; ?>
                    </div>
                </div>

                <section class="dashboard-glance" aria-labelledby="dashboard-glance-title" aria-describedby="dashboard-glance-description">
                    <div>
                        <h2 class="section-title" id="dashboard-glance-title">De un vistazo</h2>
                        <p id="dashboard-glance-description" class="section-description">Actividad del servicio médico</p>
                    </div>
                    <div class="dashboard-stats-grid">
                        <article class="stat-card stat-card--today">
                            <div class="stat-card__number"><?= (int)($stats['consultas_hoy'] ?? 0) ?></div>
                            <div class="stat-card__label">Consultas de hoy</div>
                        </article>
                        <article class="stat-card">
                            <div class="stat-card__number"><?= (int)($stats['pacientes_atendidos'] ?? 0) ?></div>
                            <div class="stat-card__label">Pacientes únicos atendidos</div>
                        </article>
                        <article class="stat-card">
                            <div class="stat-card__number"><?= (int)($stats['total_consultas'] ?? 0) ?></div>
                            <div class="stat-card__label">Consultas realizadas</div>
                        </article>
                        <article class="stat-card">
                            <div class="stat-card__number"><?= (int)($stats['total_usuarios'] ?? 0) ?></div>
                            <div class="stat-card__label">Usuarios registrados</div>
                        </article>
                        <article class="stat-card">
                            <div class="stat-card__number"><?= (int)($stats['total_condiciones'] ?? 0) ?></div>
                            <div class="stat-card__label">Condiciones</div>
                        </article>
                    </div>
                </section>

                <div class="table-container">
                    <h2 class="section-title" id="ultimas-consultas-heading">Últimas consultas</h2>
                    <p id="ultimas-consultas-description" class="section-description">Fecha, paciente, médico y motivo.</p>
                    <?php if (empty($consultasRecientesDashboard)): ?>
                        <div class="contenedor-historial-vacio">
                            <p class="texto-vacio">Sin registros recientes.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-scroll" tabindex="0" role="region" aria-labelledby="ultimas-consultas-heading" aria-describedby="ultimas-consultas-description">
                        <table class="app-table">
                            <caption class="visually-hidden">Últimas consultas</caption>
                            <thead>
                                <tr class="app-table__row-head">
                                    <th scope="col" class="app-table__th">Fecha</th>
                                    <th scope="col" class="app-table__th">Paciente</th>
                                    <th scope="col" class="app-table__th">Médico Tratante</th>
                                    <th scope="col" class="app-table__th">Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($consultasRecientesDashboard as $c): ?>
                                    <tr class="app-table__row-body">
                                        <td class="app-table__td--nowrap"><?= e(date('d/m/Y H:i', strtotime($c['fecha_consulta']))) ?></td>
                                        <td class="app-table__td"><strong><?= e(($c['paciente_nombre'] ?? '') . ' ' . ($c['paciente_apellido'] ?? '')) ?></strong></td>
                                        <td class="app-table__td"><?= e(($c['medico_nombre'] ?? '') . ' ' . ($c['medico_apellido'] ?? '')) ?></td>
                                        <td class="app-table__td"><?= e($c['motivo_de_visita']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
    </section>

    <?php include_once __DIR__."/modals/modalRegistrarConsulta.php"; ?>
    <?php include_once __DIR__."/modals/modalActualizarConsulta.php"; ?>
    <?php include_once __DIR__."/modals/modalVerDetallesConsulta.php"; ?>
    <?php include_once __DIR__."/modals/modalBuscarConsulta.php"; ?>
    <?php include_once __DIR__."/modals/modalCambiarClave.php"; ?>

    <script>
        const ES_MEDICO_O_DIRECTOR = <?= !empty($permisosUsuario['modificar_consulta']) ? 'true' : 'false' ?>;
        const MI_USUARIO_DEBE_CAMBIAR_CLAVE = <?= !empty($miUsuario['debe_cambiar_clave']) ? 'true' : 'false' ?>;
    </script>
</main>

    <script src="assets/script/jquery-4.0.0.min.js"></script>
    <script src="assets/script/gestion.js" defer></script>
    <script src="assets/script/cuenta.js" defer></script>
