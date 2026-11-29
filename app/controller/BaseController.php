<?php

namespace app\controller;

use app\traits\AuthorizationTrait;
use app\traits\ModelResponseTrait;

class BaseController {
    use AuthorizationTrait;
    use ModelResponseTrait;

    private $requestData = null;
    
    protected function jsonResponse($status, $message = "", $data = null, $redirect = null) {
        header("Content-Type: application/json; charset=UTF-8");
        echo json_encode($this->response($status, $message, $data, $redirect));
        exit();
    }

    // Acceso a controladores
    protected function requireLogin(string $message = "Debe iniciar sesión"): void {
        if (!$this->isAuthenticated()) {
            unset($_SESSION['cedula']);
            code(401);
            $this->jsonResponse("error", $message);
        }
    }

    protected function requirePermission(string $permiso, string $message): void {
        if (!$this->checkPerm($permiso)) {
            code(403);
            $this->jsonResponse("error", $message);
        }
    }

    protected function getRequestData(): array {
        if ($this->requestData !== null) {
            return $this->requestData;
        }

        $raw = file_get_contents("php://input");
        $jsonData = json_decode($raw, true);
        if (is_array($jsonData)) {
            $this->requestData = $jsonData;
        } elseif (!empty($_POST)) {
            $this->requestData = $_POST;
        } else {
            $this->requestData = [];
        }

        if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = $this->requestData['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
            $sessionToken = $_SESSION['csrf_token'] ?? '';

            if ($sessionToken === '' || $token === '' || !hash_equals($sessionToken, (string)$token)) {
                code(403);
                $this->jsonResponse('error', 'CSRF token inválido o ausente');
            }
        }

        return $this->requestData;
    }
}