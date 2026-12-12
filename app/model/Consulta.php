<?php
namespace app\model;

use PDO;
use PDOException;
use app\model\BaseModel;

class Consulta extends BaseModel {

    public function buscarUsuario($query) {
        try {
            $terminos = preg_split('/\s+/', trim((string)$query), -1, PREG_SPLIT_NO_EMPTY);
            if (empty($terminos)) {
                return [];
            }

            $condiciones = [];
            $parametros = [];
            foreach ($terminos as $indice => $termino) {
                $placeholder = ':termino' . $indice;
                $grupo = "cedula LIKE {$placeholder} OR nombre LIKE {$placeholder} OR apellido LIKE {$placeholder}";
                $digitos = preg_replace('/\D+/', '', $termino);
                if ($digitos !== '' && $digitos !== $termino) {
                    $grupo .= " OR CAST(cedula AS CHAR) LIKE :cedula{$indice}";
                    $parametros[':cedula' . $indice] = '%' . $digitos . '%';
                }
                $condiciones[] = "({$grupo})";
                $parametros[$placeholder] = '%' . $termino . '%';
            }

            $sql = "SELECT cedula, nombre, apellido FROM usuarios
                    WHERE " . implode(' AND ', $condiciones) . "
                    AND activo = 1
                    ORDER BY apellido, nombre
                    LIMIT 10";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($parametros);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function buscarPatologia($query) {
        try {
            $sql = "SELECT codigo_icd, patologia FROM lista_patologias 
                    WHERE codigo_icd LIKE :query OR patologia LIKE :query 
                    LIMIT 10";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':query' => '%' . $query . '%']);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
    public function buscarCondicion($query) {
        try {
            $sql = "SELECT id, nombre_condicion, nombre_condicion AS condicion FROM lista_condiciones 
                    WHERE nombre_condicion LIKE :query 
                    LIMIT 10";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':query' => '%' . $query . '%']);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function obtenerCondicionesPaciente($cedula) {
        try {
            $sql = "SELECT c.id, c.nombre_condicion, c.nombre_condicion AS condicion 
                    FROM condiciones_usuarios cu
                    INNER JOIN lista_condiciones c ON cu.id_condicion = c.id
                    WHERE cu.cedula_usuario = :cedula";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':cedula' => (int)$cedula]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function registrarConsulta($cedulaPaciente, $cedulaMedico, $motivo, $observaciones, $sintomas, $diagnosticos, $condiciones = [], $medicamentoSuministrado = '') {
        try {
            $this->pdo->beginTransaction();

            $sqlConsulta = "INSERT INTO consulta_medica (id_usuario, id_medico, motivo_de_visita, observaciones, medicamento_suministrado) 
                            VALUES (:id_usuario, :id_medico, :motivo, :observaciones, :medicamento_suministrado)";
            $stmtConsulta = $this->pdo->prepare($sqlConsulta);
            $stmtConsulta->execute([
                ':id_usuario' => (int)$cedulaPaciente,
                ':id_medico' => (int)$cedulaMedico,
                ':motivo' => $motivo,
                ':observaciones' => $observaciones,
                ':medicamento_suministrado' => $medicamentoSuministrado
            ]);

            $idConsulta = $this->pdo->lastInsertId();

            if (!empty($sintomas) && is_array($sintomas)) {
                foreach ($sintomas as $sintoma) {
                    $sintomaClean = trim($sintoma);
                    if ($sintomaClean !== '') {
                        $stmtGet = $this->pdo->prepare("SELECT id_sintoma FROM lista_sintomas WHERE nombre_sintoma = :nombre");
                        $stmtGet->execute([':nombre' => $sintomaClean]);
                        $idSintoma = $stmtGet->fetchColumn();
                        if (!$idSintoma) {
                            $stmtIns = $this->pdo->prepare("INSERT INTO lista_sintomas (nombre_sintoma) VALUES (:nombre)");
                            $stmtIns->execute([':nombre' => $sintomaClean]);
                            $idSintoma = $this->pdo->lastInsertId();
                        }
                        $stmtSintoma = $this->pdo->prepare("INSERT IGNORE INTO sintomas_consulta (id_consulta, id_sintoma) VALUES (:id_consulta, :id_sintoma)");
                        $stmtSintoma->execute([
                            ':id_consulta' => $idConsulta,
                            ':id_sintoma' => $idSintoma
                        ]);
                    }
                }
            }

            if (!empty($diagnosticos) && is_array($diagnosticos)) {
                $sqlDiagnostico = "INSERT INTO diagnosticos_consulta (id_consulta, codigo_icd_diagnostico) 
                                   VALUES (:id_consulta, :codigo_icd)";
                $stmtDiagnostico = $this->pdo->prepare($sqlDiagnostico);
                foreach ($diagnosticos as $codigoIcd) {
                    $codigoIcdClean = trim($codigoIcd);
                    if ($codigoIcdClean !== '') {
                        $stmtDiagnostico->execute([
                            ':id_consulta' => $idConsulta,
                            ':codigo_icd' => $codigoIcdClean
                        ]);
                    }
                }
            }

            $sqlDelCondiciones = "DELETE FROM condiciones_usuarios WHERE cedula_usuario = :cedula";
            $stmtDelCond = $this->pdo->prepare($sqlDelCondiciones);
            $stmtDelCond->execute([':cedula' => (int)$cedulaPaciente]);

            if (!empty($condiciones) && is_array($condiciones)) {
                $sqlInsCondicion = "INSERT INTO condiciones_usuarios (cedula_usuario, id_condicion) VALUES (:cedula, :id_condicion)";
                $stmtInsCond = $this->pdo->prepare($sqlInsCondicion);
                foreach ($condiciones as $idCondicion) {
                    $idCondicionClean = (int)$idCondicion;
                    if ($idCondicionClean > 0) {
                        $stmtInsCond->execute([
                            ':cedula' => (int)$cedulaPaciente,
                            ':id_condicion' => $idCondicionClean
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
            error_log('Medical consultation registration failed: ' . $e->getMessage());
            return false;
        }
    }

    public function obtenerConsultasPorPaciente($cedula) {
        try {
            $stmt = $this->pdo->prepare("SELECT c.id, c.id_usuario, c.id_medico, c.motivo_de_visita, c.observaciones, c.medicamento_suministrado, c.fecha_consulta,
                                        u.nombre AS medico_nombre, u.apellido AS medico_apellido 
                                        FROM consulta_medica c
                                        LEFT JOIN usuarios u ON c.id_medico = u.cedula
                                        WHERE c.id_usuario = :cedula
                                        ORDER BY c.fecha_consulta DESC");
            $stmt->execute([':cedula' => $cedula]);
            $consultas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $sqlCondiciones = "SELECT c.nombre_condicion 
                               FROM condiciones_usuarios cu
                               INNER JOIN lista_condiciones c ON cu.id_condicion = c.id
                               WHERE cu.cedula_usuario = :cedula";
            $stmtC = $this->pdo->prepare($sqlCondiciones);
            $stmtC->execute([':cedula' => $cedula]);
            $condiciones = $stmtC->fetchAll(PDO::FETCH_COLUMN);

            foreach ($consultas as &$c) {
                $c['condiciones_cronicas'] = $condiciones;

                $sqlSintomas = "SELECT l.nombre_sintoma FROM sintomas_consulta s INNER JOIN lista_sintomas l ON s.id_sintoma = l.id_sintoma WHERE s.id_consulta = :id_consulta";
                $stmtS = $this->pdo->prepare($sqlSintomas);
                $stmtS->execute([':id_consulta' => $c['id']]);
                $c['sintomas'] = $stmtS->fetchAll(PDO::FETCH_COLUMN);

                $sqlDiagnosticos = "SELECT d.codigo_icd_diagnostico, p.patologia 
                                    FROM diagnosticos_consulta d
                                    LEFT JOIN lista_patologias p ON d.codigo_icd_diagnostico = p.codigo_icd
                                    WHERE d.id_consulta = :id_consulta";
                $stmtD = $this->pdo->prepare($sqlDiagnosticos);
                $stmtD->execute([':id_consulta' => $c['id']]);
                $c['diagnosticos'] = $stmtD->fetchAll(PDO::FETCH_ASSOC);
            }

            return $consultas;
        } catch (PDOException $e) {
            return [];
        }
    }

    public function obtenerConsultasListado($start, $length, $search, $orderName, $orderDirection) {
        $where = "1 = 1";
        $params = [];

        if ($search !== "") {
            $condiciones = [];
            $terminos = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($terminos as $indice => $termino) {
                $placeholder = ':termino' . $indice;
                $grupo = "CAST(c.id_usuario AS CHAR) LIKE {$placeholder}
                    OR u.nombre LIKE {$placeholder}
                    OR u.apellido LIKE {$placeholder}
                    OR m.nombre LIKE {$placeholder}
                    OR m.apellido LIKE {$placeholder}
                    OR c.motivo_de_visita LIKE {$placeholder}
                    OR c.observaciones LIKE {$placeholder}";
                $digitos = preg_replace('/\D+/', '', $termino);
                if ($digitos !== '' && $digitos !== $termino) {
                    $grupo .= " OR CAST(c.id_usuario AS CHAR) LIKE :cedula{$indice}";
                    $params[':cedula' . $indice] = '%' . $digitos . '%';
                }
                $condiciones[] = "({$grupo})";
                $params[$placeholder] = '%' . addcslashes($termino, '\\%_') . '%';
            }
            $where .= ' AND (' . implode(' AND ', $condiciones) . ')';
        }

        $sortColumns = [
            'fecha_consulta' => 'c.fecha_consulta',
            'paciente' => 'u.apellido',
            'medico' => 'm.apellido',
            'motivo_de_visita' => 'c.motivo_de_visita'
        ];
        $orderBy = $sortColumns[$orderName] ?? 'c.fecha_consulta';
        $direction = $orderDirection === 'asc' ? 'ASC' : 'DESC';

        $baseJoin = "LEFT JOIN usuarios u ON c.id_usuario = u.cedula
            LEFT JOIN usuarios m ON c.id_medico = m.cedula";

        $total = (int)$this->pdo->query("SELECT COUNT(*) FROM consulta_medica")->fetchColumn();

        $filteredStmt = $this->pdo->prepare("SELECT COUNT(*) FROM consulta_medica c " . $baseJoin . " WHERE " . $where);
        $filteredStmt->execute($params);
        $filtered = (int)$filteredStmt->fetchColumn();

        $sql = "SELECT c.id, c.id_usuario, c.id_medico, c.motivo_de_visita,
            c.observaciones, c.medicamento_suministrado, c.fecha_consulta,
            u.nombre AS paciente_nombre, u.apellido AS paciente_apellido,
            m.nombre AS medico_nombre, m.apellido AS medico_apellido
            FROM consulta_medica c " . $baseJoin . "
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
        $consultas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($consultas as &$consulta) {
            $sintomasStmt = $this->pdo->prepare("SELECT l.nombre_sintoma
                FROM sintomas_consulta s
                INNER JOIN lista_sintomas l ON s.id_sintoma = l.id_sintoma
                WHERE s.id_consulta = :id");
            $sintomasStmt->execute([':id' => $consulta['id']]);
            $consulta['sintomas'] = $sintomasStmt->fetchAll(PDO::FETCH_COLUMN);

            $diagnosticosStmt = $this->pdo->prepare("SELECT d.codigo_icd_diagnostico, p.patologia
                FROM diagnosticos_consulta d
                LEFT JOIN lista_patologias p ON d.codigo_icd_diagnostico = p.codigo_icd
                WHERE d.id_consulta = :id");
            $diagnosticosStmt->execute([':id' => $consulta['id']]);
            $consulta['diagnosticos'] = $diagnosticosStmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return [
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $consultas
        ];
    }

    public function actualizarConsulta($idConsulta, $motivo, $observaciones, $sintomas, $diagnosticos, $condiciones = [], $medicamentoSuministrado = '') {
        try {
            $this->pdo->beginTransaction();

            $sql = "UPDATE consulta_medica SET motivo_de_visita = :motivo, observaciones = :observaciones, medicamento_suministrado = :medicamento_suministrado 
                    WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':motivo' => $motivo,
                ':observaciones' => $observaciones,
                ':medicamento_suministrado' => $medicamentoSuministrado,
                ':id' => $idConsulta
            ]);

            $sqlDelSintomas = "DELETE FROM sintomas_consulta WHERE id_consulta = :id_consulta";
            $stmtDelS = $this->pdo->prepare($sqlDelSintomas);
            $stmtDelS->execute([':id_consulta' => $idConsulta]);

            if (!empty($sintomas) && is_array($sintomas)) {
                foreach ($sintomas as $sintoma) {
                    $sintomaClean = trim($sintoma);
                    if ($sintomaClean !== '') {
                        $stmtGet = $this->pdo->prepare("SELECT id_sintoma FROM lista_sintomas WHERE nombre_sintoma = :nombre");
                        $stmtGet->execute([':nombre' => $sintomaClean]);
                        $idSintoma = $stmtGet->fetchColumn();
                        if (!$idSintoma) {
                            $stmtIns = $this->pdo->prepare("INSERT INTO lista_sintomas (nombre_sintoma) VALUES (:nombre)");
                            $stmtIns->execute([':nombre' => $sintomaClean]);
                            $idSintoma = $this->pdo->lastInsertId();
                        }
                        $stmtSintoma = $this->pdo->prepare("INSERT IGNORE INTO sintomas_consulta (id_consulta, id_sintoma) VALUES (:id_consulta, :id_sintoma)");
                        $stmtSintoma->execute([
                            ':id_consulta' => $idConsulta,
                            ':id_sintoma' => $idSintoma
                        ]);
                    }
                }
            }

            $sqlDelDiagnosticos = "DELETE FROM diagnosticos_consulta WHERE id_consulta = :id_consulta";
            $stmtDelD = $this->pdo->prepare($sqlDelDiagnosticos);
            $stmtDelD->execute([':id_consulta' => $idConsulta]);

            if (!empty($diagnosticos) && is_array($diagnosticos)) {
                $sqlInsDiagnostico = "INSERT INTO diagnosticos_consulta (id_consulta, codigo_icd_diagnostico) 
                                      VALUES (:id_consulta, :codigo_icd)";
                $stmtInsD = $this->pdo->prepare($sqlInsDiagnostico);
                foreach ($diagnosticos as $codigoIcd) {
                    $codigoIcdClean = trim($codigoIcd);
                    if ($codigoIcdClean !== '') {
                        $stmtInsD->execute([
                            ':id_consulta' => $idConsulta,
                            ':codigo_icd' => $codigoIcdClean
                        ]);
                    }
                }
            }

            $sqlCedula = "SELECT id_usuario FROM consulta_medica WHERE id = :id";
            $stmtCedula = $this->pdo->prepare($sqlCedula);
            $stmtCedula->execute([':id' => $idConsulta]);
            $cedulaPaciente = $stmtCedula->fetchColumn();

            if ($cedulaPaciente) {
                $sqlDelCondiciones = "DELETE FROM condiciones_usuarios WHERE cedula_usuario = :cedula";
                $stmtDelCond = $this->pdo->prepare($sqlDelCondiciones);
                $stmtDelCond->execute([':cedula' => (int)$cedulaPaciente]);

                if (!empty($condiciones) && is_array($condiciones)) {
                    $sqlInsCondicion = "INSERT INTO condiciones_usuarios (cedula_usuario, id_condicion) VALUES (:cedula, :id_condicion)";
                    $stmtInsCond = $this->pdo->prepare($sqlInsCondicion);
                    foreach ($condiciones as $idCondicion) {
                        $idCondicionClean = (int)$idCondicion;
                        if ($idCondicionClean > 0) {
                            $stmtInsCond->execute([
                                ':cedula' => (int)$cedulaPaciente,
                                ':id_condicion' => $idCondicionClean
                            ]);
                        }
                    }
                }
            }

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Medical consultation update failed: ' . $e->getMessage());
            return false;
        }
    }

    public function obtenerConsultasRecientes($limit = 10, $offset = 0) {
        try {
            $sql = "SELECT c.id, c.id_usuario, c.id_medico, c.motivo_de_visita, c.observaciones, c.medicamento_suministrado, c.fecha_consulta,
                           u.nombre AS paciente_nombre, u.apellido AS paciente_apellido,
                           m.nombre AS medico_nombre, m.apellido AS medico_apellido 
                    FROM consulta_medica c
                    LEFT JOIN usuarios u ON c.id_usuario = u.cedula
                    LEFT JOIN usuarios m ON c.id_medico = m.cedula
                    ORDER BY c.fecha_consulta DESC
                    LIMIT :limit OFFSET :offset";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            $consultas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($consultas as &$c) {
                $sqlSintomas = "SELECT l.nombre_sintoma FROM sintomas_consulta s INNER JOIN lista_sintomas l ON s.id_sintoma = l.id_sintoma WHERE s.id_consulta = :id_consulta";
                $stmtS = $this->pdo->prepare($sqlSintomas);
                $stmtS->execute([':id_consulta' => $c['id']]);
                $c['sintomas'] = $stmtS->fetchAll(PDO::FETCH_COLUMN);

                $sqlDiagnosticos = "SELECT d.codigo_icd_diagnostico, p.patologia 
                                    FROM diagnosticos_consulta d
                                    LEFT JOIN lista_patologias p ON d.codigo_icd_diagnostico = p.codigo_icd
                                    WHERE d.id_consulta = :id_consulta";
                $stmtD = $this->pdo->prepare($sqlDiagnosticos);
                $stmtD->execute([':id_consulta' => $c['id']]);
                $c['diagnosticos'] = $stmtD->fetchAll(PDO::FETCH_ASSOC);
            }

            return $consultas;
        } catch (PDOException $e) {
            return [];
        }
    }

    public function buscarConsultas($query, $limit = 20, $offset = 0) {
        try {
            $terminos = preg_split('/\s+/', trim((string)$query), -1, PREG_SPLIT_NO_EMPTY);
            if (empty($terminos)) {
                return [];
            }

            $condiciones = [];
            $parametros = [];
            foreach ($terminos as $indice => $termino) {
                $placeholder = ':termino' . $indice;
                $grupo = "c.id_usuario LIKE {$placeholder}
                    OR u.nombre LIKE {$placeholder}
                    OR u.apellido LIKE {$placeholder}
                    OR m.nombre LIKE {$placeholder}
                    OR m.apellido LIKE {$placeholder}
                    OR c.motivo_de_visita LIKE {$placeholder}";
                $digitos = preg_replace('/\D+/', '', $termino);
                if ($digitos !== '' && $digitos !== $termino) {
                    $grupo .= " OR CAST(c.id_usuario AS CHAR) LIKE :cedula{$indice}";
                    $parametros[':cedula' . $indice] = '%' . $digitos . '%';
                }
                $condiciones[] = "({$grupo})";
                $parametros[$placeholder] = '%' . $termino . '%';
            }

            $sql = "SELECT c.id, c.id_usuario, c.id_medico, c.motivo_de_visita, c.observaciones, c.medicamento_suministrado, c.fecha_consulta,
                           u.nombre AS paciente_nombre, u.apellido AS paciente_apellido,
                           m.nombre AS medico_nombre, m.apellido AS medico_apellido 
                    FROM consulta_medica c
                    LEFT JOIN usuarios u ON c.id_usuario = u.cedula
                    LEFT JOIN usuarios m ON c.id_medico = m.cedula
                    WHERE " . implode(' AND ', $condiciones) . "
                    ORDER BY c.fecha_consulta DESC
                    LIMIT :limit OFFSET :offset";
            $stmt = $this->pdo->prepare($sql);
            foreach ($parametros as $placeholder => $valor) {
                $stmt->bindValue($placeholder, $valor, PDO::PARAM_STR);
            }
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            $consultas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($consultas as &$c) {
                $sqlSintomas = "SELECT l.nombre_sintoma FROM sintomas_consulta s INNER JOIN lista_sintomas l ON s.id_sintoma = l.id_sintoma WHERE s.id_consulta = :id_consulta";
                $stmtS = $this->pdo->prepare($sqlSintomas);
                $stmtS->execute([':id_consulta' => $c['id']]);
                $c['sintomas'] = $stmtS->fetchAll(PDO::FETCH_COLUMN);

                $sqlDiagnosticos = "SELECT d.codigo_icd_diagnostico, p.patologia 
                                    FROM diagnosticos_consulta d
                                    LEFT JOIN lista_patologias p ON d.codigo_icd_diagnostico = p.codigo_icd
                                    WHERE d.id_consulta = :id_consulta";
                $stmtD = $this->pdo->prepare($sqlDiagnosticos);
                $stmtD->execute([':id_consulta' => $c['id']]);
                $c['diagnosticos'] = $stmtD->fetchAll(PDO::FETCH_ASSOC);
            }

            return $consultas;
        } catch (PDOException $e) {
            return [];
        }
    }

    public function obtenerConsultaPorId($idConsulta) {
        try {
            $sql = "SELECT c.id, c.id_usuario, c.id_medico, c.motivo_de_visita, c.observaciones, c.medicamento_suministrado, c.fecha_consulta,
                           u.nombre AS paciente_nombre, u.apellido AS paciente_apellido,
                           m.nombre AS medico_nombre, m.apellido AS medico_apellido, m.cedula AS medico_cedula
                    FROM consulta_medica c
                    LEFT JOIN usuarios u ON c.id_usuario = u.cedula
                    LEFT JOIN usuarios m ON c.id_medico = m.cedula
                    WHERE c.id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => (int)$idConsulta]);
            $c = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$c) {
                return null;
            }

            $sqlSintomas = "SELECT l.nombre_sintoma FROM sintomas_consulta s INNER JOIN lista_sintomas l ON s.id_sintoma = l.id_sintoma WHERE s.id_consulta = :id_consulta";
            $stmtS = $this->pdo->prepare($sqlSintomas);
            $stmtS->execute([':id_consulta' => $c['id']]);
            $c['sintomas'] = $stmtS->fetchAll(PDO::FETCH_COLUMN);

            $sqlDiagnosticos = "SELECT d.codigo_icd_diagnostico, p.patologia 
                                FROM diagnosticos_consulta d
                                LEFT JOIN lista_patologias p ON d.codigo_icd_diagnostico = p.codigo_icd
                                WHERE d.id_consulta = :id_consulta";
            $stmtD = $this->pdo->prepare($sqlDiagnosticos);
            $stmtD->execute([':id_consulta' => $c['id']]);
            $c['diagnosticos'] = $stmtD->fetchAll(PDO::FETCH_ASSOC);

            return $c;
        } catch (PDOException $e) {
            return null;
        }
    }

    public function obtenerEstadisticasDashboard() {
        try {
            $sqlConsultas = "SELECT
                    COUNT(*) AS total_consultas,
                    COUNT(DISTINCT id_usuario) AS pacientes_atendidos,
                    SUM(CASE
                        WHEN fecha_consulta >= CURDATE()
                            AND fecha_consulta < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
                        THEN 1 ELSE 0
                    END) AS consultas_hoy
                FROM consulta_medica";
            $estadisticasConsultas = $this->pdo->query($sqlConsultas)->fetch(PDO::FETCH_ASSOC) ?: [];

            $sqlUsuarios = "SELECT COUNT(*) FROM usuarios";
            $totalUsuarios = (int)$this->pdo->query($sqlUsuarios)->fetchColumn();

            $sqlCondiciones = "SELECT COUNT(*) FROM lista_condiciones";
            $totalCondiciones = (int)$this->pdo->query($sqlCondiciones)->fetchColumn();

            return [
                'total_consultas' => (int)($estadisticasConsultas['total_consultas'] ?? 0),
                'pacientes_atendidos' => (int)($estadisticasConsultas['pacientes_atendidos'] ?? 0),
                'consultas_hoy' => (int)($estadisticasConsultas['consultas_hoy'] ?? 0),
                'total_usuarios' => $totalUsuarios,
                'total_condiciones' => $totalCondiciones
            ];
        } catch (PDOException $e) {
            return [
                'total_consultas' => 0,
                'pacientes_atendidos' => 0,
                'consultas_hoy' => 0,
                'total_usuarios' => 0,
                'total_condiciones' => 0
            ];
        }
    }

    public function obtenerOpcionesReporteMorbilidad(): array {
        $tiposStmt = $this->pdo->query("SELECT id_tipo, nombre_tipo FROM lista_tipos ORDER BY nombre_tipo");
        $nucleosStmt = $this->pdo->query("SELECT id_nucleo, nombre_nucleo FROM lista_nucleos WHERE estado = 1 ORDER BY nombre_nucleo");
        $pnfsStmt = $this->pdo->query("SELECT id_pnf, nombre_pnf FROM lista_pnfs WHERE estado = 1 ORDER BY nombre_pnf");

        return [
            'tipos' => $tiposStmt->fetchAll(PDO::FETCH_ASSOC),
            'nucleos' => $nucleosStmt->fetchAll(PDO::FETCH_ASSOC),
            'pnfs' => $pnfsStmt->fetchAll(PDO::FETCH_ASSOC)
        ];
    }

    public function buscarPersonasReporteMorbilidad(string $query): array {
        $terminos = preg_split('/\s+/', trim($query), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($terminos)) {
            return [];
        }

        $condiciones = [];
        $parametros = [];
        foreach ($terminos as $indice => $termino) {
            $placeholder = ':termino' . $indice;
            $condiciones[] = "(CAST(cedula AS CHAR) LIKE {$placeholder} OR nombre LIKE {$placeholder} OR apellido LIKE {$placeholder})";
            $parametros[$placeholder] = '%' . $termino . '%';
        }

        $sql = "SELECT cedula, nombre, apellido FROM usuarios
                WHERE activo = 1 AND " . implode(' AND ', $condiciones) . "
                ORDER BY apellido, nombre
                LIMIT 10";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPersonasReporteMorbilidadPorCedulas(array $cedulas): array {
        if (empty($cedulas)) {
            return [];
        }

        $placeholders = [];
        $parametros = [];
        foreach (array_values($cedulas) as $indice => $cedula) {
            $placeholder = ':cedula' . $indice;
            $placeholders[] = $placeholder;
            $parametros[$placeholder] = $cedula;
        }

        $stmt = $this->pdo->prepare(
            "SELECT cedula, nombre, apellido FROM usuarios
             WHERE activo = 1 AND cedula IN (" . implode(', ', $placeholders) . ")"
        );
        $stmt->execute($parametros);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerDatosReporteMorbilidad(string $fechaInicio, string $fechaFin, array $filtros = []): array {
        try {
            $fInicio = $fechaInicio . ' 00:00:00';
            $fFin = $fechaFin . ' 23:59:59';
            $filtros = array_merge([
                'tipos' => [],
                'nucleos' => [],
                'pnfs' => [],
                'personas' => []
            ], $filtros);
            $joinsPaciente = "JOIN usuarios p ON c.id_usuario = p.cedula
                LEFT JOIN pnfs_usuarios pu ON p.cedula = pu.cedula_usuario";
            $construirWhere = static function (string $sufijo) use ($fInicio, $fFin, $filtros): array {
                $where = ["c.fecha_consulta BETWEEN :inicio_{$sufijo} AND :fin_{$sufijo}"];
                $parametros = [
                    ":inicio_{$sufijo}" => $fInicio,
                    ":fin_{$sufijo}" => $fFin
                ];
                $columnas = [
                    'tipos' => ['p.tipo', 'tipo'],
                    'nucleos' => ['pu.nucleo_id', 'nucleo'],
                    'pnfs' => ['pu.pnf_id', 'pnf'],
                    'personas' => ['p.cedula', 'persona']
                ];

                foreach ($columnas as $clave => [$columna, $prefijo]) {
                    if (empty($filtros[$clave])) {
                        continue;
                    }

                    $placeholders = [];
                    foreach (array_values($filtros[$clave]) as $indice => $valor) {
                        $placeholder = ":{$prefijo}_{$sufijo}_{$indice}";
                        $placeholders[] = $placeholder;
                        $parametros[$placeholder] = $valor;
                    }
                    $where[] = $columna . ' IN (' . implode(', ', $placeholders) . ')';
                }

                return [implode(' AND ', $where), $parametros];
            };

            [$where, $params] = $construirWhere('total');
            $sqlTotal = "SELECT COUNT(*) FROM consulta_medica c {$joinsPaciente} WHERE {$where}";
            $stmtTotal = $this->pdo->prepare($sqlTotal);
            $stmtTotal->execute($params);
            $totalConsultas = (int)$stmtTotal->fetchColumn();

            [$where, $params] = $construirWhere('registros');
            $sqlRegistros = "SELECT c.id, c.fecha_consulta, c.motivo_de_visita, c.medicamento_suministrado,
                                p.cedula AS paciente_cedula, p.nombre AS paciente_nombre, p.apellido AS paciente_apellido,
                                t.nombre_tipo AS paciente_tipo,
                                m.nombre AS medico_nombre, m.apellido AS medico_apellido,
                                (SELECT GROUP_CONCAT(CONCAT(dc.codigo_icd_diagnostico, ':', lp.patologia) SEPARATOR '||')
                                    FROM diagnosticos_consulta dc
                                    JOIN lista_patologias lp ON dc.codigo_icd_diagnostico = lp.codigo_icd
                                    WHERE dc.id_consulta = c.id) AS diagnosticos_str,
                                (SELECT GROUP_CONCAT(ls.nombre_sintoma SEPARATOR ', ')
                                    FROM sintomas_consulta sc
                                    JOIN lista_sintomas ls ON sc.id_sintoma = ls.id_sintoma
                                    WHERE sc.id_consulta = c.id) AS sintomas_str
                            FROM consulta_medica c
                            {$joinsPaciente}
                            LEFT JOIN lista_tipos t ON p.tipo = t.id_tipo
                            LEFT JOIN usuarios m ON c.id_medico = m.cedula
                            WHERE {$where}
                            ORDER BY c.fecha_consulta DESC";
            $stmtReg = $this->pdo->prepare($sqlRegistros);
            $stmtReg->execute($params);
            $registros = [];
            while ($row = $stmtReg->fetch(PDO::FETCH_ASSOC)) {
                $diagnosticos = [];
                if (!empty($row['diagnosticos_str'])) {
                    foreach (explode('||', $row['diagnosticos_str']) as $diagItem) {
                        $parts = explode(':', $diagItem, 2);
                        if (count($parts) === 2) {
                            $diagnosticos[] = [
                                'codigo' => $parts[0],
                                'patologia' => $parts[1]
                            ];
                        }
                    }
                }
                $row['diagnosticos'] = $diagnosticos;
                $registros[] = $row;
            }

            [$where, $params] = $construirWhere('tipos');
            $sqlTipos = "SELECT t.nombre_tipo, COUNT(c.id) as total
                    FROM consulta_medica c
                    {$joinsPaciente}
                    JOIN lista_tipos t ON p.tipo = t.id_tipo
                    WHERE {$where}
                    GROUP BY t.id_tipo, t.nombre_tipo
                    ORDER BY total DESC";
            $stmtTipos = $this->pdo->prepare($sqlTipos);
            $stmtTipos->execute($params);
            $tiposBeneficiario = $stmtTipos->fetchAll(PDO::FETCH_ASSOC);

            [$where, $params] = $construirWhere('pnfs');
            $sqlPnfs = "SELECT pnf.nombre_pnf, COUNT(c.id) as total
                    FROM consulta_medica c
                    {$joinsPaciente}
                    JOIN lista_pnfs pnf ON pu.pnf_id = pnf.id_pnf
                    WHERE {$where}
                    GROUP BY pnf.id_pnf, pnf.nombre_pnf
                    ORDER BY total DESC";
            $stmtPnfs = $this->pdo->prepare($sqlPnfs);
            $stmtPnfs->execute($params);
            $pnfs = $stmtPnfs->fetchAll(PDO::FETCH_ASSOC);

            [$where, $params] = $construirWhere('nucleos');
            $sqlNucleos = "SELECT n.nombre_nucleo, COUNT(c.id) as total
                    FROM consulta_medica c
                    {$joinsPaciente}
                    JOIN lista_nucleos n ON pu.nucleo_id = n.id_nucleo
                    WHERE {$where}
                    GROUP BY n.id_nucleo, n.nombre_nucleo
                    ORDER BY total DESC";
            $stmtNucleos = $this->pdo->prepare($sqlNucleos);
            $stmtNucleos->execute($params);
            $nucleos = $stmtNucleos->fetchAll(PDO::FETCH_ASSOC);

            [$where, $params] = $construirWhere('patologias');
            $sqlPatologias = "SELECT pat.codigo_icd, pat.patologia, COUNT(dc.id_consulta) as total
                    FROM diagnosticos_consulta dc
                    JOIN consulta_medica c ON dc.id_consulta = c.id
                    {$joinsPaciente}
                    JOIN lista_patologias pat ON dc.codigo_icd_diagnostico = pat.codigo_icd
                    WHERE {$where}
                    GROUP BY pat.codigo_icd, pat.patologia
                    ORDER BY total DESC";
            $stmtPat = $this->pdo->prepare($sqlPatologias);
            $stmtPat->execute($params);
            $patologias = $stmtPat->fetchAll(PDO::FETCH_ASSOC);

            [$where, $params] = $construirWhere('condiciones');
            $sqlCondiciones = "SELECT lc.nombre_condicion, COUNT(DISTINCT c.id) as total
                    FROM consulta_medica c
                    {$joinsPaciente}
                    JOIN condiciones_usuarios cu ON c.id_usuario = cu.cedula_usuario
                    JOIN lista_condiciones lc ON cu.id_condicion = lc.id
                    WHERE {$where}
                    GROUP BY lc.id, lc.nombre_condicion
                    ORDER BY total DESC";
            $stmtCond = $this->pdo->prepare($sqlCondiciones);
            $stmtCond->execute($params);
            $condicionesCronicas = $stmtCond->fetchAll(PDO::FETCH_ASSOC);

            return [
                'total_consultas' => $totalConsultas,
                'registros' => $registros,
                'tipos_beneficiario' => $tiposBeneficiario,
                'pnfs' => $pnfs,
                'nucleos' => $nucleos,
                'patologias' => $patologias,
                'condiciones_cronicas' => $condicionesCronicas
            ];
        } catch (PDOException $e) {
            error_log('Morbidity report query failed: ' . $e->getMessage());
            throw new \RuntimeException('No se pudieron consultar los datos del reporte de morbilidad.', 0, $e);
        }
    }

}
