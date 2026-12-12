<?php
namespace app\model;

use PDO;
use PDOException;
use app\model\BaseModel;
use app\traits\ModelResponseTrait;

class Usuario extends BaseModel {

    use ModelResponseTrait;
    public function registrar($cedula, $nombre, $apellido, $tipo, $fecha_nacimiento, $tlfprincipal, $tlfemergencia, $nombre_contacto_emergencia, $sexo, $direccion = '', $rol = null, $nucleo_id = null, $pnf_id = null, $contrasenaPlana = null) {
        try {
            $stmtCheck = $this->pdo->prepare("SELECT activo FROM usuarios WHERE cedula = :cedula LIMIT 1");
            $stmtCheck->execute([':cedula' => $cedula]);
            $usuarioExistente = $stmtCheck->fetch(PDO::FETCH_ASSOC);
    
            if ($usuarioExistente) {
                if ((int)$usuarioExistente['activo'] === 0) {
                    if ($contrasenaPlana !== null) {
                        $stmtActivar = $this->pdo->prepare("UPDATE usuarios SET activo = 1, contrasena = :hash, debe_cambiar_clave = 0, clave_temporal_expira = NULL WHERE cedula = :cedula");
                        $stmtActivar->execute([':cedula' => $cedula, ':hash' => password_hash($contrasenaPlana, PASSWORD_ARGON2I)]);
                    } else {
                        $stmtActivar = $this->pdo->prepare("UPDATE usuarios SET activo = 1, contrasena = :hash, debe_cambiar_clave = 1, clave_temporal_expira = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE cedula = :cedula");
                        $stmtActivar->execute([':cedula' => $cedula, ':hash' => password_hash($cedula . 'uptaeb', PASSWORD_ARGON2I)]);
                    }

                    return $this->response('ok', 'El usuario ha sido reactivado con éxito');
                }

                return $this->response('error', 'El usuario ya se encuentra registrado');
            }

            if ($contrasenaPlana !== null) {
                $contrasenaEncriptada = password_hash($contrasenaPlana, PASSWORD_ARGON2I);
                $debeCambiarClave = 0;
                $claveTemporalExpira = null;
            } else {
                $contrasenaEncriptada = password_hash($cedula . 'uptaeb', PASSWORD_ARGON2I);
                $debeCambiarClave = 1;
                $claveTemporalExpira = date('Y-m-d H:i:s', strtotime('+30 days'));
            }
    
            if ($rol === null) {
                $rol = $this->obtenerRolDefecto();
            }
    
            $this->pdo->beginTransaction();
    
            $stmtUsuario = $this->pdo->prepare("INSERT INTO usuarios (cedula, nombre, apellido, contrasena, debe_cambiar_clave, clave_temporal_expira, tipo, fecha_nacimiento, tlfprincipal, tlfemergencia, nombre_contacto_emergencia, sexo, direccion, rol) 
            VALUES (:cedula, :nombre, :apellido, :contrasena, :debe_cambiar_clave, :clave_temporal_expira, :tipo, :fecha_nacimiento, :tlfprincipal, :tlfemergencia, :nombre_contacto_emergencia, :sexo, :direccion, :rol)");
            $stmtUsuario->bindValue(':cedula', (int)$cedula, PDO::PARAM_INT);
            $stmtUsuario->bindValue(':nombre', $nombre);
            $stmtUsuario->bindValue(':apellido', $apellido);
            $stmtUsuario->bindValue(':contrasena', $contrasenaEncriptada);
            $stmtUsuario->bindValue(':debe_cambiar_clave', $debeCambiarClave, PDO::PARAM_INT);
            $stmtUsuario->bindValue(':clave_temporal_expira', $claveTemporalExpira, $claveTemporalExpira === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmtUsuario->bindValue(':tipo', (int)$tipo, PDO::PARAM_INT);
            $stmtUsuario->bindValue(':fecha_nacimiento', $fecha_nacimiento);
            $stmtUsuario->bindValue(':tlfprincipal', $tlfprincipal);
            $stmtUsuario->bindValue(':tlfemergencia', $tlfemergencia);
            $stmtUsuario->bindValue(':nombre_contacto_emergencia', $nombre_contacto_emergencia);
            $stmtUsuario->bindValue(':sexo', (int)$sexo, PDO::PARAM_INT);
            $stmtUsuario->bindValue(':direccion', $direccion);
            $stmtUsuario->bindValue(':rol', (int)$rol, PDO::PARAM_INT);
            $stmtUsuario->execute();
    
            // Asignación de núcleo y PNF
            if (!empty($nucleo_id) && !empty($pnf_id)) {
                $stmtPU = $this->pdo->prepare("INSERT INTO pnfs_usuarios (cedula_usuario, nucleo_id, pnf_id) 
                VALUES (:cedula, :nucleo_id, :pnf_id)");
                $stmtPU->execute([
                    ':cedula'    => (int)$cedula,
                    ':nucleo_id' => (int)$nucleo_id,
                    ':pnf_id'    => (int)$pnf_id
                ]);
            }
    
            $this->pdo->commit();
            
            return $this->response('ok', 'Usuario registrado exitosamente');
    
        } catch (PDOException $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('User registration failed: ' . $error->getMessage());
            return $this->response('error', 'No se pudo registrar el usuario.');
        }
    }
    
    public function login($cedula) {
        try { 
            $stmt = $this->pdo->prepare("SELECT u.*, (u.clave_temporal_expira IS NOT NULL AND u.clave_temporal_expira < NOW()) AS clave_vencida, t.nombre_tipo, r.nombre_rol, pu.nucleo_id, pu.pnf_id, n.nombre_nucleo, pnf.nombre_pnf 
                FROM usuarios u 
                LEFT JOIN lista_tipos t ON u.tipo = t.id_tipo 
                LEFT JOIN lista_roles r ON u.rol = r.id_rol 
                LEFT JOIN pnfs_usuarios pu ON u.cedula = pu.cedula_usuario 
                LEFT JOIN lista_nucleos n ON pu.nucleo_id = n.id_nucleo 
                LEFT JOIN lista_pnfs pnf ON pu.pnf_id = pnf.id_pnf 
                WHERE u.cedula = :cedula"); 
            
            $stmt->execute([':cedula' => $cedula]); 
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
            if (!$usuario) {
                return $this->response('error', 'El usuario no se encuentra registrado');
            }
        
            if ((int)$usuario['activo'] !== 1) { 
                return $this->response('error', 'El usuario está inactivo o eliminado'); 
            } 
        
            return $this->response('ok', 'Inicio de sesión exitoso', $usuario); 
        
        } catch (PDOException $e) {
            return $this->response('error', 'Error en la consulta: ' . $e->getMessage());
        }
    }

    public function obtenerPorCedula($cedula) {
        $stmt = $this->pdo->prepare("SELECT u.*, t.nombre_tipo, r.nombre_rol, pu.nucleo_id, pu.pnf_id, n.nombre_nucleo, pnf.nombre_pnf
            FROM usuarios u
            LEFT JOIN lista_tipos t ON u.tipo = t.id_tipo
            LEFT JOIN lista_roles r ON u.rol = r.id_rol
            LEFT JOIN pnfs_usuarios pu ON u.cedula = pu.cedula_usuario
            LEFT JOIN lista_nucleos n ON pu.nucleo_id = n.id_nucleo
            LEFT JOIN lista_pnfs pnf ON pu.pnf_id = pnf.id_pnf
            WHERE u.cedula = :cedula LIMIT 1");
        $stmt->execute([':cedula' => $cedula]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        return $usuario ?: null;
    }

    public function actualizarContrasena($cedula, $hash, $debeCambiarClave, $expira) {
        $stmt = $this->pdo->prepare("UPDATE usuarios SET contrasena = :hash, debe_cambiar_clave = :flag, clave_temporal_expira = :expira WHERE cedula = :cedula");
        $stmt->bindValue(':hash', $hash);
        $stmt->bindValue(':flag', (int)$debeCambiarClave, PDO::PARAM_INT);
        $stmt->bindValue(':expira', $expira, $expira === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':cedula', $cedula);
        return $stmt->execute();
    }

    public function actualizarDatosPropios($cedula, array $campos) {
        $permitidos = ['nombre', 'apellido', 'tlfprincipal', 'tlfemergencia', 'nombre_contacto_emergencia', 'direccion'];
        $asignaciones = [];
        $params = [':cedula' => $cedula];
        foreach ($permitidos as $campo) {
            if (array_key_exists($campo, $campos)) {
                $asignaciones[] = "{$campo} = :{$campo}";
                $params[':' . $campo] = $campos[$campo];
            }
        }
        if (!$asignaciones) {
            return false;
        }
        $stmt = $this->pdo->prepare("UPDATE usuarios SET " . implode(', ', $asignaciones) . " WHERE cedula = :cedula");
        return $stmt->execute($params);
    }

    public function obtenerBloqueoIntentos($cedula, $ip) {
        $stmt = $this->pdo->prepare("SELECT intentos, bloqueado_hasta, TIMESTAMPDIFF(SECOND, NOW(), bloqueado_hasta) AS restante_segundos FROM login_intentos WHERE cedula = :cedula AND ip = :ip LIMIT 1");
        $stmt->execute([':cedula' => $cedula, ':ip' => $ip]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    public function registrarFalloLogin($cedula, $ip) {
        $stmt = $this->pdo->prepare("INSERT INTO login_intentos (cedula, ip, intentos, bloqueado_hasta) VALUES (:cedula, :ip, 1, NULL)
            ON DUPLICATE KEY UPDATE
            bloqueado_hasta = IF(intentos + 1 >= 5, DATE_ADD(NOW(), INTERVAL 30 SECOND), bloqueado_hasta),
            intentos = intentos + 1");
        return $stmt->execute([':cedula' => $cedula, ':ip' => $ip]);
    }

    public function limpiarIntentosLogin($cedula, $ip) {
        $stmt = $this->pdo->prepare("DELETE FROM login_intentos WHERE cedula = :cedula AND ip = :ip");
        return $stmt->execute([':cedula' => $cedula, ':ip' => $ip]);
    }

    public function consultarUsuarios() {
        try {
            $stmt = $this->pdo->prepare("SELECT u.*, t.nombre_tipo, r.nombre_rol, pu.nucleo_id, pu.pnf_id, n.nombre_nucleo, pnf.nombre_pnf 
            FROM usuarios u
            LEFT JOIN lista_tipos t ON u.tipo = t.id_tipo
            LEFT JOIN lista_roles r ON u.rol = r.id_rol
            LEFT JOIN pnfs_usuarios pu ON u.cedula = pu.cedula_usuario
            LEFT JOIN lista_nucleos n ON pu.nucleo_id = n.id_nucleo
            LEFT JOIN lista_pnfs pnf ON pu.pnf_id = pnf.id_pnf
            WHERE u.activo = 1 
            ORDER BY u.fecha_creacion DESC 
            LIMIT 10");
            $stmt->execute();
            return $this->response("ok", "Resultados enviados", $stmt->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $e) {
            return $this->response("error", "Resultados enviados", $e->getMessage());
        }
    }

    public function eliminarUsuario($cedula) {
        try {
            $stmt = $this->pdo->prepare("UPDATE usuarios
            SET activo = 0 
            WHERE cedula = :cedula");
            $resultado = $stmt->execute(["cedula" => $cedula]);

            if (!$resultado) {
                return $this->response("error", "La consulta falló");
            } 

            $filasAfectadas = $stmt->rowCount();
            if ($filasAfectadas > 0) {
                return $this->response("ok", "Se elimino el usuario");
            } else {
                return $this->response("error", "No se encontro ese usuario");
            }
        } catch (PDOException $e) {
            return $this->response("error", $e->getMessage());
            }
    }

    public function cambiarEstadoUsuario($cedula, $activo) {
        try {
            $stmt = $this->pdo->prepare("UPDATE usuarios SET activo = :activo WHERE cedula = :cedula");
            $stmt->execute([
                ':activo' => (int)$activo,
                ':cedula' => $cedula
            ]);

            if ($stmt->rowCount() === 0) {
                $stmtExistencia = $this->pdo->prepare("SELECT activo FROM usuarios WHERE cedula = :cedula LIMIT 1");
                $stmtExistencia->execute([':cedula' => $cedula]);
                if ($stmtExistencia->fetch(PDO::FETCH_ASSOC) === false) {
                    return $this->response('error', 'No se encontró ese usuario');
                }
            }

            $mensaje = (int)$activo === 1
                ? 'El usuario fue reactivado con éxito'
                : 'El usuario fue desactivado con éxito';
            return $this->response('ok', $mensaje);
        } catch (PDOException $error) {
            error_log('User status update failed: ' . $error->getMessage());
            return $this->response('error', 'No se pudo actualizar el estado del usuario');
        }
    }

    public function buscarUsuarios($id) {
        try {
        
            $sql = "SELECT u.*, t.nombre_tipo, r.nombre_rol, pu.nucleo_id, pu.pnf_id, n.nombre_nucleo, pnf.nombre_pnf 
                    FROM usuarios u
                    LEFT JOIN lista_tipos t ON u.tipo = t.id_tipo
                    LEFT JOIN lista_roles r ON u.rol = r.id_rol
                    LEFT JOIN pnfs_usuarios pu ON u.cedula = pu.cedula_usuario
                    LEFT JOIN lista_nucleos n ON pu.nucleo_id = n.id_nucleo
                    LEFT JOIN lista_pnfs pnf ON pu.pnf_id = pnf.id_pnf
                    WHERE (u.cedula LIKE :id 
                    OR u.nombre LIKE :id 
                    OR u.apellido LIKE :id)
                    AND u.activo = 1
                    LIMIT 10"; 
                    
            $stmt = $this->pdo->prepare($sql);
            
            $stmt->execute([
                'id' => "%".$id."%"
            ]);
            
            return $this->response("ok", "Resultados enviados", $stmt->fetchAll(PDO::FETCH_ASSOC));
            
        } catch (PDOException $e) {
            return [];
        }
    }

    public function obtenerUsuariosListado($start, $length, $search, $orderName, $orderDirection) {
        $where = "1 = 1";
        $params = [];

        if ($search !== "") {
            $condiciones = [];
            $terminos = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($terminos as $indice => $termino) {
                $placeholder = ':termino' . $indice;
                $grupo = "CAST(u.cedula AS CHAR) LIKE {$placeholder}
                    OR u.nombre LIKE {$placeholder}
                    OR u.apellido LIKE {$placeholder}
                    OR t.nombre_tipo LIKE {$placeholder}
                    OR r.nombre_rol LIKE {$placeholder}";
                $digitos = preg_replace('/\D+/', '', $termino);
                if ($digitos !== '' && $digitos !== $termino) {
                    $grupo .= " OR CAST(u.cedula AS CHAR) LIKE :cedula{$indice}";
                    $params[':cedula' . $indice] = '%' . $digitos . '%';
                }
                $condiciones[] = "({$grupo})";
                $params[$placeholder] = '%' . addcslashes($termino, '\\%_') . '%';
            }
            $where .= ' AND (' . implode(' AND ', $condiciones) . ')';
        }

        $sortColumns = [
            'cedula' => 'u.cedula',
            'nombre' => 'u.nombre',
            'apellido' => 'u.apellido',
            'nombre_tipo' => 't.nombre_tipo',
            'fecha_nacimiento' => 'u.fecha_nacimiento',
            'tlfprincipal' => 'u.tlfprincipal',
            'activo' => 'u.activo'
        ];
        $orderBy = $sortColumns[$orderName] ?? 'u.fecha_creacion';
        $direction = $orderDirection === 'asc' ? 'ASC' : 'DESC';

        $join = "LEFT JOIN lista_tipos t ON u.tipo = t.id_tipo
            LEFT JOIN lista_roles r ON u.rol = r.id_rol
            LEFT JOIN pnfs_usuarios pu ON u.cedula = pu.cedula_usuario
            LEFT JOIN lista_nucleos n ON pu.nucleo_id = n.id_nucleo
            LEFT JOIN lista_pnfs pnf ON pu.pnf_id = pnf.id_pnf";

        $total = (int)$this->pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();

        $filteredSql = "SELECT COUNT(*) FROM usuarios u
            LEFT JOIN lista_tipos t ON u.tipo = t.id_tipo
            LEFT JOIN lista_roles r ON u.rol = r.id_rol
            WHERE " . $where;
        $filteredStmt = $this->pdo->prepare($filteredSql);
        $filteredStmt->execute($params);
        $filtered = (int)$filteredStmt->fetchColumn();

        $sql = "SELECT u.cedula, u.nombre, u.apellido, u.tipo, u.fecha_nacimiento,
            u.tlfprincipal, u.tlfemergencia, u.nombre_contacto_emergencia,
            u.direccion, u.activo, u.rol, u.sexo, u.fecha_creacion,
            t.nombre_tipo, r.nombre_rol, pu.nucleo_id, pu.pnf_id,
            n.nombre_nucleo, pnf.nombre_pnf
            FROM usuarios u " . $join . "
            WHERE " . $where . "
            ORDER BY " . $orderBy . " " . $direction . "
            LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $length < 0 ? $filtered : $length, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $start, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ];
    }

    public function actualizarUsuarioCompleto($cedula, $nombre, $apellido, $tipo, $fecha_nacimiento, $tlfprincipal, $nombre_contacto_emergencia, $tlfemergencia, $sexo, $direccion = '', $rol = null, $nucleo_id = null, $pnf_id = null, $contrasenaPlana = null) {
        try {
            $this->pdo->beginTransaction();

            if ($rol !== null) {
                $stmt = $this->pdo->prepare("UPDATE usuarios 
                SET nombre = :nombre, 
                    apellido = :apellido, 
                    tipo = :tipo, 
                    fecha_nacimiento = :fecha_nacimiento, 
                    tlfprincipal = :tlfprincipal, 
                    nombre_contacto_emergencia = :nombre_contacto_emergencia, 
                    tlfemergencia = :tlfemergencia, 
                    sexo = :sexo,
                    direccion = :direccion,
                    rol = :rol
                WHERE cedula = :cedula");
                $params = [
                    'nombre'                      => $nombre,
                    'apellido'                    => $apellido,
                    'tipo'                        => $tipo,
                    'fecha_nacimiento'            => $fecha_nacimiento,
                    'tlfprincipal'                => $tlfprincipal,
                    'nombre_contacto_emergencia'  => $nombre_contacto_emergencia,
                    'tlfemergencia'               => $tlfemergencia,
                    'sexo'                        => $sexo,
                    'direccion'                   => $direccion,
                    'rol'                         => $rol,
                    'cedula'                      => (int)$cedula
                ];
            } else {
                $stmt = $this->pdo->prepare("UPDATE usuarios 
                SET nombre = :nombre, 
                    apellido = :apellido, 
                    tipo = :tipo, 
                    fecha_nacimiento = :fecha_nacimiento, 
                    tlfprincipal = :tlfprincipal, 
                    nombre_contacto_emergencia = :nombre_contacto_emergencia, 
                    tlfemergencia = :tlfemergencia, 
                    sexo = :sexo,
                    direccion = :direccion
                WHERE cedula = :cedula");
                $params = [
                    'nombre'                      => $nombre,
                    'apellido'                    => $apellido,
                    'tipo'                        => $tipo,
                    'fecha_nacimiento'            => $fecha_nacimiento,
                    'tlfprincipal'                => $tlfprincipal,
                    'nombre_contacto_emergencia'  => $nombre_contacto_emergencia,
                    'tlfemergencia'               => $tlfemergencia,
                    'sexo'                        => $sexo,
                    'direccion'                   => $direccion,
                    'cedula'                      => (int)$cedula
                ];
            }
            $stmt->execute($params);

            if ($contrasenaPlana !== null && $contrasenaPlana !== '') {
                $stmtClave = $this->pdo->prepare("UPDATE usuarios SET contrasena = :hash, debe_cambiar_clave = 1, clave_temporal_expira = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE cedula = :cedula");
                $stmtClave->execute([':cedula' => (int)$cedula, ':hash' => password_hash($contrasenaPlana, PASSWORD_ARGON2I)]);
            }

            if ($nucleo_id !== null && $pnf_id !== null) {
                $sqlPU = "INSERT INTO pnfs_usuarios (cedula_usuario, nucleo_id, pnf_id) 
                        VALUES (:cedula, :nucleo_id, :pnf_id) 
                        ON DUPLICATE KEY UPDATE nucleo_id = :nucleo_id, pnf_id = :pnf_id";
                $stmtPU = $this->pdo->prepare($sqlPU);
                $stmtPU->execute([
                    ':cedula' => (int)$cedula,
                    ':nucleo_id' => (int)$nucleo_id,
                    ':pnf_id' => (int)$pnf_id
                ]);
            } else {
                $sqlDelPU = "DELETE FROM pnfs_usuarios WHERE cedula_usuario = :cedula";
                $stmtDelPU = $this->pdo->prepare($sqlDelPU);
                $stmtDelPU->execute([':cedula' => (int)$cedula]);
            }

            $this->pdo->commit();
            return $this->response("ok", "Usuario actualizado");
            
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return false;
        }

    }

    // Autorización de usuarios
    public function obtenerAutorizacionUsuario($cedula): array {
        try {
            $sql = "SELECT u.activo, lp.nombre_permiso
                    FROM usuarios u
                    LEFT JOIN roles_permisos rp ON u.rol = rp.id_rol
                    LEFT JOIN lista_permisos lp ON rp.id_permiso = lp.id_permiso
                    WHERE u.cedula = :cedula";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':cedula' => (int)$cedula]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$rows) {
                return ['activo' => false, 'permisos' => []];
            }

            $permisos = [];
            foreach ($rows as $row) {
                if ($row['nombre_permiso'] !== null) {
                    $permisos[] = $row['nombre_permiso'];
                }
            }

            return [
                'activo' => (int)$rows[0]['activo'] === 1,
                'permisos' => array_values(array_unique($permisos))
            ];
        } catch (PDOException $e) {
            error_log("Error en obtenerAutorizacionUsuario: " . $e->getMessage());
            return ['activo' => false, 'permisos' => []];
        }
    }

    public function obtenerRoles() {
        try {
            $stmt = $this->pdo->prepare("SELECT id_rol, nombre_rol, descripcion_rol FROM lista_roles ORDER BY id_rol");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function obtenerPermisos() {
        try {
            $stmt = $this->pdo->prepare("SELECT id_permiso, nombre_permiso, descripcion_permiso FROM lista_permisos ORDER BY id_permiso");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function obtenerRolesPermisos() {
        try {
            $stmt = $this->pdo->prepare("SELECT id_rol, id_permiso FROM roles_permisos");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function actualizarPermisosRoles(array $permisosPorRol): bool {
        try {
            $this->pdo->beginTransaction();
            $roles = $this->pdo->query("SELECT id_rol FROM lista_roles")->fetchAll(PDO::FETCH_COLUMN);
            $stmtDel = $this->pdo->prepare("DELETE FROM roles_permisos WHERE id_rol = :id_rol");
            $stmtIns = $this->pdo->prepare(
                "INSERT INTO roles_permisos (id_rol, id_permiso) VALUES (:id_rol, :id_permiso)"
            );

            foreach ($roles as $idRol) {
                $stmtDel->execute([':id_rol' => (int)$idRol]);
                $permisosIds = $permisosPorRol[$idRol] ?? [];

                if (!is_array($permisosIds)) {
                    $permisosIds = [$permisosIds];
                }

                foreach ($permisosIds as $idPermiso) {
                    $idPermiso = (int)$idPermiso;
                    if ($idPermiso > 0) {
                        $stmtIns->execute([
                            ':id_rol' => (int)$idRol,
                            ':id_permiso' => $idPermiso
                        ]);
                    }
                }
            }

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return false;
        }
    }

    public function crearRol($nombre, $descripcion) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO lista_roles (nombre_rol, descripcion_rol) VALUES (:nombre, :descripcion)");
            return $stmt->execute([
                ':nombre' => $nombre,
                ':descripcion' => $descripcion
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function eliminarRol($idRol) {
        try {
            $this->pdo->beginTransaction();
            $rolDefecto = $this->obtenerRolDefecto();
            if ((int)$idRol === (int)$rolDefecto) {
                $stmtNext = $this->pdo->prepare("SELECT id_rol FROM lista_roles WHERE id_rol != :id_rol LIMIT 1");
                $stmtNext->execute([':id_rol' => (int)$idRol]);
                $nextDefecto = $stmtNext->fetchColumn();
                if ($nextDefecto !== false) {
                    $stmtUpdateDef = $this->pdo->prepare("UPDATE configuracion SET rol_defecto = :next_def");
                    $stmtUpdateDef->execute([':next_def' => (int)$nextDefecto]);
                    $rolDefecto = $nextDefecto;
                } else {
                    $rolDefecto = null;
                }
            }

            if ($rolDefecto !== null) {
                $stmtUser = $this->pdo->prepare("UPDATE usuarios SET rol = :rol_defecto WHERE rol = :id_rol");
                $stmtUser->execute([
                    ':rol_defecto' => $rolDefecto,
                    ':id_rol' => (int)$idRol
                ]);
            } else {
                $stmtUser = $this->pdo->prepare("UPDATE usuarios SET rol = 0 WHERE rol = :id_rol");
                $stmtUser->execute([':id_rol' => (int)$idRol]);
            }

            $stmtRP = $this->pdo->prepare("DELETE FROM roles_permisos WHERE id_rol = :id_rol");
            $stmtRP->execute([':id_rol' => (int)$idRol]);

            $stmtRol = $this->pdo->prepare("DELETE FROM lista_roles WHERE id_rol = :id_rol");
            $stmtRol->execute([':id_rol' => (int)$idRol]);

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return false;
        }
    }

    public function actualizarRol($idRol, $nombre, $descripcion) {
        try {
            $stmt = $this->pdo->prepare("UPDATE lista_roles SET nombre_rol = :nombre, descripcion_rol = :descripcion WHERE id_rol = :id_rol");
            return $stmt->execute([
                ':nombre' => $nombre,
                ':descripcion' => $descripcion,
                ':id_rol' => (int)$idRol
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function obtenerRolDefecto() {
        try {
            $stmt = $this->pdo->prepare("SELECT rol_defecto FROM configuracion LIMIT 1");
            $stmt->execute();
            $rol = $stmt->fetchColumn();
            if ($rol === false) {
                $this->pdo->exec("INSERT INTO configuracion (rol_defecto) VALUES (1)");
                return 1;
            }
            return (int)$rol;
        } catch (PDOException $e) {
            return 1;
        }
    }

    public function actualizarRolDefecto($idRol) {
        try {
            $stmtCheck = $this->pdo->prepare("SELECT COUNT(*) FROM configuracion");
            $stmtCheck->execute();
            if ($stmtCheck->fetchColumn() == 0) {
                $stmt = $this->pdo->prepare("INSERT INTO configuracion (rol_defecto) VALUES (:rol)");
            } else {
                $stmt = $this->pdo->prepare("UPDATE configuracion SET rol_defecto = :rol");
            }
            return $stmt->execute([':rol' => (int)$idRol]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function obtenerTipos() {
        try {
            $stmt = $this->pdo->prepare("SELECT id_tipo, nombre_tipo FROM lista_tipos ORDER BY id_tipo ASC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function buscarPnfs() {
        try {
            $stmt = $this->pdo->prepare("select * from lista_pnfs");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        catch (PDOException $e) {
            return false;
        }
    }

    public function verificarCedula($cedula) {
        try {
            $stmt = $this->pdo->prepare("SELECT cedula FROM usuarios WHERE cedula = :cedula AND activo = 1 LIMIT 1");
            $stmt->execute([':cedula' => $cedula]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
            if ($usuario) {
                return $this->response('ok', 'La cédula existe en el sistema');
            } else {
                return $this->response('error', 'La cédula no se encuentra registrada');
            }
        } catch (PDOException $e) {
            return $this->response('error', 'Error en la base de datos: ' . $e->getMessage());
        }
    }
}