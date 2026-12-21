<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * SaldoKardexProcesosTraits
 * Lógica y consultas exclusivas de la opción Saldos Kardex por Procesos (gestion-saldo-kardex-procesos).
 * Migrado desde SaldoKardexProcesosController de meta.
 */
trait SaldoKardexProcesosTraits
{
    /** Catálogo exacto de los 35 procesos de meta. */
    public function skp_combo_procesos(): array
    {
        return [
            'TODOS'                     => 'TODOS LOS PROCESOS',
            'NIN'                       => 'NINGUNO',
            'AÑEJAMIENTO'               => 'AÑEJAMIENTO',
            'BOBINAS'                   => 'BOBINAS',
            'CASCARA'                   => 'CASCARA',
            'CASCARA_UNION'             => 'CASCARA_UNION',
            'CASCARA_CONSOLIDADO'       => 'CASCARA CONSOLIDADO',
            'CASCARILLA'                => 'CASCARILLA',
            'COMERCIALIZACION'          => 'COMERCIALIZACION',
            'IMPORTACION'               => 'IMPORTACION',
            'COMPRAS_ENVASES'           => 'COMPRAS_ENVASES',
            'COMPACTADO'                => 'COMPACTADO',
            'ENVASES'                   => 'ENVASES',
            'EMBOLSADO'                 => 'EMBOLSADO',
            'FERTILIZANTES'             => 'FERTILIZANTES',
            'MEZCLAARTESANAL'           => 'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL'          => 'MEZCLAINDUSTRIAL',
            'PILADO'                    => 'PILADO',
            'REPROCESO'                 => 'REPROCESO',
            'MATERIALESAUXILIARES'      => 'MATERIALES AUXILIARES',
            'TEMPORAL'                  => 'TEMPORAL',
            'TRANSITO_PILADO'           => 'TRANSITO PILADO',
            'TEMPORAL_PILADO'           => 'TEMPORAL PILADO',
            'TRANSITO_COMERCIALIZACION' => 'TRANSITO COMERCIALIZACION',
            'TEMPORAL_COMERCIALIZACION' => 'TEMPORAL COMERCIALIZACION',
            'TRANSITO_MEZCLAARTESANAL'  => 'TRANSITO MEZCLAARTESANAL',
            'TEMPORAL_MEZCLAARTESANAL'  => 'TEMPORAL MEZCLAARTESANAL',
            'TRANSITO_REPROCESO'        => 'TRANSITO REPROCESO',
            'TEMPORAL_REPROCESO'        => 'TEMPORAL REPROCESO',
            'TRANSITO_AÑEJAMIENTO'      => 'TRANSITO AÑEJAMIENTO',
            'TEMPORAL_AÑEJAMIENTO'      => 'TEMPORAL AÑEJAMIENTO',
            'TRANSITO_EMBOLSADO'        => 'TRANSITO EMBOLSADO',
            'TEMPORAL_EMBOLSADO'        => 'TEMPORAL EMBOLSADO',
            'TRANSITO_CASCARA'          => 'TRANSITO CASCARA',
            'TEMPORAL_CASCARA'          => 'TEMPORAL CASCARA',
        ];
    }

    /** Combo de empresas permitidas en el reporte (con respaldo a la empresa de sesión). */
    public function skp_combo_empresas(string $codEmprSesion, string $nomEmprSesion = ''): array
    {
        $combo = DB::connection('sqlsrv')
            ->table('STD.EMPRESA')
            ->whereIn('COD_EMPR', ['IACHEM0000007086', 'IACHEM0000010394'])
            ->pluck('NOM_EMPR', 'COD_EMPR')
            ->toArray();

        if (empty($combo)) {
            $combo = [$codEmprSesion => $nomEmprSesion !== '' ? $nomEmprSesion : $codEmprSesion];
        }

        return $combo;
    }

    /** Combo de sedes / centros activos con opción inicial TODAS LAS SEDES. */
    public function skp_combo_centros(): array
    {
        $centros = DB::connection('sqlsrv')
            ->table('ALM.CENTRO')
            ->where('COD_ESTADO', 1)
            ->pluck('NOM_CENTRO', 'COD_CENTRO')
            ->toArray();

        return ['' => 'TODAS LAS SEDES'] + $centros;
    }

    /** Obtiene el nombre legible de la empresa seleccionada. */
    public function skp_nombre_empresa(string $codEmpr): string
    {
        $empObj = DB::connection('sqlsrv')
            ->table('STD.EMPRESA')
            ->where('COD_EMPR', $codEmpr)
            ->first();

        return $empObj ? trim((string) $empObj->NOM_EMPR) : $codEmpr;
    }

    /**
     * Calcula los saldos de Kardex físicos y valorizados por procesos hasta una fecha dada.
     * Mantiene exactamente los 3 orígenes de meta:
     *   1) WEB.kardex_saldo (saldo inicial al 31-Dic del año anterior)
     *   2) ALM.REGISTRO_KARDEX (movimientos acumulados del 01-Ene hasta $fechaHasta)
     *   3) dbo.tb_SaldoDocMatAux - dbo.tb_ConsumoMatAux + dbo.tb_SaldoMatAux (solo cuando proceso = MATERIALESAUXILIARES)
     */
    public function skp_calcular_saldo_procesos_a_fecha(
        string $fechaHasta,
        string $codEmpr,
        string $codCentro = '',
        string $proceso = 'TODOS'
    ): array {
        $anio      = (int) date('Y', strtotime($fechaHasta));
        $fecInvIni = ($anio - 1) . '-12-31';
        $fecIniMov = $anio . '-01-01';

        // 1. Saldos iniciales al 31-Dic del año anterior
        $queryIni = "
            SELECT
                t1.proceso,
                t1.producto_id,
                t2.NOM_PRODUCTO,
                t2.COD_CATEGORIA_FAMILIA,
                SUM(t1.cantidad) AS cant_ini,
                SUM(t1.total) AS soles_ini
            FROM WEB.kardex_saldo (NOLOCK) t1
            INNER JOIN ALM.PRODUCTO (NOLOCK) t2 ON t1.producto_id = t2.COD_PRODUCTO
            WHERE t1.empresa_id = ?
              AND t1.fecha = CONVERT(DATE, ?, 120)
              AND t1.activo = 1
        ";

        $paramsIni = [$codEmpr, $fecInvIni];

        if ($codCentro !== '') {
            $queryIni .= " AND t1.centro_id = ?";
            $paramsIni[] = $codCentro;
        }

        if ($proceso !== '' && $proceso !== 'TODOS') {
            $queryIni .= " AND t1.proceso = ?";
            $paramsIni[] = $proceso;
        } elseif ($proceso === 'TODOS') {
            $queryIni .= " AND t1.proceso <> 'MATERIALESAUXILIARES'";
        }

        $queryIni .= " GROUP BY t1.proceso, t1.producto_id, t2.NOM_PRODUCTO, t2.COD_CATEGORIA_FAMILIA";
        $rowsIni = DB::connection('sqlsrv')->select($queryIni, $paramsIni);

        $saldosMap = [];
        foreach ($rowsIni as $r) {
            $prc = trim((string) $r->proceso);
            $pid = trim((string) $r->producto_id);
            $key = $prc . '_' . $pid;

            $saldosMap[$key] = [
                'proceso'      => $prc,
                'producto_id'  => $pid,
                'nom_producto' => trim((string) $r->NOM_PRODUCTO),
                'documento'    => '-',
                'nro_serie'    => '',
                'nro_doc'      => '',
                'familia'      => trim((string) ($r->COD_CATEGORIA_FAMILIA ?? '')),
                'cantidad'     => (float) $r->cant_ini,
                'total'        => (float) $r->soles_ini,
            ];
        }

        // 2. Movimientos acumulados desde 01-Ene hasta $fechaHasta
        $queryMov = "
            SELECT
                ISNULL(NULLIF(LTRIM(RTRIM(t1.TIPO_KX)), ''), 'SIN_PROCESO') AS proceso,
                t1.COD_PRODUCTO AS producto_id,
                t2.NOM_PRODUCTO,
                t2.COD_CATEGORIA_FAMILIA,
                SUM(CASE WHEN t1.TIPO = 'E' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE -CAST(t1.CAN_PRODUCTO AS FLOAT) END) AS cant_mov,
                SUM(CASE WHEN t1.TIPO = 'E' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE -(CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT)) END) AS soles_mov
            FROM ALM.REGISTRO_KARDEX (NOLOCK) t1
            INNER JOIN ALM.PRODUCTO (NOLOCK) t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
              AND t1.COD_ACTIVO = 1
        ";

        $paramsMov = [$codEmpr, $fecIniMov, $fechaHasta];

        if ($codCentro !== '') {
            $queryMov .= " AND t1.COD_CENTRO = ?";
            $paramsMov[] = $codCentro;
        }

        if ($proceso !== '' && $proceso !== 'TODOS') {
            $queryMov .= " AND t1.TIPO_KX = ?";
            $paramsMov[] = $proceso;
        } elseif ($proceso === 'TODOS') {
            $queryMov .= " AND (t1.TIPO_KX IS NULL OR t1.TIPO_KX <> 'MATERIALESAUXILIARES')";
        }

        $queryMov .= " GROUP BY ISNULL(NULLIF(LTRIM(RTRIM(t1.TIPO_KX)), ''), 'SIN_PROCESO'), t1.COD_PRODUCTO, t2.NOM_PRODUCTO, t2.COD_CATEGORIA_FAMILIA";
        $rowsMov = DB::connection('sqlsrv')->select($queryMov, $paramsMov);

        foreach ($rowsMov as $r) {
            $prc = trim((string) $r->proceso);
            $pid = trim((string) $r->producto_id);
            $key = $prc . '_' . $pid;

            if (!isset($saldosMap[$key])) {
                $saldosMap[$key] = [
                    'proceso'      => $prc,
                    'producto_id'  => $pid,
                    'nom_producto' => trim((string) $r->NOM_PRODUCTO),
                    'documento'    => '-',
                    'nro_serie'    => '',
                    'nro_doc'      => '',
                    'familia'      => trim((string) ($r->COD_CATEGORIA_FAMILIA ?? '')),
                    'cantidad'     => 0.0,
                    'total'        => 0.0,
                ];
            }

            $saldosMap[$key]['cantidad'] += (float) $r->cant_mov;
            $saldosMap[$key]['total']    += (float) $r->soles_mov;
        }

        // 3. Proceso MATERIALESAUXILIARES (solo cuando es seleccionado explícitamente)
        if ($proceso === 'MATERIALESAUXILIARES') {
            $queryMatAuxDoc = "
                SELECT
                    'MATERIALESAUXILIARES' AS proceso,
                    S.ID AS id_saldo_doc,
                    S.COD_PRODUCTO AS producto_id,
                    S.NOM_PRODUCTO AS nom_producto,
                    ISNULL(LTRIM(RTRIM(S.NRO_SERIE)), '') AS nro_serie,
                    ISNULL(LTRIM(RTRIM(S.NRO_DOC)), '') AS nro_doc,
                    ISNULL(P.COD_CATEGORIA_FAMILIA, 'MAT_AUX') AS familia,
                    (S.CAN_PRODUCTO - ISNULL(C.CAN_CONSUMIDO, 0)) AS cant_aux,
                    ((S.CAN_PRODUCTO - ISNULL(C.CAN_CONSUMIDO, 0)) * S.CAN_COSTO) AS soles_aux
                FROM dbo.tb_SaldoDocMatAux S (NOLOCK)
                LEFT JOIN (
                    SELECT ID_SALDO, SUM(CANTIDAD_CONSUMIDA) AS CAN_CONSUMIDO
                    FROM dbo.tb_ConsumoMatAux (NOLOCK)
                    WHERE (FEC_MOV IS NULL OR FEC_MOV <= CONVERT(DATE, ?, 120))
                      AND (FEC_PROCESO IS NULL OR FEC_PROCESO <= CONVERT(DATETIME, ?, 126))
                    GROUP BY ID_SALDO
                ) C ON S.ID = C.ID_SALDO
                LEFT JOIN ALM.PRODUCTO (NOLOCK) P ON S.COD_PRODUCTO = P.COD_PRODUCTO
                WHERE S.COD_EMPR = ?
                  AND (? = '' OR S.COD_CENTRO = ?)
                  AND S.FEC_INV <= CONVERT(DATE, ?, 120)
                  AND (
                      ABS(S.CAN_PRODUCTO - ISNULL(C.CAN_CONSUMIDO, 0)) > 0.0001
                      OR ABS((S.CAN_PRODUCTO - ISNULL(C.CAN_CONSUMIDO, 0)) * S.CAN_COSTO) > 0.01
                  )
            ";

            $paramsMatAuxDoc = [
                $fechaHasta,
                date('Y-m-d\TH:i:s', strtotime($fechaHasta . ' 23:59:59')),
                $codEmpr,
                $codCentro,
                $codCentro,
                $fechaHasta,
            ];

            $rowsMatAuxDoc    = DB::connection('sqlsrv')->select($queryMatAuxDoc, $paramsMatAuxDoc);
            $prodsMatAuxAdded = [];

            foreach ($rowsMatAuxDoc as $r) {
                $pid    = trim((string) $r->producto_id);
                $docId  = trim((string) $r->id_saldo_doc);
                $serie  = trim((string) $r->nro_serie);
                $docNro = trim((string) $r->nro_doc);

                $docStr = '-';
                if ($serie !== '' && $docNro !== '') {
                    $docStr = $serie . '-' . $docNro;
                } elseif ($serie !== '') {
                    $docStr = $serie;
                } elseif ($docNro !== '') {
                    $docStr = $docNro;
                }

                $key = 'MATERIALESAUXILIARES_' . $docId;
                $prodsMatAuxAdded[$pid] = true;

                $saldosMap[$key] = [
                    'proceso'      => 'MATERIALESAUXILIARES',
                    'producto_id'  => $pid,
                    'nom_producto' => trim((string) $r->nom_producto),
                    'documento'    => $docStr,
                    'nro_serie'    => $serie,
                    'nro_doc'      => $docNro,
                    'familia'      => trim((string) $r->familia),
                    'cantidad'     => (float) $r->cant_aux,
                    'total'        => (float) $r->soles_aux,
                ];
            }

            // Complemento con tb_SaldoMatAux para productos no presentes en tb_SaldoDocMatAux
            $queryMatAuxSnap = "
                SELECT
                    'MATERIALESAUXILIARES' AS proceso,
                    M.COD_PRODUCTO AS producto_id,
                    M.NOM_PRODUCTO AS nom_producto,
                    ISNULL(P.COD_CATEGORIA_FAMILIA, 'MAT_AUX') AS familia,
                    SUM(M.CAN_FIN_MAT) AS cant_aux,
                    SUM(M.CAN_FIN_MAT * M.CAN_COSTO) AS soles_aux
                FROM dbo.tb_SaldoMatAux M (NOLOCK)
                LEFT JOIN ALM.PRODUCTO (NOLOCK) P ON M.COD_PRODUCTO = P.COD_PRODUCTO
                WHERE M.COD_EMPR = ?
                  AND (? = '' OR M.COD_CENTRO = ?)
                GROUP BY M.COD_PRODUCTO, M.NOM_PRODUCTO, P.COD_CATEGORIA_FAMILIA
                HAVING ABS(SUM(M.CAN_FIN_MAT)) > 0.0001
                    OR ABS(SUM(M.CAN_FIN_MAT * M.CAN_COSTO)) > 0.01
            ";

            $rowsMatAuxSnap = DB::connection('sqlsrv')->select($queryMatAuxSnap, [$codEmpr, $codCentro, $codCentro]);

            foreach ($rowsMatAuxSnap as $r) {
                $pid = trim((string) $r->producto_id);
                if (!isset($prodsMatAuxAdded[$pid])) {
                    $key = 'MATERIALESAUXILIARES_' . $pid;
                    $saldosMap[$key] = [
                        'proceso'      => 'MATERIALESAUXILIARES',
                        'producto_id'  => $pid,
                        'nom_producto' => trim((string) $r->nom_producto),
                        'documento'    => '-',
                        'nro_serie'    => '',
                        'nro_doc'      => '',
                        'familia'      => trim((string) $r->familia),
                        'cantidad'     => (float) $r->cant_aux,
                        'total'        => (float) $r->soles_aux,
                    ];
                }
            }
        }

        // Filtrar productos con saldo cero o nulo y ordenar por Proceso, Producto y Documento
        $filtrados = array_values(array_filter($saldosMap, function ($item) {
            return abs($item['cantidad']) > 0.0001 || abs($item['total']) > 0.01;
        }));

        usort($filtrados, function ($a, $b) {
            if ($a['proceso'] === $b['proceso']) {
                if ($a['nom_producto'] === $b['nom_producto']) {
                    return strcmp($a['documento'], $b['documento']);
                }
                return strcmp($a['nom_producto'], $b['nom_producto']);
            }
            return strcmp($a['proceso'], $b['proceso']);
        });

        // Enriquecer con N°, costo unitario, totales generales y resumen por proceso
        $filas          = [];
        $resumenMap     = [];
        $totCantGeneral = 0.0;
        $totSolesGeneral = 0.0;

        foreach ($filtrados as $idx => $item) {
            $cant   = (float) $item['cantidad'];
            $soles  = (float) $item['total'];
            $costoU = ($cant != 0.0) ? ($soles / $cant) : 0.0;
            $prcKey = $item['proceso'] !== '' ? $item['proceso'] : 'OTROS';

            $totCantGeneral  += $cant;
            $totSolesGeneral += $soles;

            $filas[] = [
                'nro'          => $idx + 1,
                'proceso'      => $item['proceso'],
                'producto_id'  => $item['producto_id'],
                'nom_producto' => $item['nom_producto'],
                'documento'    => $item['documento'] !== '' ? $item['documento'] : '-',
                'nro_serie'    => $item['nro_serie'],
                'nro_doc'      => $item['nro_doc'],
                'familia'      => $item['familia'],
                'cantidad'     => $cant,
                'costo_unit'   => $costoU,
                'total'        => $soles,
            ];

            if (!isset($resumenMap[$prcKey])) {
                $resumenMap[$prcKey] = [
                    'proceso'        => $prcKey,
                    'cant_productos' => 0,
                    'total_cantidad' => 0.0,
                    'total_soles'    => 0.0,
                ];
            }
            $resumenMap[$prcKey]['cant_productos']++;
            $resumenMap[$prcKey]['total_cantidad'] += $cant;
            $resumenMap[$prcKey]['total_soles']    += $soles;
        }

        return [
            'filas'   => $filas,
            'resumen' => array_values($resumenMap),
            'totales' => [
                'registros' => count($filas),
                'cantidad'  => $totCantGeneral,
                'total'     => $totSolesGeneral,
            ],
        ];
    }
}
