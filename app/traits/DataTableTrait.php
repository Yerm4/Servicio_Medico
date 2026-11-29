<?php
namespace app\traits;

trait DataTableTrait {
    // Errores DataTables
    protected function sendDataTableError(int $status, string $message): void {
        http_response_code($status);
        echo json_encode(["error" => $message]);
        exit();
    }

    // Parámetros DataTables
    protected function getDataTableParams(): array {
        $draw = max(1, (int)($_GET['draw'] ?? 1));
        $start = max(0, (int)($_GET['start'] ?? 0));
        $length = (int)($_GET['length'] ?? 25);
        $length = $length < 0 ? -1 : max(1, min(250, $length));
        $search = trim((string)($_GET['search']['value'] ?? ''));
        $order = $_GET['order'][0] ?? null;
        $columns = $_GET['columns'] ?? [];
        $orderName = $order ? ($columns[(int)$order['column']]['data'] ?? '') : '';
        $orderDirection = strtolower($order['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return [
            'draw' => $draw,
            'start' => $start,
            'length' => $length,
            'search' => $search,
            'orderName' => $orderName,
            'orderDirection' => $orderDirection
        ];
    }

    // Respuesta DataTables
    protected function sendDataTableResponse(int $draw, array $result): void {
        echo json_encode([
            "draw" => $draw,
            "recordsTotal" => $result["recordsTotal"],
            "recordsFiltered" => $result["recordsFiltered"],
            "data" => $result["data"]
        ]);
        exit();
    }
}
