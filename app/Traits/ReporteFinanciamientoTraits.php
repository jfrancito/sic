<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;
use ZipArchive;

trait ReporteFinanciamientoTraits
{
    public function rf_lista_financiamiento(string $fechaInicio, string $fechaFin, string $empresaId): array
    {
        $indTipoOperacion = 'GEN';
        $codTipoPagare = 'TPG0000000000001';
        $fecIniFmt = Carbon::parse($fechaInicio)->format('d-m-Y 00:00:00');
        $fecFinFmt = Carbon::parse($fechaFin)->format('d-m-Y 23:59:59');

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; SET ARITHABORT ON; EXEC CON.PAGARE_LISTAR
                @IND_TIPO_OPERACION = ?,
                @COD_EMPR = ?,
                @COD_CATEGORIA_TIPO_PAGARE = ?,
                @FEC_REGISTRO = ?,
                @FEC_REGISTRO_FIN = ?'
        );
        $stmt->bindParam(1, $indTipoOperacion, PDO::PARAM_STR);
        $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(3, $codTipoPagare, PDO::PARAM_STR);
        $stmt->bindParam(4, $fecIniFmt, PDO::PARAM_STR);
        $stmt->bindParam(5, $fecFinFmt, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->columnCount() > 0 ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        $stmt->closeCursor();

        return $rows;
    }

    public function rf_ordenar_resultados(array $resultados): array
    {
        usort($resultados, static function ($a, $b) {
            if ($a['cabecera']['BANCO'] !== $b['cabecera']['BANCO']) {
                return strcmp((string) $a['cabecera']['BANCO'], (string) $b['cabecera']['BANCO']);
            }
            $cmpFecha = strcmp((string) $a['cabecera']['FEC_DESEMBOLSO'], (string) $b['cabecera']['FEC_DESEMBOLSO']);
            if ($cmpFecha !== 0) {
                return $cmpFecha;
            }
            return strcmp(trim((string) $a['cabecera']['NRO_DOCUMENTO']), trim((string) $b['cabecera']['NRO_DOCUMENTO']));
        });

        return $resultados;
    }

    public function rf_generar_detalles_pagare(
        array $item,
        float $dtea,
        float $capital,
        string $empresaId,
        ?string $fechaPagoPreloaded = null
    ): array {
        $detalles = [];
        $fechaRegistro = $item['FEC_REGISTRO'];
        $nroPagare = trim((string) $item['NRO_PAGARE']);

        if ($fechaPagoPreloaded !== null) {
            $fechaVencimiento = $fechaPagoPreloaded !== '' ? $fechaPagoPreloaded : $item['FEC_VENCIMIENTO'];
        } else {
            $config = DB::table('FIN_CONFIGURACION')
                ->where('ID_DOCUMENTO', '=', $nroPagare)
                ->where('COD_EMPRESA', '=', $empresaId)
                ->where('COD_ESTADO', '=', 1)
                ->first();

            $fechaVencimiento = ($config && !empty($config->FECHA_PAGO))
                ? $config->FECHA_PAGO
                : $item['FEC_VENCIMIENTO'];
        }

        $fechaActual = Carbon::parse($fechaRegistro);
        $fechaFinMes = Carbon::parse($fechaVencimiento)->startOfMonth();
        $suma = 0.0;
        $contador = 0;
        $fechaIteracion = $fechaActual->copy();

        while ($fechaIteracion <= $fechaFinMes) {
            $esUltimoMes = $fechaIteracion->equalTo($fechaFinMes);
            if ($esUltimoMes) {
                $fechaTranscurridaPago = Carbon::parse($fechaVencimiento);
                $diasSegunPeriodo = (int) $fechaIteracion->diffInDays($fechaTranscurridaPago) + 1;
            } elseif ($contador === 0) {
                $fechaTranscurridaPago = $fechaIteracion->copy()->endOfMonth();
                $diasSegunPeriodo = (int) $fechaIteracion->diffInDays($fechaTranscurridaPago);
            } else {
                $fechaTranscurridaPago = $fechaIteracion->copy()->endOfMonth();
                $diasSegunPeriodo = (int) $fechaIteracion->copy()->startOfMonth()->diffInDays($fechaTranscurridaPago) + 1;
            }

            $participacion = round((($capital + $suma) * pow(1 + ($dtea / 100), $diasSegunPeriodo)) - ($capital + $suma), 2);
            $detalles[] = [
                'FECHA_TRANSCURRIDA'      => $fechaIteracion->format('Y-m-d'),
                'FECHA_TRANSCURRIDA_PAGO' => $fechaTranscurridaPago->format('Y-m-d'),
                'DIAS_SEGUN_PERIODO'      => $diasSegunPeriodo,
                'PARTICIPACION'           => $participacion,
                'SUMA_ACUMULADA'          => $suma,
                'ES_ULTIMO_MES'           => $esUltimoMes,
                'CONTADOR'                => $contador,
            ];

            $suma += $participacion;
            $fechaIteracion = $fechaIteracion->copy()->addMonthNoOverflow()->startOfMonth();
            $contador++;
        }

        return $detalles;
    }

    /**
     * Precarga en lote las cuotas activas (CON.PAGARE_DETALLE) para los pagarés en cuotas mensuales.
     *
     * @param  string[]  $codPagares
     * @return array<string, array<int, array{COD_DETALLE: string, FEC_VENCIMIENTO: string, CAN_INTERES_MN: float}>>
     */
    public function rf_precargar_cuotas_pagares(array $codPagares): array
    {
        $codPagares = array_values(array_unique(array_filter(array_map(
            static fn ($v): string => trim((string) $v),
            $codPagares
        ))));

        if (empty($codPagares)) {
            return [];
        }

        $mapa = [];
        foreach (array_chunk($codPagares, 500) as $lote) {
            $placeholders = implode(',', array_fill(0, count($lote), '?'));
            $rows = DB::connection('sqlsrv')->select(
                "SELECT LTRIM(RTRIM(COD_PAGARE)) AS COD_PAGARE,
                        LTRIM(RTRIM(COD_DETALLE)) AS COD_DETALLE,
                        CONVERT(VARCHAR(10), FEC_VENCIMIENTO, 120) AS FEC_VENCIMIENTO,
                        CAST(ISNULL(CAN_INTERES_MN, 0) AS FLOAT) AS CAN_INTERES_MN
                 FROM CON.PAGARE_DETALLE
                 WHERE COD_ESTADO = 1
                   AND LTRIM(RTRIM(COD_PAGARE)) IN ({$placeholders})
                 ORDER BY COD_PAGARE, FEC_VENCIMIENTO, COD_DETALLE",
                $lote
            );

            foreach ($rows as $r) {
                $cod = trim((string) $r->COD_PAGARE);
                $mapa[$cod][] = [
                    'COD_DETALLE'     => trim((string) $r->COD_DETALLE),
                    'FEC_VENCIMIENTO' => (string) $r->FEC_VENCIMIENTO,
                    'CAN_INTERES_MN'  => (float) $r->CAN_INTERES_MN,
                ];
            }
        }

        return $mapa;
    }

    /**
     * Precarga en lote las amortizaciones activas (CON.PAGARE_DETALLE_AMORTIZACION) para obtener fechas reales de pago.
     *
     * @param  string[]  $codPagares
     * @return array<string, array{CUOTAS_PAGADAS: int, MAX_FEC_AMORT: string}>
     */
    public function rf_precargar_amortizaciones_pagares(array $codPagares): array
    {
        $codPagares = array_values(array_unique(array_filter(array_map(
            static fn ($v): string => trim((string) $v),
            $codPagares
        ))));

        if (empty($codPagares)) {
            return [];
        }

        $mapa = [];
        foreach (array_chunk($codPagares, 500) as $lote) {
            $placeholders = implode(',', array_fill(0, count($lote), '?'));
            $rows = DB::connection('sqlsrv')->select(
                "SELECT LTRIM(RTRIM(COD_PAGARE)) AS COD_PAGARE,
                        COUNT(DISTINCT COD_DETALLE) AS CUOTAS_PAGADAS,
                        CONVERT(VARCHAR(10), MAX(FEC_AMORTIZACION), 120) AS MAX_FEC_AMORT
                 FROM CON.PAGARE_DETALLE_AMORTIZACION
                 WHERE COD_ESTADO = 1
                   AND LTRIM(RTRIM(COD_PAGARE)) IN ({$placeholders})
                 GROUP BY LTRIM(RTRIM(COD_PAGARE))",
                $lote
            );

            foreach ($rows as $r) {
                $cod = trim((string) $r->COD_PAGARE);
                $mapa[$cod] = [
                    'CUOTAS_PAGADAS' => (int) ($r->CUOTAS_PAGADAS ?? 0),
                    'MAX_FEC_AMORT'  => (string) ($r->MAX_FEC_AMORT ?? ''),
                ];
            }
        }

        return $mapa;
    }

    /**
     * Genera el devengue mensual para préstamos en cuotas mensuales (CAN_CUOTAS > 1)
     * prorrateando el interés de cada cuota (CON.PAGARE_DETALLE) por días calendario inclusivos [F_{i-1}, F_i].
     *
     * @param  array<string, mixed>  $item
     * @param  array<int, array{COD_DETALLE: string, FEC_VENCIMIENTO: string, CAN_INTERES_MN: float}>  $cuotas
     * @return array<int, array<string, mixed>>
     */
    public function rf_generar_detalles_pagare_cuotas(array $item, array $cuotas): array
    {
        if (empty($cuotas)) {
            return [];
        }

        $fechaInicioBase = !empty($item['FEC_DESEMBOLSO'])
            ? (string) $item['FEC_DESEMBOLSO']
            : (string) ($item['FEC_REGISTRO'] ?? '');

        $fechaDesembolso = Carbon::parse($fechaInicioBase)->startOfDay();
        $prevDate = $fechaDesembolso->copy();
        $ultimaFechaVenc = $fechaDesembolso->copy();

        $porMes = [];
        $totalInteresCronograma = 0.0;

        foreach ($cuotas as $cuota) {
            if (empty($cuota['FEC_VENCIMIENTO'])) {
                continue;
            }

            $vencDate = Carbon::parse($cuota['FEC_VENCIMIENTO'])->startOfDay();
            $interes = (float) ($cuota['CAN_INTERES_MN'] ?? 0);
            $totalInteresCronograma += $interes;

            if ($vencDate->gt($ultimaFechaVenc)) {
                $ultimaFechaVenc = $vencDate->copy();
            }

            $totalDias = $vencDate->gte($prevDate)
                ? ((int) $prevDate->diffInDays($vencDate) + 1)
                : 1;
            $valorDiario = $interes / $totalDias;

            $cursor = $prevDate->copy();
            while ($cursor->lte($vencDate)) {
                $mesKey = $cursor->format('Y-m');
                $finMes = $cursor->copy()->endOfMonth()->startOfDay();
                $segFin = $finMes->lt($vencDate) ? $finMes : $vencDate;
                $diasEnMes = (int) $cursor->diffInDays($segFin) + 1;

                if (!isset($porMes[$mesKey])) {
                    $porMes[$mesKey] = 0.0;
                }
                $porMes[$mesKey] += $diasEnMes * $valorDiario;

                $cursor = $segFin->copy()->addDay();
            }

            $prevDate = $vencDate->copy();
        }

        if (empty($porMes)) {
            return [];
        }

        ksort($porMes);
        $mesKeys = array_keys($porMes);
        $totalMeses = count($mesKeys);

        $detalles = [];
        $suma = 0.0;

        foreach ($mesKeys as $idx => $mesKey) {
            $esPrimero = ($idx === 0);
            $esUltimo = ($idx === $totalMeses - 1);

            $inicioMes = Carbon::createFromFormat('Y-m-d', $mesKey . '-01')->startOfDay();
            $fechaTranscurrida = $esPrimero ? $fechaDesembolso->copy() : $inicioMes->copy();
            $fechaTranscurridaPago = $esUltimo
                ? $ultimaFechaVenc->copy()
                : $inicioMes->copy()->endOfMonth()->startOfDay();

            $diasSegunPeriodo = $fechaTranscurridaPago->gte($fechaTranscurrida)
                ? ((int) $fechaTranscurrida->diffInDays($fechaTranscurridaPago) + 1)
                : 0;

            if ($esUltimo) {
                $participacion = round($totalInteresCronograma - $suma, 2);
            } else {
                $participacion = round($porMes[$mesKey], 2);
            }

            $detalles[] = [
                'FECHA_TRANSCURRIDA'      => $fechaTranscurrida->format('Y-m-d'),
                'FECHA_TRANSCURRIDA_PAGO' => $fechaTranscurridaPago->format('Y-m-d'),
                'DIAS_SEGUN_PERIODO'      => $diasSegunPeriodo,
                'PARTICIPACION'           => $participacion,
                'SUMA_ACUMULADA'          => $suma,
                'ES_ULTIMO_MES'           => $esUltimo,
                'CONTADOR'                => $idx,
            ];

            $suma = round($suma + $participacion, 2);
        }

        return $detalles;
    }

    /**
     * Genera el libro Excel nativo (.xlsx con ZipArchive) con exactamente 2 hojas: DISTRIBUCION y DETALLE.
     */
    public function rf_escribir_xlsx_multi_hoja(
        array $resultadostop,
        array $resultadosDetalle,
        int $anoSel,
        int $mesSel,
        string $path
    ): void {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (file_exists($path)) {
            unlink($path);
        }

        $esc = static fn ($s): string => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $colLetter = static function (int $idx): string {
            $letter = '';
            $n = $idx + 1;
            while ($n > 0) {
                $mod = ($n - 1) % 26;
                $letter = chr(65 + $mod) . $letter;
                $n = intdiv($n - 1, 26);
            }
            return $letter;
        };

        $meses = [
            1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
            5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
            9 => 'SEPTIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE',
        ];

        $buildCell = static function (int $row, int $colIdx, $val, int $style, string $type = 'str') use ($colLetter, $esc): string {
            $ref = $colLetter($colIdx) . $row;
            if ($val === '' || $val === null) {
                return '<c r="' . $ref . '" s="' . $style . '"/>';
            }
            if ($type === 'num' && is_numeric($val)) {
                return '<c r="' . $ref . '" s="' . $style . '"><v>' . $val . '</v></c>';
            }
            return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>' . $esc($val) . '</t></is></c>';
        };

        $addMergedRange = static function (
            array &$merges,
            int $row,
            int $startCol,
            int $span,
            $val,
            int $style,
            string $type = 'str'
        ) use ($colLetter, $buildCell): string {
            $xml = $buildCell($row, $startCol, $val, $style, $type);
            for ($k = 1; $k < $span; $k++) {
                $xml .= $buildCell($row, $startCol + $k, '', $style, 'str');
            }
            if ($span > 1) {
                $merges[] = $colLetter($startCol) . $row . ':' . $colLetter($startCol + $span - 1) . $row;
            }
            return $xml;
        };

        // ── HOJA 1: DISTRIBUCION ──────────────────────────────────────────
        $distRows = [];
        $distMerges = [];
        $rNum = 1;

        // Fila 1: vacía (salto de fila inicial igual al SIC actual)
        $distRows[] = '<row r="' . $rNum . '" ht="18" customHeight="1">' . $addMergedRange($distMerges, $rNum, 0, 12, '', 0) . '</row>';
        $rNum++;

        // Fila 2: FINANCIAMIENTO
        $distRows[] = '<row r="' . $rNum . '" ht="24" customHeight="1">' . $addMergedRange($distMerges, $rNum, 0, 12, 'FINANCIAMIENTO', 1) . '</row>';
        $rNum++;

        // Fila 3: vacía
        $distRows[] = '<row r="' . $rNum . '" ht="14" customHeight="1">' . $addMergedRange($distMerges, $rNum, 0, 12, '', 0) . '</row>';
        $rNum++;

        $bancoActual = null;
        $periodoActual = null;

        foreach ($resultadostop as $resultado) {
            $cab = $resultado['cabecera'];
            $detalles = $resultado['detalles'];
            $fechaDes = Carbon::parse($cab['FEC_DESEMBOLSO']);
            $periodo = ($meses[$fechaDes->month] ?? '') . ' ' . $fechaDes->format('Y');

            if ($bancoActual !== $cab['BANCO']) {
                if ($bancoActual !== null) {
                    $distRows[] = '<row r="' . $rNum . '" ht="14" customHeight="1">' . $addMergedRange($distMerges, $rNum, 0, 12, '', 0) . '</row>';
                    $rNum++;
                    $distRows[] = '<row r="' . $rNum . '" ht="14" customHeight="1">' . $addMergedRange($distMerges, $rNum, 0, 12, '', 0) . '</row>';
                    $rNum++;
                }
                $bancoActual = $cab['BANCO'];
                $periodoActual = null;
                $distRows[] = '<row r="' . $rNum . '" ht="22" customHeight="1">' . $addMergedRange($distMerges, $rNum, 0, 12, $bancoActual, 2) . '</row>';
                $rNum++;
            }

            if ($periodoActual !== $periodo) {
                $periodoActual = $periodo;
                $distRows[] = '<row r="' . $rNum . '" ht="20" customHeight="1">' . $addMergedRange($distMerges, $rNum, 0, 12, $periodo, 3) . '</row>';
                $rNum++;
            }

            $totalParticipacion = 0.0;
            foreach ($detalles as $d) {
                $totalParticipacion += (float) $d['PARTICIPACION'];
            }
            $numCols = count($detalles);

            // Fila: Número de documento + DATOS DEL PRESTAMO
            $c = 0;
            $rowXml = $buildCell($rNum, $c++, '', 0);
            if ($numCols > 0) {
                $rowXml .= $addMergedRange($distMerges, $rNum, $c, $numCols, $cab['NRO_DOCUMENTO'], 4);
                $c += $numCols;
            }
            $rowXml .= $addMergedRange($distMerges, $rNum, $c, 4, 'DATOS DEL PRESTAMO', 5);
            $distRows[] = '<row r="' . $rNum . '" ht="18" customHeight="1">' . $rowXml . '</row>';
            $rNum++;

            // Fila: Fechas Transcurridas + S/. + CAPITAL
            $c = 0;
            $rowXml = $buildCell($rNum, $c++, 'Fechas Transcurridas', 6);
            foreach ($detalles as $d) {
                $rowXml .= $buildCell($rNum, $c++, Carbon::parse($d['FECHA_TRANSCURRIDA'])->format('d/m/Y'), 7);
            }
            $rowXml .= $buildCell($rNum, $c++, 'S/.', 6);
            $rowXml .= $addMergedRange($distMerges, $rNum, $c, 3, number_format((float) $cab['CAPITAL'], 2, '.', ','), 8);
            $distRows[] = '<row r="' . $rNum . '" ht="17" customHeight="1">' . $rowXml . '</row>';
            $rNum++;

            // Fila: Fechas Transcurridas pago + TEA%
            $c = 0;
            $rowXml = $buildCell($rNum, $c++, 'Fechas Transcurridas pago', 6);
            foreach ($detalles as $d) {
                $rowXml .= $buildCell($rNum, $c++, Carbon::parse($d['FECHA_TRANSCURRIDA_PAGO'])->format('d/m/Y'), 7);
            }
            $rowXml .= $buildCell($rNum, $c++, '', 6);
            $rowXml .= $addMergedRange($distMerges, $rNum, $c, 3, $cab['TEA'] . '%', 8);
            $distRows[] = '<row r="' . $rNum . '" ht="17" customHeight="1">' . $rowXml . '</row>';
            $rNum++;

            // Fila: Dias según periodo + DTEA%
            $c = 0;
            $rowXml = $buildCell($rNum, $c++, 'Dias según periodo', 6);
            foreach ($detalles as $d) {
                $rowXml .= $buildCell($rNum, $c++, (int) $d['DIAS_SEGUN_PERIODO'], 7, 'num');
            }
            $rowXml .= $buildCell($rNum, $c++, '', 6);
            $rowXml .= $addMergedRange($distMerges, $rNum, $c, 3, number_format((float) $cab['DTEA'], 5, '.', '') . '%', 8);
            $distRows[] = '<row r="' . $rNum . '" ht="17" customHeight="1">' . $rowXml . '</row>';
            $rNum++;

            // Fila: Participacion + S/. + Total Participación
            $c = 0;
            $rowXml = $buildCell($rNum, $c++, 'Participacion', 6);
            foreach ($detalles as $d) {
                $rowXml .= $buildCell($rNum, $c++, number_format((float) $d['PARTICIPACION'], 2, '.', ','), 8);
            }
            $rowXml .= $buildCell($rNum, $c++, 'S/.', 6);
            $rowXml .= $addMergedRange($distMerges, $rNum, $c, 3, number_format($totalParticipacion, 2, '.', ','), 9);
            $distRows[] = '<row r="' . $rNum . '" ht="17" customHeight="1">' . $rowXml . '</row>';
            $rNum++;

            // Fila: Interes Total Según Contrato
            $rowXml = $buildCell($rNum, 0, 'Interes Total Según Contrato', 6);
            $rowXml .= $addMergedRange($distMerges, $rNum, 1, $numCols + 4, 'S/. ' . number_format($totalParticipacion, 2, '.', ','), 10);
            $distRows[] = '<row r="' . $rNum . '" ht="18" customHeight="1">' . $rowXml . '</row>';
            $rNum++;

            // Espacio entre documentos
            $distRows[] = '<row r="' . $rNum . '" ht="12" customHeight="1">' . $addMergedRange($distMerges, $rNum, 0, $numCols + 5, '', 0) . '</row>';
            $rNum++;
        }

        $distColsXml = '<cols>'
            . '<col min="1" max="1" width="28" customWidth="1"/>'
            . '<col min="2" max="8" width="13" customWidth="1"/>'
            . '<col min="9" max="9" width="6" customWidth="1"/>'
            . '<col min="10" max="12" width="12" customWidth="1"/>'
            . '<col min="13" max="50" width="13" customWidth="1"/>'
            . '</cols>';

        $distMergeXml = '';
        if (!empty($distMerges)) {
            $distMergeXml = '<mergeCells count="' . count($distMerges) . '">';
            foreach ($distMerges as $ref) {
                $distMergeXml .= '<mergeCell ref="' . $ref . '"/>';
            }
            $distMergeXml .= '</mergeCells>';
        }

        $sheet1Xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . $distColsXml
            . '<sheetData>' . implode('', $distRows) . '</sheetData>'
            . $distMergeXml
            . '</worksheet>';

        // ── HOJA 2: DETALLE ───────────────────────────────────────────────
        $mesesUnicos = [];
        $fechaLimite = Carbon::create($anoSel, $mesSel, 1);

        foreach ($resultadosDetalle as $resultado) {
            foreach ($resultado['detalles'] as $d) {
                $fecha = Carbon::parse($d['FECHA_TRANSCURRIDA']);
                if ($fecha->lte($fechaLimite)) {
                    $mesAnio = $fecha->format('Y-m');
                    if (!isset($mesesUnicos[$mesAnio])) {
                        $mesesUnicos[$mesAnio] = ($meses[$fecha->month] ?? '') . ' ' . $fecha->year;
                    }
                }
            }
        }
        ksort($mesesUnicos);
        $totalesPorMes = array_fill_keys(array_keys($mesesUnicos), 0.0);
        $totalColsDet = 11 + count($mesesUnicos) + 2;

        $detRows = [];
        $detMerges = [];
        $dRow = 1;

        $detRows[] = '<row r="' . $dRow . '" ht="24" customHeight="1">' . $addMergedRange($detMerges, $dRow, 0, $totalColsDet, 'DETALLE', 11) . '</row>';
        $dRow++;
        $detRows[] = '<row r="' . $dRow . '" ht="12" customHeight="1">' . $addMergedRange($detMerges, $dRow, 0, $totalColsDet, '', 0) . '</row>';
        $dRow++;

        $fixedHeaders = [
            'BANCO', 'N° DE DOCUMENTO', 'FECHA DESEMBOLSO', 'FECHA VENCIMIENTO', 'FECHA PAGO',
            'COLUMNA DE APOYO PARA CAPITAL', 'COLUMNA DE APOYO PARA INTERESES', '%',
            'INTERESES MORATORIOS', 'CAPITAL', 'INTERESES',
        ];
        $c = 0;
        $hXml = '';
        foreach ($fixedHeaders as $fhTitle) {
            $hXml .= $buildCell($dRow, $c++, $fhTitle, 12);
        }
        foreach ($mesesUnicos as $mesNombre) {
            $hXml .= $buildCell($dRow, $c++, $mesNombre, 12);
        }
        $hXml .= $buildCell($dRow, $c++, 'GASTO FINANCIERO', 12);
        $hXml .= $buildCell($dRow, $c++, 'COSTO FINANCIERO', 12);
        $detRows[] = '<row r="' . $dRow . '" ht="22" customHeight="1">' . $hXml . '</row>';
        $dRow++;

        $totalGeneral = 0.0;
        foreach ($resultadosDetalle as $idx => $resultado) {
            $cab = $resultado['cabecera'];
            $detalles = $resultado['detalles'];
            $esPar = ($idx % 2 === 1);
            $sLeft = $esPar ? 14 : 13;
            $sCent = $esPar ? 16 : 15;
            $sNum  = $esPar ? 18 : 17;

            $c = 0;
            $rowXml = $buildCell($dRow, $c++, $cab['BANCO'], $sLeft);
            $rowXml .= $buildCell($dRow, $c++, $cab['NRO_DOCUMENTO'], $sCent);
            $rowXml .= $buildCell($dRow, $c++, Carbon::parse($cab['FEC_DESEMBOLSO'])->format('Y-m-d'), $sCent);
            $rowXml .= $buildCell($dRow, $c++, Carbon::parse($cab['FEC_VENCIMIENTO'])->format('Y-m-d'), $sCent);
            $rowXml .= $buildCell($dRow, $c++, !empty($cab['FEC_PAGO']) ? Carbon::parse($cab['FEC_PAGO'])->format('Y-m-d') : '', $sCent);
            $rowXml .= $buildCell($dRow, $c++, '', $sCent);
            $rowXml .= $buildCell($dRow, $c++, '', $sCent);
            $rowXml .= $buildCell($dRow, $c++, $cab['TEA'], $sCent, is_numeric($cab['TEA']) ? 'num' : 'str');
            $rowXml .= $buildCell($dRow, $c++, '', $sCent);
            $rowXml .= $buildCell($dRow, $c++, number_format((float) $cab['CAPITAL'], 0, '.', ','), $sNum);
            $rowXml .= $buildCell($dRow, $c++, number_format((float) $cab['INTERESES'], 2, '.', ','), $sNum);

            $totalParticipaciones = 0.0;
            foreach ($mesesUnicos as $mesAnio => $mesNombre) {
                $participacion = 0.0;
                foreach ($detalles as $d) {
                    if (Carbon::parse($d['FECHA_TRANSCURRIDA'])->format('Y-m') === $mesAnio) {
                        $participacion = (float) $d['PARTICIPACION'];
                        $totalParticipaciones += $participacion;
                        $totalesPorMes[$mesAnio] += $participacion;
                        break;
                    }
                }
                $rowXml .= $buildCell($dRow, $c++, $participacion > 0 ? number_format($participacion, 2, '.', ',') : '', $sNum);
            }

            foreach ($detalles as $d) {
                $totalGeneral += (float) $d['PARTICIPACION'];
            }

            $rowXml .= $buildCell($dRow, $c++, number_format($totalParticipaciones, 2, '.', ','), 19);
            $rowXml .= $buildCell($dRow, $c++, number_format($totalParticipaciones, 2, '.', ','), 19);
            $detRows[] = '<row r="' . $dRow . '" ht="17" customHeight="1">' . $rowXml . '</row>';
            $dRow++;
        }

        // Fila TOTAL POR MES
        $c = 0;
        $rMesXml = $addMergedRange($detMerges, $dRow, $c, 11, 'TOTAL POR MES:', 20);
        $c += 11;
        $totalMensualGeneral = 0.0;
        foreach ($mesesUnicos as $mesAnio => $mesNombre) {
            $tm = $totalesPorMes[$mesAnio] ?? 0.0;
            $totalMensualGeneral += $tm;
            $rMesXml .= $buildCell($dRow, $c++, $tm > 0 ? number_format($tm, 2, '.', ',') : '', 20);
        }
        $rMesXml .= $buildCell($dRow, $c++, number_format($totalMensualGeneral, 2, '.', ','), 20);
        $rMesXml .= $buildCell($dRow, $c++, number_format($totalMensualGeneral, 2, '.', ','), 20);
        $detRows[] = '<row r="' . $dRow . '" ht="19" customHeight="1">' . $rMesXml . '</row>';
        $dRow++;

        // Fila TOTAL GENERAL
        $spanGen = 11 + count($mesesUnicos);
        $rGenXml = $addMergedRange($detMerges, $dRow, 0, $spanGen, 'TOTAL GENERAL:', 21);
        $rGenXml .= $buildCell($dRow, $spanGen, number_format($totalGeneral, 2, '.', ','), 21);
        $rGenXml .= $buildCell($dRow, $spanGen + 1, number_format($totalGeneral, 2, '.', ','), 21);
        $detRows[] = '<row r="' . $dRow . '" ht="20" customHeight="1">' . $rGenXml . '</row>';

        $detColWidths = [35, 19, 18, 18, 16, 16, 16, 9, 16, 15, 15];
        for ($i = 0; $i < count($mesesUnicos); $i++) {
            $detColWidths[] = 15;
        }
        $detColWidths[] = 18;
        $detColWidths[] = 18;

        $detColsXml = '<cols>';
        foreach ($detColWidths as $ci => $w) {
            $n = $ci + 1;
            $detColsXml .= '<col min="' . $n . '" max="' . $n . '" width="' . $w . '" customWidth="1"/>';
        }
        $detColsXml .= '</cols>';

        $detMergeXml = '';
        if (!empty($detMerges)) {
            $detMergeXml = '<mergeCells count="' . count($detMerges) . '">';
            foreach ($detMerges as $ref) {
                $detMergeXml .= '<mergeCell ref="' . $ref . '"/>';
            }
            $detMergeXml .= '</mergeCells>';
        }

        $sheet2Xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView tabSelected="1" workbookViewId="0"/></sheetViews>'
            . $detColsXml
            . '<sheetData>' . implode('', $detRows) . '</sheetData>'
            . $detMergeXml
            . '</worksheet>';

        // ── ESTILOS OpenXML ───────────────────────────────────────────────
        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="8">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'                                                       // 0: normal 10
            . '<font><b/><sz val="14"/><name val="Calibri"/></font>'                                                   // 1: bold 14 negro
            . '<font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'                            // 2: bold 12 blanco (banco)
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'                                                   // 3: bold 11 negro
            . '<font><b/><sz val="10"/><name val="Calibri"/></font>'                                                   // 4: bold 10 negro
            . '<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'                            // 5: bold 14 blanco (detTitulo)
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'                            // 6: bold 10 blanco (detEnc)
            . '<font><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'                                // 7: normal 10 blanco
            . '</fonts>'
            . '<fills count="16">'
            . '<fill><patternFill patternType="none"/></fill>'                               // 0
            . '<fill><patternFill patternType="gray125"/></fill>'                            // 1
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF4F81BD"/></patternFill></fill>' // 2: banco
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCE6F1"/></patternFill></fill>' // 3: mes
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFB8CCE4"/></patternFill></fill>' // 4: doc
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFDE9D9"/></patternFill></fill>' // 5: datos prestamo
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE6E6E6"/></patternFill></fill>' // 6: subenc
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFD9D9D9"/></patternFill></fill>' // 7: totalDist
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE6B8B7"/></patternFill></fill>' // 8: totalContrato
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF2E75B6"/></patternFill></fill>' // 9: detTitulo
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF8EA9DB"/></patternFill></fill>' // 10: detEnc
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>' // 11: white
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF2F2F2"/></patternFill></fill>' // 12: alt
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2EFDA"/></patternFill></fill>' // 13: detTotalFila
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFD966"/></patternFill></fill>' // 14: detTotalMes
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFC6E0B4"/></patternFill></fill>' // 15: detTotalGen
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'                   // 0: sin borde
            . '<border>'                                                                     // 1: borde fino gris
            . '<left style="thin"><color rgb="FFBFBFBF"/></left>'
            . '<right style="thin"><color rgb="FFBFBFBF"/></right>'
            . '<top style="thin"><color rgb="FFBFBFBF"/></top>'
            . '<bottom style="thin"><color rgb="FFBFBFBF"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="22">'
            // 0: sEmpty
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: sDistTitulo
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 2: sBancoHeader
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 3: sMesHeader
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 4: sDocHeader
            . '<xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 5: sDatosPrestamo
            . '<xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 6: sSubEnc
            . '<xf numFmtId="0" fontId="4" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 7: sCentrado
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 8: sNumStr
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 9: sTotalDist
            . '<xf numFmtId="0" fontId="4" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 10: sTotalContrato
            . '<xf numFmtId="0" fontId="4" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 11: sDetTitulo
            . '<xf numFmtId="0" fontId="5" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 12: sDetEnc
            . '<xf numFmtId="0" fontId="6" fillId="10" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 13: sDetLeft
            . '<xf numFmtId="0" fontId="0" fillId="11" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 14: sDetLeftAlt
            . '<xf numFmtId="0" fontId="0" fillId="12" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 15: sDetCent
            . '<xf numFmtId="0" fontId="0" fillId="11" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 16: sDetCentAlt
            . '<xf numFmtId="0" fontId="0" fillId="12" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 17: sDetNum
            . '<xf numFmtId="0" fontId="0" fillId="11" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 18: sDetNumAlt
            . '<xf numFmtId="0" fontId="0" fillId="12" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 19: sDetTotalFila
            . '<xf numFmtId="0" fontId="4" fillId="13" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 20: sDetTotalMes
            . '<xf numFmtId="0" fontId="4" fillId="14" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 21: sDetTotalGen
            . '<xf numFmtId="0" fontId="4" fillId="15" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $rootRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView activeTab="1"/></bookViews>'
            . '<sheets>'
            . '<sheet name="DISTRIBUCION" sheetId="1" r:id="rId1"/>'
            . '<sheet name="DETALLE" sheetId="2" r:id="rId2"/>'
            . '</sheets>'
            . '</workbook>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo crear el archivo Excel de financiamiento.');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $rootRelsXml);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1Xml);
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2Xml);
        $zip->close();
    }
}
