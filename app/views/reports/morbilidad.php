<?php

        $escape = static fn($value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
        $fechaInicioTexto = $escape(date('d/m/Y', strtotime($fechaInicio)));
        $fechaFinTexto = $escape(date('d/m/Y', strtotime($fechaFin)));
        $pacientesUnicos = count(array_unique(array_filter(array_column($datos['registros'], 'paciente_cedula'))));

        $logoPath = dirname(__DIR__, 3) . '/public/assets/media/img/uptaeb.jpg';
        $logoHtml = '<div style="width:55px;height:55px;background:#174b81;color:#fff;font-weight:bold;font-size:16px;line-height:55px;text-align:center;border-radius:4px;">UPTAEB</div>';
        if (is_file($logoPath)) {
            $logoHtml = '<img src="data:image/jpeg;base64,' . base64_encode((string)file_get_contents($logoPath)) . '" alt="" style="height:55px;width:auto;max-width:80px;">';
        }

        $rgbColores = [[59,130,246], [16,185,129], [245,158,11], [239,68,68], [139,92,246], [100,116,139], [236,72,153], [20,184,166]];
        $hexColores = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#60758a', '#ec4899', '#14b8a6'];
        $prepararDatosPastel = static function (array $items, string $valueKey, string $labelKey, int $maxSlices = 5): array {
            usort($items, static fn($a, $b) => (int)$b[$valueKey] <=> (int)$a[$valueKey]);
            $total = array_sum(array_map(static fn($item) => (int)$item[$valueKey], $items));
            if ($total <= 0) return [];

            $result = [];
            $otros = 0;
            foreach ($items as $index => $item) {
                if ($index < $maxSlices) {
                    $value = (int)$item[$valueKey];
                    $result[] = ['label' => $item[$labelKey], 'value' => $value, 'pct' => round($value / $total * 100)];
                } else {
                    $otros += (int)$item[$valueKey];
                }
            }
            if ($otros > 0) {
                $result[] = ['label' => 'Otros', 'value' => $otros, 'pct' => round($otros / $total * 100)];
            }
            return $result;
        };
        $generarPastelPNG = static function (array $chartData) use ($rgbColores): string {
            $size = 400;
            $image = imagecreatetruecolor($size, $size);
            $white = imagecolorallocate($image, 255, 255, 255);
            imagefill($image, 0, 0, $white);

            if (empty($chartData)) {
                $gray = imagecolorallocate($image, 148, 163, 184);
                imagestring($image, 5, 170, 193, 'Sin datos', $gray);
            } else {
                $total = array_sum(array_column($chartData, 'value'));
                $startAngle = 270;
                $accumulated = 0;
                foreach ($chartData as $index => $item) {
                    $colorData = $rgbColores[$index % count($rgbColores)];
                    $color = imagecolorallocate($image, ...$colorData);
                    $accumulated += $item['value'];
                    $endAngle = $index === count($chartData) - 1
                        ? 630
                        : 270 + (int)round($accumulated / $total * 360);
                    imagefilledarc($image, 200, 200, 360, 360, $startAngle, $endAngle, $color, IMG_ARC_PIE);
                    $startAngle = $endAngle;
                }
                $border = imagecolorallocate($image, 203, 213, 225);
                imagearc($image, 200, 200, 360, 360, 0, 360, $border);
            }

            ob_start();
            imagepng($image);
            $png = base64_encode((string)ob_get_clean());
            return $png;
        };
        $htmlLeyenda = static function (array $chartData) use ($hexColores, $escape): string {
            if (empty($chartData)) return '<div style="font-size:7px;color:#94a3b8;text-align:center;padding:4px;">Sin datos</div>';
            $html = '<table style="width:100%;border-collapse:collapse;margin-top:4px;">';
            foreach ($chartData as $index => $item) {
                $label = (string)$item['label'];
                if (mb_strlen($label) > 22) $label = mb_substr($label, 0, 20) . '..';
                $html .= '<tr><td style="width:8px;padding:1px 3px 1px 0;"><div style="width:6px;height:6px;background:' . $hexColores[$index % count($hexColores)] . ';"></div></td>'
                    . '<td style="font-size:7px;color:#334155;font-weight:bold;padding:1px 2px;">' . $escape($label) . '</td>'
                    . '<td style="font-size:7px;color:#60758a;text-align:right;padding:1px 0;white-space:nowrap;">' . (int)$item['value'] . ' (' . (int)$item['pct'] . '%)</td></tr>';
            }
            return $html . '</table>';
        };

        $datosBeneficiarios = $prepararDatosPastel($datos['tipos_beneficiario'], 'total', 'nombre_tipo');
        $datosNucleos = $prepararDatosPastel($datos['nucleos'], 'total', 'nombre_nucleo');
        $datosPnfs = $prepararDatosPastel($datos['pnfs'], 'total', 'nombre_pnf');
        $filtrosReporte = $datos['filtros'] ?? [];
        $textoFiltro = static fn(array $valores): string => $escape(
            empty($valores) ? 'Todos' : implode(', ', array_map('strval', $valores))
        );
        $personasTexto = (int)($filtrosReporte['personas_count'] ?? 0) > 0
            ? (int)$filtrosReporte['personas_count'] . ' personas seleccionadas'
            : 'Todas';
        $imgBeneficiarios = $generarPastelPNG($datosBeneficiarios);
        $imgNucleos = $generarPastelPNG($datosNucleos);
        $imgPnfs = $generarPastelPNG($datosPnfs);
        $topPatologias = array_slice($datos['patologias'], 0, 10);
        $topCondiciones = array_slice($datos['condiciones_cronicas'], 0, 10);

        $html = '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><style>
            @page { margin: 24px 28px; }
            body { font-family: Helvetica, Arial, sans-serif; color: #17324d; font-size: 10px; line-height: 1.3; }
            .hdr { width:100%; border-bottom:2px solid #174b81; padding-bottom:6px; margin-bottom:8px; }
            table { width:100%; border-collapse:collapse; } .hdr td { vertical-align:middle; }
            .hdr-info { padding-left:10px; } .hdr-info h1 { font-size:12px; color:#174b81; margin:0 0 2px; text-transform:uppercase; }
            .hdr-info p { margin:0; color:#60758a; font-size:9.5px; font-weight:bold; } .hdr-meta { text-align:right; font-size:8.5px; color:#60758a; line-height:1.4; }
            .kpi-card { background:#f8fafc; border:1px solid #e2e8f0; padding:5px; text-align:center; }
            .kpi-num { font-size:17px; font-weight:bold; color:#174b81; } .kpi-lbl { font-size:7px; color:#60758a; text-transform:uppercase; font-weight:bold; }
            .chart-cell { width:33.3%; text-align:center; border:1px solid #e2e8f0; padding:4px; vertical-align:top; }
            .chart-title,.sec-title { font-weight:bold; font-size:8px; color:#174b81; text-transform:uppercase; }
            .cols-t td { width:50%; vertical-align:top; } .col-l { padding-right:10px; } .col-r { padding-left:10px; }
            .sec-title { font-size:9px; color:#17324d; border-bottom:1px solid #cbd5e1; padding-bottom:2px; margin:6px 0 4px; }
            .dt th { background:#174b81; color:#fff; text-align:left; padding:2px 4px; font-size:7px; text-transform:uppercase; }
            .dt td { padding:2px 4px; border-bottom:1px solid #f1f5f9; font-size:7.5px; } .dt tr:nth-child(even) td { background:#f8fafc; }
            .filter-summary { margin-bottom:8px; border:1px solid #dbeafe; background:#eff6ff; }
            .filter-summary th { background:#dbeafe; color:#174b81; text-align:left; padding:4px 6px; font-size:8px; }
            .filter-summary td { width:50%; padding:3px 6px; font-size:7.5px; vertical-align:top; }
        </style></head><body>
        <div class="hdr"><table><tr><td style="width:80px;">' . $logoHtml . '</td>
        <td class="hdr-info"><h1>Universidad Polit&eacute;cnica Territorial Andr&eacute;s Eloy Blanco</h1><p>Servicio M&eacute;dico &mdash; Reporte de Morbilidad</p></td>
        <td class="hdr-meta"><strong>Periodo:</strong> ' . $fechaInicioTexto . ' al ' . $fechaFinTexto . '<br><strong>Emisi&oacute;n:</strong> ' . date('d/m/Y H:i:s') . '<br><strong>Generado por:</strong> ' . $escape($nombreGenerador) . '<br><strong>Rol:</strong> ' . $escape($rolGenerador) . '<br><strong>Cédula:</strong> ' . $escape($cedulaGenerador) . '</td></tr></table></div>
        <table class="filter-summary"><tr><th colspan="2">Filtros aplicados</th></tr><tr>
        <td><strong>Tipos:</strong> ' . $textoFiltro($filtrosReporte['tipos'] ?? []) . '<br><strong>N&uacute;cleos:</strong> ' . $textoFiltro($filtrosReporte['nucleos'] ?? []) . '</td>
        <td><strong>PNF:</strong> ' . $textoFiltro($filtrosReporte['pnfs'] ?? []) . '<br><strong>Personas espec&iacute;ficas:</strong> ' . $escape($personasTexto) . '</td></tr></table>
        <table style="margin-bottom:8px;"><tr><td style="width:33%;padding-right:5px;"><div class="kpi-card"><div class="kpi-num">' . (int)$datos['total_consultas'] . '</div><div class="kpi-lbl">Consultas</div></div></td>
        <td style="width:34%;padding:0 3px;"><div class="kpi-card"><div class="kpi-num">' . count($datos['patologias']) . '</div><div class="kpi-lbl">Patolog&iacute;as Identificadas</div></div></td>
        <td style="width:33%;padding-left:5px;"><div class="kpi-card"><div class="kpi-num">' . $pacientesUnicos . '</div><div class="kpi-lbl">Pacientes Atendidos</div></div></td></tr></table>
        <table style="margin-bottom:8px;"><tr>
        <td class="chart-cell"><div class="chart-title">Beneficiarios</div><img src="data:image/png;base64,' . $imgBeneficiarios . '" alt="" style="width:90px;height:90px;">' . $htmlLeyenda($datosBeneficiarios) . '</td>
        <td class="chart-cell"><div class="chart-title">N&uacute;cleos / Sedes</div><img src="data:image/png;base64,' . $imgNucleos . '" alt="" style="width:90px;height:90px;">' . $htmlLeyenda($datosNucleos) . '</td>
        <td class="chart-cell"><div class="chart-title">Programas (PNF)</div><img src="data:image/png;base64,' . $imgPnfs . '" alt="" style="width:90px;height:90px;">' . $htmlLeyenda($datosPnfs) . '</td></tr></table>
        <table class="cols-t"><tr><td class="col-l"><div class="sec-title">Diagn&oacute;sticos CIE-10 m&aacute;s Comunes</div><table class="dt"><tr><th>C&oacute;digo</th><th>Patolog&iacute;a</th><th>Casos</th></tr>';
        if (empty($topPatologias)) {
            $html .= '<tr><td colspan="3" style="text-align:center;color:#94a3b8;padding:6px;">No hay diagn&oacute;sticos</td></tr>';
        } else {
            foreach ($topPatologias as $patologia) {
                $html .= '<tr><td style="font-weight:bold;color:#174b81;">' . $escape($patologia['codigo_icd']) . '</td><td>' . $escape($patologia['patologia']) . '</td><td style="text-align:right;font-weight:bold;">' . (int)$patologia['total'] . '</td></tr>';
            }
        }
        $html .= '</table></td><td class="col-r"><div class="sec-title">Condiciones M&eacute;dicas m&aacute;s Comunes</div><table class="dt"><tr><th>Condici&oacute;n</th><th>Pacientes</th></tr>';
        if (empty($topCondiciones)) {
            $html .= '<tr><td colspan="2" style="text-align:center;color:#94a3b8;padding:6px;">No hay condiciones</td></tr>';
        } else {
            foreach ($topCondiciones as $condicion) {
                $html .= '<tr><td style="font-weight:bold;">' . $escape($condicion['nombre_condicion']) . '</td><td style="text-align:right;font-weight:bold;">' . (int)$condicion['total'] . '</td></tr>';
            }
        }
        $html .= '</table></td></tr></table></body></html>';
echo $html;
