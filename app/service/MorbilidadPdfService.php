<?php

namespace app\service;

use Dompdf\Dompdf;
use Dompdf\Options;

class MorbilidadPdfService {
    public function render(array $datos, string $fechaInicio, string $fechaFin, string $nombreGenerador, string $rolGenerador = '', string $cedulaGenerador = ''): string {
        if (!function_exists('imagecreatetruecolor')) {
            throw new \RuntimeException('La extensión GD de PHP es necesaria para generar los gráficos del reporte.');
        }

        ob_start();
        try {
            require dirname(__DIR__) . '/views/reports/morbilidad.php';
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if ($html === false) {
            throw new \RuntimeException('No se pudo renderizar el reporte de morbilidad.');
        }

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
