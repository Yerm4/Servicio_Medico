<?php
namespace app\traits;

use app\model\Usuario;

trait AuthorizationTrait {
    private $authorizationCache = [];

    // Verificación de sesión
    protected function isAuthenticated(?Usuario $usuarioModel = null): bool {
        $cedula = $_SESSION['cedula'] ?? null;
        if (empty($cedula)) {
            return false;
        }

        $autorizacion = $this->obtenerAutorizacion($cedula, $usuarioModel);
        return $autorizacion['activo'];
    }

    // Verificación de permisos
    protected function checkPerm(string $permiso, ?Usuario $usuarioModel = null): bool {
        $cedula = $_SESSION['cedula'] ?? null;
        if (empty($cedula)) {
            return false;
        }

        $autorizacion = $this->obtenerAutorizacion($cedula, $usuarioModel);
        return $autorizacion['activo'] && in_array($permiso, $autorizacion['permisos'], true);
    }

    private function obtenerAutorizacion(string $cedula, ?Usuario $usuarioModel = null): array {
        if (!isset($this->authorizationCache[$cedula])) {
            $usuarioModel = $usuarioModel ?? new Usuario();
            $this->authorizationCache[$cedula] = $usuarioModel->obtenerAutorizacionUsuario($cedula);
        }

        return $this->authorizationCache[$cedula];
    }
}
