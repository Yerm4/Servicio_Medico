<?php $temaActual = ($_COOKIE['app_theme'] ?? 'light') === 'dark' ? 'dark' : 'light'; ?>
<!DOCTYPE html>
<html lang="es" data-theme="<?= $temaActual ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="assets/media/img/uptaeb.png" type="image/x-icon">
    <link rel="preload" href="assets/css/style.css" as="style">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/datatables.min.css">
    <script src="assets/script/datatables.min.js" defer></script>
    <script src="assets/script/code.js" defer></script>
    <script src="assets/script/regex.js" defer></script>
    <script src="assets/script/modals.js" defer></script>
    <script src="assets/script/notificaciones.js?v=5" defer></script>
    <script src="assets/script/sidebar.js" defer></script>
    <script src="assets/script/theme.js" defer></script>

    <title><?= e(!empty($titulo) ? $titulo : "UPTAEB") ?></title>
</head>
<body>
    <a class="skip-link" href="#main-content">Saltar al contenido principal</a>
    <div id="toast-region" class="toast-region" popover="manual" role="region" aria-label="Notificaciones" aria-live="polite" aria-atomic="false"></div>
    <dialog id="confirm-dialog" class="modal-crud modal-confirmacion" aria-labelledby="confirm-title" aria-describedby="confirm-message">
        <div class="form-card">
            <h2 id="confirm-title" class="form-card__title">Confirmar acción</h2>
            <p id="confirm-message" class="confirm-message"></p>
            <form method="dialog" class="confirm-actions">
                <button type="submit" value="confirm" id="confirm-accept" class="confirm-button confirm-button--accept">
                    <span class="confirm-button__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="m9.2 16.2-4-4-1.4 1.4 5.4 5.4L20.5 7.7l-1.4-1.4z"/></svg>
                    </span>
                    <span data-confirm-label>Confirmar</span>
                </button>
                <button type="submit" value="cancel" class="confirm-button confirm-button--cancel" autofocus>
                    <span class="confirm-button__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M19 11H7.83l4.88-4.88L11.3 4.7 4 12l7.3 7.3 1.41-1.42L7.83 13H19z"/></svg>
                    </span>
                    <span>Cancelar</span>
                </button>
            </form>
        </div>
    </dialog>
    <header>
        <div class="top-menu">
            <?php if (!empty($_SESSION["cedula"])): ?>
            <button type="button" class="top-menu__toggle" data-menu-toggle aria-label="Abrir menú" aria-expanded="false" aria-controls="side-menu-principal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <?php endif; ?>
            <a href="./perfil" class="top-menu__perfil">
                <img class="top-menu__perfil-img" src="assets/media/img/uptaeb.png" alt="">
                <span class="top-menu__brand-copy">
                    <strong>Servicio Médico</strong>
                    <small>UPTAEB</small>
                </span>
            </a>
            <div class="top-menu__login">
                <button
                    type="button"
                    class="theme-toggle"
                    data-theme-toggle
                    aria-label="<?= $temaActual === 'dark' ? 'Activar modo claro' : 'Activar modo oscuro' ?>"
                    aria-pressed="<?= $temaActual === 'dark' ? 'true' : 'false' ?>"
                    title="Cambiar tema"
                >
                    <span class="theme-toggle__moon" aria-hidden="true">☾</span>
                    <span class="theme-toggle__sun" aria-hidden="true">☀</span>
                </button>
                <?php if (!empty($_SESSION["cedula"])): ?>
                <details class="top-menu__account">
                    <summary class="top-menu__account-trigger" aria-label="Abrir menú de cuenta">
                        <svg id="avatar" width="30" height="30" class="avatar" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                            <path d="m 8 1 c -1.65625 0 -3 1.34375 -3 3 s 1.34375 3 3 3 s 3 -1.34375 3 -3 s -1.34375 -3 -3 -3 z m -1.5 7 c -2.492188 0 -4.5 2.007812 -4.5 4.5 v 0.5 c 0 1.109375 0.890625 2 2 2 h 8 c 1.109375 0 2 -0.890625 2 -2 v -0.5 c 0 -2.492188 -2.007812 -4.5 -4.5 -4.5 z m 0 0" fill="currentColor"/>
                        </svg>
                    </summary>
                    <div id="avatarMenu" class="avatar__menu">
                        <a class="avatar__link" href="./perfil">Mi perfil</a>
                        <a class="avatar__link" href="./logout">Cerrar sesión</a>
                        <a class="avatar__link" href="assets/documents/manualUsuario.pdf" target="_blank" rel="noopener">Manual de usuario</a>
                    </div>
                </details>
                <?php endif ?>
            </div>
        </div>
    </header>