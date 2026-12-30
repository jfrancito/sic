<?php

namespace App\Traits;

use App\Models\Producto;
use App\Models\RegistroKardex;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * KardexCascaraTraits
 * Lógica y consultas SQL Server de la opción gestion-kardex-cascara
 * (Kardex de Existencias), migrada desde:
 *   - ReporteContabilidadController (actionGestionKardexCascaraContabilidad, GenerarReportePT, ObtenerDataCascara, ObtenerSaldosDBResumen)
 *   - KardexMatAuxiliaresTraits (GenerarReporteMatAuxiliares, ListarMatAuxiliares)
 *   - ProduccionLineal (LIN, LIH, VER, VEH)
 */
trait KardexCascaraTraits
{
    /** Combo de 23 tipos de Kardex (idéntico a comboProceso('TD') de meta). */
    public function kc_combo_tipo_kardex(): array
    {
        return [
            'NIN'                  => 'NINGUNO',
            'AÑEJAMIENTO'          => 'AÑEJAMIENTO',
            'BOBINAS'              => 'BOBINAS',
            'CASCARA'              => 'CASCARA',
            'CASCARA_UNION'        => 'CASCARA_UNION',
            'CASCARA_CONSOLIDADO'  => 'CASCARA CONSOLIDADO',
            'CASCARILLA'           => 'CASCARILLA',
            'COMERCIALIZACION'     => 'COMERCIALIZACION',
            'COMPRAS_ENVASES'      => 'COMPRAS_ENVASES',
            'COMPACTADO'           => 'COMPACTADO',
            'ENVASES'              => 'ENVASES',
            'EMBOLSADO'            => 'EMBOLSADO',
            'FERTILIZANTES'        => 'FERTILIZANTES',
            'IMPORTACION'          => 'IMPORTACION',
            'MEZCLAARTESANAL'      => 'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL'     => 'MEZCLAINDUSTRIAL',
            'PILADO'               => 'PILADO',
            'REPROCESO'            => 'REPROCESO',
            'MATERIALESAUXILIARES' => 'MATERIALES AUXILIARES',
            'TEMPORAL'             => 'TEMPORAL',
            'TRANSITO'             => 'TRANSITO',
            'TRANSITO_CHICLAYO'    => 'TRANSITO_CHICLAYO',
            'TEMPORAL_CHICLAYO'    => 'TEMPORAL_CHICLAYO',
        ];
    }

    /** Combo de centros (idéntico a comboCentro() de meta). */
    public function kc_combo_centro(): array
    {
        return [
            'TOD'              => 'TODOS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA',
        ];
    }

    /** Normaliza TOD -> '' y aplica regla Chiclayo (TRANSITO/TEMPORAL). */
    public function kc_normalizar_centro_proceso(string $codCentro, string $codProceso): array
    {
        $centro  = trim($codCentro);
        $proceso = trim($codProceso);

        if ($centro === 'TOD') {
            $centro = '';
        }

        if ($centro === 'CEN0000000000001') {
            if ($proceso === 'TRANSITO') {
                $proceso = 'TRANSITO_CHICLAYO';
            } elseif ($proceso === 'TEMPORAL') {
                $proceso = 'TEMPORAL_CHICLAYO';
            }
        }

        return [$centro, $proceso];
    }

    public function kc_es_cascara(string $codProceso): bool
    {
        return in_array($codProceso, ['CASCARA', 'CASCARA_UNION', 'CASCARA_CONSOLIDADO'], true);
    }

    public function kc_nombre_emp_cen(string $codEmpr, string $codCentro): string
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

    private function kc_exec_sp(string $sql, array $params, string $conexion = 'sqlsrv'): array
    {
        $stmt = DB::connection($conexion)->getPdo()->prepare('SET NOCOUNT ON;' . $sql);
        foreach (array_values($params) as $idx => $val) {
            $stmt->bindValue($idx + 1, (string) $val, PDO::PARAM_STR);
        }
        $stmt->execute();

        if ($stmt->columnCount() <= 0) {
            return [];
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Saldo inicial de Kardex vía ALM.OBTENER_SALDO_KX (paridad con ListarPTInicial de meta). */
    public function kc_listar_pt_inicial(string $codEmpr, string $codCentro, string $codProceso, string $fecIni): array
    {
        $procesosConsultar = [$codProceso];
        if ($codProceso === 'TEMPORAL_CHICLAYO') {
            $procesosConsultar = ['TEMPORAL_CHICLAYO', 'TEMPORAL'];
        } elseif ($codProceso === 'TRANSITO_CHICLAYO') {
            $procesosConsultar = ['TRANSITO_CHICLAYO', 'TRANSITO'];
        }

        $resultados        = [];
        $clavesRegistradas = [];

        foreach ($procesosConsultar as $proc) {
            $rows = $this->kc_exec_sp(
                'EXEC ALM.OBTENER_SALDO_KX @EMPRESA = ?, @CENTRO = ?, @FECHA = ?, @NOM_MAQ = ?',
                [$codEmpr, $codCentro, $fecIni, $proc]
            );
            foreach ($rows as $r) {
                $clave = ($r['COD_PRODUCTO'] ?? '') . '_' . ($r['COD_CENTRO'] ?? '');
                if (!isset($clavesRegistradas[$clave])) {
                    $clavesRegistradas[$clave] = true;
                    $resultados[]              = $r;
                }
            }
        }

        return $resultados;
    }

    /** Movimientos de cáscara desde ALM.REGISTRO_KARDEX (idéntico a ObtenerDataCascara de meta). */
    private function kc_obtener_data_cascara(string $fecIni, string $fecFin, string $codEmpr, string $codCentro, string $codProceso): array
    {
        return RegistroKardex::selectRaw("*, MONTH(FEC_EMISION) as NRO_MES,
            CASE OPERACION
                WHEN 'CONSUMO PILADO' THEN 'SPR'
                WHEN 'CONSUMO POR PRODUCCION' THEN 'SPR'
                WHEN 'CONSUMO POR UNIÓN DE LOTES' THEN 'SUN'
                WHEN 'SALIDA DE ARROZ CASCARA UNION' THEN 'SUN'
                WHEN 'INGRESO POR UNION DE LOTES' THEN 'IUN'
                WHEN 'INGRESO DE ARROZ CASCARA UNION' THEN 'IUN'
                WHEN 'FACTURA' THEN 'CLQ'
                WHEN 'INGRESO POR EXTORNO' THEN 'IOT'
                WHEN 'INGRESO POR TRANSFERENCIA' THEN 'IOT'
                WHEN 'LIQUIDACION COMPRA' THEN 'CLQ'
                WHEN 'INGRESO DE ARROZ CASCARA' THEN 'CLQ'
                WHEN 'COMPRAS ARROZ CASCARA' THEN 'CLQ'
                WHEN 'COMPRA' THEN 'CLQ'
                WHEN 'SALIDA POR EXTORNO' THEN 'SOT'
                WHEN 'SALIDA POR TRANSFERENCIA' THEN 'SOT'
                ELSE ''
            END AS TIP_MOV")
            ->where('COD_ACTIVO', 1)
            ->where('COD_EMPR', $codEmpr)
            ->centro($codCentro)
            ->whereRaw('CAST(FEC_EMISION AS DATE) >= ? AND CAST(FEC_EMISION AS DATE) <= ?', [$fecIni, $fecFin])
            ->when($codProceso === 'CASCARA_CONSOLIDADO', function ($q) {
                $q->whereIn('TIPO_KX', ['CASCARA', 'CASCARA_UNION']);
            }, function ($q) use ($codProceso) {
                $q->where('TIPO_KX', $codProceso);
            })
            ->orderBy('ID', 'asc')
            ->get()
            ->toArray();
    }

    /** Movimientos PT/SubPT/Otros desde ALM.REGISTRO_KARDEX (idéntico a GenerarReportePT de meta). */
    private function kc_obtener_data_pt(string $fecIni, string $fecFin, string $codEmpr, string $codCentro, string $codProceso): array
    {
        $query = RegistroKardex::where('COD_ACTIVO', 1)
            ->where('COD_EMPR', $codEmpr)
            ->centro($codCentro)
            ->whereRaw('CAST(FEC_EMISION AS DATE) >= ? AND CAST(FEC_EMISION AS DATE) <= ?', [$fecIni, $fecFin]);

        if ($codProceso === 'TEMPORAL_CHICLAYO') {
            $query->whereIn('TIPO_KX', ['TEMPORAL_CHICLAYO', 'TEMPORAL']);
        } elseif ($codProceso === 'TRANSITO_CHICLAYO') {
            $query->whereIn('TIPO_KX', ['TRANSITO_CHICLAYO', 'TRANSITO']);
        } else {
            $query->where('TIPO_KX', $codProceso);
        }

        $datos = $query->orderBy('ID', 'asc')->get()->toArray();

        foreach ($datos as &$d) {
            $d['NRO_MES'] = (int) date('m', strtotime((string) ($d['FEC_EMISION'] ?? $fecIni)));
            $op           = trim((string) ($d['OPERACION'] ?? ''));
            $tipo         = (string) ($d['TIPO'] ?? '');

            if ($tipo === 'E') {
                if (in_array($op, ['PILADO', 'EMBOLSADO', 'AÑEJAMIENTO', 'MEZCLAINDUSTRIAL', 'MEZCLAARTESANAL', 'REPROCESO'], true)) {
                    $d['TIP_MOV'] = 'IPR';
                } elseif (in_array($op, ['INGRESO POR TRANSFERENCIA DE PRODUCTO TERMINADO', 'INGRESO POR TRANSFERENCIA LOCAL DE PROD. TERMINADO', 'INGRESO POR TRANSFERENCIA'], true)) {
                    $d['TIP_MOV'] = 'ITR';
                } elseif ($op === 'INGRESO POR UNION DE LOTES') {
                    $d['TIP_MOV'] = 'IUN';
                } else {
                    $d['TIP_MOV'] = 'IOT';
                }
            } else {
                if (in_array($op, ['SALIDA POR VENTAS', 'VENTA'], true)) {
                    $d['TIP_MOV'] = 'VTA';
                } elseif (in_array($op, ['CONSUMO PILADO', 'CONSUMO EMBOLSADO', 'CONSUMO AÑEJAMIENTO', 'CONSUMO MEZCLAINDUSTRIAL', 'CONSUMO MEZCLAARTESANAL', 'CONSUMO REPROCESO', 'CONSUMO COMPACTADO', 'SALIDA DE PRODUCTO TERMINADO A PROCESO'], true)) {
                    $d['TIP_MOV'] = 'SPR';
                } elseif (in_array($op, ['SALIDA POR TRANSFERENCIA ENTRE SEDES DE PROD. TERMINADO', 'SALIDA POR TRANSFERENCIA LOCAL DE PROD. TERMINADO', 'SALIDA POR TRANSFERENCIA'], true)) {
                    $d['TIP_MOV'] = 'STR';
                } elseif ($op === 'CONSUMO POR UNIÓN DE LOTES') {
                    $d['TIP_MOV'] = 'SUN';
                } else {
                    $d['TIP_MOV'] = 'SOT';
                }
            }
        }
        unset($d);

        return $datos;
    }

    /** Ordenamiento cronológico/prioridad intradía idéntico a meta. */
    private function kc_ordenar_movimientos(array &$lista, string $codProceso): void
    {
        usort($lista, function ($a, $b) use ($codProceso) {
            if (isset($a['ID']) && isset($b['ID'])) {
                return ($a['ID'] <=> $b['ID']);
            }
            if ($codProceso === 'CASCARA_UNION' || $codProceso === 'CASCARA') {
                $fA = substr((string) ($a['FEC_EMISION'] ?? ''), 0, 10);
                $fB = substr((string) ($b['FEC_EMISION'] ?? ''), 0, 10);
                $cmp = strcmp($fA, $fB);
                if ($cmp !== 0) {
                    return $cmp;
                }

                $loteA = (string) ($a['COD_LOTE'] ?? '');
                $loteB = (string) ($b['COD_LOTE'] ?? '');
                if ($loteA !== '' && $loteA === $loteB && ($a['TIPO'] ?? '') !== ($b['TIPO'] ?? '')) {
                    return ($a['TIPO'] === 'E') ? -1 : 1;
                }

                $prio = function ($item): int {
                    $t   = (string) ($item['TIPO'] ?? '');
                    $ope = strtoupper(trim((string) ($item['OPERACION'] ?? '')));
                    if ($t === 'E' && stripos($ope, 'TRANSFERENCIA') === false && stripos($ope, 'UNION') === false && stripos($ope, 'UNIÓN') === false) {
                        return 1;
                    }
                    if ($t === 'S' && stripos($ope, 'TRANSFERENCIA') !== false) {
                        return 2;
                    }
                    if ($t === 'E' && stripos($ope, 'TRANSFERENCIA') !== false) {
                        return 3;
                    }
                    if ($t === 'S' && (stripos($ope, 'UNION') !== false || stripos($ope, 'UNIÓN') !== false)) {
                        return 4;
                    }
                    if ($t === 'E' && (stripos($ope, 'UNION') !== false || stripos($ope, 'UNIÓN') !== false)) {
                        return 5;
                    }
                    if ($t === 'S') {
                        return 6;
                    }
                    return 7;
                };

                $pA = $prio($a);
                $pB = $prio($b);
                if ($pA !== $pB) {
                    return $pA <=> $pB;
                }

                $invCmp = strcmp((string) ($a['COD_REGISTRO_INVENTARIO'] ?? ''), (string) ($b['COD_REGISTRO_INVENTARIO'] ?? ''));
                if ($invCmp !== 0) {
                    return $invCmp;
                }

                return strcmp((string) ($a['TIPO'] ?? ''), (string) ($b['TIPO'] ?? ''));
            }

            $fecA = (string) ($a['FEC_USUARIO_CREADO'] ?? ($a['FEC_EMISION'] ?? ''));
            $fecB = (string) ($b['FEC_USUARIO_CREADO'] ?? ($b['FEC_EMISION'] ?? ''));
            $cmp  = strcmp($fecA, $fecB);
            return $cmp === 0 ? strcmp((string) ($a['TIPO'] ?? ''), (string) ($b['TIPO'] ?? '')) : $cmp;
        });
    }

    /** Saldos mensuales en WEB.kardex_saldo para contrastar con el cálculo (idéntico a ObtenerSaldosDBResumen). */
    public function kc_obtener_saldos_db_resumen(string $codEmpr, string $codCentro, string $codProceso, string $fechaIni): array
    {
        $saldosDb = [];
        $anio     = date('Y', strtotime($fechaIni ?: date('Y-01-01')));

        if ($codProceso === 'CASCARA_CONSOLIDADO') {
            $procesos = ['CASCARA', 'CASCARA_UNION'];
        } elseif ($codProceso === 'TEMPORAL_CHICLAYO') {
            $procesos = ['TEMPORAL_CHICLAYO', 'TEMPORAL'];
        } elseif ($codProceso === 'TRANSITO_CHICLAYO') {
            $procesos = ['TRANSITO_CHICLAYO', 'TRANSITO'];
        } else {
            $procesos = [$codProceso ?: 'CASCARA'];
        }

        $inPlaceholders = implode(',', array_fill(0, count($procesos), '?'));

        for ($m = 1; $m <= 12; $m++) {
            $fecLimite = date('Y-m-t', strtotime("{$anio}-" . sprintf('%02d', $m) . '-01'));

            $sql = "
                WITH RankedSaldos AS (
                    SELECT
                        producto_id,
                        proceso,
                        cantidad,
                        total,
                        ROW_NUMBER() OVER (PARTITION BY producto_id, centro_id, proceso ORDER BY fecha DESC) AS rn
                    FROM WEB.kardex_saldo WITH (NOLOCK)
                    WHERE (empresa_id = ? OR ? = '' OR ? IS NULL)
                      AND (centro_id = ? OR ? = '' OR ? IS NULL)
                      AND proceso IN ({$inPlaceholders})
                      AND activo = 1
                      AND CAST(fecha AS DATE) <= ?
                )
                SELECT producto_id, SUM(cantidad) AS cantidad_total, SUM(total) AS total_soles
                FROM RankedSaldos
                WHERE rn = 1
                GROUP BY producto_id
            ";

            $params = array_merge([$codEmpr, $codEmpr, $codEmpr, $codCentro, $codCentro, $codCentro], $procesos, [$fecLimite]);

            try {
                $rows = DB::connection('sqlsrv')->select($sql, $params);
                foreach ($rows as $r) {
                    $saldosDb[$r->producto_id][$m]['KG']    = (float) $r->cantidad_total;
                    $saldosDb[$r->producto_id][$m]['SOLES'] = (float) $r->total_soles;
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Error al consultar saldos WEB.kardex_saldo en KardexCascaraTraits', [
                    'cod_empr'    => $codEmpr,
                    'cod_centro'  => $codCentro,
                    'cod_proceso' => $codProceso,
                    'mes'         => $m,
                    'error'       => $e->getMessage(),
                ]);
            }
        }

        return $saldosDb;
    }

    /**
     * Genera la estructura completa del Kardex de Existencias (para Tabulator + ExcelJS + respaldo .xls).
     */
    public function kc_obtener_kardex_existencias(string $fechaIni, string $fechaFin, string $codEmpr, string $codCentro, string $codProceso): array
    {
        [$codCentro, $codProceso] = $this->kc_normalizar_centro_proceso($codCentro, $codProceso);

        $fechaIni  = date('Y-m-d', strtotime($fechaIni));
        $fechaFin  = date('Y-m-d', strtotime($fechaFin));
        $esCascara = $this->kc_es_cascara($codProceso);

        if ($esCascara) {
            if ($codProceso === 'CASCARA_CONSOLIDADO') {
                $inicial = array_merge(
                    $this->kc_listar_pt_inicial($codEmpr, $codCentro, 'CASCARA', $fechaIni),
                    $this->kc_listar_pt_inicial($codEmpr, $codCentro, 'CASCARA_UNION', $fechaIni)
                );
            } else {
                $inicial = $this->kc_listar_pt_inicial($codEmpr, $codCentro, $codProceso, $fechaIni);
            }
            $datos = $this->kc_obtener_data_cascara($fechaIni, $fechaFin, $codEmpr, $codCentro, $codProceso);
        } else {
            $inicial = $this->kc_listar_pt_inicial($codEmpr, $codCentro, $codProceso, $fechaIni);
            $datos   = $this->kc_obtener_data_pt($fechaIni, $fechaFin, $codEmpr, $codCentro, $codProceso);
        }

        // Agrupar saldo inicial por producto/centro
        $gProducto = [];
        foreach ($inicial as $item) {
            $codPro = (string) ($item['COD_PRODUCTO'] ?? '');
            $codCen = (string) ($item['COD_CENTRO'] ?? '');
            $gProducto[$codPro][$codCen][] = $item;
        }

        // Agregar productos presentes en movimientos que no están en saldo inicial
        $codigosUnicos = array_unique(array_column($datos, 'COD_PRODUCTO'));
        $faltantes     = array_values(array_filter($codigosUnicos, fn ($c) => $c !== '' && !array_key_exists($c, $gProducto)));
        if (!empty($faltantes)) {
            $nombresMap = Producto::whereIn('COD_PRODUCTO', $faltantes)->pluck('NOM_PRODUCTO', 'COD_PRODUCTO')->toArray();
            foreach ($faltantes as $codigo) {
                $gProducto[$codigo][$codCentro][] = [
                    'COD_PRODUCTO' => $codigo,
                    'COD_CENTRO'   => $codCentro,
                    'CAN_FIN_MAT'  => 0,
                    'CAN_COSTO'    => 0,
                    'NOM_PRODUCTO' => (string) ($nombresMap[$codigo] ?? $codigo),
                ];
            }
        }

        $mesIni     = (int) date('m', strtotime($fechaIni));
        $fecApert   = date('d-m-Y', strtotime('-1 day', strtotime($fechaIni)));
        $productos  = [];

        // Construir los movimientos detallados (20 columnas exactas) por cada producto
        foreach ($gProducto as $codPro => $centrosMap) {
            $stckIni = 0.0;
            $totaCos = 0.0;
            $nombre  = '';

            foreach ($centrosMap as $centros) {
                foreach ($centros as $det) {
                    $stckIni += (float) ($det['CAN_FIN_MAT'] ?? 0);
                    $totaCos += ((float) ($det['CAN_FIN_MAT'] ?? 0) * (float) ($det['CAN_COSTO'] ?? 0));
                    $nombre   = (string) ($det['NOM_PRODUCTO'] ?? $nombre);
                }
            }

            $cosIni   = ($stckIni == 0.0) ? 0.0 : ($totaCos / $stckIni);
            $totIni   = $stckIni * $cosIni;
            $hojaNom  = str_replace(['/', '\\', '?', '*', '[', ']', ':'], '%', mb_substr($nombre !== '' ? $nombre : $codPro, 0, 31));

            $lsProd = array_values(array_filter($datos, fn ($obj) => ($obj['COD_PRODUCTO'] ?? '') === $codPro));
            $this->kc_ordenar_movimientos($lsProd, $codProceso);

            $canSaldo = $stckIni;
            $cosSaldo = $cosIni;
            $totSaldo = $totIni;
            $cosAnt   = $cosSaldo;
            $totAnt   = $totSaldo;

            $filasMov = [
                [
                    '_tipo'        => 'apertura',
                    'MES'          => '',
                    'FECHA'        => $fecApert,
                    'CENTRO'       => '',
                    'DOCUMENTO'    => '',
                    'N_PROCESO'    => '',
                    'OPERACION'    => 'APERTURA',
                    'PRODUCTO'     => $nombre,
                    'LOTE'         => '',
                    'ORDEN_COMPRA' => '',
                    'RUC'          => '',
                    'CLIENTE'      => '',
                    'ENT_CANT'     => null,
                    'ENT_CU'       => null,
                    'ENT_TOT'      => null,
                    'SAL_CANT'     => null,
                    'SAL_CU'       => null,
                    'SAL_TOT'      => null,
                    'INV_CANT'     => round($stckIni, 4),
                    'INV_CU'       => round($cosIni, 6),
                    'INV_TOT'      => round($totIni, 4),
                ],
            ];

            foreach ($lsProd as $item) {
                $tipo    = (string) ($item['TIPO'] ?? '');
                $canItem = (float) ($item['CAN_PRODUCTO'] ?? 0);
                $cosItem = (float) ($item['CAN_PRECIO_COSTO'] ?? 0);
                $totEnt  = null;
                $cosSal  = null;
                $totSal  = null;

                if ($tipo === 'E') {
                    $canSaldo += $canItem;
                    $totEnt    = ($canItem == 0.0) ? $cosItem : ($canItem * $cosItem);
                    $totSaldo  = $totAnt + $totEnt;

                    if (abs($canSaldo) < 0.00001) {
                        $canSaldo = 0.0;
                    }
                    if (abs($totSaldo) < 0.00001) {
                        $totSaldo = 0.0;
                    }
                    $cosSaldo = ($canSaldo == 0.0) ? 0.0 : ($totSaldo / $canSaldo);
                } else {
                    $canSaldo   -= $canItem;
                    $esTransfSal = stripos((string) ($item['OPERACION'] ?? ''), 'TRANSFERENCIA') !== false;
                    if ($esTransfSal && $cosItem > 0) {
                        $cosSal = $cosItem;
                    } else {
                        $cosSal = $cosAnt;
                    }
                    $totSal   = $canItem * $cosSal;
                    $totSaldo = $totAnt - $totSal;

                    if (abs($canSaldo) < 0.00001) {
                        $canSaldo = 0.0;
                    }
                    if (abs($totSaldo) < 0.00001) {
                        $totSaldo = 0.0;
                    }
                    $cosSaldo = abs($canSaldo) < 0.00001 ? 0.0 : ($totSaldo / $canSaldo);
                }

                $cosAnt = $cosSaldo;
                $totAnt = $totSaldo;

                $fecStr = !empty($item['FEC_EMISION']) ? date('d-m-Y', strtotime((string) $item['FEC_EMISION'])) : '';

                $filasMov[] = [
                    '_tipo'        => 'item',
                    'MES'          => (string) ($item['MES'] ?? ''),
                    'FECHA'        => $fecStr,
                    'CENTRO'       => (string) ($item['NOM_CENTRO'] ?? ''),
                    'DOCUMENTO'    => (string) ($item['NRO_SERIE'] ?? ''),
                    'N_PROCESO'    => (string) ($item['NRO_PROCESO'] ?? ''),
                    'OPERACION'    => (string) ($item['OPERACION'] ?? ''),
                    'PRODUCTO'     => (string) ($item['NOM_PRODUCTO'] ?? $nombre),
                    'LOTE'         => (string) ($item['COD_LOTE'] ?? ''),
                    'ORDEN_COMPRA' => (string) ($item['ORDEN_REF'] ?? ''),
                    'RUC'          => (string) ($item['RUC'] ?? ''),
                    'CLIENTE'      => (string) ($item['CLIENTE'] ?? ''),
                    'ENT_CANT'     => $tipo === 'E' ? round($canItem, 4) : null,
                    'ENT_CU'       => $tipo === 'E' ? round($cosItem, 6) : null,
                    'ENT_TOT'      => $tipo === 'E' ? round((float) $totEnt, 4) : null,
                    'SAL_CANT'     => $tipo === 'S' ? round($canItem, 4) : null,
                    'SAL_CU'       => $tipo === 'S' ? round((float) $cosSal, 6) : null,
                    'SAL_TOT'      => $tipo === 'S' ? round((float) $totSal, 4) : null,
                    'INV_CANT'     => round($canSaldo, 4),
                    'INV_CU'       => round($cosSaldo, 6),
                    'INV_TOT'      => round($totSaldo, 4),
                ];
            }

            $productos[] = [
                'cod_producto' => $codPro,
                'nom_producto' => $nombre,
                'hoja'         => $hojaNom,
                'total_movs'   => count($lsProd),
                'filas'        => $filasMov,
            ];
        }

        // Construir hojas de resumen (con saldos WEB.kardex_saldo)
        $saldosDb = $this->kc_obtener_saldos_db_resumen($codEmpr, $codCentro, $codProceso, $fechaIni);

        $resumenSoles = [];
        $resumenKg    = [];
        $resumenPt    = [];

        if ($esCascara) {
            $resumenSoles = $this->kc_construir_resumen_cascara($gProducto, $datos, $mesIni, $fechaFin, $saldosDb, 'SOLES', $codProceso);
            $resumenKg    = $this->kc_construir_resumen_cascara($gProducto, $datos, $mesIni, $fechaFin, $saldosDb, 'KG', $codProceso);
        } else {
            $resumenPt = $this->kc_construir_resumen_pt($gProducto, $datos, $mesIni, $saldosDb);
        }

        $empCen = $this->kc_nombre_emp_cen($codEmpr, $codCentro);
        $tituloArchivo = $esCascara
            ? 'REPORTE_ARROZ_' . str_replace(' ', '_', $codProceso) . '_' . $empCen . "_{$fechaIni}_al_{$fechaFin}"
            : "REPORTE_PT_{$empCen}_{$codProceso}_{$fechaIni}_hasta_{$fechaFin}";

        return [
            'es_cascara'     => $esCascara,
            'cod_proceso'    => $codProceso,
            'empresa_centro' => $empCen,
            'fecha_inicio'   => $fechaIni,
            'fecha_fin'      => $fechaFin,
            'archivo'        => $tituloArchivo,
            'productos'      => $productos,
            'resumen_soles'  => $resumenSoles,
            'resumen_kg'     => $resumenKg,
            'resumen_pt'     => $resumenPt,
        ];
    }

    /** Resumen mensual de Cáscara en SOLES o KG (paridad exacta con reportekardexcascararesumenkg.blade.php). */
    private function kc_construir_resumen_cascara(
        array $gProducto,
        array $lsMov,
        int $mesIni,
        string $fechaFin,
        array $saldosDb,
        string $tipRep,
        string $codProceso
    ): array {
        $filas  = [];
        $mesFin = $fechaFin !== '' ? (int) date('m', strtotime($fechaFin)) : $mesIni;

        foreach ($gProducto as $codPro => $item) {
            $stckIni         = 0.0;
            $totCan          = 0.0;
            $nombre          = '';
            $saldosPorCentro = [];

            foreach ($item as $centroKey => $centros) {
                foreach ($centros as $det) {
                    $cId = (string) ($det['COD_CENTRO'] ?? $centroKey);
                    $can = (float) ($det['CAN_FIN_MAT'] ?? 0);
                    $cos = (float) ($det['CAN_COSTO'] ?? 0);

                    if ($tipRep === 'KG') {
                        $stckIni += $can;
                    } else {
                        $stckIni += $can * $cos;
                        $totCan  += $can;
                        $saldosPorCentro[$cId]['can'] = ($saldosPorCentro[$cId]['can'] ?? 0.0) + $can;
                        $saldosPorCentro[$cId]['tot'] = ($saldosPorCentro[$cId]['tot'] ?? 0.0) + ($can * $cos);
                    }
                    $nombre = (string) ($det['NOM_PRODUCTO'] ?? $nombre);
                }
            }

            if ($tipRep !== 'KG') {
                foreach ($saldosPorCentro as $cId => $sc) {
                    $saldosPorCentro[$cId]['cos'] = ($sc['can'] == 0.0) ? 0.0 : ($sc['tot'] / $sc['can']);
                }
            }

            $lsProd = array_values(array_filter($lsMov, fn ($o) => ($o['COD_PRODUCTO'] ?? '') === $codPro));
            $this->kc_ordenar_movimientos($lsProd, $codProceso);

            $sumaPorMes = [];
            foreach ($lsProd as $mov) {
                $nroMes  = (int) ($mov['NRO_MES'] ?? 0);
                $tipMov  = (string) ($mov['TIP_MOV'] ?? '');
                $cId     = (string) ($mov['COD_CENTRO'] ?? '');
                $canItem = (float) ($mov['CAN_PRODUCTO'] ?? 0);
                $cosItem = (float) ($mov['CAN_PRECIO_COSTO'] ?? 0);

                if ($tipRep === 'KG') {
                    $canProducto = $canItem;
                } else {
                    if (!isset($saldosPorCentro[$cId])) {
                        $saldosPorCentro[$cId] = ['can' => 0.0, 'tot' => 0.0, 'cos' => 0.0];
                    }

                    if (($mov['TIPO'] ?? '') === 'E') {
                        $saldosPorCentro[$cId]['can'] += $canItem;
                        $totEnt                        = $canItem * $cosItem;
                        $saldosPorCentro[$cId]['tot'] += $totEnt;

                        if (abs($saldosPorCentro[$cId]['can']) < 0.00001) {
                            $saldosPorCentro[$cId]['can'] = 0.0;
                            $saldosPorCentro[$cId]['tot'] = 0.0;
                        }
                        if (abs($saldosPorCentro[$cId]['tot']) < 0.00001) {
                            $saldosPorCentro[$cId]['tot'] = 0.0;
                        }
                        $saldosPorCentro[$cId]['cos'] = ($saldosPorCentro[$cId]['can'] == 0.0) ? 0.0 : ($saldosPorCentro[$cId]['tot'] / $saldosPorCentro[$cId]['can']);
                        $canProducto                  = $totEnt;
                    } else {
                        $saldosPorCentro[$cId]['can'] -= $canItem;
                        $esTransfSal                   = ($tipMov === 'SOT' || stripos((string) ($mov['OPERACION'] ?? ''), 'TRANSFERENCIA') !== false);
                        if ($esTransfSal && $cosItem > 0) {
                            $totSal = $canItem * $cosItem;
                        } else {
                            $totSal = $canItem * $saldosPorCentro[$cId]['cos'];
                        }

                        if (abs($saldosPorCentro[$cId]['can']) < 0.00001) {
                            $saldosPorCentro[$cId]['can'] = 0.0;
                            $totSal                       = $saldosPorCentro[$cId]['tot'];
                        }
                        $saldosPorCentro[$cId]['tot'] -= $totSal;
                        if (abs($saldosPorCentro[$cId]['tot']) < 0.00001) {
                            $saldosPorCentro[$cId]['tot'] = 0.0;
                        }
                        $saldosPorCentro[$cId]['cos'] = ($saldosPorCentro[$cId]['can'] == 0.0) ? 0.0 : ($saldosPorCentro[$cId]['tot'] / $saldosPorCentro[$cId]['can']);
                        $canProducto                  = $totSal;
                    }
                }

                $sumaPorMes[$nroMes][$tipMov] = ($sumaPorMes[$nroMes][$tipMov] ?? 0.0) + $canProducto;
            }

            $totIni = $stckIni;
            for ($i = 1; $i <= 12; $i++) {
                if ($i < $mesIni || $i > $mesFin) {
                    continue;
                }
                $sumaPorMes[$i]['INI'] = $totIni;
                $sumaPorMes[$i]['FIN'] = $totIni
                    + ($sumaPorMes[$i]['CLQ'] ?? 0.0)
                    + ($sumaPorMes[$i]['IUN'] ?? 0.0)
                    + ($sumaPorMes[$i]['IOT'] ?? 0.0)
                    - ($sumaPorMes[$i]['VCS'] ?? 0.0)
                    - ($sumaPorMes[$i]['SPR'] ?? 0.0)
                    - ($sumaPorMes[$i]['SUN'] ?? 0.0)
                    - ($sumaPorMes[$i]['SOT'] ?? 0.0);
                $totIni = $sumaPorMes[$i]['FIN'];
            }

            // Cabecera de variedad
            $filas[] = $this->kc_fila_resumen("ARROZ CASCARA HUMEDO {$tipRep} — {$nombre}", $nombre, 'seccion');

            $conceptos = [
                ['IoH', 'INI'],
                ['(+) Compras de A Cascara LQ', 'CLQ'],
                ['(+) Entregas de A cascara', '__VACIO__'],
                ['(+) Ingreso Unión de Lotes', 'IUN'],
                ['(+) Ingreso Otros', 'IOT'],
                ['(-) Ventas', 'VCS'],
                ['(-) Salida Produccion', 'SPR'],
                ['(-) Devoluciones', '__VACIO__'],
                ['(-) Salida Unión de Lotes', 'SUN'],
                ['(-) Salida Otros', 'SOT'],
            ];

            foreach ($conceptos as [$etiq, $clave]) {
                $vals = [];
                for ($i = 1; $i <= 12; $i++) {
                    $vals[$i] = ($clave !== '__VACIO__' && isset($sumaPorMes[$i][$clave])) ? round((float) $sumaPorMes[$i][$clave], 4) : null;
                }
                $filas[] = $this->kc_fila_resumen($etiq, $nombre, 'item', $vals);
            }

            // IF HUMEDO Cascara y Saldo BD con semaforización
            $valsFin    = [];
            $valsDb     = [];
            $estados    = [];
            $tooltips   = [];

            for ($i = 1; $i <= 12; $i++) {
                $valCalc   = isset($sumaPorMes[$i]['FIN']) ? (float) $sumaPorMes[$i]['FIN'] : null;
                $valDb     = isset($saldosDb[$codPro][$i][$tipRep]) ? (float) $saldosDb[$codPro][$i][$tipRep] : null;
                $valsFin[$i] = $valCalc !== null ? round($valCalc, 4) : null;
                $valsDb[$i]  = $valDb !== null ? round($valDb, 4) : null;

                if ($valCalc !== null) {
                    $diff = abs($valCalc - ($valDb ?? 0.0));
                    if ($diff < 0.01) {
                        $estados['m' . $i]  = 'ok';
                        $tooltips['m' . $i] = 'Cuadrado con BD';
                    } else {
                        $estados['m' . $i]  = 'error';
                        $tooltips['m' . $i] = 'Diferencia vs BD: ' . number_format($diff, 4);
                    }
                }
            }

            $filas[] = $this->kc_fila_resumen('IF HUMEDO Cascara', $nombre, 'if_saldo', $valsFin, $estados, $tooltips);
            $filas[] = $this->kc_fila_resumen('Saldo:', $nombre, 'saldo_db', $valsDb, $estados, $tooltips);
        }

        return $filas;
    }

    /** Resumen mensual de PT / Otros en SOLES (paridad exacta con reportekardexptresumen.blade.php). */
    private function kc_construir_resumen_pt(array $gProducto, array $lsMov, int $mesIni, array $saldosDb): array
    {
        $filas = [];

        $operacionesTotales = [];
        foreach ($lsMov as $itemMov) {
            $op   = trim((string) ($itemMov['OPERACION'] ?? ''));
            $tipo = (string) ($itemMov['TIPO'] ?? '');
            if ($op !== '') {
                $operacionesTotales[$op] = $tipo;
            }
        }
        uasort($operacionesTotales, fn ($a, $b) => $a === $b ? 0 : ($a === 'E' ? -1 : 1));

        foreach ($gProducto as $codPro => $item) {
            $stckIni = 0.0;
            $totCan  = 0.0;
            $nombre  = '';

            foreach ($item as $centros) {
                foreach ($centros as $det) {
                    $can      = (float) ($det['CAN_FIN_MAT'] ?? 0);
                    $cos      = (float) ($det['CAN_COSTO'] ?? 0);
                    $stckIni += $can * $cos;
                    $totCan  += $can;
                    $nombre   = (string) ($det['NOM_PRODUCTO'] ?? $nombre);
                }
            }

            $totAnt   = $stckIni;
            $canSaldo = $totCan;

            $lsProd = array_values(array_filter($lsMov, fn ($o) => ($o['COD_PRODUCTO'] ?? '') === $codPro));
            usort($lsProd, fn ($a, $b) => strcmp((string) ($a['COD_REGISTRO_INVENTARIO'] ?? ''), (string) ($b['COD_REGISTRO_INVENTARIO'] ?? '')));

            $sumaPorMes = [];
            foreach ($lsProd as $mov) {
                $nroMes  = (int) ($mov['NRO_MES'] ?? 0);
                $opKey   = trim((string) ($mov['OPERACION'] ?? ''));
                $canItem = (float) ($mov['CAN_PRODUCTO'] ?? 0);
                $cosItem = (float) ($mov['CAN_PRECIO_COSTO'] ?? 0);

                if (($mov['TIPO'] ?? '') === 'E') {
                    $canSaldo += $canItem;
                    $totEnt    = $canItem * $cosItem;
                    $totSaldo  = $totAnt + $totEnt;
                    $valMov    = $totEnt;
                } else {
                    $canSaldo -= $canItem;
                    $totSal    = $canItem * $cosItem;
                    $totSaldo  = $totAnt - $totSal;
                    $valMov    = $totSal;
                }
                $totAnt = $totSaldo;

                $sumaPorMes[$nroMes][$opKey] = ($sumaPorMes[$nroMes][$opKey] ?? 0.0) + $valMov;
            }

            $totIni = $stckIni;
            for ($i = 1; $i <= 12; $i++) {
                if ($i < $mesIni) {
                    continue;
                }
                $sumaPorMes[$i]['INI'] = $totIni;
                $entMes                = 0.0;
                $salMes                = 0.0;
                foreach ($operacionesTotales as $op => $t) {
                    $v = $sumaPorMes[$i][$op] ?? 0.0;
                    if ($t === 'E') {
                        $entMes += $v;
                    } else {
                        $salMes += $v;
                    }
                }
                $sumaPorMes[$i]['FIN'] = $totIni + $entMes - $salMes;
                $totIni                = $sumaPorMes[$i]['FIN'];
            }

            $filas[] = $this->kc_fila_resumen($nombre, $nombre, 'seccion');

            $valsIni = [];
            for ($i = 1; $i <= 12; $i++) {
                $valsIni[$i] = isset($sumaPorMes[$i]['INI']) ? round((float) $sumaPorMes[$i]['INI'], 4) : null;
            }
            $filas[] = $this->kc_fila_resumen('IoH', $nombre, 'item', $valsIni);

            foreach ($operacionesTotales as $op => $t) {
                $valsOp = [];
                for ($i = 1; $i <= 12; $i++) {
                    $valsOp[$i] = isset($sumaPorMes[$i][$op]) ? round((float) $sumaPorMes[$i][$op], 4) : null;
                }
                $pref    = ($t === 'E' ? '(+) ' : '(-) ') . $op;
                $filas[] = $this->kc_fila_resumen($pref, $nombre, 'item', $valsOp);
            }

            $valsFin  = [];
            $valsDb   = [];
            $estados  = [];
            $tooltips = [];

            for ($i = 1; $i <= 12; $i++) {
                $valCalc     = isset($sumaPorMes[$i]['FIN']) ? (float) $sumaPorMes[$i]['FIN'] : null;
                $valDb       = isset($saldosDb[$codPro][$i]['SOLES']) ? (float) $saldosDb[$codPro][$i]['SOLES'] : null;
                $valsFin[$i] = $valCalc !== null ? round($valCalc, 4) : null;
                $valsDb[$i]  = $valDb !== null ? round($valDb, 4) : null;

                if ($valCalc !== null) {
                    $diff = abs($valCalc - ($valDb ?? 0.0));
                    if ($diff < 0.01) {
                        $estados['m' . $i]  = 'ok';
                        $tooltips['m' . $i] = 'Cuadrado con BD';
                    } else {
                        $estados['m' . $i]  = 'error';
                        $tooltips['m' . $i] = 'Diferencia vs BD: ' . number_format($diff, 4);
                    }
                }
            }

            $filas[] = $this->kc_fila_resumen('IF PT', $nombre, 'if_saldo', $valsFin, $estados, $tooltips);
            $filas[] = $this->kc_fila_resumen('Saldo:', $nombre, 'saldo_db', $valsDb, $estados, $tooltips);
        }

        return $filas;
    }

    private function kc_fila_resumen(string $concepto, string $producto, string $tipo, array $meses = [], array $estados = [], array $tooltips = []): array
    {
        $row = [
            'concepto'  => $concepto,
            'producto'  => $producto,
            '_tipo'     => $tipo,
            '_estados'  => $estados,
            '_tooltips' => $tooltips,
        ];
        for ($i = 1; $i <= 12; $i++) {
            $row['m' . $i] = $meses[$i] ?? null;
        }
        return $row;
    }

    /** Materiales Auxiliares vía WEB.KARDEX_MATERIALES_AUXILIARES (exactas 35 columnas de meta). */
    public function kc_obtener_mat_auxiliares(string $fechaIni, string $codEmpr): array
    {
        $anio = date('Y', strtotime($fechaIni));
        $raw  = $this->kc_exec_sp('EXEC WEB.KARDEX_MATERIALES_AUXILIARES @ANIO = ?, @COD_EMPR = ?', [$anio, $codEmpr]);

        $filas = [];
        foreach ($raw as $item) {
            $cantidad   = (float) ($item['CAN_PRODUCTO'] ?? 0);
            $costo      = (float) ($item['CAN_COSTO'] ?? 0);
            $costoTotal = $cantidad * $costo;

            $row = [
                'OBSERVACION'   => (string) ($item['PERIODO'] ?? ''),
                'CENTRO'        => (string) ($item['NOM_CENTRO'] ?? ''),
                'FECHA'         => !empty($item['FEC_EMISION']) ? date('d/m/Y', strtotime((string) $item['FEC_EMISION'])) : '',
                'GLOSA'         => (string) ($item['TIP_DOC'] ?? ''),
                'NRO_DOCUMENTO' => (string) ($item['DOCUMENTO'] ?? ''),
                'NOMBRE_REF'    => (string) ($item['NOM_PRODUCTO'] ?? ''),
                'RUC'           => (string) ($item['NRO_DOCUMENTO'] ?? ''),
                'DESCRIPCION'   => (string) ($item['NOM_EMPR'] ?? ($item['TXT_EMPR_EMISOR'] ?? '')),
                'ING_CANT'      => round($cantidad, 4),
                'ING_COSTO'     => round($costo, 4),
                'ING_ENTRADA'   => round($costoTotal, 4),
            ];

            for ($i = 1; $i <= 12; $i++) {
                $canMes              = (float) ($item['NRO_MES_CONSUMO_' . $i] ?? 0);
                $cosMes              = $canMes == 0.0 ? 0.0 : ($costo * $canMes);
                $row['cant_' . $i]   = $canMes == 0.0 ? null : round($canMes, 4);
                $row['costo_' . $i]  = $cosMes == 0.0 ? null : round($cosMes, 4);
            }

            $filas[] = $row;
        }

        return [
            'anio'    => $anio,
            'archivo' => "HOJA_DE_TRABAJO_MATERIALES_AUXILIARES_{$anio}",
            'filas'   => $filas,
        ];
    }

    /** Producción Lineal / Vertical (LIN, LIH, VER, VEH — paridad con ProduccionLineal de meta). */
    public function kc_sp_produccion_pl(string $codEmpr, string $codProceso, string $fecIni, string $fecFin, string $tipo): array
    {
        $idProceso = (strtoupper(trim($codProceso)) === 'PILADO') ? 'PRO0000000000005' : '';
        $conexion  = in_array($tipo, ['LIH', 'VEH'], true) ? 'sqlsrv_h_2019' : 'sqlsrv';

        if ($conexion === 'sqlsrv_h_2019' && !config('database.connections.sqlsrv_h_2019')) {
            throw new \RuntimeException('La conexión histórica sqlsrv_h_2019 (pOSCH2019) no está configurada en SIC.');
        }

        $sp = in_array($tipo, ['LIN', 'LIH'], true)
            ? 'EXEC dbo.dp_produccion_lineal @cod_empr = ?, @fec_inicio = ?, @fec_fin = ?, @cod_proceso = ?'
            : 'EXEC dbo.dp_produccion_vertical @cod_empr = ?, @fec_inicio = ?, @fec_fin = ?, @cod_proceso = ?';

        return $this->kc_exec_sp($sp, [$codEmpr, $fecIni, $fecFin, $idProceso], $conexion);
    }
}
