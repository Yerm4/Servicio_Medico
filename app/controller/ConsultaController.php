<?php

namespace app\controller;

use app\face\ContFace;
use app\service\MorbilidadPdfService;
use app\traits\DataTableTrait;

use app\model\Consulta;
use app\model\Usuario;
class ConsultaController extends BaseController implements ContFace {
    use DataTableTrait;

    public function consultar($id = null) {
        $this->requireLogin();
        $this->requirePermission("ver_consultas", "No tiene permisos para ver consultas");

        $modeloConsulta = new Consulta();
        $idConsulta = $id ?? (isset($_GET['id']) ? (int)$_GET['id'] : null);
        if ($idConsulta !== null && $idConsulta > 0) {
            $consulta = $modeloConsulta->obtenerConsultaPorId($idConsulta);
            if ($consulta) {
                code(200);
                $this->jsonResponse("ok", "Consulta obtenida con éxito", $consulta);
            } else {
                code(404);
                $this->jsonResponse("error", "No se encontró la consulta médica");
            }
        }

        $query = isset($_GET['query']) ? trim($_GET['query']) : (isset($_GET['q']) ? trim($_GET['q']) : '');
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;

        if (empty($query)) {
            $resultados = $modeloConsulta->obtenerConsultasRecientes($limit > 0 ? $limit : 10);
        } else {
            $resultados = $modeloConsulta->buscarConsultas($query, $limit > 0 ? $limit : 20);
        }

        code(200);
        $this->jsonResponse("ok", "Consultas obtenidas con éxito", $resultados ?: []);
    }

    public function buscarConsultas($id = null) {
        $this->consultar($id);
    }

    public function listado() {
        if (empty($_SESSION['cedula'])) {
            $this->sendDataTableError(401, "Debe iniciar sesión");
        }

        if (!$this->checkPerm("ver_consultas")) {
            $this->sendDataTableError(403, "No tiene permisos para ver consultas");
        }

        $params = $this->getDataTableParams();

        $result = (new Consulta())->obtenerConsultasListado(
            $params['start'],
            $params['length'],
            $params['search'],
            $params['orderName'],
            $params['orderDirection']
        );
        $this->sendDataTableResponse($params['draw'], $result);
    }

    public function obtenerConsulta($id = null) {
        $this->consultar($id);
    }

    public function registrar($id = null) {
        $this->requireLogin();
        $this->requirePermission("realizar_consulta", "No tiene permisos para registrar consultas");

        $data = $this->getRequestData();

        $cedulaPaciente = cleanValue($data, 'cedula_paciente') ?? cleanValue($data, 'cedula');
        $motivo         = cleanValue($data, 'motivo_de_visita') ?? cleanValue($data, 'motivo');
        $observaciones  = cleanValue($data, 'observaciones') ?? '';
        $medicamento    = cleanValue($data, 'medicamento_suministrado') ?? cleanValue($data, 'medicamento') ?? '';

        $sintomas = $data['sintomas'] ?? [];
        if (!is_array($sintomas)) {
            $sintomas = array_filter(array_map('trim', explode(',', (string)$sintomas)));
        }

        $diagnosticos = $data['diagnosticos'] ?? [];
        if (!is_array($diagnosticos)) {
            $diagnosticos = array_filter(array_map('trim', explode(',', (string)$diagnosticos)));
        }

        $condiciones = $data['condiciones'] ?? [];
        if (!is_array($condiciones)) {
            $condiciones = array_filter(array_map('intval', explode(',', (string)$condiciones)));
        }

        $cedulaMedico = $_SESSION['cedula'] ?? '';

        if (empty($cedulaPaciente) || empty($motivo) || empty($cedulaMedico)) {
            code(400);
            $this->jsonResponse("error", "Verifica los campos requeridos.");
        }

        $modeloConsulta = new Consulta();
        $resultado = $modeloConsulta->registrarConsulta(
            $cedulaPaciente, $cedulaMedico, $motivo, $observaciones, $sintomas, $diagnosticos, $condiciones, $medicamento
        );

        if ($resultado === true) {
            code(201);
            $this->jsonResponse("ok", "Registrada correctamente.");
        } else {
            code(400);
            $this->jsonResponse("error", "No se pudo registrar.");
        }
    }

    public function actualizar($id = null) {
        $this->requireLogin();
        $this->requirePermission("modificar_consulta", "No tiene permisos para actualizar consultas");

        $data = $this->getRequestData();

        $idConsulta    = isset($data['id_consulta']) ? (int)$data['id_consulta'] : (isset($data['id']) ? (int)$data['id'] : 0);
        $motivo        = cleanValue($data, 'motivo_de_visita') ?? cleanValue($data, 'motivo');
        $observaciones = cleanValue($data, 'observaciones') ?? '';
        $medicamento   = cleanValue($data, 'medicamento_suministrado') ?? cleanValue($data, 'medicamento') ?? '';

        $sintomas = $data['sintomas'] ?? [];
        if (!is_array($sintomas)) {
            $sintomas = array_filter(array_map('trim', explode(',', (string)$sintomas)));
        }

        $diagnosticos = $data['diagnosticos'] ?? [];
        if (!is_array($diagnosticos)) {
            $diagnosticos = array_filter(array_map('trim', explode(',', (string)$diagnosticos)));
        }

        $condiciones = $data['condiciones'] ?? [];
        if (!is_array($condiciones)) {
            $condiciones = array_filter(array_map('intval', explode(',', (string)$condiciones)));
        }

        if ($idConsulta <= 0 || empty($motivo)) {
            code(400);
            $this->jsonResponse("error", "ID y motivo son obligatorios.");
        }

        $modeloConsulta = new Consulta();
        $resultado = $modeloConsulta->actualizarConsulta(
            $idConsulta, $motivo, $observaciones, $sintomas, $diagnosticos, $condiciones, $medicamento
        );

        if ($resultado === true) {
            code(200);
            $this->jsonResponse("ok", "Actualizada correctamente.");
        } else {
            code(400);
            $this->jsonResponse("error", "No se pudo actualizar.");
        }
    }

    public function obtenerOpcionesReporteMorbilidad() {
        $this->requireLogin();
        $this->requirePermission("generar_reportes", "No tiene permisos para generar reportes");

        try {
            $opciones = (new Consulta())->obtenerOpcionesReporteMorbilidad();
            code(200);
            $this->jsonResponse("ok", "Opciones de filtros disponibles", $opciones);
        } catch (\Throwable $e) {
            error_log('Morbidity report filter options failed: ' . $e->getMessage());
            code(500);
            $this->jsonResponse("error", "No se pudieron cargar los filtros del reporte.");
        }
    }

    public function buscarPersonasReporteMorbilidad() {
        $this->requireLogin();
        $this->requirePermission("generar_reportes", "No tiene permisos para generar reportes");

        $query = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($query) < 2) {
            code(200);
            $this->jsonResponse("ok", "Personas encontradas", []);
        }

        try {
            $personas = (new Consulta())->buscarPersonasReporteMorbilidad($query);
            code(200);
            $this->jsonResponse("ok", "Personas encontradas", $personas);
        } catch (\Throwable $e) {
            error_log('Morbidity report people search failed: ' . $e->getMessage());
            code(500);
            $this->jsonResponse("error", "No se pudieron buscar personas.");
        }
    }

    public function generarReporteMorbilidad() {
        $this->requireLogin();
        $this->requirePermission("generar_reportes", "No tiene permisos para generar reportes");

        $data = array_merge($_GET, $this->getRequestData());
        $fechaInicio = trim((string)($data['fecha_inicio'] ?? ''));
        $fechaFin = trim((string)($data['fecha_fin'] ?? ''));

        if (empty($fechaInicio) || empty($fechaFin)) {
            code(400);
            $this->jsonResponse("error", "Debe especificar la fecha de inicio y la fecha de fin.");
        }

        $inicioValido = \DateTimeImmutable::createFromFormat('!Y-m-d', $fechaInicio);
        $finValido = \DateTimeImmutable::createFromFormat('!Y-m-d', $fechaFin);
        if (
            !$inicioValido
            || !$finValido
            || $inicioValido->format('Y-m-d') !== $fechaInicio
            || $finValido->format('Y-m-d') !== $fechaFin
        ) {
            code(400);
            $this->jsonResponse("error", "El formato de fecha no es válido.");
        }

        if ($fechaInicio > $fechaFin) {
            code(400);
            $this->jsonResponse("error", "La fecha de inicio no puede ser posterior a la fecha de fin.");
        }

        try {
            $filtros = [
                'tipos' => $this->normalizarIdsReporte($data['tipos'] ?? null, 'tipos'),
                'nucleos' => $this->normalizarIdsReporte($data['nucleos'] ?? null, 'núcleos'),
                'pnfs' => $this->normalizarIdsReporte($data['pnfs'] ?? null, 'PNFs'),
                'personas' => $this->normalizarIdsReporte($data['personas'] ?? null, 'personas')
            ];
        } catch (\InvalidArgumentException $e) {
            code(400);
            $this->jsonResponse("error", $e->getMessage());
        }

        if (array_key_exists('tipos_presentes', $data) && empty($filtros['tipos'])) {
            code(400);
            $this->jsonResponse("error", "Seleccione al menos un tipo de beneficiario.");
        }

        $modeloConsulta = new Consulta();
        try {
            $opciones = $modeloConsulta->obtenerOpcionesReporteMorbilidad();
            foreach (['tipos' => 'id_tipo', 'nucleos' => 'id_nucleo', 'pnfs' => 'id_pnf'] as $filtro => $idKey) {
                $idsDisponibles = array_map('intval', array_column($opciones[$filtro], $idKey));
                if (array_diff($filtros[$filtro], $idsDisponibles)) {
                    code(400);
                    $this->jsonResponse("error", "Uno o más filtros seleccionados ya no están disponibles.");
                }
            }

            $personas = $modeloConsulta->obtenerPersonasReporteMorbilidadPorCedulas($filtros['personas']);
            if (count($personas) !== count($filtros['personas'])) {
                code(400);
                $this->jsonResponse("error", "Una o más personas seleccionadas ya no están disponibles.");
            }

            $nombresPorFiltro = [
                'tipos' => ['opcion' => $opciones['tipos'], 'id' => 'id_tipo', 'nombre' => 'nombre_tipo'],
                'nucleos' => ['opcion' => $opciones['nucleos'], 'id' => 'id_nucleo', 'nombre' => 'nombre_nucleo'],
                'pnfs' => ['opcion' => $opciones['pnfs'], 'id' => 'id_pnf', 'nombre' => 'nombre_pnf']
            ];
            $resumenFiltros = [];
            foreach ($nombresPorFiltro as $filtro => $configuracion) {
                $nombresPorId = [];
                foreach ($configuracion['opcion'] as $opcion) {
                    $nombresPorId[(int)$opcion[$configuracion['id']]] = $opcion[$configuracion['nombre']];
                }
                $resumenFiltros[$filtro] = array_map(
                    static fn($id) => $nombresPorId[$id],
                    $filtros[$filtro]
                );
            }
            $resumenFiltros['personas_count'] = count($personas);

            $datos = $modeloConsulta->obtenerDatosReporteMorbilidad($fechaInicio, $fechaFin, $filtros);
            $datos['filtros'] = $resumenFiltros;
        } catch (\Throwable $e) {
            error_log('Morbidity report generation failed: ' . $e->getMessage());
            code(500);
            $this->jsonResponse("error", "No se pudo generar el reporte de morbilidad.");
        }

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (str_contains($accept, 'application/json') || isset($_GET['json'])) {
            code(200);
            $this->jsonResponse("ok", "Datos de reporte de morbilidad", $datos);
        }

        $usuario = (new Usuario())->login($_SESSION['cedula']);
        $usuarioData = $usuario['data'] ?? [];
        $nombreGenerador = trim(($usuarioData['nombre'] ?? '') . ' ' . ($usuarioData['apellido'] ?? ''));
        $nombreGenerador = $nombreGenerador !== '' ? $nombreGenerador : 'Médico de Guardia';
        $rolGenerador = trim((string)($usuarioData['nombre_rol'] ?? '')) ?: 'Sin rol asignado';
        $cedulaDigitos = preg_replace('/\D+/', '', (string)($_SESSION['cedula'] ?? ''));
        $cedulaGrupos = [];
        for ($i = strlen($cedulaDigitos); $i > 0; $i -= 3) {
            $ini = max(0, $i - 3);
            array_unshift($cedulaGrupos, substr($cedulaDigitos, $ini, $i - $ini));
        }
        $cedulaGenerador = $cedulaDigitos !== '' ? 'V-' . implode('.', $cedulaGrupos) : '';
        $contenidoPdf = (new MorbilidadPdfService())->render(
            $datos,
            $fechaInicio,
            $fechaFin,
            $nombreGenerador,
            $rolGenerador,
            $cedulaGenerador
        );

        $nombreArchivo = 'Reporte_Morbilidad_' . $fechaInicio . '_a_' . $fechaFin . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . strlen($contenidoPdf));
        echo $contenidoPdf;
        exit();
    }

    private function normalizarIdsReporte(mixed $valores, string $campo): array {
        if ($valores === null || $valores === '') {
            return [];
        }

        if (!is_array($valores)) {
            throw new \InvalidArgumentException("El filtro de {$campo} no es válido.");
        }

        $ids = [];
        foreach ($valores as $valor) {
            if (
                (!is_int($valor) && !is_string($valor))
                || !ctype_digit((string)$valor)
                || (int)$valor < 1
            ) {
                throw new \InvalidArgumentException("El filtro de {$campo} contiene un valor no válido.");
            }
            $ids[] = (int)$valor;
        }

        return array_values(array_unique($ids));
    }

    public function buscarPatologia() {
        $this->requirePermission("ver_consultas", "No tiene permisos");

        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
        if (strlen($q) < 2) {
            $this->jsonResponse("ok", "Resultados", []);
        }

        $modeloConsulta = new Consulta();
        $resultados = $modeloConsulta->buscarPatologia($q);
        $this->jsonResponse("ok", "Resultados", $resultados ?: []);
    }

    public function buscarPaciente() {
        $this->requirePermission("ver_consultas", "No tiene permisos");

        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
        if (strlen($q) < 2) {
            $this->jsonResponse("ok", "Resultados", []);
        }

        $modeloConsulta = new Consulta();
        $resultados = $modeloConsulta->buscarUsuario($q);
        $this->jsonResponse("ok", "Resultados", $resultados ?: []);
    }

    public function obtenerConsultasPaciente($cedula = null) {
        $this->requirePermission("ver_consultas", "No tiene permisos");

        $ced = $cedula ?? (isset($_GET['cedula']) ? trim($_GET['cedula']) : '');
        if (empty($ced)) {
            $this->jsonResponse("ok", "Resultados", []);
        }

        $modeloConsulta = new Consulta();
        $resultados = $modeloConsulta->obtenerConsultasPorPaciente($ced);
        $this->jsonResponse("ok", "Resultados", $resultados ?: []);
    }

    public function buscarCondicion() {
        $this->requirePermission("ver_consultas", "No tiene permisos");

        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
        if (strlen($q) < 2) {
            $this->jsonResponse("ok", "Resultados", []);
        }

        $modeloConsulta = new Consulta();
        $resultados = $modeloConsulta->buscarCondicion($q);
        $this->jsonResponse("ok", "Resultados", $resultados ?: []);
    }

    public function obtenerCondicionesPaciente($cedula = null) {
        $this->requirePermission("ver_consultas", "No tiene permisos");

        $ced = $cedula ?? (isset($_GET['cedula']) ? trim($_GET['cedula']) : '');
        if (empty($ced)) {
            $this->jsonResponse("ok", "Resultados", []);
        }

        $modeloConsulta = new Consulta();
        $resultados = $modeloConsulta->obtenerCondicionesPaciente($ced);
        $this->jsonResponse("ok", "Resultados", $resultados ?: []);
    }
}
