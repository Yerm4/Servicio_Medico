<?php

namespace app\router;

class ApiRouter {
    public function dispatch(string $endpoint): void {
        $controllerName = null;
        $method = null;
        $parameters = [];

        $routes = require dirname(__DIR__) . "/api.php";
        $httpMethod = $_SERVER["REQUEST_METHOD"] ?? "";

        foreach ($routes[$httpMethod] ?? [] as $routePattern => $action) {
            $pattern = "#^" . preg_replace('/\{[a-zA-Z0-9_]+\}/', '([^/]+)', $routePattern) . "$#";
            if (preg_match($pattern, $endpoint, $matches)) {
                [$controllerName, $method] = explode("@", $action);
                array_shift($matches);
                $parameters = $matches;
                break;
            }
        }

        if ($controllerName && $method) {
            header("Content-Type: application/json; charset=UTF-8");
            $className = "app\\controller\\" . $controllerName;
            $controller = new $className();
            if (method_exists($controller, $method)) {
                $controller->$method(...$parameters);
                exit();
            }

            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "El metodo " . $method . " del controlador no existe"]);
            exit();
        }

        if (str_starts_with($endpoint, "api/")) {
            header("Content-Type: application/json; charset=UTF-8");
            http_response_code(404);
            echo json_encode([
                "status" => "error",
                "message" => "La ruta: " . $endpoint . " no existe"
            ]);
            exit();
        }
    }
}
