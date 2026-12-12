<?php

namespace app\router;

use app\controller\ConsultaController;
use app\controller\ViewController;
use app\middleware\AccessControlMiddleware;

class WebRouter {
    private const VIEW_ACTIONS = [
        "login" => "showLogin",
        "perfil" => "showPerfil",
        "inicio" => "showInicio",
        "usuarios" => "showUsuario",
        "consultas" => "showConsultas",
        "configuracion" => "showConfiguracion",
        "morbilidad" => "showReporteMorbilidad"
    ];

    public function dispatch(): void {
        $route = $this->resolveRoute();
        $page = explode("/", $route)[0];

        if ($page === "logout") {
            session_unset();
            session_destroy();
            header("Location: login");
            exit();
        }

        $apiRouter = new ApiRouter();
        if (preg_match('#(api/.*)$#', $route, $matches)) {
            $apiRouter->dispatch($matches[1]);
        }

        $permissions = (new AccessControlMiddleware())->handle($page);
        $apiRouter->dispatch($page);

        if (
            ($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST"
            && ($_POST["form"] ?? null) === "generar_reporte_morbilidad"
        ) {
            (new ConsultaController())->generarReporteMorbilidad();
            exit();
        }

        if (isset(self::VIEW_ACTIONS[$page])) {
            $viewController = new ViewController();
            $viewController->{self::VIEW_ACTIONS[$page]}($permissions);
            return;
        }

        http_response_code(404);
        include dirname(__DIR__) . "/views/404.php";
    }

    private function resolveRoute(): string {
        if (isset($_GET["ruta"]) && $_GET["ruta"] !== '') {
            return trim($_GET["ruta"], "/");
        }

        if (php_sapi_name() === 'cli-server') {
            $path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), "/");
            return $path === '' || $path === 'index.php' ? 'login' : $path;
        }

        return "login";
    }
}
