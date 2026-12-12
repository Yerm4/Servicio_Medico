<?php

namespace app\controller;

use app\model\NucleoPNF;
use app\model\Consulta;
use app\model\Condicion;
use app\model\Usuario;

class ViewController {
    public function showLogin(array $permisosUsuario = []): void {
        if (!empty($_SESSION["cedula"])) {
            $tienePanel = !empty($permisosUsuario["gestionar_usuarios"])
                || !empty($permisosUsuario["ver_consultas"])
                || !empty($permisosUsuario["gestionar_roles_permisos"]);
            header("Location: " . ($tienePanel ? "inicio" : "perfil"));
            exit();
        }

        $modeloOfertas = new NucleoPNF();
        $nucleos = $modeloOfertas->obtenerNucleos();
        $pnfs = $modeloOfertas->obtenerPNFS();
        $userModel = new Usuario();
        $tipos = $userModel->obtenerTipos();
        $inputs = $this->consumeFormInputs();

        if ($pnfs && $nucleos) {
            include_once __DIR__ . "/../views/login.php";
        }
    }

    public function showPerfil(array $permisosUsuario = []): void {
        $consultaModel = new Consulta();
        $misConsultas = $consultaModel->obtenerConsultasPorPaciente($_SESSION["cedula"]);
        $misCondiciones = $consultaModel->obtenerCondicionesPaciente($_SESSION["cedula"]);
        $miUsuario = (new Usuario())->obtenerPorCedula($_SESSION["cedula"] ?? '') ?? [];

        $paginaActual = 'perfil';

        include __DIR__ . "/../views/perfil.php";
    }

    public function showInicio(array $permisosUsuario = []): void {
        $consultaModel = new Consulta();
        $stats = $consultaModel->obtenerEstadisticasDashboard();
        $consultasRecientesDashboard = $consultaModel->obtenerConsultasRecientes(5);

        $userModel = new Usuario();
        $tipos = $userModel->obtenerTipos();
        $rolesList = $userModel->obtenerRoles();
        $defRol = $userModel->obtenerRolDefecto();
        $inputs = $this->consumeFormInputs();
        $rInput = isset($inputs['rol']) ? (int)$inputs['rol'] : $defRol;
        $nucleos = (new NucleoPNF())->obtenerNucleos();
        $miUsuario = $userModel->obtenerPorCedula($_SESSION["cedula"] ?? '') ?? [];

        $paginaActual = 'inicio';

        include __DIR__ . "/../views/inicio.php";
    }

    public function showUsuario(array $permisosUsuario = []): void {
        $paginaActual = 'usuarios';
        $userModel = new Usuario();
        $modeloOfertas = new NucleoPNF();
        $rolesList = $userModel->obtenerRoles();
        $defRol = $userModel->obtenerRolDefecto();
        $inputs = $this->consumeFormInputs();
        $rInput = isset($inputs['rol']) ? (int)$inputs['rol'] : $defRol;
        $tipos = $userModel->obtenerTipos();
        $nucleos = $modeloOfertas->obtenerNucleos();
        include __DIR__ . "/../views/usuarios.php";
    }

    public function showConsultas(array $permisosUsuario = []): void {
        $paginaActual = 'consultas';
        include __DIR__ . "/../views/consultas.php";
    }

    public function showConfiguracion(array $permisosUsuario = []): void {
        $userModel = new Usuario();
        $roles = [];
        $permisos = [];
        $rolePermMap = [];
        $condicionesRegistradas = [];

        if (!empty($permisosUsuario["gestionar_roles_permisos"])) {
            $roles = $userModel->obtenerRoles();
            $permisos = $userModel->obtenerPermisos();
            $rolesPermisos = $userModel->obtenerRolesPermisos();
            foreach ($rolesPermisos as $rp) {
                $rolePermMap[$rp['id_rol']][$rp['id_permiso']] = true;
            }
        }

        if (!empty($permisosUsuario["gestionar_condiciones"])) {
            $condicionesRegistradas = (new Condicion())->consultarCondiciones();
        }

        $modeloOfertas = new NucleoPNF();
        $nucleos = $modeloOfertas->obtenerNucleos();
        $pnfs = $modeloOfertas->obtenerPNFS();
        $ofertas = $modeloOfertas->obtenerOfertasActivas();

        $paginaActual = 'configuracion';
        include __DIR__ . "/../views/configuracion.php";
    }

    public function showReporteMorbilidad(array $permisosUsuario = []): void {
        $paginaActual = 'morbilidad';
        include __DIR__ . "/../views/reporte_morbilidad.php";
    }

    private function consumeFormInputs(): array {
        $inputs = $_SESSION['inputs'] ?? [];
        unset($_SESSION['inputs']);
        return is_array($inputs) ? $inputs : [];
    }
}
