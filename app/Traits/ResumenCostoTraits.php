<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * ResumenCostoTraits
 * Lógica y consultas SQL Server de la opción gestion-resumen-costo en sus 3 modos:
 *   - EC: Ecuación Costo Venta (migrado de EcuacionCostoVentaTraits)
 *   - RC: Resumen Costo Producción (migrado de ResumenCostoProduccionTraits)
 *   - CC: Comparación de Costos (migrado de ComparacionCostoProduccionTraits)
 */
trait ResumenCostoTraits
{
    /** Combo de centros (idéntico a comboCentro() de meta). */
    public function rc_combo_centro(): array
    {
        return [
            'TOD'              => 'TODOS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA',
        ];
    }

    public function rc_nombre_emp_cen(string $codEmpr, string $codCentro): string
    {
        $nombre = '';
        if ($codEmpr === 'IACHEM0000010394') {
            $nombre = 'INTERNACIONAL - ';
        } elseif ($codEmpr === 'IACHEM0000007086') {
            $nombre = 'COMERCIAL - ';
        }

        $mapa = [
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000002' => 'LIMA',
            'CEN0000000000006' => 'BELLAVISTA',
        ];

        return $nombre . ($mapa[$codCentro] ?? 'TODOS');
    }

    private function rc_exec_sp(string $sql, array $params): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;' . $sql);
        foreach (array_values($params) as $idx => $val) {
            $stmt->bindValue($idx + 1, (string) $val, PDO::PARAM_STR);
        }
        $stmt->execute();

        if ($stmt->columnCount() <= 0) {
            return [];
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function rc_fila_meses(string $descripcion, string $tipo, array $meses, array $estados = [], array $tooltips = []): array
    {
        $row = [
            'descripcion' => $descripcion,
            '_tipo'       => $tipo,
            '_estados'    => $estados,
            '_tooltips'   => $tooltips,
        ];
        for ($m = 1; $m <= 12; $m++) {
            $row['m' . $m] = round((float) ($meses[$m] ?? 0.0), 4);
        }
        return $row;
    }

    // ═══════════════════════════════════════════════════════════════════════
    // MODO EC: ECUACIÓN COSTO DE VENTA
    // ═══════════════════════════════════════════════════════════════════════

    public function rc_obtener_ecuacion_costo_venta(string $fechaIni, string $fechaFin, string $codEmpr, string $codCentro): array
    {
        if ($codCentro === 'TOD') {
            $codCentro = '';
        }

        $fechaIni = date('Y-m-d', strtotime($fechaIni));
        $fechaFin = date('Y-m-d', strtotime($fechaFin));

        $procesos = [
            'AÑEJAMIENTO',
            'EMBOLSADO',
            'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL',
            'PILADO',
            'REPROCESO',
            'COMERCIALIZACION',
            'IMPORTACION',
            'TEMPORAL_PILADO',
            'TEMPORAL_COMERCIALIZACION',
            'TEMPORAL_MEZCLAARTESANAL',
            'TEMPORAL_REPROCESO',
            'COMPACTADO',
            'CASCARILLA',
        ];

        $dSaldoInicial       = [];
        $dSaldoFinal         = [];
        $totalProceso        = [];
        $materiaPrima        = [];
        $materiaPrimaProceso = [];
        $manoObra            = [];
        $cif                 = [];
        $gSalidaDeMaquila    = [];
        $gIngresoDeMaquila   = [];

        // 1. Detalles de WEB.COSTO_PRODUCCION_DETALLE (reglas PACAS, CASCARILLA y MP solo PILADO)
        $detRows = DB::connection('sqlsrv')->select("
            SELECT
                PRD.TXT_PROCESO_GEN AS PROCESO,
                MONTH(t1.fecha) AS NRO_MES,
                t1.tipo_det,
                t1.valor,
                t1.producto_id,
                P.NOM_PRODUCTO,
                PROD_OUT.NOM_PRODUCTO_SALIDA
            FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
            INNER JOIN PRD.PRODUCCION (NOLOCK) PRD ON t1.produccion_id = PRD.COD_PRODUCCION
            LEFT JOIN ALM.PRODUCTO (NOLOCK) P ON t1.producto_id = P.COD_PRODUCTO
            OUTER APPLY (
                SELECT TOP 1 PR_OUT.NOM_PRODUCTO AS NOM_PRODUCTO_SALIDA
                FROM PRD.REGISTRO_PRODUCCION_PRODUCTO RPP (NOLOCK)
                INNER JOIN ALM.PRODUCTO PR_OUT (NOLOCK) ON RPP.COD_PRODUCTO_COMP = PR_OUT.COD_PRODUCTO
                WHERE RPP.COD_PRODUCCION = PRD.COD_PRODUCCION AND RPP.IND_IN_OUT = 'O'
            ) PROD_OUT
            WHERE t1.activo = 1
              AND (PRD.COD_EMPR = ? OR ? = '')
              AND (? = '' OR PRD.COD_CENTRO = ?)
              AND t1.fecha BETWEEN ? AND ?
        ", [$codEmpr, $codEmpr, $codCentro, $codCentro, $fechaIni, $fechaFin]);

        foreach ($detRows as $r) {
            $proc          = strtoupper(trim((string) ($r->PROCESO ?? '')));
            $nmes          = (int) $r->NRO_MES;
            $val           = (float) ($r->valor ?? 0);
            $tipoDet       = strtoupper(trim((string) ($r->tipo_det ?? '')));
            $nomProdSalida = strtoupper(trim((string) ($r->NOM_PRODUCTO_SALIDA ?? '')));
            $esPacaMezcla  = ($proc === 'MEZCLAARTESANAL' && str_contains($nomProdSalida, 'PACA'));
            $procDestino   = $esPacaMezcla ? 'COMPACTADO' : $proc;

            $isCascarillaDetectada = (
                ($r->producto_id ?? '') === 'PRD0000000002138'
                || str_contains(strtoupper((string) ($r->NOM_PRODUCTO ?? '')), 'CASCARILLA')
                || $tipoDet === 'CASCARILLA'
            );
            $esProcPilado = str_replace(' ', '', $procDestino) === 'PILADO';
            $isCascarilla = $esProcPilado && $isCascarillaDetectada;

            if ($isCascarilla && $val > 0) {
                $val = -$val;
            } elseif ($isCascarillaDetectada && !$esProcPilado && $val < 0) {
                $val = -$val;
            }

            if ($tipoDet === 'MPR' || $isCascarillaDetectada) {
                if ($esProcPilado) {
                    $materiaPrima[$procDestino][$nmes] = ($materiaPrima[$procDestino][$nmes] ?? 0.0) + $val;
                } else {
                    $materiaPrimaProceso[$procDestino][$nmes] = ($materiaPrimaProceso[$procDestino][$nmes] ?? 0.0) + $val;
                }
            } elseif ($tipoDet === 'MNO' || $tipoDet === 'MANO_OBRA') {
                $manoObra[$procDestino][$nmes] = ($manoObra[$procDestino][$nmes] ?? 0.0) + $val;
            } else {
                $cif[$procDestino][$nmes] = ($cif[$procDestino][$nmes] ?? 0.0) + $val;
            }
        }

        // 2. SPs y Kardex por cada uno de los 14 procesos
        foreach ($procesos as $codProceso) {
            $saldoInicial = $this->rc_exec_sp(
                'EXEC WEB.VC_SALDO_INICIAL @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
                ['I', $codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso]
            );
            $saldoFinal = $this->rc_exec_sp(
                'EXEC WEB.VC_SALDO_INICIAL @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
                ['T', $codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso]
            );

            $tipoCp    = ($codProceso === 'CASCARILLA') ? 'C' : 'T';
            $cpProceso = $this->rc_exec_sp(
                'EXEC WEB.ObtenerCPKardex @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
                [$tipoCp, $codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso]
            );

            $dSalida = $this->rc_exec_sp(
                'EXEC WEB.PROCESOS_SALIDA_MAQUILA @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?, @ES_CONSUMO = ?',
                ['T', $codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso, '1']
            );

            $dIngreso = [];
            if ($codProceso !== 'CASCARILLA') {
                $dIngreso = $this->rc_exec_sp(
                    'EXEC WEB.PRODUCCION_PT_INGRESO @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
                    ['T', $codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso]
                );
            }

            foreach ($saldoInicial as $item) {
                $dSaldoInicial[$item['PROCESO']][(int) $item['NRO_MES']] = (float) $item['CAN_SALDO'];
            }
            foreach ($saldoFinal as $item) {
                $dSaldoFinal[$item['PROCESO']][(int) $item['NRO_MES']] = (float) $item['CAN_SALDO'];
            }

            foreach ($dSalida as $item) {
                $p    = trim((string) $item['PROCESO']);
                $pSal = trim((string) $item['PROCESO_SALIDA']);
                $gSalidaDeMaquila[$p][$pSal][] = $item;
            }
            foreach ($dIngreso as $item) {
                $p    = trim((string) $item['PROCESO']);
                $pIng = trim((string) $item['PROCESO_INGRESO']);
                $gIngresoDeMaquila[$p][$pIng][] = $item;
            }

            // Sincronizar TRANSFERENCIA PARA PRODUCCION con MP real para procesos != PILADO
            if ($codProceso !== 'PILADO' && isset($materiaPrimaProceso[$codProceso])) {
                foreach ($materiaPrimaProceso[$codProceso] as $m => $valMp) {
                    $found = false;
                    if (isset($gIngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'])) {
                        foreach ($gIngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'] as &$det) {
                            if ((int) $det['NRO_MES'] === (int) $m) {
                                $det['CAN_PRECIO_TOTAL'] = $valMp;
                                $found                   = true;
                            }
                        }
                        unset($det);
                    }
                    if (!$found) {
                        $gIngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'][] = [
                            'PROCESO'          => $codProceso,
                            'PROCESO_INGRESO'  => 'TRANSFERENCIA PARA PRODUCCION',
                            'NRO_MES'          => $m,
                            'CAN_PRECIO_TOTAL' => $valMp,
                        ];
                    }
                }
            }

            if (in_array($codProceso, ['AÑEJAMIENTO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'PILADO', 'REPROCESO', 'COMPACTADO'], true)) {
                $sqlKx = "
                    SELECT
                        MONTH(FEC_EMISION) AS NRO_MES,
                        SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS CAN_TOTAL
                    FROM ALM.REGISTRO_KARDEX (NOLOCK)
                    WHERE COD_EMPR = ?
                      " . ($codCentro !== '' ? 'AND COD_CENTRO = ?' : '') . "
                      AND TIPO_KX = ?
                      AND OPERACION = ?
                      AND TIPO = 'E'
                      AND FEC_EMISION BETWEEN ? AND ?
                      AND COD_ACTIVO = 1
                    GROUP BY MONTH(FEC_EMISION)
                ";
                $paramsKx = array_merge(
                    [$codEmpr],
                    $codCentro !== '' ? [$codCentro] : [],
                    [$codProceso, $codProceso, $fechaIni, $fechaFin]
                );
                $kxRows = DB::connection('sqlsrv')->select($sqlKx, $paramsKx);

                $kxSum = [];
                foreach ($kxRows as $kr) {
                    $kxSum[(int) $kr->NRO_MES] = (float) $kr->CAN_TOTAL;
                }

                for ($m = 1; $m <= 12; $m++) {
                    $transVal = 0.0;
                    if (isset($gIngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'])) {
                        foreach ($gIngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'] as $det) {
                            if ((int) $det['NRO_MES'] === $m) {
                                $transVal += (float) $det['CAN_PRECIO_TOTAL'];
                            }
                        }
                    }
                    $totalProceso[$codProceso][$m] = ($kxSum[$m] ?? 0.0) - $transVal;
                }
            } else {
                foreach ($cpProceso as $item) {
                    $m = (int) $item['NRO_MES'];
                    $totalProceso[$codProceso][$m] = ($totalProceso[$codProceso][$m] ?? 0.0) + (float) $item['CAN_TOTAL'];
                }
            }
        }

        // 3. Construir Bloque 1: Por Proceso (14 tablas exactas de ecuacionCostoVenta.blade.php)
        $invFinalGlobal = array_fill(1, 12, 0.0);
        $bloquesProceso = [];

        foreach ($procesos as $codProceso) {
            $filas  = [];
            $ceros  = array_fill(1, 12, 0.0);

            $filas[] = $this->rc_fila_meses('Io', 'item', $dSaldoInicial[$codProceso] ?? []);
            $filas[] = $this->rc_fila_meses('Materia Prima', 'item', $materiaPrima[$codProceso] ?? []);
            $filas[] = $this->rc_fila_meses('Mano Obra', 'item', $manoObra[$codProceso] ?? []);
            $filas[] = $this->rc_fila_meses('CIF', 'item', $cif[$codProceso] ?? []);
            $filas[] = $this->rc_fila_meses('Incorporaciones', 'item', $ceros);

            $ingPorMesTotal = array_fill(1, 12, 0.0);
            if (isset($gIngresoDeMaquila[$codProceso])) {
                foreach ($gIngresoDeMaquila[$codProceso] as $nomIng => $items) {
                    $totMes = array_fill(1, 12, 0.0);
                    foreach ($items as $det) {
                        $m = (int) $det['NRO_MES'];
                        $v = (float) $det['CAN_PRECIO_TOTAL'];
                        $totMes[$m]         += $v;
                        $ingPorMesTotal[$m] += $v;
                    }
                    $filas[] = $this->rc_fila_meses($nomIng, 'item', $totMes);
                }
            }

            $salPorMesTotal = array_fill(1, 12, 0.0);
            if (isset($gSalidaDeMaquila[$codProceso])) {
                foreach ($gSalidaDeMaquila[$codProceso] as $nomSal => $items) {
                    if ($codProceso === 'COMPACTADO' && trim($nomSal) === 'SALIDA COMPACTADO') {
                        continue;
                    }
                    $totMes = array_fill(1, 12, 0.0);
                    foreach ($items as $det) {
                        $m = (int) $det['NRO_MES'];
                        $v = (float) $det['CAN_PRECIO_TOTAL'];
                        $totMes[$m]         += $v;
                        $salPorMesTotal[$m] += $v;
                    }
                    $filas[] = $this->rc_fila_meses($nomSal, 'item', $totMes);
                }
            }

            $filas[] = $this->rc_fila_meses('Devolucion Recibida', 'item', $ceros);

            $invFinalProc = [];
            $hojaCostoMes = [];
            $estados      = [];
            $tooltips     = [];

            for ($m = 1; $m <= 12; $m++) {
                $io       = (float) ($dSaldoInicial[$codProceso][$m] ?? 0.0);
                $cp       = (float) ($totalProceso[$codProceso][$m] ?? 0.0);
                $ingresos = $ingPorMesTotal[$m];
                $salidas  = $salPorMesTotal[$m];
                $sfDb     = isset($dSaldoFinal[$codProceso][$m]) ? (float) $dSaldoFinal[$codProceso][$m] : 0.0;

                if (
                    $codProceso === 'COMPACTADO'
                    || (
                        (str_starts_with($codProceso, 'TEMPORAL') || str_starts_with($codProceso, 'TRANSITO'))
                        && isset($dSaldoFinal[$codProceso][$m])
                        && abs($sfDb) < 0.01
                        && abs($io + $cp + $ingresos - $salidas) < 1.0
                    )
                ) {
                    $invFinalProc[$m] = $sfDb;
                } else {
                    $invFinalProc[$m] = $io + $cp + $ingresos - $salidas;
                }

                $invFinalGlobal[$m] += $invFinalProc[$m];
                $hojaCostoMes[$m]    = $sfDb;

                $diff                = abs(round($invFinalProc[$m], 4) - round($sfDb, 4));
                $estados['m' . $m]   = $diff < 1.0 ? 'ok' : 'error';
                $tooltips['m' . $m]  = $diff < 1.0 ? 'Cuadrado (< S/. 1.00)' : ('Diferencia: S/. ' . number_format($diff, 4));
            }

            $filas[] = $this->rc_fila_meses('Inventario Final', 'inv_final', $invFinalProc, $estados, $tooltips);
            $filas[] = $this->rc_fila_meses('Inv. Final Hoja Costos', 'inv_hoja', $hojaCostoMes, $estados, $tooltips);

            $bloquesProceso[] = [
                'proceso' => $codProceso,
                'filas'   => $filas,
            ];
        }

        // 4. Bloque 2: COSTO DE VENTA (excluye COMPACTADO y CASCARILLA)
        $tablaCv       = [];
        $totalCvGlobal = array_fill(1, 12, 0.0);
        foreach ($procesos as $codProceso) {
            if (in_array($codProceso, ['COMPACTADO', 'CASCARILLA'], true)) {
                continue;
            }
            $totMesCv = array_fill(1, 12, 0.0);
            if (isset($gSalidaDeMaquila[$codProceso]['CV'])) {
                foreach ($gSalidaDeMaquila[$codProceso]['CV'] as $det) {
                    $m                 = (int) $det['NRO_MES'];
                    $v                 = (float) $det['CAN_PRECIO_TOTAL'];
                    $totMesCv[$m]      += $v;
                    $totalCvGlobal[$m] += $v;
                }
            }
            $tablaCv[] = $this->rc_fila_meses($codProceso, 'item', $totMesCv);
        }
        $tablaCv[] = $this->rc_fila_meses('TOTAL COSTO DE VENTA', 'total_cv', $totalCvGlobal);

        // 5. Bloque 3: RESUMEN DE COSTO DE ARROZ (excluye COMPACTADO y CASCARILLA)
        $resIo      = array_fill(1, 12, 0.0);
        $resCp      = array_fill(1, 12, 0.0);
        $resMp      = array_fill(1, 12, 0.0);
        $resMo      = array_fill(1, 12, 0.0);
        $resCif     = array_fill(1, 12, 0.0);
        $resDetIng  = [];
        $resDetSal  = [];

        foreach ($procesos as $prc) {
            if (in_array($prc, ['COMPACTADO', 'CASCARILLA'], true)) {
                continue;
            }
            for ($m = 1; $m <= 12; $m++) {
                $resIo[$m]  += (float) ($dSaldoInicial[$prc][$m] ?? 0.0);
                $resCp[$m]  += (float) ($totalProceso[$prc][$m] ?? 0.0);
                $resMp[$m]  += (float) ($materiaPrima[$prc][$m] ?? 0.0);
                $resMo[$m]  += (float) ($manoObra[$prc][$m] ?? 0.0);
                $resCif[$m] += (float) ($cif[$prc][$m] ?? 0.0);
            }
            if (isset($gIngresoDeMaquila[$prc])) {
                foreach ($gIngresoDeMaquila[$prc] as $nomIng => $itemsIng) {
                    if (!isset($resDetIng[$nomIng])) {
                        $resDetIng[$nomIng] = array_fill(1, 12, 0.0);
                    }
                    foreach ($itemsIng as $det) {
                        $resDetIng[$nomIng][(int) $det['NRO_MES']] += (float) $det['CAN_PRECIO_TOTAL'];
                    }
                }
            }
            if (isset($gSalidaDeMaquila[$prc])) {
                foreach ($gSalidaDeMaquila[$prc] as $nomSal => $itemsSal) {
                    if (!isset($resDetSal[$nomSal])) {
                        $resDetSal[$nomSal] = array_fill(1, 12, 0.0);
                    }
                    foreach ($itemsSal as $det) {
                        $resDetSal[$nomSal][(int) $det['NRO_MES']] += (float) $det['CAN_PRECIO_TOTAL'];
                    }
                }
            }
        }

        $resIngTot = array_fill(1, 12, 0.0);
        $resSalTot = array_fill(1, 12, 0.0);
        foreach ($resDetIng as $vals) {
            for ($m = 1; $m <= 12; $m++) {
                $resIngTot[$m] += $vals[$m];
            }
        }
        foreach ($resDetSal as $vals) {
            for ($m = 1; $m <= 12; $m++) {
                $resSalTot[$m] += $vals[$m];
            }
        }
        $resInvFinal = [];
        for ($m = 1; $m <= 12; $m++) {
            $resInvFinal[$m] = $resIo[$m] + $resCp[$m] + $resIngTot[$m] - $resSalTot[$m];
        }

        $ceros              = array_fill(1, 12, 0.0);
        $tablaResumenArroz  = [
            $this->rc_fila_meses('Io', 'item', $resIo),
            $this->rc_fila_meses('Materia Prima', 'item', $resMp),
            $this->rc_fila_meses('Mano Obra', 'item', $resMo),
            $this->rc_fila_meses('CIF', 'item', $resCif),
            $this->rc_fila_meses('Incorporaciones', 'item', $ceros),
        ];
        foreach ($resDetIng as $nom => $vals) {
            $tablaResumenArroz[] = $this->rc_fila_meses($nom, 'item', $vals);
        }
        foreach ($resDetSal as $nom => $vals) {
            $tablaResumenArroz[] = $this->rc_fila_meses($nom, 'item', $vals);
        }
        $tablaResumenArroz[] = $this->rc_fila_meses('Compras', 'item', $ceros);
        $tablaResumenArroz[] = $this->rc_fila_meses('Devolucion Recibida', 'item', $ceros);
        $tablaResumenArroz[] = $this->rc_fila_meses('Inventario Final', 'total_cv', $resInvFinal);

        // 6. Bloque 4: ECUACIÓN DE COSTO (todos los 14 procesos incluidos)
        $ecIo        = array_fill(1, 12, 0.0);
        $ecCp        = array_fill(1, 12, 0.0);
        $ecMp        = array_fill(1, 12, 0.0);
        $ecMo        = array_fill(1, 12, 0.0);
        $ecCif       = array_fill(1, 12, 0.0);
        $totKxMes    = array_fill(1, 12, 0.0);

        foreach ($procesos as $prc) {
            for ($m = 1; $m <= 12; $m++) {
                $ecIo[$m]     += (float) ($dSaldoInicial[$prc][$m] ?? 0.0);
                $ecCp[$m]     += (float) ($totalProceso[$prc][$m] ?? 0.0);
                $ecMp[$m]     += (float) ($materiaPrima[$prc][$m] ?? 0.0);
                $ecMo[$m]     += (float) ($manoObra[$prc][$m] ?? 0.0);
                $ecCif[$m]    += (float) ($cif[$prc][$m] ?? 0.0);
                $totKxMes[$m] += (float) ($dSaldoFinal[$prc][$m] ?? 0.0);
            }
        }

        $ecInvFinal = [];
        $ecCv       = [];
        $ecEstados  = [];
        $ecTooltips = [];

        for ($m = 1; $m <= 12; $m++) {
            $invVal = $invFinalGlobal[$m];
            if (abs($invVal - $totKxMes[$m]) < 0.05) {
                $invVal = $totKxMes[$m];
            }
            $ecInvFinal[$m]      = $invVal;
            $ecCv[$m]            = $ecIo[$m] + $ecCp[$m] - $invVal;
            $diff                = abs(round($invVal, 4) - round($totKxMes[$m], 4));
            $ecEstados['m' . $m] = $diff < 1.0 ? 'ok' : 'error';
            $ecTooltips['m' . $m] = $diff < 1.0 ? 'Cuadrado (< S/. 1.00)' : ('Diferencia: S/. ' . number_format($diff, 4));
        }

        $tablaEcuacion = [
            $this->rc_fila_meses('Io', 'item_bold', $ecIo),
            $this->rc_fila_meses('Materia Prima', 'item_bold', $ecMp),
            $this->rc_fila_meses('Mano Obra', 'item_bold', $ecMo),
            $this->rc_fila_meses('CIF', 'item_bold', $ecCif),
            $this->rc_fila_meses('CV', 'item_bold', $ecCv),
            $this->rc_fila_meses('Inventario Final', 'inv_final', $ecInvFinal, $ecEstados, $ecTooltips),
            $this->rc_fila_meses('Kardex', 'inv_hoja', $totKxMes, $ecEstados, $ecTooltips),
        ];

        $empCen = $this->rc_nombre_emp_cen($codEmpr, $codCentro);

        return [
            'archivo'             => "ECUACION_COSTO_DE_VENTA_{$empCen}_{$fechaIni}_al_{$fechaFin}",
            'fecha_ini'           => $fechaIni,
            'fecha_fin'           => $fechaFin,
            'bloques_proceso'     => $bloquesProceso,
            'tabla_cv'            => $tablaCv,
            'tabla_resumen_arroz' => $tablaResumenArroz,
            'tabla_ecuacion'      => $tablaEcuacion,
        ];
    }

    // ═══════════════════════════════════════════════════════════════════════
    // MODO RC: RESUMEN COSTO DE PRODUCCIÓN
    // ═══════════════════════════════════════════════════════════════════════

    private function rc_listar_mat_aux(string $codEmpr, string $codCentro, string $fecIni, string $fecFin, string $proceso): array
    {
        $sql = "
            SELECT
                c.COD_EMPR,
                MONTH(c.FEC_MOV) AS NRO_MES,
                c.COD_CENTRO,
                c.FEC_MOV AS FEC_EMISION_DOC,
                c.COD_PRODUCTO,
                ISNULL(NULLIF(s.NOM_PRODUCTO, ''), ISNULL(p.NOM_PRODUCTO, '')) AS NOM_PRODUCTO,
                c.CANTIDAD_CONSUMIDA AS CAN_PRODUCTO,
                c.CAN_COSTO AS CAN_PRECIO_COSTO,
                (c.CANTIDAD_CONSUMIDA * c.CAN_COSTO) AS CAN_TOTAL_SERV,
                (c.CANTIDAD_CONSUMIDA * c.CAN_COSTO) AS CAN_TOTAL,
                'CONSUMO MATERIALES' AS TXT_NOMBRE_SERVICIO
            FROM dbo.tb_ConsumoMatAux (NOLOCK) c
            LEFT JOIN dbo.tb_SaldoDocMatAux (NOLOCK) s ON c.ID_SALDO_DOC = s.ID
            LEFT JOIN ALM.PRODUCTO (NOLOCK) p ON c.COD_PRODUCTO = p.COD_PRODUCTO
            WHERE c.COD_EMPR = ?
              AND c.COD_CENTRO = IIF(? <> '', ?, c.COD_CENTRO)
              AND c.FEC_MOV BETWEEN ? AND ?
              AND ISNULL(REPLACE(c.PROCESO, ' ', ''), '') NOT IN ('GASTOSADMINISTRATIVOS', 'GASTOSVENTAS')
              AND (
                    CASE
                        WHEN ? = 'IACHEM0000010394' AND ? = 'CEN0000000000002' THEN 'MEZCLAARTESANAL'
                        WHEN REPLACE(c.PROCESO, ' ', '') IN ('CIF', 'ACTIVOS') THEN 'PILADO'
                        ELSE REPLACE(c.PROCESO, ' ', '')
                    END = IIF(? <> '', REPLACE(?, ' ', ''), REPLACE(c.PROCESO, ' ', ''))
              )
            ORDER BY c.FEC_MOV
        ";

        $rows = DB::connection('sqlsrv')->select($sql, [
            $codEmpr, $codCentro, $codCentro, $fecIni, $fecFin,
            $codEmpr, $codCentro, $proceso, $proceso,
        ]);

        return array_map(fn ($r) => (array) $r, $rows);
    }

    public function rc_obtener_resumen_costo_produccion(string $fechaIni, string $fechaFin, string $codEmpr, string $codCentro): array
    {
        if ($codCentro === 'TOD') {
            $codCentro = '';
        }

        $fechaIni = date('Y-m-d', strtotime($fechaIni));
        $fechaFin = date('Y-m-d', strtotime($fechaFin));
        $periodo  = date('Ym', strtotime($fechaIni));

        // 6 procesos (COMPACTADO excluido igual que en meta)
        $procesos = ['AÑEJAMIENTO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'PILADO', 'REPROCESO'];

        $pivotMp         = [];
        $pivotCv         = [];
        $manoObra        = [];
        $energiaPrd      = [];
        $depreciacionPrd = [];
        $totalProceso    = [];

        // Queries globales fuera del loop
        $energia           = $this->rc_exec_sp('EXEC web.servicio_cif_produccion @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_PERIODO = ?, @PROCESO = ?, @FEC_INI = ?, @FEC_FIN = ?', ['F', $codEmpr, $codCentro, $fechaIni, 'ENERGIA', $fechaIni, $fechaFin]);
        $porcentajeEnergia = $this->rc_exec_sp('EXEC WEB.ObtenerPorcentajeEnergia @COD_EMPR = ?, @COD_CENTRO = ?, @PROCESO = ?', [$codEmpr, $codCentro, '']);
        $matAuxCif         = $this->rc_exec_sp('EXEC web.servicio_cif_produccion @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_PERIODO = ?, @PROCESO = ?, @FEC_INI = ?, @FEC_FIN = ?', ['F', $codEmpr, $codCentro, $fechaIni, 'CIF', $fechaIni, $fechaFin]);
        $fleEstCif         = $this->rc_exec_sp('EXEC web.servicio_cif_produccion @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_PERIODO = ?, @PROCESO = ?, @FEC_INI = ?, @FEC_FIN = ?', ['F', $codEmpr, $codCentro, $fechaIni, 'PERMAI', $fechaIni, $fechaFin]);

        $totalKgTodos = 0.0;
        foreach ($procesos as $procDiv) {
            $prdcDiv = $this->rc_exec_sp('EXEC WEB.PRODUCCION_PT_SUB @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @COD_PROCESO = ?', ['I', $codEmpr, $codCentro, $fechaIni, $fechaFin, $procDiv]);
            foreach ($prdcDiv as $it) {
                $totalKgTodos += (float) ($it['CAN_KG'] ?? 0);
            }
        }
        $divisorKgGlobal = $totalKgTodos > 0 ? $totalKgTodos : 1.0;

        foreach ($procesos as $codProceso) {
            $matPrima      = $this->rc_exec_sp('EXEC WEB.HT_MATERIA_PRIMA_KX @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?', [$codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso]);
            $manObraRows   = $this->rc_exec_sp('EXEC WEB.PROMEDIO_MANO_OBRA @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @PROCESO = ?, @PERIODO = ?, @FEC_INI = ?, @FEC_FIN = ?', ['F', $codEmpr, $codCentro, $codProceso, $periodo, $fechaIni, $fechaFin]);
            $prdcResultado = $this->rc_exec_sp('EXEC WEB.RESUMEN_RESULTADO_PRODUCCION_KG @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?', [$codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso]);
            $depreciacion  = $this->rc_exec_sp('EXEC WEB.PROMEDIO_DEPRECIACION @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?', ['S', $codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso]);
            $serviciosCif  = $this->rc_exec_sp('EXEC web.servicio_cif_produccion @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_PERIODO = ?, @PROCESO = ?, @FEC_INI = ?, @FEC_FIN = ?', ['F', $codEmpr, $codCentro, $fechaIni, $codProceso, $fechaIni, $fechaFin]);
            $matAux        = $this->rc_listar_mat_aux($codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso);

            $totalKgProducido = 0.0;
            foreach ($prdcResultado as $it) {
                $totalKgProducido += (float) ($it['CAN_KG'] ?? 0);
            }

            foreach ($matPrima as $it) {
                $prod                                 = (string) ($it['NOM_PRODUCTO'] ?? '');
                $val                                  = (float) ($it['CAN_PRECIO_TOTAL'] ?? 0);
                $pivotMp[$prod][$codProceso]          = ($pivotMp[$prod][$codProceso] ?? 0.0) + $val;
                $pivotMp[$prod]['Total']              = ($pivotMp[$prod]['Total'] ?? 0.0) + $val;
                $totalProceso[$codProceso]            = ($totalProceso[$codProceso] ?? 0.0) + $val;
            }

            foreach ($manObraRows as $it) {
                $val                       = (float) ($it['IMPORTE'] ?? 0);
                $manoObra[$codProceso]     = ($manoObra[$codProceso] ?? 0.0) + $val;
                $totalProceso[$codProceso] = ($totalProceso[$codProceso] ?? 0.0) + $val;
            }

            // Energía por porcentaje
            $porcActual = 0.0;
            $porcTodo   = 0.0;
            foreach ($porcentajeEnergia as $it) {
                if (($it['PROCESO'] ?? '') === $codProceso) {
                    $porcActual += (float) ($it['CAN_PORCENTAJE'] ?? 0);
                }
                $porcTodo += (float) ($it['CAN_PORCENTAJE'] ?? 0);
            }

            $gEneMes = [];
            foreach ($energia as $it) {
                $m           = (int) ($it['NRO_MES'] ?? 0);
                $gEneMes[$m] = ($gEneMes[$m] ?? 0.0) + (float) ($it['CAN_TOTAL_SERV'] ?? 0);
            }
            $divisorEne = $porcTodo > 0 ? $porcTodo : 1.0;
            foreach ($gEneMes as $m => $v) {
                $gEneMes[$m] = $v * ($porcActual / $divisorEne);
            }
            $totEnePrd                    = array_sum($gEneMes);
            $energiaPrd[$codProceso]      = ($energiaPrd[$codProceso] ?? 0.0) + $totEnePrd;
            $totalProceso[$codProceso]    = ($totalProceso[$codProceso] ?? 0.0) + $totEnePrd;

            // Depreciación
            $valDep = 0.0;
            foreach ($depreciacion as $it) {
                $valDep += (float) ($it['CAN_TOTAL'] ?? 0);
            }
            $depreciacionPrd[$codProceso] = ($depreciacionPrd[$codProceso] ?? 0.0) + $valDep;
            $totalProceso[$codProceso]    = ($totalProceso[$codProceso] ?? 0.0) + $valDep;

            // Servicios CIF directos
            foreach ($serviciosCif as $it) {
                $prod                        = (string) ($it['TXT_NOMBRE_SERVICIO'] ?? ($it['nombre'] ?? 'SERVICIO CIF'));
                $val                         = isset($it['saldo']) ? (float) $it['saldo'] : (float) ($it['CAN_TOTAL_SERV'] ?? 0);
                $pivotCv[$prod][$codProceso] = ($pivotCv[$prod][$codProceso] ?? 0.0) + $val;
                $pivotCv[$prod]['Total']     = ($pivotCv[$prod]['Total'] ?? 0.0) + $val;
                $totalProceso[$codProceso]   = ($totalProceso[$codProceso] ?? 0.0) + $val;
            }

            // Materiales Auxiliares directos
            foreach ($matAux as $it) {
                $prod                        = (string) ($it['TXT_NOMBRE_SERVICIO'] ?? ($it['nombre'] ?? 'MATERIAL AUXILIAR'));
                $val                         = isset($it['CAN_TOTAL']) ? (float) $it['CAN_TOTAL'] : (float) ($it['CAN_TOTAL_SERV'] ?? 0);
                $pivotCv[$prod][$codProceso] = ($pivotCv[$prod][$codProceso] ?? 0.0) + $val;
                $pivotCv[$prod]['Total']     = ($pivotCv[$prod]['Total'] ?? 0.0) + $val;
                $totalProceso[$codProceso]   = ($totalProceso[$codProceso] ?? 0.0) + $val;
            }

            // Prorrateo global por kg
            $factorKg = $divisorKgGlobal > 0 ? ($totalKgProducido / $divisorKgGlobal) : 0.0;

            foreach ($matAuxCif as $it) {
                $prod                        = (string) ($it['TXT_NOMBRE_SERVICIO'] ?? ($it['nombre'] ?? 'MAT. AUX. CIF'));
                $saldo                       = isset($it['saldo']) ? (float) $it['saldo'] : (float) ($it['CAN_TOTAL_SERV'] ?? 0);
                $val                         = $saldo * $factorKg;
                $pivotCv[$prod][$codProceso] = ($pivotCv[$prod][$codProceso] ?? 0.0) + $val;
                $pivotCv[$prod]['Total']     = ($pivotCv[$prod]['Total'] ?? 0.0) + $val;
                $totalProceso[$codProceso]   = ($totalProceso[$codProceso] ?? 0.0) + $val;
            }

            foreach ($fleEstCif as $it) {
                $prod                        = (string) ($it['TXT_NOMBRE_SERVICIO'] ?? ($it['nombre'] ?? 'FLETE Y ESTIBA CIF'));
                $saldo                       = isset($it['saldo']) ? (float) $it['saldo'] : (float) ($it['CAN_TOTAL_SERV'] ?? 0);
                $val                         = $saldo * $factorKg;
                $pivotCv[$prod][$codProceso] = ($pivotCv[$prod][$codProceso] ?? 0.0) + $val;
                $pivotCv[$prod]['Total']     = ($pivotCv[$prod]['Total'] ?? 0.0) + $val;
                $totalProceso[$codProceso]   = ($totalProceso[$codProceso] ?? 0.0) + $val;
            }
        }

        ksort($pivotMp);
        ksort($pivotCv);

        $armarFilaRc = function (string $desc, string $tipo, array $mapa) use ($procesos): array {
            $row = ['descripcion' => $desc, '_tipo' => $tipo];
            $tot = 0.0;
            foreach ($procesos as $p) {
                $v       = round((float) ($mapa[$p] ?? 0.0), 2);
                $row[$p] = $v;
                $tot    += $v;
            }
            $row['Total'] = round(isset($mapa['Total']) ? (float) $mapa['Total'] : $tot, 2);
            return $row;
        };

        $filasTabla = [];
        foreach ($pivotMp as $prod => $vals) {
            $filasTabla[] = $armarFilaRc($prod, 'item', $vals);
        }
        $filasTabla[] = $armarFilaRc('MANO DE OBRA', 'item_bold', $manoObra);
        foreach ($pivotCv as $prod => $vals) {
            $filasTabla[] = $armarFilaRc($prod, 'item', $vals);
        }
        $filasTabla[] = $armarFilaRc('SERVICIO DE ELECTRICIDAD', 'item_bold', $energiaPrd);
        $filasTabla[] = $armarFilaRc('DEPRECIACIÓN', 'item_bold', $depreciacionPrd);
        $filasTabla[] = $armarFilaRc('TOTAL GENERAL', 'total_general', $totalProceso);

        $empCen = $this->rc_nombre_emp_cen($codEmpr, $codCentro);

        return [
            'archivo'    => "RESUMEN_COSTO_PRODUCCION_{$empCen}_{$fechaIni}_al_{$fechaFin}",
            'procesos'   => $procesos,
            'filas'      => $filasTabla,
        ];
    }

    // ═══════════════════════════════════════════════════════════════════════
    // MODO CC: COMPARACIÓN DE COSTOS
    // ═══════════════════════════════════════════════════════════════════════

    public function rc_obtener_comparacion_costos(string $fechaIni, string $fechaFin, string $codEmpr, string $codCentro): array
    {
        if ($codCentro === 'TOD') {
            $codCentro = '';
        }

        $fechaIni = date('Y-m-d', strtotime($fechaIni));
        $fechaFin = date('Y-m-d', strtotime($fechaFin));

        $rows = $this->rc_exec_sp(
            'EXEC dbo.ListarComparacionCostos @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?',
            [$codEmpr, $codCentro, $fechaIni, $fechaFin]
        );

        $empCen = $this->rc_nombre_emp_cen($codEmpr, $codCentro);

        return [
            'archivo'   => "COMPARACION_COSTO_PRODUCCION_{$empCen}_{$fechaIni}_al_{$fechaFin}",
            'fecha_ini' => $fechaIni,
            'fecha_fin' => $fechaFin,
            'filas'     => $rows,
        ];
    }
}
