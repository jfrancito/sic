<?php

namespace App\Traits;

use App\Models\PlanContable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Lógica de datos exclusiva de la opción "Situación Financiera Cuenta Saldo"
 * (gestion-situacion-financiera-cuenta-saldo).
 */
trait SituacionFinancieraCuentaSaldoTraits
{
    /**
     * Años con plan contable activo para la empresa.
     */
    private function sfcs_array_anio_cuentas_contable(string $empresaId): array
    {
        return PlanContable::where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->groupBy('anio')
            ->orderBy('anio', 'desc')
            ->pluck('anio', 'anio')
            ->toArray();
    }

    /**
     * Convierte valor numérico SQL Server a float.
     */
    private function sfcs_to_float($val): float
    {
        if (is_float($val) || is_int($val)) {
            return (float) $val;
        }
        return (float) str_replace(',', '.', (string) ($val ?? 0));
    }

    /**
     * Ejecuta SP WEB.GENERAR_ESTADO_FINANCIERO_AUXILIAR.
     */
    private function sfcs_generar_estado_situacion_financiera(string $codEmpresa, string $periodos, string $indicador): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.GENERAR_ESTADO_FINANCIERO_AUXILIAR
            @CADENA_PERIODO = ?,
            @COD_EMPRESA = ?,
            @TIPO_REPORTE = ?');
        $stmt->bindParam(1, $periodos, PDO::PARAM_STR);
        $stmt->bindParam(2, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $indicador, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ejecuta SP WEB.REPORTE_DIV_SALDOS.
     */
    private function sfcs_obtener_tabla_div_saldos(string $fechaInicio, string $fechaFin, string $codEmpresa, string $indReporte): array
    {
        $codCentro = '';
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.REPORTE_DIV_SALDOS
            @CODEMPRESA = ?,
            @FECHAINI = ?,
            @FECHAFIN = ?,
            @CODCENTRO = ?,
            @IND_REPORTE = ?');
        $stmt->bindParam(1, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindParam(3, $fechaFin, PDO::PARAM_STR);
        $stmt->bindParam(4, $codCentro, PDO::PARAM_STR);
        $stmt->bindParam(5, $indReporte, PDO::PARAM_STR);
        $stmt->execute();

        $results = [];
        do {
            if ($stmt->columnCount() > 0) {
                $results[] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } while ($stmt->nextRowset());

        return $results[0] ?? [];
    }

    /**
     * Obtiene y cachea los datos de WEB.REPORTE_DIV_SALDOS (totales + detalle por titular).
     */
    private function sfcs_get_div_saldos_data(string $codEmpr, string $fInicio, string $fFin, bool $force = false): array
    {
        $cacheKey = 'div_saldos_bundle_' . $codEmpr . '_' . str_replace('-', '', $fInicio) . '_' . str_replace('-', '', $fFin);

        if ($force) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addMinutes(120), function () use ($codEmpr, $fInicio, $fFin) {
            $rows = $this->sfcs_obtener_tabla_div_saldos($fFin, $fFin, $codEmpr, 'A');

            $mapTotales        = [];
            $detallePorTitular = [];

            foreach ($rows as $item) {
                $fdocStr = trim((string) ($item['FECHA_DOC'] ?? ''));
                if ($fdocStr === 'NO EXISTE DOC ASOCIADO' || $fdocStr === '') {
                    continue;
                }

                $dt = \DateTime::createFromFormat('d/m/Y', $fdocStr);
                if (!$dt) {
                    continue;
                }

                $fdocYmd = $dt->format('Y-m-d');
                if ($fdocYmd >= $fInicio && $fdocYmd <= $fFin) {
                    $titular       = trim((string) ($item['TITULAR_DIV'] ?? ''));
                    $totalDoc      = $this->sfcs_to_float($item['TOTAL_DOC'] ?? 0);
                    $totalNc       = $this->sfcs_to_float($item['TOTAL NC'] ?? $item['TOTAL_NC'] ?? 0);
                    $totalNd       = $this->sfcs_to_float($item['TOTAL ND'] ?? $item['TOTAL_ND'] ?? 0);
                    $canAmortizado = $this->sfcs_to_float($item['CAN_AMORTIZADO'] ?? 0);
                    $porCobrarDoc  = (float) ($totalDoc - $totalNc + $totalNd - $canAmortizado);

                    if (!isset($mapTotales[$titular])) {
                        $mapTotales[$titular] = 0.0;
                    }
                    $mapTotales[$titular] += $porCobrarDoc;

                    $titularKey = mb_strtoupper($titular, 'UTF-8');
                    $detallePorTitular[$titularKey][] = [
                        'NRO_CONTRATO'           => $item['NRO_CONTRATO'] ?? '',
                        'COD_DIV'                => $item['COD_DIV'] ?? '',
                        'NRO_DIV'                => $item['NRO_DIV'] ?? '',
                        'FECHA_DIV'              => $item['FECHA_DIV'] ?? '',
                        'FECHA_VEN_DIV'          => $item['FECHA_VEN_DIV'] ?? '',
                        'TITULAR_DIV'            => $item['TITULAR_DIV'] ?? '',
                        'IMPORTE_DIV'            => round($this->sfcs_to_float($item['IMPORTE_DIV'] ?? 0), 2),
                        'TOTAL_NCI'              => round($this->sfcs_to_float($item['TOTAL_NCI'] ?? 0), 2),
                        'COBRADO'                => round($this->sfcs_to_float($item['COBRADO'] ?? 0), 2),
                        'POR_COBRAR'             => round($this->sfcs_to_float($item['POR_COBRAR'] ?? 0), 2),
                        'COD_DOCUMENTO_CTBLE'    => $item['COD_DOCUMENTO_CTBLE'] ?? '',
                        'TXT_CATEGORIA_TIPO_DOC' => $item['TXT_CATEGORIA_TIPO_DOC'] ?? '',
                        'NRO_SERIE'              => trim((string) ($item['NRO_SERIE'] ?? '')),
                        'NRO_DOC'                => trim((string) ($item['NRO_DOC'] ?? '')),
                        'FECHA_DOC'              => $item['FECHA_DOC'] ?? '',
                        'FECHA_VEN_DOC'          => $item['FECHA_VEN_DOC'] ?? '',
                        'TITULAR_DOC'            => $item['TITULAR_DOC'] ?? '',
                        'TOTAL_DOC'              => round($totalDoc, 2),
                        'TOTAL_NC'               => round($totalNc, 2),
                        'TOTAL_ND'               => round($totalNd, 2),
                        'CAN_AMORTIZADO'         => round($canAmortizado, 2),
                        'POR_COBRAR_DOC'         => round($porCobrarDoc, 2),
                    ];
                }
            }

            return [
                'totales' => $mapTotales,
                'detalle' => $detallePorTitular,
            ];
        });
    }

    /**
     * Obtiene y cachea los datos de RPS.REPORTE_CUENTAS_COBRAR_PAGAR_CONTABILIDAD (Pagar Saldo 485).
     */
    private function sfcs_get_pagar_saldo_485_data(string $codEmpr, string $fFinHabilitacion, bool $force = false): array
    {
        $cacheKey = 'pagar_saldo_485_bundle_' . $codEmpr . '_' . str_replace('-', '', $fFinHabilitacion);

        if ($force) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addMinutes(120), function () use ($codEmpr, $fFinHabilitacion) {
            $lock = Cache::lock('lock_rps_tbl_general_485', 300);

            return $lock->block(180, function () use ($codEmpr, $fFinHabilitacion) {
                $fecHab = date('Ymd 00:00:00', strtotime($fFinHabilitacion));
                $tc     = '3.14';
                $vacio  = '';

                try {
                    DB::connection('sqlsrv')->statement("IF OBJECT_ID('tempdb..##TBL_GENERAL') IS NOT NULL DROP TABLE ##TBL_GENERAL;");
                } catch (\Throwable $ex) {
                    // Silenciar si está bloqueada temporalmente
                }

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC RPS.REPORTE_CUENTAS_COBRAR_PAGAR_CONTABILIDAD
                    @FEC_HABILITACION = ?,
                    @TC_VENTA = ?,
                    @TC_COMPRA = ?,
                    @COD_EMPR = ?,
                    @COD_CENTRO = ?,
                    @COD_RESPONSABLE = ?,
                    @COD_TIPO_CONTRATO = ?,
                    @COD_TIPO_COBRAR_PAGAR = ?');

                $stmt->bindParam(1, $fecHab, PDO::PARAM_STR);
                $stmt->bindParam(2, $tc, PDO::PARAM_STR);
                $stmt->bindParam(3, $tc, PDO::PARAM_STR);
                $stmt->bindParam(4, $codEmpr, PDO::PARAM_STR);
                $stmt->bindParam(5, $vacio, PDO::PARAM_STR);
                $stmt->bindParam(6, $vacio, PDO::PARAM_STR);
                $stmt->bindParam(7, $vacio, PDO::PARAM_STR);
                $stmt->bindParam(8, $vacio, PDO::PARAM_STR);
                $stmt->execute();
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                try {
                    DB::connection('sqlsrv')->statement("IF OBJECT_ID('tempdb..##TBL_GENERAL') IS NOT NULL DROP TABLE ##TBL_GENERAL;");
                } catch (\Throwable $ex) {
                    // Silenciar
                }

                $excluirTipos = [
                    'CONTRATO DE TRANSPORTE DE CARGA',
                    'DOCUMENTO POR ESTIBA Y/O DESESTIBA',
                    'DOCUMENTO INTERNO SECADO',
                ];

                $mapTotales        = [];
                $detallePorTitular = [];

                foreach ($rows as $item) {
                    if (trim((string) ($item['IND_CP'] ?? '')) !== 'P') {
                        continue;
                    }

                    $tipoDoc = trim((string) ($item['TipoDocumento'] ?? ''));
                    if (in_array($tipoDoc, $excluirTipos, true)) {
                        continue;
                    }

                    $nomCliente = trim((string) ($item['NOM_CLIENTE'] ?? ''));
                    if ($nomCliente === '') {
                        continue;
                    }

                    $capital = $this->sfcs_to_float($item['CAN_CAPITAL_SALDO'] ?? 0);
                    $interes = $this->sfcs_to_float($item['CAN_INTERES_SALDO'] ?? 0);
                    $monto   = (float) ($capital + $interes);

                    $key = mb_strtoupper($nomCliente, 'UTF-8');
                    if (!isset($mapTotales[$key])) {
                        $mapTotales[$key] = 0.0;
                    }
                    $mapTotales[$key] += $monto;

                    $detallePorTitular[$key][] = array_merge($item, [
                        'MONTO_485'         => round($monto, 2),
                        'CAN_CAPITAL_SALDO' => round($capital, 2),
                        'CAN_INTERES_SALDO' => round($interes, 2),
                    ]);
                }

                return [
                    'totales' => $mapTotales,
                    'detalle' => $detallePorTitular,
                ];
            });
        });
    }

    /**
     * Construye el árbol agrupado (N1 -> N2 -> N3 -> Empresas) y su versión para Tabulator dataTree + plano para Excel.
     */
    private function sfcs_build_agrupado(array $rowsSf, string $periodoFinId, array $divSaldosMap, array $pagar485Map): array
    {
        $agrupado = [];
        $curN1    = '';
        $curN2    = '';
        $curN3    = '';

        foreach ($rowsSf as $item) {
            $cab = trim((string) ($item['IND_CAB'] ?? ''));
            $tit = trim((string) ($item['TITULO'] ?? ''));

            if ($cab === 'B') {
                $curN1 = $tit;
                $curN2 = '';
                $curN3 = '';
            } elseif ($cab === 'C') {
                $curN2 = $tit;
                $curN3 = '';
            } elseif ($cab === 'D') {
                $curN3 = $tit;
            } elseif ($cab === 'E') {
                $emp   = $tit;
                $monto = $this->sfcs_to_float($item[$periodoFinId] ?? 0);

                if ($curN1 === '' || $curN2 === '' || $curN3 === '') {
                    continue;
                }

                if (!isset($agrupado[$curN1])) {
                    $agrupado[$curN1] = ['total' => 0.0, 'grupos' => []];
                }
                $agrupado[$curN1]['total'] += $monto;

                if (!isset($agrupado[$curN1]['grupos'][$curN2])) {
                    $agrupado[$curN1]['grupos'][$curN2] = ['total' => 0.0, 'subgrupos' => []];
                }
                $agrupado[$curN1]['grupos'][$curN2]['total'] += $monto;

                if (!isset($agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3])) {
                    $agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3] = ['total' => 0.0, 'empresas' => []];
                }
                $agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3]['total'] += $monto;

                if (!isset($agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3]['empresas'][$emp])) {
                    $agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3]['empresas'][$emp] = [
                        'monto_view'  => 0.0,
                        'div_saldos'  => 0.0,
                        'pagar_485'   => 0.0,
                        'saldo_total' => 0.0,
                        'diferencia'  => 0.0,
                    ];
                }
                $agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3]['empresas'][$emp]['monto_view'] += $monto;
            }
        }

        foreach ($agrupado as $n1 => &$dataN1) {
            $esPasivo = (stripos($n1, 'PASIVO') !== false);
            foreach ($dataN1['grupos'] as $n2 => &$dataN2) {
                foreach ($dataN2['subgrupos'] as $n3 => &$dataN3) {
                    foreach ($dataN3['empresas'] as $emp => &$datos) {
                        $empKey   = mb_strtoupper(trim((string) $emp), 'UTF-8');
                        $montoDiv = (float) ($divSaldosMap[$emp] ?? $divSaldosMap[$empKey] ?? 0.0);
                        $monto485 = $esPasivo ? (float) ($pagar485Map[$empKey] ?? $pagar485Map[$emp] ?? 0.0) : 0.0;
                        $saldoTot = (float) ($montoDiv + $monto485);

                        $datos['monto_view']  = round((float) $datos['monto_view'], 2);
                        $datos['div_saldos']  = round($montoDiv, 2);
                        $datos['pagar_485']   = round($monto485, 2);
                        $datos['saldo_total'] = round($saldoTot, 2);
                        $datos['diferencia']  = round((float) ($datos['monto_view'] - $saldoTot), 2);
                    }
                    unset($datos);
                }
                unset($dataN3);
            }
            unset($dataN2);
        }
        unset($dataN1);

        return $agrupado;
    }

    /**
     * Convierte el agrupado en estructura de árbol para Tabulator (`dataTree: true`)
     * y también en filas planas para exportación Excel.
     */
    private function sfcs_build_tree_and_flat(array $agrupado): array
    {
        $tree = [];
        $flat = [];

        foreach ($agrupado as $nivel1 => $dataN1) {
            $node1 = [
                'nivel'       => 1,
                'titulo'      => $nivel1,
                'nivel1'      => $nivel1,
                'empresa'     => null,
                'monto_view'  => round((float) $dataN1['total'], 2),
                'div_saldos'  => null,
                'pagar_485'   => null,
                'saldo_total' => null,
                'diferencia'  => null,
                '_children'   => [],
            ];
            $flat[] = [
                'nivel'       => 1,
                'titulo'      => $nivel1,
                'monto_view'  => round((float) $dataN1['total'], 2),
                'div_saldos'  => '',
                'pagar_485'   => '',
                'saldo_total' => '',
                'diferencia'  => '',
            ];

            foreach ($dataN1['grupos'] as $nivel2 => $dataN2) {
                $node2 = [
                    'nivel'       => 2,
                    'titulo'      => $nivel2,
                    'nivel1'      => $nivel1,
                    'empresa'     => null,
                    'monto_view'  => round((float) $dataN2['total'], 2),
                    'div_saldos'  => null,
                    'pagar_485'   => null,
                    'saldo_total' => null,
                    'diferencia'  => null,
                    '_children'   => [],
                ];
                $flat[] = [
                    'nivel'       => 2,
                    'titulo'      => '  ' . $nivel2,
                    'monto_view'  => round((float) $dataN2['total'], 2),
                    'div_saldos'  => '',
                    'pagar_485'   => '',
                    'saldo_total' => '',
                    'diferencia'  => '',
                ];

                foreach ($dataN2['subgrupos'] as $nivel3 => $dataN3) {
                    $node3 = [
                        'nivel'       => 3,
                        'titulo'      => $nivel3,
                        'nivel1'      => $nivel1,
                        'empresa'     => null,
                        'monto_view'  => round((float) $dataN3['total'], 2),
                        'div_saldos'  => null,
                        'pagar_485'   => null,
                        'saldo_total' => null,
                        'diferencia'  => null,
                        '_children'   => [],
                    ];
                    $flat[] = [
                        'nivel'       => 3,
                        'titulo'      => '    ' . $nivel3,
                        'monto_view'  => round((float) $dataN3['total'], 2),
                        'div_saldos'  => '',
                        'pagar_485'   => '',
                        'saldo_total' => '',
                        'diferencia'  => '',
                    ];

                    foreach ($dataN3['empresas'] as $emp => $datos) {
                        $node4 = [
                            'nivel'       => 4,
                            'titulo'      => $emp,
                            'nivel1'      => $nivel1,
                            'empresa'     => $emp,
                            'monto_view'  => $datos['monto_view'],
                            'div_saldos'  => $datos['div_saldos'],
                            'pagar_485'   => $datos['pagar_485'],
                            'saldo_total' => $datos['saldo_total'],
                            'diferencia'  => $datos['diferencia'],
                        ];
                        $node3['_children'][] = $node4;
                        $flat[] = [
                            'nivel'       => 4,
                            'titulo'      => '      ' . $emp,
                            'monto_view'  => $datos['monto_view'],
                            'div_saldos'  => $datos['div_saldos'],
                            'pagar_485'   => $datos['pagar_485'],
                            'saldo_total' => $datos['saldo_total'],
                            'diferencia'  => $datos['diferencia'],
                        ];
                    }

                    $node2['_children'][] = $node3;
                }

                $node1['_children'][] = $node2;
            }

            $tree[] = $node1;
        }

        return [
            'tree' => $tree,
            'flat' => $flat,
        ];
    }
}
