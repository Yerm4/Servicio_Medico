<?php
$titulo = "Login";
include __DIR__ . "/layout/header.php";
?>

<main class="login" id="main-content" tabindex="-1">
    <section class="login-shell" aria-label="Acceso al Servicio Médico">
        <div class="login-brand">
            <div class="login-brand__identity">
                <img src="assets/media/img/uptaeb.jpg" alt="Logotipo de UPTAEB">
                <span>Servicio Médico Universitario</span>
            </div>
            <div class="login-brand__message">
                <p class="login-brand__eyebrow">UPTAEB · Bienestar universitario</p>
                <h1>Tu salud, en un solo lugar.</h1>
                <p>Consulta tu historial médico y mantén tu información de salud al día.</p>
            </div>
            <p class="login-brand__footer">Universidad Politécnica Territorial Andrés Eloy Blanco</p>
        </div>

        <div class="login-card">
            <div class="login-card__heading">
                <p class="login-card__eyebrow">Portal de atención</p>
                <h2>Bienvenido</h2>
                <p>Ingresa tus credenciales para continuar.</p>
            </div>

            <form id="loginForm" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                <input type="hidden" name="form" value="login">
                <label class="login-form__label" for="inputCedula">Cédula de identidad
                    <input
                        class="form-card__input"
                        minlength="7"
                        inputmode="numeric"
                        autocomplete="username"
                        placeholder="Ej. V-1.532.423"
                        type="text"
                        name="cedula"
                        id="inputCedula"
                        aria-describedby="cedulaHint"
                        required
                    >
                    <small class="login-form__hint" id="cedulaHint">Ingresa al menos 7 dígitos para validar tu cuenta.</small>
                </label>
                <label class="login-form__label" for="loginPassword">Contraseña
                    <input
                        class="form-card__input"
                        autocomplete="current-password"
                        placeholder="Ingresa tu contraseña"
                        type="password"
                        name="password"
                        id="loginPassword"
                        required
                    >
                </label>
                <button class="form-card__button login-button" type="submit" disabled>Ingresar al sistema</button>
            </form>

            <div class="login-messages" aria-live="polite">
                <?php if (!empty($_SESSION["login_notif"])): ?>
                    <p class="login-message" role="alert"><?= e($_SESSION["login_notif"]); unset($_SESSION["login_notif"]) ?></p>
                <?php endif; ?>
                <?php if (!empty($_SESSION["registro_msg"])): ?>
                    <p class="login-message" role="status"><?= e($_SESSION["registro_msg"]); unset($_SESSION["registro_msg"]) ?></p>
                <?php endif; ?>
            </div>

            <p class="login-register">
                ¿No tienes una cuenta?
                <button type="button" name="openModal" data-modal="modalRegistrarUsuario" class="form-card__button login-register__link">Regístrate</button>
            </p>
            <p class="login-card__footer">© 2026 PNF Informática · UPTAEB</p>
        </div>
    </section>

    <?php include_once __DIR__ . "/modals/modalRegistrarUsuario.php"; ?>
</main>
    <script src="assets/script/jquery-4.0.0.min.js"></script>
    <script src="assets/script/login.js"></script>
</body>
</html>