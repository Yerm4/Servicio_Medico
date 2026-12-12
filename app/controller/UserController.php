<?php

namespace app\controller;

use app\face\ContFace;
use app\traits\DataTableTrait;

use app\model\Usuario;

class UserController extends BaseController implements ContFace {
    use DataTableTrait;

    public function login() {
        $data = $this->getRequestData();

        $cedula = cleanValue($data, "cedula");
        $cedula = preg_replace('/\D+/', '', (string)$cedula);
        $password = cleanValue($data, "password");

        if (empty($cedula) || empty($password)) {
            code(400);
            $this->jsonResponse("error", "Parece que intentaste enviar un campo vacío");
        }

        if (strlen($password) > 64) {
            code(400);
            $this->jsonResponse("error", "Contraseña invalida");
        }

        $lenCedula = strlen((string)$cedula);
        if ($lenCedula < 7 ||$lenCedula > 8) {
            code(400);
            $this->jsonResponse("error", "Cédula inválida");
        }

        $model = new Usuario();
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

        $bloqueo = $model->obtenerBloqueoIntentos($cedula, $ip);
        if ($bloqueo && (int)($bloqueo['restante_segundos'] ?? 0) > 0) {
            $restante = (int)$bloqueo['restante_segundos'];
            code(429);
            $this->jsonResponse("error", "Demasiados intentos. Espera {$restante} segundos.", ['retry_after' => $restante]);
        }

        $result = $model->login($cedula);
        $data = $result["data"] ?? null;
        if ($result["status"] !== "ok" || !$data) {
            $model->registrarFalloLogin($cedula, $ip);
            code(401);
            $this->jsonResponse("error", "Usuario o contraseña incorrectos");
        }

        $passwordCoincide = password_verify($password, $data["contrasena"]);
        if (!$passwordCoincide) {
            $model->registrarFalloLogin($cedula, $ip);
            $bloqueo = $model->obtenerBloqueoIntentos($cedula, $ip);
            $restante = (int)($bloqueo['restante_segundos'] ?? 0);
            if ($restante > 0) {
                code(429);
                $this->jsonResponse("error", "Demasiados intentos. Espera {$restante} segundos.", ['retry_after' => $restante]);
            }
            code(401);
            $this->jsonResponse("error", "Usuario o contraseña incorrectos");
        }

        if (!empty($data['debe_cambiar_clave']) && !empty($data['clave_vencida'])) {
            code(403);
            $this->jsonResponse("error", "Cuenta pendiente de activación. Contacta al servicio.");
        }

        $model->limpiarIntentosLogin($cedula, $ip);
        $autorizacion = $model->obtenerAutorizacionUsuario((string)$data["cedula"]);
        $permisos = $autorizacion['permisos'] ?? [];
        $destino = !empty(array_intersect($permisos, ['gestionar_usuarios', 'ver_consultas', 'gestionar_roles_permisos'])) ? 'inicio' : 'perfil';
        session_regenerate_id(true);
        $_SESSION["cedula"] = $data["cedula"];
        $this->jsonResponse("ok", "Logueado", null, $destino);
    }

    public function registrar($id = null) {
        if (!empty($_SESSION['cedula'])) {
            if (!$this->checkPerm("gestionar_usuarios")) {
                code(403);
                $this->jsonResponse("error", "No tiene permisos para registrar usuarios");
            }
        }

        $data = $this->getRequestData();

        $cedula                     = cleanValue($data, "cedula");
        $cedula                     = preg_replace('/\D+/', '', (string)$cedula);
        $nombre                     = cleanValue($data, "nombre");
        $apellido                   = cleanValue($data, "apellido");
        $tipo                       = cleanValue($data, "tipo");
        $fecha_nacimiento           = cleanValue($data, "fecha_nacimiento");
        $tlfprincipal               = cleanValue($data, "tlfprincipal");
        $nombre_contacto_emergencia = cleanValue($data, "nombre_contacto_emergencia");
        $tlfemergencia              = cleanValue($data, "tlfemergencia");
        $sexo                       = cleanValue($data, "sexo");
        $direccion                  = cleanValue($data, "direccion") ?? '';

        $nucleo_id = isset($data['nucleo_id']) && $data['nucleo_id'] !== '' ? (int)$data['nucleo_id'] : null;
        $pnf_id    = isset($data['pnf_id']) && $data['pnf_id'] !== '' ? (int)$data['pnf_id'] : null;

        $rol = null;
        if (isset($data['rol']) && $this->checkPerm('gestionar_roles_permisos')) {
            $rol = (int)$data['rol'];
        }

        if (empty($cedula) || empty($nombre) || empty($apellido) || empty($tipo) || 
            empty($fecha_nacimiento) || empty($tlfprincipal) || empty($tlfemergencia) || 
            empty($nombre_contacto_emergencia) || empty($sexo) || empty($direccion)) {
            code(400);
            $this->jsonResponse("error", "Por favor completa todos los campos requeridos");
        }

        if (!ctype_digit((string)$cedula)) {
            code(400);
            $this->jsonResponse("error", "La cédula solo debe contener números");
        }

        $lenCedula = strlen((string)$cedula);
        if ($lenCedula < 6 ||$lenCedula > 8) {
            code(400);
            $this->jsonResponse("error", "La cédula debe contener entre 6 y 8 dígitos");
        }

        if (strlen($nombre) > 30 || strlen($apellido) > 30) {
            code(400);
            $this->jsonResponse("error", "El nombre y el apellido no pueden exceder los 30 caracteres");
        }

        $modeloPaciente = new Usuario();

        $esPublico = empty($_SESSION['cedula']);
        $contrasenaPlana = null;
        if ($esPublico) {
            $contrasenaPlana = cleanValue($data, "contrasena");
            if (!$contrasenaPlana || !$this->contrasenaCumplePolicy($contrasenaPlana)) {
                code(400);
                $this->jsonResponse("error", "La contraseña debe tener mínimo 8 caracteres, una letra y un número.");
            }
        }

        $resultado = $modeloPaciente->registrar($cedula, $nombre,$apellido, $tipo,$fecha_nacimiento, 
            $tlfprincipal,$tlfemergencia, $nombre_contacto_emergencia,$sexo, 
            $direccion,$rol, $nucleo_id,$pnf_id, $contrasenaPlana
        );

        if ($resultado["status"] === "ok") {
            if (!empty($_SESSION["cedula"])) {
                code(201);
                $this->jsonResponse("ok", $resultado["message"] ?? "Usuario registrado con éxito");
            } else {
                session_regenerate_id(true);
                $_SESSION["cedula"] = $cedula;
                $autorizacion = $modeloPaciente->obtenerAutorizacionUsuario((string)$cedula);
                $permisos = $autorizacion['permisos'] ?? [];
                $destino = !empty(array_intersect($permisos, ['gestionar_usuarios', 'ver_consultas', 'gestionar_roles_permisos'])) ? 'inicio' : 'perfil';
                code(201);
                $this->jsonResponse("ok", $resultado["message"] ?? "Usuario registrado con éxito", null, $destino);
            }
        } else {
            code(400);
            $this->jsonResponse("error", $resultado["message"] ?? $resultado["msg"] ?? "Error al registrar el usuario");
        }
    }

    private function contrasenaCumplePolicy($contrasena): bool {
        return is_string($contrasena)
            && strlen($contrasena) >= 8
            && strlen($contrasena) <= 64
            && preg_match('/\p{L}/u', $contrasena) === 1
            && preg_match('/\d/', $contrasena) === 1;
    }

    public function cambiarMiContrasena() {
        $this->requireLogin("Debe iniciar sesión para cambiar su contraseña");

        $data = $this->getRequestData();
        $nueva = cleanValue($data, "nueva");
        if (!$nueva || !$this->contrasenaCumplePolicy($nueva)) {
            code(400);
            $this->jsonResponse("error", "La contraseña debe tener mínimo 8 caracteres, una letra y un número.");
        }

        $cedula = (string)($_SESSION['cedula'] ?? '');
        $modelo = new Usuario();
        $usuario = $modelo->obtenerPorCedula($cedula);
        if (!$usuario) {
            code(404);
            $this->jsonResponse("error", "Usuario no encontrado.");
        }

        if (empty($usuario['debe_cambiar_clave'])) {
            $actual = cleanValue($data, "actual");
            if (!$actual || !password_verify($actual, $usuario['contrasena'])) {
                code(401);
                $this->jsonResponse("error", "La contraseña actual no coincide.");
            }
        }

        $modelo->actualizarContrasena($cedula, password_hash($nueva, PASSWORD_ARGON2I), 0, null);
        session_regenerate_id(true);
        $this->jsonResponse("ok", "Contraseña actualizada.");
    }

    public function actualizarMiPerfil() {
        $this->requireLogin("Debe iniciar sesión para actualizar sus datos");

        $data = $this->getRequestData();
        $campos = [];

        foreach (['nombre', 'apellido'] as $campo) {
            if (array_key_exists($campo, $data)) {
                $valor = cleanValue($data, $campo);
                if ($valor === null || strlen($valor) > 30) {
                    code(400);
                    $this->jsonResponse("error", "Nombre y apellido son obligatorios (máx. 30 caracteres).");
                }
                $campos[$campo] = $valor;
            }
        }

        foreach (['tlfprincipal', 'tlfemergencia', 'nombre_contacto_emergencia', 'direccion'] as $campo) {
            if (array_key_exists($campo, $data)) {
                $campos[$campo] = cleanValue($data, $campo) ?? '';
            }
        }

        if (!$campos) {
            code(400);
            $this->jsonResponse("error", "Sin cambios.");
        }

        $modelo = new Usuario();
        if (!$modelo->actualizarDatosPropios((string)($_SESSION['cedula'] ?? ''), $campos)) {
            code(400);
            $this->jsonResponse("error", "No se pudo guardar.");
        }

        $this->jsonResponse("ok", "Datos actualizados.");
    }

    public function actualizar($id = null) {
        $this->requireLogin("Debe iniciar sesión para realizar esta acción");

        $data =$this->getRequestData();

        $cedula                     = cleanValue($data, "cedula");
        $cedula                     = preg_replace('/\D+/', '', (string)$cedula);
        $nombre                     = cleanValue($data, "nombre");
        $apellido                   = cleanValue($data, "apellido");
        $tipo                       = cleanValue($data, "tipo");
        $fecha_nacimiento           = cleanValue($data, "fecha_nacimiento");
        $tlfprincipal               = cleanValue($data, "tlfprincipal");
        $nombre_contacto_emergencia = cleanValue($data, "nombre_contacto_emergencia");
        $tlfemergencia              = cleanValue($data, "tlfemergencia");
        $sexo                       = cleanValue($data, "sexo");
        $direccion                  = cleanValue($data, "direccion") ?? '';

        $userModel = new Usuario();
        if ((string)$_SESSION['cedula'] === (string)$cedula && !$this->checkPerm('gestionar_usuarios', $userModel)) {
            $this->actualizarMiPerfil();
        }
        if ((string)$_SESSION['cedula'] !== (string)$cedula && !$this->checkPerm('gestionar_usuarios', $userModel)) {
            code(403);
            $this->jsonResponse("error", "No tiene permisos para actualizar este usuario");
        }

        $nucleo_id = isset($data['nucleo_id']) && $data['nucleo_id'] !== '' ? (int)$data['nucleo_id'] : null;
        $pnf_id    = isset($data['pnf_id']) && $data['pnf_id'] !== '' ? (int)$data['pnf_id'] : null;

        $rol = null;
        if (isset($data['rol']) && $this->checkPerm('gestionar_roles_permisos', $userModel)) {
            $rol = (int)$data['rol'];
        }

        if (empty($cedula)) {
            code(400);
            $this->jsonResponse("error", "La cédula es requerida para actualizar el usuario");
        }

        if (!ctype_digit((string)$cedula)) {
            code(400);
            $this->jsonResponse("error", "La cédula solo debe contener números");
        }

        if (strlen($nombre) > 30 || strlen($apellido) > 30) {
            code(400);
            $this->jsonResponse("error", "El nombre y el apellido no pueden exceder los 30 caracteres");
        }

        $contrasenaPlana = cleanValue($data, "contrasena");
        if ($contrasenaPlana !== null && !$this->contrasenaCumplePolicy($contrasenaPlana)) {
            code(400);
            $this->jsonResponse("error", "La contraseña debe tener mínimo 8 caracteres, una letra y un número.");
        }

        $guardado = $userModel->actualizarUsuarioCompleto($cedula, $nombre,$apellido, $tipo,$fecha_nacimiento, 
            $tlfprincipal,$nombre_contacto_emergencia, $tlfemergencia,$sexo, $direccion,$rol, $nucleo_id,$pnf_id, $contrasenaPlana
        );

        if (is_array($guardado) && ($guardado["status"] === "ok" || $guardado["status"] === "success")) {
            code(200);
            $this->jsonResponse("ok", "Usuario actualizado con éxito");
        } elseif ($guardado === true) {
            code(200);
            $this->jsonResponse("ok", "Usuario actualizado con éxito");
        } else {
            code(400);
            $this->jsonResponse("error", "No se realizaron cambios o hubo un fallo al actualizar");
        }
    }

    public function consultar($id = null) {
        $this->requireLogin();

        if (!$this->checkPerm("gestionar_usuarios") && !$this->checkPerm("ver_consultas")) {
            code(403);
            $this->jsonResponse("error", "No tiene permisos para buscar usuarios");
        }

        $model = new Usuario();

        if (empty($id) ||$id === "0") {
            $resultados =$model->consultarUsuarios();
        } else {
            $resultados = $model->buscarUsuarios($id);
        }

        $datos = isset($resultados["data"]) ? $resultados["data"] : $resultados;
        code(200);
        $this->jsonResponse("ok", "Resultados enviados", $datos);
    }

    public function listado() {
        if (empty($_SESSION['cedula'])) {
            $this->sendDataTableError(401, "Debe iniciar sesión");
        }

        if (!$this->checkPerm("gestionar_usuarios")) {
            $this->sendDataTableError(403, "No tiene permisos para gestionar usuarios");
        }

        $params = $this->getDataTableParams();

        $result = (new Usuario())->obtenerUsuariosListado(
            $params['start'],
            $params['length'],
            $params['search'],
            $params['orderName'],
            $params['orderDirection']
        );
        $this->sendDataTableResponse($params['draw'], $result);
    }

    public function obtenerUsuario($id = null) {
        $this->requireLogin();

        $cedula =$id ?? (isset($_GET['cedula']) ? trim($_GET['cedula']) : (isset($_GET['id']) ? trim($_GET['id']) : ''));

        if ((string)$_SESSION['cedula'] !== (string)$cedula && !$this->checkPerm("gestionar_usuarios")) {
            code(403);
            $this->jsonResponse("error", "No tiene permisos para consultar este usuario");
        }

        if (empty($cedula)) {
            code(400);
            $this->jsonResponse("error", "Cédula no proporcionada");
        }

        $model = new Usuario();$usuario = $model->login($cedula);

        if ($usuario && isset($usuario["status"]) && $usuario["status"] === "ok") {
            code(200);
            $this->jsonResponse("ok", "Usuario obtenido con éxito", $usuario["data"]);
        } else {
            code(404);
            $this->jsonResponse("error", "No se encontró el registro");
        }
    }

    public function eliminar($id) {
        $this->requireLogin();

        $this->requirePermission("gestionar_usuarios", "No tiene permisos para eliminar usuarios");
        $this->getRequestData();

        $id = cleanString($id);

        if (empty($id)) {
            code(400);
            $this->jsonResponse("error", "Cédula requerida para eliminar");
        }

        $userModel = new Usuario();$result = $userModel->eliminarUsuario($id);

        if (is_array($result) && ($result["status"] === "ok" || $result["status"] === "success")) {
            code(200);
            $this->jsonResponse("ok", "Usuario " . $id . " eliminado");
        } elseif ($result === true) {
            code(200);
            $this->jsonResponse("ok", "Usuario " . $id . " eliminado");
        } else {
            code(400);
            $this->jsonResponse("error", "No se pudo eliminar el usuario");
        }
    }

    public function cambiarEstado($id = null) {
        $this->requireLogin();
        $this->requirePermission("gestionar_usuarios", "No tiene permisos para modificar el estado de usuarios");

        $data = $this->getRequestData();
        $cedula = cleanString($id ?? '');
        $activo = $data['activo'] ?? null;

        if ($cedula === '' || !is_scalar($activo) || !in_array((string)$activo, ['0', '1'], true)) {
            code(400);
            $this->jsonResponse("error", "Cédula o estado de usuario inválido");
        }

        $resultado = (new Usuario())->cambiarEstadoUsuario($cedula, (int)$activo);
        if (($resultado['status'] ?? '') === 'ok') {
            code(200);
            $this->jsonResponse("ok", $resultado['message']);
        }

        code(($resultado['message'] ?? '') === 'No se encontró ese usuario' ? 404 : 500);
        $this->jsonResponse("error", $resultado['message'] ?? "No se pudo actualizar el estado del usuario");
    }

    public function registrarRol() {
        $this->requirePermission("gestionar_roles_permisos", "No tiene permisos para administrar roles y permisos");

        $data =$this->getRequestData();
        $nombreRol = cleanValue($data, 'nombre_rol');
        $descripcionRol = cleanValue($data, 'descripcion_rol') ?? '';

        if (empty($nombreRol)) {
            code(400);
            $this->jsonResponse("error", "El nombre del rol es obligatorio");
        }

        $userModel = new Usuario();
        $resultado =$userModel->crearRol($nombreRol,$descripcionRol);

        if ($resultado) {
            code(201);
            $this->jsonResponse("ok", "¡Rol creado exitosamente!");
        } else {
            code(400);
            $this->jsonResponse("error", "Hubo un error al crear el rol");
        }
    }

    public function actualizarRol() {
        $this->requirePermission("gestionar_roles_permisos", "No tiene permisos para administrar roles y permisos");

        $data = $this->getRequestData();$idRol = isset($data['id_rol']) ? (int)$data['id_rol'] : (isset($data['id']) ? (int)$data['id'] : 0);
        $nombreRol = cleanValue($data, 'nombre_rol');
        $descripcionRol = cleanValue($data, 'descripcion_rol') ?? '';

        if ($idRol <= 0 || empty($nombreRol)) {
            code(400);
            $this->jsonResponse("error", "Datos del rol inválidos");
        }

        $userModel = new Usuario();$resultado = $userModel->actualizarRol($idRol, $nombreRol,$descripcionRol);

        if ($resultado) {
            code(200);
            $this->jsonResponse("ok", "¡Rol actualizado con éxito!");
        } else {
            code(400);
            $this->jsonResponse("error", "No se pudo actualizar el rol");
        }
    }

    public function eliminarRol() {
        $this->requirePermission("gestionar_roles_permisos", "No tiene permisos para administrar roles y permisos");

        $data = $this->getRequestData();$idRol = isset($data['id_rol']) ? (int)$data['id_rol'] : (isset($data['id']) ? (int)$data['id'] : 0);

        if ($idRol <= 0) {
            code(400);
            $this->jsonResponse("error", "No se puede eliminar este rol");
        }

        $userModel = new Usuario();$resultado = $userModel->eliminarRol($idRol);

        if ($resultado) {
            code(200);
            $this->jsonResponse("ok", "¡Rol eliminado con éxito!");
        } else {
            code(400);
            $this->jsonResponse("error", "Hubo un error al intentar eliminar el rol");
        }
    }

    public function guardarRolesPermisos() {
        $this->requirePermission("gestionar_roles_permisos", "No tiene permisos para administrar roles y permisos");

        $data =$this->getRequestData();
        $postedPermisos =$data['permisos'] ?? [];

        $userModel = new Usuario();
        if (!is_array($postedPermisos) || !$userModel->actualizarPermisosRoles($postedPermisos)) {
            code(400);
            $this->jsonResponse("error", "No se pudieron actualizar los permisos");
        }

        code(200);
        $this->jsonResponse("ok", "¡Permisos actualizados con éxito!");
    }

    public function guardarConfiguracion() {
        $this->requirePermission("gestionar_roles_permisos", "No tiene permisos para administrar la configuración");

        $data = $this->getRequestData();$rolDefecto = isset($data['rol_defecto']) ? (int)$data['rol_defecto'] : 0;

        if ($rolDefecto <= 0) {
            code(400);
            $this->jsonResponse("error", "Seleccione un rol válido");
        }

        $userModel = new Usuario();$resultado = $userModel->actualizarRolDefecto($rolDefecto);

        if ($resultado) {
            code(200);
            $this->jsonResponse("ok", "¡Configuración general guardada con éxito!");
        } else {
            code(400);
            $this->jsonResponse("error", "No se pudo guardar la configuración");
        }
    }

    public function buscarPnfs() {
        $model = new Usuario();
        $pnfs =$model->buscarPnfs();
        code(200);
        $this->jsonResponse("ok", "Pnfs obtenidos", $pnfs ?: []);
    }

    public function verificarCedula($cedula) {
        $cedula = preg_replace('/\D+/', '', (string)cleanString($cedula));

        $model = new Usuario();
        $resp = $model->verificarCedula($cedula);

        code(200);
        if ($resp["status"] === "ok") {    
            $this->jsonResponse("ok", "El usuario existe");
        } else {
            $this->jsonResponse("error", "El usuario no existe");
        }
    }
}
