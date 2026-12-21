<?php

namespace App\Traits;

use DateTime;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Distribucion90Traits
 * Consultas y lógica de negocio exclusivas de la opción Distribución 90
 * (gestion-distribucion-90), migrada desde Distribucion90Controller y ResumenClase90Trait de meta.
 */
trait Distribucion90Traits
{
    /** Catálogo de centros/sedes del reporte Distribución 90. */
    public function d90_combo_centros(): array
    {
        return [
            'TOD'              => 'TODOS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA',
        ];
    }

    /** Ejecuta WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA y filtra por nivel (paridad con meta). */
    private function d90_generar_balance_general(
        string $codAnio,
        string $codEmpresa,
        int $mesIni,
        int $mesFin,
        string $envio = 'D',
        int $nivel = 6
    ): array {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON;EXEC WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA @COD_ANIO = ?, @COD_EMPRESA = ?, @COD_PERIODO_INI = ?, @COD_PERIODO_FIN = ?, @ENVIO = ?'
        );
        $stmt->bindValue(1, $codAnio, PDO::PARAM_STR);
        $stmt->bindValue(2, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindValue(3, (string) $mesIni, PDO::PARAM_STR);
        $stmt->bindValue(4, (string) $mesFin, PDO::PARAM_STR);
        $stmt->bindValue(5, $envio, PDO::PARAM_STR);
        $stmt->execute();

        $data = $stmt->fetchAll(PDO::FETCH_NUM);

        if ($envio === 'F' || $nivel === 1) {
            return $data;
        }

        $lista = [];
        foreach ($data as $row) {
            if (strlen(trim((string) ($row[0] ?? ''))) === $nivel) {
                $lista[] = $row;
            }
        }

        return $lista;
    }

    /**
     * Sumatoria de Saldo Contable Clase 90 desglosada en MP (901111), MO (902111), CIF (resto 90*) y Total,
     * excluyendo haberes generados por asientos automáticos de Kardex/Inventario.
     */
    public function d90_obtener_resumen_clase_90(string $empresaId, string $fechainicio, string $fechafin): array
    {
        $dateIni = DateTime::createFromFormat('Y-m-d', $fechainicio);
        $dateFin = DateTime::createFromFormat('Y-m-d', $fechafin);

        if (!$dateIni || !$dateFin) {
            return ['mp' => 0.0, 'mo' => 0.0, 'cif' => 0.0, 'total' => 0.0];
        }

        $anio   = $dateIni->format('Y');
        $mesIni = (int) $dateIni->format('m');
        $mesFin = (int) $dateFin->format('m');

        $listabalance = $this->d90_generar_balance_general($anio, $empresaId, $mesIni, $mesFin, 'D', 6);

        $haberKxRows = DB::connection('sqlsrv')->select("
            SELECT
                LTRIM(RTRIM(ASTMOV.TXT_CUENTA_CONTABLE)) AS nro_cuenta,
                SUM(CAST(ASTMOV.CAN_HABER_MN AS FLOAT)) AS haber_kardex
            FROM CON.PERIODO PR WITH (NOLOCK)
            JOIN WEB.asientos AST WITH (NOLOCK)
                ON AST.COD_PERIODO = PR.COD_PERIODO
                AND AST.COD_EMPR = ?
                AND AST.COD_ESTADO = 1
                AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
            INNER JOIN WEB.asientomovimientos ASTMOV WITH (NOLOCK)
                ON ASTMOV.COD_ASIENTO = AST.COD_ASIENTO
                AND ASTMOV.COD_ESTADO = 1
            WHERE PR.COD_ANIO = ?
              AND CAST(PR.COD_MES AS INT) BETWEEN ? AND ?
              AND ASTMOV.TXT_CUENTA_CONTABLE LIKE '90%'
              AND ASTMOV.CAN_HABER_MN > 0
              AND (AST.COD_ASIENTO LIKE 'ASCBIV%'
                   OR AST.TXT_TIPO_REFERENCIA = 'OPERACION'
                   OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%'
                   OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO')
            GROUP BY LTRIM(RTRIM(ASTMOV.TXT_CUENTA_CONTABLE))
        ", [$empresaId, (string) $anio, $mesIni, $mesFin]);

        $haberKardexMap = [];
        foreach ($haberKxRows as $hk) {
            $haberKardexMap[trim((string) $hk->nro_cuenta)] = (float) $hk->haber_kardex;
        }

        $mp    = 0.0;
        $mo    = 0.0;
        $cif   = 0.0;
        $total = 0.0;

        foreach ($listabalance as $detalle) {
            $nroCuenta = trim((string) ($detalle[0] ?? ''));
            if (str_starts_with($nroCuenta, '90')) {
                $sumasDebe  = (float) ($detalle[4] ?? 0.0);
                $sumasHaber = (float) ($detalle[5] ?? 0.0);
                $haberKx    = $haberKardexMap[$nroCuenta] ?? 0.0;
                $haberNoKx  = max(0.0, round($sumasHaber - $haberKx, 4));
                $saldoCont  = round($sumasDebe - $haberNoKx, 4);

                if ($nroCuenta === '901111') {
                    $mp += $saldoCont;
                } elseif ($nroCuenta === '902111') {
                    $mo += $saldoCont;
                } else {
                    $cif += $saldoCont;
                }
                $total += $saldoCont;
            }
        }

        return [
            'mp'    => round($mp, 4),
            'mo'    => round($mo, 4),
            'cif'   => round($cif, 4),
            'total' => round($total, 4),
        ];
    }

    /**
     * Tabla 1: Matriz de elementos del costo (MP, MO, CIF, TOTAL) por proceso y centro.
     */
    public function d90_obtener_matriz_elementos_costo(
        string $fechainicio,
        string $fechafin,
        string $empresaId,
        string $codCentro = 'TOD'
    ): array {
        $centrosTodos = [
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA',
        ];

        $centrosActivos = ($codCentro !== '' && $codCentro !== 'TOD' && isset($centrosTodos[$codCentro]))
            ? [$codCentro => $centrosTodos[$codCentro]]
            : $centrosTodos;

        $query = "
            SELECT
                prd.COD_CENTRO,
                ISNULL(NULLIF(LTRIM(RTRIM(prd.TXT_PROCESO_GEN)), ''), 'SIN_PROCESO') AS proceso,
                SUM(
                    CASE
                        WHEN t1.tipo_det = 'MPR'
                         AND (UPPER(P.NOM_PRODUCTO) LIKE '%CASCARA%' OR UPPER(P.NOM_PRODUCTO) LIKE '%CÁSCARA%')
                         AND (t1.producto_id <> 'PRD0000000002138' AND ISNULL(P.NOM_PRODUCTO, '') NOT LIKE '%CASCARILLA%')
                            THEN t1.valor
                        ELSE 0
                    END
                ) AS val_mp,
                SUM(CASE WHEN t1.tipo_det IN ('MNO', 'MANO_OBRA') THEN t1.valor ELSE 0 END) AS val_mo,
                SUM(
                    CASE
                        WHEN t1.tipo_det NOT IN ('MPR', 'MNO', 'MANO_OBRA')
                         AND (t1.producto_id <> 'PRD0000000002138' AND ISNULL(P.NOM_PRODUCTO, '') NOT LIKE '%CASCARILLA%')
                            THEN t1.valor
                        ELSE 0
                    END
                ) AS val_cif,
                SUM(
                    (CASE
                        WHEN t1.tipo_det = 'MPR'
                         AND (UPPER(P.NOM_PRODUCTO) LIKE '%CASCARA%' OR UPPER(P.NOM_PRODUCTO) LIKE '%CÁSCARA%')
                         AND (t1.producto_id <> 'PRD0000000002138' AND ISNULL(P.NOM_PRODUCTO, '') NOT LIKE '%CASCARILLA%')
                            THEN t1.valor
                        ELSE 0
                    END) +
                    (CASE WHEN t1.tipo_det IN ('MNO', 'MANO_OBRA') THEN t1.valor ELSE 0 END) +
                    (CASE
                        WHEN t1.tipo_det NOT IN ('MPR', 'MNO', 'MANO_OBRA')
                         AND (t1.producto_id <> 'PRD0000000002138' AND ISNULL(P.NOM_PRODUCTO, '') NOT LIKE '%CASCARILLA%')
                            THEN t1.valor
                        ELSE 0
                    END)
                ) AS total_elemento
            FROM WEB.COSTO_PRODUCCION_DETALLE t1 WITH (NOLOCK)
            INNER JOIN PRD.PRODUCCION prd WITH (NOLOCK) ON t1.produccion_id = prd.COD_PRODUCCION
            LEFT JOIN ALM.PRODUCTO P WITH (NOLOCK) ON t1.producto_id = P.COD_PRODUCTO
            WHERE t1.activo = 1
              AND t1.tipo = 'CP'
              AND prd.COD_EMPR = ?
              AND t1.fecha BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
        ";

        $params = [$empresaId, $fechainicio, $fechafin];

        if ($codCentro !== '' && $codCentro !== 'TOD') {
            $query .= ' AND prd.COD_CENTRO = ? ';
            $params[] = $codCentro;
        }

        $query .= " GROUP BY
                        prd.COD_CENTRO,
                        ISNULL(NULLIF(LTRIM(RTRIM(prd.TXT_PROCESO_GEN)), ''), 'SIN_PROCESO')
                    ORDER BY proceso ASC, prd.COD_CENTRO ASC";

        $rows = DB::connection('sqlsrv')->select($query, $params);

        $raw         = [];
        $procesosSet = [];
        foreach ($rows as $r) {
            $cen  = trim((string) $r->COD_CENTRO);
            $proc = trim((string) $r->proceso);
            $procesosSet[$proc] = true;
            $raw[$proc][$cen]   = [
                'mp'    => (float) $r->val_mp,
                'mo'    => (float) $r->val_mo,
                'cif'   => (float) $r->val_cif,
                'total' => (float) $r->total_elemento,
            ];
        }

        $ordenEstandar = [
            'PILADO',
            'REPROCESO',
            'AÑEJAMIENTO',
            'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL',
            'COMPACTADO',
            'SECADO',
            'EMBOLSADO',
        ];

        $procesosOrdenados = [];
        foreach ($ordenEstandar as $p) {
            if (isset($procesosSet[$p])) {
                $procesosOrdenados[] = $p;
                unset($procesosSet[$p]);
            }
        }
        foreach (array_keys($procesosSet) as $p) {
            $procesosOrdenados[] = $p;
        }

        $totalesCentros = [];
        foreach ($centrosActivos as $cId => $cNom) {
            $totalesCentros[$cId] = ['mp' => 0.0, 'mo' => 0.0, 'cif' => 0.0, 'total' => 0.0];
        }
        $totalGeneral = ['mp' => 0.0, 'mo' => 0.0, 'cif' => 0.0, 'total' => 0.0];

        $filas = [];
        foreach ($procesosOrdenados as $proc) {
            $fila = [
                'proceso' => $proc,
                'centros' => [],
                'total'   => ['mp' => 0.0, 'mo' => 0.0, 'cif' => 0.0, 'total' => 0.0],
            ];

            // Solo PILADO registra Materia Prima (MP)
            $tieneMp = in_array(strtoupper(trim($proc)), ['PILADO'], true);

            foreach ($centrosActivos as $cId => $cNom) {
                $mp  = $tieneMp ? ($raw[$proc][$cId]['mp'] ?? 0.0) : 0.0;
                $mo  = $raw[$proc][$cId]['mo'] ?? 0.0;
                $cif = $raw[$proc][$cId]['cif'] ?? 0.0;
                $tot = $mp + $mo + $cif;

                $fila['centros'][$cId] = [
                    'mp'    => $mp,
                    'mo'    => $mo,
                    'cif'   => $cif,
                    'total' => $tot,
                ];

                $fila['total']['mp']    += $mp;
                $fila['total']['mo']    += $mo;
                $fila['total']['cif']   += $cif;
                $fila['total']['total'] += $tot;

                $totalesCentros[$cId]['mp']    += $mp;
                $totalesCentros[$cId]['mo']    += $mo;
                $totalesCentros[$cId]['cif']   += $cif;
                $totalesCentros[$cId]['total'] += $tot;

                $totalGeneral['mp']    += $mp;
                $totalGeneral['mo']    += $mo;
                $totalGeneral['cif']   += $cif;
                $totalGeneral['total'] += $tot;
            }

            $filas[] = $fila;
        }

        return [
            'procesos'        => $procesosOrdenados,
            'centros'         => $centrosActivos,
            'filas'           => $filas,
            'totales_centros' => $totalesCentros,
            'total_general'   => $totalGeneral,
        ];
    }

    /**
     * Tabla 2: Matriz de Servicios Prorrateados (filas) vs Procesos (columnas) - Detalle CIF.
     */
    public function d90_obtener_matriz_distribucion(
        string $fechainicio,
        string $fechafin,
        string $empresaId,
        string $codCentro = 'TOD'
    ): array {
        $query = "
            SELECT
                CASE
                    WHEN ISNULL(t1.servicio, '') <> '' THEN LTRIM(RTRIM(t1.servicio))
                    WHEN t1.tipo_det = 'DEP' THEN 'DEPRECIACIÓN'
                    WHEN t1.tipo_det = 'ENE' THEN 'ENERGÍA ELÉCTRICA'
                    WHEN t1.tipo_det = 'ENV' THEN 'ENVASES'
                    ELSE ISNULL(NULLIF(LTRIM(RTRIM(t1.tipo_det)), ''), 'OTROS CIF')
                END AS servicio,
                ISNULL(NULLIF(LTRIM(RTRIM(prd.TXT_PROCESO_GEN)), ''), 'SIN_PROCESO') AS proceso,
                SUM(t1.valor) AS total_costo
            FROM WEB.COSTO_PRODUCCION_DETALLE t1 WITH (NOLOCK)
            INNER JOIN PRD.PRODUCCION prd WITH (NOLOCK) ON t1.produccion_id = prd.COD_PRODUCCION
            LEFT JOIN ALM.PRODUCTO P WITH (NOLOCK) ON t1.producto_id = P.COD_PRODUCTO
            WHERE t1.activo = 1
              AND t1.tipo = 'CP'
              AND t1.tipo_det NOT IN ('MPR', 'MNO', 'MANO_OBRA')
              AND (t1.producto_id <> 'PRD0000000002138' AND ISNULL(P.NOM_PRODUCTO, '') NOT LIKE '%CASCARILLA%')
              AND prd.COD_EMPR = ?
              AND t1.fecha BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
        ";

        $params = [$empresaId, $fechainicio, $fechafin];

        if ($codCentro !== '' && $codCentro !== 'TOD') {
            $query .= ' AND prd.COD_CENTRO = ? ';
            $params[] = $codCentro;
        }

        $query .= " GROUP BY
                        CASE
                            WHEN ISNULL(t1.servicio, '') <> '' THEN LTRIM(RTRIM(t1.servicio))
                            WHEN t1.tipo_det = 'DEP' THEN 'DEPRECIACIÓN'
                            WHEN t1.tipo_det = 'ENE' THEN 'ENERGÍA ELÉCTRICA'
                            WHEN t1.tipo_det = 'ENV' THEN 'ENVASES'
                            ELSE ISNULL(NULLIF(LTRIM(RTRIM(t1.tipo_det)), ''), 'OTROS CIF')
                        END,
                        prd.TXT_PROCESO_GEN
                    ORDER BY servicio ASC, prd.TXT_PROCESO_GEN ASC";

        $rows = DB::connection('sqlsrv')->select($query, $params);

        $procesosSet  = [];
        $serviciosRaw = [];

        foreach ($rows as $r) {
            $serv  = trim((string) $r->servicio);
            $proc  = trim((string) $r->proceso);
            $monto = (float) $r->total_costo;

            $procesosSet[$proc]         = true;
            $serviciosRaw[$serv][$proc] = $monto;
        }

        $ordenEstandar = [
            'PILADO',
            'AÑEJAMIENTO',
            'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL',
            'REPROCESO',
            'EMBOLSADO',
            'COMPACTADO',
            'SECADO',
        ];

        $procesosOrdenados = [];
        foreach ($ordenEstandar as $p) {
            if (isset($procesosSet[$p])) {
                $procesosOrdenados[] = $p;
                unset($procesosSet[$p]);
            }
        }
        foreach (array_keys($procesosSet) as $p) {
            $procesosOrdenados[] = $p;
        }

        $servicios       = [];
        $totalesProcesos = array_fill_keys($procesosOrdenados, 0.0);
        $granTotal       = 0.0;

        foreach ($serviciosRaw as $serv => $valoresPorProceso) {
            $fila = [
                'servicio' => $serv,
                'valores'  => [],
                'total'    => 0.0,
            ];

            foreach ($procesosOrdenados as $proc) {
                $monto                  = $valoresPorProceso[$proc] ?? 0.0;
                $fila['valores'][$proc] = $monto;
                $fila['total']         += $monto;
                $totalesProcesos[$proc] += $monto;
            }

            $granTotal   += $fila['total'];
            $servicios[] = $fila;
        }

        return [
            'procesos'         => $procesosOrdenados,
            'servicios'        => $servicios,
            'totales_procesos' => $totalesProcesos,
            'gran_total'       => $granTotal,
        ];
    }
}
