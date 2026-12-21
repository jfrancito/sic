<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * CostoProduccionTraits
 * Lógica y consultas SQL Server de la opción gestion-ple-kardex-envases
 * (Costos de Producción / Costo Unitario), migrada desde:
 *   - ReporteContabilidadController
 *   - HojaCostoTraits
 *   - CostoProduccionValidacionTraits
 *   - CostoProduccionDetalleMesTraits
 *   - ProduccionLineal
 */
trait CostoProduccionTraits
{
    /** Nombres de meses en español (1..12) sin depender de extensión intl/locales. */
    private function cp_meses(): array
    {
        return [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];
    }

    /** Nombres de meses en mayúsculas (usado en Excel Costos Indirectos de meta). */
    private function cp_meses_mayus(): array
    {
        return [
            1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
            5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
            9 => 'SETIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE',
        ];
    }

    /** Combo de procesos idéntico a ReporteContabilidadController::comboProceso de meta. */
    public function cp_combo_proceso(string $tipo): array
    {
        if ($tipo === 'CP') {
            return [
                'AÑEJAMIENTO'      => 'AÑEJAMIENTO',
                'COMPACTADO'       => 'COMPACTADO',
                'EMBOLSADO'        => 'EMBOLSADO',
                'MEZCLAARTESANAL'  => 'MEZCLAARTESANAL',
                'MEZCLAINDUSTRIAL' => 'MEZCLAINDUSTRIAL',
                'PILADO'           => 'PILADO',
                'REPROCESO'        => 'REPROCESO',
            ];
        }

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

    /** Combo de centros idéntico a ReporteContabilidadController::comboCentro de meta. */
    public function cp_combo_centro(): array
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
    public function cp_normalizar_centro_proceso(string $codCentro, string $codProceso): array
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

    /** Nombre legible de empresa y centro (equivalente a ObtenerNombreEmpCen de meta). */
    public function cp_nombre_emp_cen(string $codEmpr, string $codCentro): string
    {
        $nombre = '';
        if ($codEmpr === 'IACHEM0000010394') {
            $nombre = 'INTERNACIONAL - ';
        } elseif ($codEmpr === 'IACHEM0000007086') {
            $nombre = 'COMERCIAL - ';
        }

        $mapaCentros = [
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000002' => 'LIMA',
            'CEN0000000000006' => 'BELLAVISTA',
        ];

        $nombre .= $mapaCentros[$codCentro] ?? 'TODOS';
        return $nombre;
    }

    /** Filtro SQL de proceso para WEB.COSTO_PRODUCCION_DETALLE (reglas COMPACTADO / MEZCLAARTESANAL). */
    private function cp_filtro_proceso_sql(string $codProceso): array
    {
        $procesoNormClean = str_replace(' ', '', strtoupper($codProceso));

        if ($procesoNormClean === 'COMPACTADO') {
            return [
                'sql' => "AND (
                    LOWER(t2.TXT_PROCESO_GEN) IN ('compactado', 'pro000000000010')
                    OR LOWER(t2.COD_PROCESO_GEN) IN ('compactado', 'pro000000000010')
                    OR (
                        (LOWER(t2.TXT_PROCESO_GEN) IN ('mezclaartesanal', 'pro000000000015') OR LOWER(t2.COD_PROCESO_GEN) IN ('mezclaartesanal', 'pro000000000015'))
                        AND (t2.TXT_GLOSA LIKE '%CAMBIO A TN%' OR EXISTS (
                            SELECT 1 FROM PRD.REGISTRO_PRODUCCION_PRODUCTO rpp (NOLOCK)
                            INNER JOIN ALM.PRODUCTO p (NOLOCK) ON rpp.COD_PRODUCTO_COMP = p.COD_PRODUCTO
                            WHERE rpp.COD_PRODUCCION = t2.COD_PRODUCCION AND rpp.IND_IN_OUT = 'O' AND p.NOM_PRODUCTO LIKE '%PACA%'
                        ))
                    )
                )",
                'bindings' => [],
            ];
        }

        if ($procesoNormClean === 'MEZCLAARTESANAL') {
            return [
                'sql' => "AND (
                    (LOWER(t2.TXT_PROCESO_GEN) IN ('mezclaartesanal', 'pro000000000015') OR LOWER(t2.COD_PROCESO_GEN) IN ('mezclaartesanal', 'pro000000000015'))
                    AND ISNULL(t2.TXT_GLOSA, '') NOT LIKE '%CAMBIO A TN%'
                    AND NOT EXISTS (
                        SELECT 1 FROM PRD.REGISTRO_PRODUCCION_PRODUCTO rpp (NOLOCK)
                        INNER JOIN ALM.PRODUCTO p (NOLOCK) ON rpp.COD_PRODUCTO_COMP = p.COD_PRODUCTO
                        WHERE rpp.COD_PRODUCCION = t2.COD_PRODUCCION AND rpp.IND_IN_OUT = 'O' AND p.NOM_PRODUCTO LIKE '%PACA%'
                    )
                )",
                'bindings' => [],
            ];
        }

        return [
            'sql'      => "AND (? = '' OR LOWER(t2.TXT_PROCESO_GEN) = LOWER(?) OR LOWER(t2.COD_PROCESO_GEN) = LOWER(?))",
            'bindings' => [$codProceso, $codProceso, $codProceso],
        ];
    }

    // ═══════════════════════════════════════════════════════════════════════
    // STORED PROCEDURES SQL SERVER (idénticos a meta)
    // ═══════════════════════════════════════════════════════════════════════

    private function cp_exec_sp(string $sql, array $params, string $conexion = 'sqlsrv'): array
    {
        $stmt = DB::connection($conexion)->getPdo()->prepare('SET NOCOUNT ON;' . $sql);
        foreach (array_values($params) as $idx => $val) {
            $strVal = (string) $val;
            $stmt->bindValue($idx + 1, $strVal, PDO::PARAM_STR);
        }
        $stmt->execute();

        if ($stmt->columnCount() <= 0) {
            return [];
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cp_sp_materia_prima(string $codEmpr, string $codCentro, string $fecIni, string $fecFin, string $proceso): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.HT_MATERIA_PRIMA_KX @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
            [$codEmpr, $codCentro, $fecIni, $fecFin, $proceso]
        );
    }

    public function cp_sp_servicios_cif(string $tipo, string $codEmpr, string $codCentro, string $fecPeriodo, string $proceso, string $fecIni, string $fecFin): array
    {
        return $this->cp_exec_sp(
            'EXEC web.servicio_cif_produccion @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_PERIODO = ?, @PROCESO = ?, @FEC_INI = ?, @FEC_FIN = ?',
            [$tipo, $codEmpr, $codCentro, $fecPeriodo, $proceso, $fecIni, $fecFin]
        );
    }

    public function cp_sp_mano_obra_promedio(string $tipo, string $codEmpr, string $codCentro, string $proceso, string $periodo, string $fecIni, string $fecFin): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.PROMEDIO_MANO_OBRA @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @PROCESO = ?, @PERIODO = ?, @FEC_INI = ?, @FEC_FIN = ?',
            [$tipo, $codEmpr, $codCentro, $proceso, $periodo, $fecIni, $fecFin]
        );
    }

    public function cp_sp_produccion_ptsub_hora(string $tipo, string $codEmpr, string $codCentro, string $fecIni, string $fecFin, string $proceso): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.PRODUCCION_PT_SUB @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @COD_PROCESO = ?',
            [$tipo, $codEmpr, $codCentro, $fecIni, $fecFin, $proceso]
        );
    }

    public function cp_sp_produccion_ptsub(string $codEmpr, string $codCentro, string $fecIni, string $fecFin, string $proceso): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.PRODUCCION_PT_SUB_KX @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
            [$codEmpr, $codCentro, $fecIni, $fecFin, $proceso]
        );
    }

    public function cp_sp_depreciacion_promedio(string $tipo, string $codEmpr, string $codCentro, string $fecIni, string $fecFin, string $proceso): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.PROMEDIO_DEPRECIACION @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
            [$tipo, $codEmpr, $codCentro, $fecIni, $fecFin, $proceso]
        );
    }

    public function cp_sp_porcentaje_energia(string $codEmpr, string $codCentro, string $proceso): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.ObtenerPorcentajeEnergia @COD_EMPR = ?, @COD_CENTRO = ?, @PROCESO = ?',
            [$codEmpr, $codCentro, $proceso]
        );
    }

    public function cp_sp_envase_bobina(string $envBob, string $codEmpr, string $codCentro, string $fecIni, string $fecFin, string $proceso): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.LISTAR_COSTO_ENVASE_PRODUCCION @COD_EMPR = ?, @COD_CENTRO = ?, @PROCESO = ?, @ENV_BOB = ?, @FEC_INI = ?, @FEC_FIN = ?',
            [$codEmpr, $codCentro, $proceso, $envBob, $fecIni, $fecFin]
        );
    }

    public function cp_sp_detalle_produccion(string $codEmpr, string $codCentro, string $fecIni, string $fecFin, string $proceso): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.COSTO_PRODUCCION_DET_MES @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
            [$codEmpr, $codCentro, $fecIni, $fecFin, $proceso]
        );
    }

    public function cp_sp_saldo_inicial(string $tipo, string $codEmpr, string $codCentro, string $fecIni, string $fecFin, string $proceso): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.VC_SALDO_INICIAL @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
            [$tipo, $codEmpr, $codCentro, $fecIni, $fecFin, $proceso]
        );
    }

    public function cp_sp_saldo_final(string $codEmpr, string $codCentro, string $fecFin, string $proceso): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.VC_SALDO_FINAL @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_FIN = ?, @PROCESO = ?',
            [$codEmpr, $codCentro, $fecFin, $proceso]
        );
    }

    public function cp_sp_salida_maquila(string $tipo, string $codEmpr, string $codCentro, string $fecIni, string $fecFin, string $proceso, string $esConsumo = '1'): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.PROCESOS_SALIDA_MAQUILA @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?, @ES_CONSUMO = ?',
            [$tipo, $codEmpr, $codCentro, $fecIni, $fecFin, $proceso, $esConsumo]
        );
    }

    public function cp_sp_venta_maquila(string $codEmpr, string $codCentro, string $fecIni, string $fecFin, string $proceso): array
    {
        return $this->cp_exec_sp(
            'EXEC WEB.VC_VENTAS_KX @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
            [$codEmpr, $codCentro, $fecIni, $fecFin, $proceso]
        );
    }

    public function cp_sp_produccion_pl(string $codEmpr, string $codProceso, string $fecIni, string $fecFin, string $tipo): array
    {
        $idProceso = (strtoupper(trim($codProceso)) === 'PILADO') ? 'PRO0000000000005' : '';
        $conexion  = in_array($tipo, ['LIH', 'VEH'], true) ? 'sqlsrv_h_2019' : 'sqlsrv';

        if ($conexion === 'sqlsrv_h_2019' && !config('database.connections.sqlsrv_h_2019')) {
            throw new \RuntimeException('La conexión histórica sqlsrv_h_2019 (pOSCH2019) no está configurada en SIC.');
        }

        $sp = in_array($tipo, ['LIN', 'LIH'], true)
            ? 'EXEC dbo.dp_produccion_lineal @cod_empr = ?, @fec_inicio = ?, @fec_fin = ?, @cod_proceso = ?'
            : 'EXEC dbo.dp_produccion_vertical @cod_empr = ?, @fec_inicio = ?, @fec_fin = ?, @cod_proceso = ?';

        return $this->cp_exec_sp($sp, [$codEmpr, $fecIni, $fecFin, $idProceso], $conexion);
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 1. HOJA DE TRABAJO — COSTO DE PRODUCCIÓN (HOC)
    // ═══════════════════════════════════════════════════════════════════════

    public function cp_obtener_hoja_trabajo_costo(string $fechaIni, string $fechaFin, string $codEmpr, string $codCentro, string $codProceso, string $tipo = 'HOC'): array
    {
        [$codCentro, $codProceso] = $this->cp_normalizar_centro_proceso($codCentro, $codProceso);

        $fechaIni = date('Y-m-d', strtotime($fechaIni));
        $fechaFin = date('Y-m-d', strtotime($fechaFin));
        $anio     = date('Y', strtotime($fechaIni));
        $mes      = date('m', strtotime($fechaIni));
        $periodo  = $anio . $mes;

        // 1. Materia Prima (filtrando envases/bobinas igual que en meta)
        $matPrimaRaw = $this->cp_sp_materia_prima($codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso);
        $matPrima    = [];
        foreach ($matPrimaRaw as $item) {
            $tipoKx = strtoupper(trim((string) ($item['TIPO_KX'] ?? '')));
            $nomPro = strtoupper(trim((string) ($item['NOM_PRODUCTO'] ?? '')));
            if (in_array($tipoKx, ['ENVASES', 'BOBINAS', 'COMPRAS_ENVASES'], true)) {
                continue;
            }
            if (preg_match('/^(ENVASE|BOBINA|SACO\s+VACIO|BOLSA\s+VACIA)/i', $nomPro)) {
                continue;
            }
            $matPrima[] = $item;
        }

        $energia          = $this->cp_sp_servicios_cif('F', $codEmpr, $codCentro, $fechaIni, 'ENERGIA', $fechaIni, $fechaFin);
        $procesoNormClean = str_replace(' ', '', strtoupper($codProceso));
        $filtroProc       = $this->cp_filtro_proceso_sql($codProceso);
        $sqlProcFiltro    = $filtroProc['sql'];
        $bindingsProc     = $filtroProc['bindings'];

        // 2. Mano de Obra prorrateada desde WEB.COSTO_PRODUCCION_DETALLE (fallback SP)
        $bindingsMO = array_merge([$codEmpr, $codEmpr, $codCentro, $codCentro, $fechaIni, $fechaFin], $bindingsProc);
        $manObraProrrateado = DB::connection('sqlsrv')->select("
            SELECT
                MONTH(t1.fecha) AS NRO_MES,
                COALESCE(NULLIF(t1.servicio, ''), t1.producto_id, 'MANO DE OBRA') AS CARGO,
                SUM(t1.valor) AS IMPORTE
            FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
            INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
            WHERE t1.activo = 1
              AND (t2.COD_EMPR = ? OR ? = '')
              AND (? = '' OR t2.COD_CENTRO = ?)
              AND t1.fecha BETWEEN ? AND ?
              {$sqlProcFiltro}
              AND t1.tipo = 'CP'
              AND t1.tipo_det IN ('MNO', 'MANO_OBRA')
            GROUP BY MONTH(t1.fecha), COALESCE(NULLIF(t1.servicio, ''), t1.producto_id, 'MANO DE OBRA')
        ", $bindingsMO);

        if (!empty($manObraProrrateado)) {
            $manObra = [];
            foreach ($manObraProrrateado as $moR) {
                $nMes      = (int) $moR->NRO_MES;
                $manObra[] = [
                    'PERIODO' => $anio . sprintf('%02d', $nMes),
                    'NRO_MES' => $nMes,
                    'AP_PAT'  => '',
                    'AP_MAT'  => '',
                    'NOMBRE'  => 'PRORRATEO MANO DE OBRA',
                    'PROCESO' => $codProceso,
                    'CARGO'   => trim((string) ($moR->CARGO ?? 'MANO DE OBRA')),
                    'IMPORTE' => (float) ($moR->IMPORTE ?? 0),
                ];
            }
        } else {
            $manObra = $this->cp_sp_mano_obra_promedio('F', $codEmpr, $codCentro, $codProceso, $periodo, $fechaIni, $fechaFin);
        }

        $prdcMesTodosProcesos = $this->cp_sp_produccion_ptsub_hora('M', $codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso);
        $prdcMes              = $this->cp_sp_produccion_ptsub_hora('I', $codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso);
        $depreciacion         = $this->cp_sp_depreciacion_promedio('I', $codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso);

        // 3. Materia Prima recalculada desde WEB.COSTO_PRODUCCION_DETALLE
        $bindingsMPR = array_merge([$codEmpr, $codEmpr, $codCentro, $codCentro, $fechaIni, $fechaFin], $bindingsProc);
        $mprCpdRows  = DB::connection('sqlsrv')->select("
            SELECT
                t1.produccion_id,
                t1.producto_id,
                SUM(t1.can_kg) AS tot_kg,
                SUM(t1.valor) AS tot_val
            FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
            INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
            WHERE t1.activo = 1
              AND (t2.COD_EMPR = ? OR ? = '')
              AND (? = '' OR t2.COD_CENTRO = ?)
              AND t1.fecha BETWEEN ? AND ?
              {$sqlProcFiltro}
              AND t1.tipo = 'CP'
              AND t1.tipo_det = 'MPR'
            GROUP BY t1.produccion_id, t1.producto_id
        ", $bindingsMPR);

        $cpdMprMap = [];
        foreach ($mprCpdRows as $c) {
            $k       = trim((string) $c->produccion_id) . '_' . trim((string) $c->producto_id);
            $totKgC  = (float) ($c->tot_kg ?? 0);
            $totValC = (float) ($c->tot_val ?? 0);
            $cpdMprMap[$k] = [
                'tot_kg'  => $totKgC,
                'tot_val' => $totValC,
                'cu'      => $totKgC > 0 ? ($totValC / $totKgC) : 0.0,
            ];
        }

        // 4. Montos CIF prorrateados desde WEB.COSTO_PRODUCCION_DETALLE
        if ($procesoNormClean === 'COMPACTADO' || $procesoNormClean === 'MEZCLAARTESANAL') {
            $cifProrrateado = DB::connection('sqlsrv')->select("
                SELECT
                    MONTH(t1.fecha) AS NRO_MES,
                    t2.COD_CENTRO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS TXT_NOMBRE_SERVICIO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS COD_SERVICIO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS nombre,
                    t1.tipo_det,
                    SUM(t1.valor) AS CAN_TOTAL_SERV
                FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
                INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
                WHERE t1.activo = 1
                  AND (t2.COD_EMPR = ? OR ? = '')
                  AND (? = '' OR t2.COD_CENTRO = ?)
                  AND t1.fecha BETWEEN ? AND ?
                  AND t1.produccion_id IN (
                    SELECT DISTINCT(COD_PRODUCCION)
                    FROM ALM.REGISTRO_KARDEX (NOLOCK)
                    WHERE FEC_EMISION BETWEEN ? AND ?
                      AND TIPO = 'S'
                      AND OPERACION LIKE '%CONSUMO%' + ?
                      AND COD_EMPR = ?
                      AND COD_CENTRO = ?
                      AND TIPO_KX NOT IN ('ENVASES','BOBINAS','COMPRAS_ENVASES')
                  )
                  AND t1.tipo = 'CP'
                  AND t1.tipo_det IN ('CSV', 'AUX', 'FYE', 'DEP')
                GROUP BY MONTH(t1.fecha), t2.COD_CENTRO, COALESCE(NULLIF(t1.servicio, ''), t1.producto_id), t1.tipo_det
                ORDER BY t1.tipo_det, nombre
            ", [$codEmpr, $codEmpr, $codCentro, $codCentro, $fechaIni, $fechaFin, $fechaIni, $fechaFin, $codProceso, $codEmpr, $codCentro]);
        } else {
            $cifProrrateado = DB::connection('sqlsrv')->select("
                SELECT
                    MONTH(t1.fecha) AS NRO_MES,
                    t2.COD_CENTRO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS TXT_NOMBRE_SERVICIO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS COD_SERVICIO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS nombre,
                    t1.tipo_det,
                    SUM(t1.valor) AS CAN_TOTAL_SERV
                FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
                INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
                WHERE t1.activo = 1
                  AND (t2.COD_EMPR = ? OR ? = '')
                  AND (? = '' OR t2.COD_CENTRO = ?)
                  AND t1.fecha BETWEEN ? AND ?
                  AND (? = '' OR LOWER(t2.TXT_PROCESO_GEN) = LOWER(?) OR LOWER(t2.COD_PROCESO_GEN) = LOWER(?))
                  AND t1.tipo = 'CP'
                  AND t1.tipo_det IN ('CSV', 'AUX', 'FYE', 'DEP')
                GROUP BY MONTH(t1.fecha), t2.COD_CENTRO, COALESCE(NULLIF(t1.servicio, ''), t1.producto_id), t1.tipo_det
                ORDER BY t1.tipo_det, nombre
            ", [$codEmpr, $codEmpr, $codCentro, $codCentro, $fechaIni, $fechaFin, $codProceso, $codProceso, $codProceso]);
        }

        $serviciosCif    = [];
        $matAuxCif       = [];
        $fleEstCif       = [];
        $depreciacionCif = [];

        foreach ($cifProrrateado as $cRow) {
            $rowArr = (array) $cRow;
            if ($rowArr['tipo_det'] === 'CSV') {
                $serviciosCif[] = $rowArr;
            } elseif ($rowArr['tipo_det'] === 'AUX') {
                $matAuxCif[] = $rowArr;
            } elseif ($rowArr['tipo_det'] === 'FYE') {
                $fleEstCif[] = $rowArr;
            } elseif ($rowArr['tipo_det'] === 'DEP') {
                $depreciacionCif[] = $rowArr;
            }
        }

        $porcentajeEnergia = $this->cp_sp_porcentaje_energia($codEmpr, $codCentro, '');
        $envases           = $this->cp_sp_envase_bobina('ENVASES', $codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso);
        $bobinas           = $this->cp_sp_envase_bobina('BOBINAS', $codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso);

        $gProducto       = [];
        $gProductoCV     = [];
        $gPtsub          = [];
        $dEnergia        = [];
        $gEnergiaMes     = [];
        $gManobraMes     = [];
        $gDepreciacionMes = [];
        $gcManobraMes    = [];

        // 5. Descuento Cascarilla en PILADO
        $mesIni                = (int) date('m', strtotime($fechaIni));
        $mesFin                = (int) date('m', strtotime($fechaFin));
        $anioQ                 = (int) date('Y', strtotime($fechaIni));
        $cascarillaMesMap      = [];
        $totalCascarillaGen    = 0.0;

        if ($procesoNormClean === 'PILADO') {
            $cascarillaMesesData = DB::connection('sqlsrv')->select("
                SELECT MONTH(FEC_EMISION) AS MES, ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA
                FROM ALM.REGISTRO_KARDEX (NOLOCK)
                WHERE TIPO_KX = 'CASCARILLA'
                  AND TIPO = 'E'
                  AND YEAR(FEC_EMISION) = ?
                  AND MONTH(FEC_EMISION) BETWEEN ? AND ?
                  AND COD_EMPR = ?
                  AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
                  AND OPERACION IN ('INGRESO PRODUCCION', 'INGRESO DE CASCARILLA PARA COMPACTADO')
                  AND COD_ACTIVO = 1
                GROUP BY MONTH(FEC_EMISION)
            ", [$anioQ, $mesIni, $mesFin, $codEmpr, $codCentro, $codCentro]);

            foreach ($cascarillaMesesData as $cRow) {
                $m   = (int) $cRow->MES;
                $val = (float) $cRow->COSTO_CASCARILLA;
                $cascarillaMesMap[$m] = $val;
                $totalCascarillaGen  += $val;
            }
        }

        $totalKgMpMes = [];
        $totalKgMpGen = 0.0;
        foreach ($matPrima as $item) {
            $nMes = (int) ($item['NRO_MES'] ?? (int) date('m', strtotime($item['FEC_EMISION'] ?? $fechaIni)));
            $kg   = (float) ($item['CAN_PRODUCTO'] ?? 0);
            $totalKgMpMes[$nMes] = ($totalKgMpMes[$nMes] ?? 0.0) + $kg;
            $totalKgMpGen       += $kg;
        }

        foreach ($matPrima as $item) {
            $codPro = (string) ($item['COD_PRODUCTO'] ?? '');
            $codCen = (string) ($item['COD_CENTRO'] ?? '');
            $nMes   = (int) ($item['NRO_MES'] ?? (int) date('m', strtotime($item['FEC_EMISION'] ?? $fechaIni)));
            $kg     = (float) ($item['CAN_PRODUCTO'] ?? 0);

            $opId = trim((string) ($item['COD_PRODUCCION'] ?? ''));
            $kCpd = $opId . '_' . trim($codPro);
            if ($opId !== '' && isset($cpdMprMap[$kCpd]) && $cpdMprMap[$kCpd]['cu'] > 0) {
                $cuItem                   = $cpdMprMap[$kCpd]['cu'];
                $costoRaw                 = $kg * $cuItem;
                $item['CAN_PRECIO_COSTO'] = $cuItem;
                $item['CAN_PRECIO_TOTAL'] = $costoRaw;
            } else {
                $costoRaw = (float) ($item['CAN_PRECIO_TOTAL'] ?? ($kg * (float) ($item['CAN_PRECIO_COSTO'] ?? 0)));
            }

            $cascDesc = 0.0;
            if (($cascarillaMesMap[$nMes] ?? 0) > 0 && ($totalKgMpMes[$nMes] ?? 0) > 0) {
                $cascDesc = ($kg / $totalKgMpMes[$nMes]) * $cascarillaMesMap[$nMes];
            } elseif ($totalCascarillaGen > 0 && $totalKgMpGen > 0) {
                $cascDesc = ($kg / $totalKgMpGen) * $totalCascarillaGen;
            }

            $item['CASCARILLA_DESCUENTO']  = $cascDesc;
            $item['CAN_PRECIO_TOTAL_NETO'] = $costoRaw - $cascDesc;
            $gProducto[$codPro][$codCen][] = $item;
        }

        // 6. Energía desde WEB.COSTO_PRODUCCION_DETALLE (fallback SP + porcentaje)
        $bindingsENE = array_merge([$codEmpr, $codEmpr, $codCentro, $codCentro, $fechaIni, $fechaFin], $bindingsProc);
        $energiaProrrateada = DB::connection('sqlsrv')->select("
            SELECT
                MONTH(t1.fecha) AS NRO_MES,
                SUM(t1.valor) AS IMPORTE
            FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
            INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
            WHERE t1.activo = 1
              AND (t2.COD_EMPR = ? OR ? = '')
              AND (? = '' OR t2.COD_CENTRO = ?)
              AND t1.fecha BETWEEN ? AND ?
              {$sqlProcFiltro}
              AND t1.tipo = 'CP'
              AND t1.tipo_det IN ('ENE', 'ENERGIA')
            GROUP BY MONTH(t1.fecha)
        ", $bindingsENE);

        if (!empty($energiaProrrateada)) {
            foreach ($energiaProrrateada as $eneR) {
                $gEnergiaMes[(int) $eneR->NRO_MES] = (float) ($eneR->IMPORTE ?? 0);
            }

            $bindingsENEDet = array_merge([$codProceso, $codEmpr, $codEmpr, $codCentro, $codCentro, $fechaIni, $fechaFin], $bindingsProc);
            $dEnergiaRows   = DB::connection('sqlsrv')->select("
                SELECT
                    MONTH(t1.fecha) AS NRO_MES,
                    t1.fecha AS FEC_EMISION_DOC,
                    t1.fecha AS FEC_EMISION,
                    '' AS SERIE_DOC,
                    t2.COD_PRODUCCION AS NUMERO_DOC,
                    '' AS RUC_PROVEEDOR,
                    'ENERGÍA ELÉCTRICA' AS PROVEEDOR,
                    COALESCE(NULLIF(t2.TXT_GLOSA, ''), 'ENERGÍA ELÉCTRICA') AS GLOSA_DOC,
                    'ENERGÍA ELÉCTRICA' AS TXT_NOMBRE_SERVICIO,
                    t2.COD_PRODUCCION AS referencia,
                    t1.valor AS CAN_TOTAL_SERV,
                    ? AS PROCESO
                FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
                INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
                WHERE t1.activo = 1
                  AND (t2.COD_EMPR = ? OR ? = '')
                  AND (? = '' OR t2.COD_CENTRO = ?)
                  AND t1.fecha BETWEEN ? AND ?
                  {$sqlProcFiltro}
                  AND t1.tipo = 'CP'
                  AND t1.tipo_det IN ('ENE', 'ENERGIA')
                ORDER BY t1.fecha, t2.COD_PRODUCCION
            ", $bindingsENEDet);

            foreach ($dEnergiaRows as $eneRow) {
                $dEnergia[] = (array) $eneRow;
            }
        } else {
            $porcActual     = 0.0;
            $porcTodo       = 0.0;
            $codProcesoNorm = strtoupper(trim($codProceso));
            foreach ($porcentajeEnergia as $item) {
                if (strtoupper(trim((string) ($item['PROCESO'] ?? ''))) === $codProcesoNorm) {
                    $porcActual += (float) ($item['CAN_PORCENTAJE'] ?? 0);
                }
                $porcTodo += (float) ($item['CAN_PORCENTAJE'] ?? 0);
            }
            $factorEnergia = $porcTodo > 0 ? ($porcActual / $porcTodo) : 1.0;

            foreach ($energia as $item) {
                $nroMes               = (int) ($item['NRO_MES'] ?? 0);
                $gEnergiaMes[$nroMes] = ($gEnergiaMes[$nroMes] ?? 0.0) + (float) ($item['CAN_TOTAL_SERV'] ?? 0);
                $itemD                = $item;
                $itemD['CAN_TOTAL_SERV'] = (float) ($item['CAN_TOTAL_SERV'] ?? 0) * $factorEnergia;
                $dEnergia[]           = $itemD;
            }
            foreach ($gEnergiaMes as $m => $v) {
                $gEnergiaMes[$m] = $v * $factorEnergia;
            }
        }

        // 7. Mano de Obra por mes y cargo
        foreach ($manObra as $item) {
            $nroMes = (int) ($item['NRO_MES'] ?? 0);
            $cargo  = (string) ($item['CARGO'] ?? 'MANO DE OBRA');
            $gManobraMes[$nroMes] = ($gManobraMes[$nroMes] ?? 0.0) + (float) ($item['IMPORTE'] ?? 0);
            $gcManobraMes[$cargo][] = $item;
        }

        // 8. Depreciación
        if (!empty($depreciacionCif)) {
            foreach ($depreciacionCif as $item) {
                $nroMes = (int) ($item['NRO_MES'] ?? 0);
                $gDepreciacionMes[$nroMes] = ($gDepreciacionMes[$nroMes] ?? 0.0) + (float) ($item['CAN_TOTAL_SERV'] ?? 0);
            }

            $bindingsDEPDet = array_merge([$codProceso, $codEmpr, $codEmpr, $codCentro, $codCentro, $fechaIni, $fechaFin], $bindingsProc);
            $depRows        = DB::connection('sqlsrv')->select("
                SELECT
                    'DPR000000000001' AS COD_SERVICIO,
                    'DEPRECIACIÓN DE ACTIVO FIJO' AS TXT_NOMBRE_PRODUCTO,
                    t1.valor AS CAN_TOTAL,
                    t2.COD_CENTRO,
                    t1.fecha AS FEC_SERVICIO,
                    t1.fecha AS FEC_EMISION_DOC,
                    COALESCE(NULLIF(t2.TXT_GLOSA, ''), 'DEPRECIACIÓN DE ACTIVO FIJO') AS REFERENCIA,
                    'SOLES' AS MONEDA,
                    0 AS CAN_TIPO_CAMBIO,
                    t2.COD_PRODUCCION AS DOC,
                    MONTH(t1.fecha) AS NRO_MES,
                    0 AS CAN_PORCENTAJE,
                    ? AS PROCESO
                FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
                INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
                WHERE t1.activo = 1
                  AND (t2.COD_EMPR = ? OR ? = '')
                  AND (? = '' OR t2.COD_CENTRO = ?)
                  AND t1.fecha BETWEEN ? AND ?
                  {$sqlProcFiltro}
                  AND t1.tipo = 'CP'
                  AND t1.tipo_det = 'DEP'
                ORDER BY t1.fecha, t2.COD_PRODUCCION
            ", $bindingsDEPDet);

            $depreciacion = [];
            foreach ($depRows as $depRow) {
                $depreciacion[] = (array) $depRow;
            }
        } else {
            foreach ($depreciacion as $item) {
                $nroMes = (int) ($item['NRO_MES'] ?? 0);
                $gDepreciacionMes[$nroMes] = ($gDepreciacionMes[$nroMes] ?? 0.0) + (float) ($item['CAN_TOTAL'] ?? 0);
            }
        }

        // 9. Agrupar CIF (Servicios + Envases + Bobinas + MatAux + Flete/Estiba)
        foreach ($serviciosCif as $item) {
            $item['SERIE_DOC']       = $item['SERIE_DOC'] ?? '';
            $item['NUMERO_DOC']      = $item['NUMERO_DOC'] ?? ($item['NRO_DOCUMENTO'] ?? '');
            $item['RUC_PROVEEDOR']   = $item['RUC_PROVEEDOR'] ?? ($item['COD_EMPRESA_PROVEEDOR'] ?? '');
            $item['PROVEEDOR']       = $item['PROVEEDOR'] ?? ($item['TXT_EMPRESA_PROVEEDOR'] ?? '');
            $item['FEC_EMISION_DOC'] = $item['FEC_EMISION_DOC'] ?? ($item['FEC_EMISION'] ?? '');
            $item['GLOSA_DOC']       = $item['GLOSA_DOC'] ?? ($item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? ''));

            $codPro = (string) ($item['COD_SERVICIO'] ?? ($item['TXT_NOMBRE_SERVICIO'] ?? 'SERVICIO'));
            $codCen = (string) ($item['COD_CENTRO'] ?? '');
            $gProductoCV[$codPro][$codCen][] = $item;
        }

        foreach ($envases as $item) {
            $item['SERIE_DOC']       = $item['SERIE_DOC'] ?? '';
            $item['NUMERO_DOC']      = $item['NUMERO_DOC'] ?? ($item['NRO_DOCUMENTO'] ?? '');
            $item['RUC_PROVEEDOR']   = $item['RUC_PROVEEDOR'] ?? ($item['COD_EMPRESA_PROVEEDOR'] ?? '');
            $item['PROVEEDOR']       = $item['PROVEEDOR'] ?? ($item['TXT_EMPRESA_PROVEEDOR'] ?? '');
            $item['FEC_EMISION_DOC'] = $item['FEC_EMISION_DOC'] ?? ($item['FEC_EMISION'] ?? '');
            $item['GLOSA_DOC']       = $item['GLOSA_DOC'] ?? 'ENVASES';

            $codPro = (string) ($item['TIPO_KX'] ?? 'ENVASES');
            $codCen = (string) ($item['COD_CENTRO'] ?? '');
            $gProductoCV[$codPro][$codCen][] = $item;
        }

        foreach ($bobinas as $item) {
            $item['SERIE_DOC']       = $item['SERIE_DOC'] ?? '';
            $item['NUMERO_DOC']      = $item['NUMERO_DOC'] ?? ($item['NRO_DOCUMENTO'] ?? '');
            $item['RUC_PROVEEDOR']   = $item['RUC_PROVEEDOR'] ?? ($item['COD_EMPRESA_PROVEEDOR'] ?? '');
            $item['PROVEEDOR']       = $item['PROVEEDOR'] ?? ($item['TXT_EMPRESA_PROVEEDOR'] ?? '');
            $item['FEC_EMISION_DOC'] = $item['FEC_EMISION_DOC'] ?? ($item['FEC_EMISION'] ?? '');
            $item['GLOSA_DOC']       = $item['GLOSA_DOC'] ?? 'BOBINAS';

            $codPro = (string) ($item['TIPO_KX'] ?? 'BOBINAS');
            $codCen = (string) ($item['COD_CENTRO'] ?? '');
            $gProductoCV[$codPro][$codCen][] = $item;
        }

        foreach ($matAuxCif as $item) {
            $codPro = (string) ($item['COD_SERVICIO'] ?? ($item['TXT_NOMBRE_SERVICIO'] ?? 'MATERIALES AUXILIARES'));
            $codCen = (string) ($item['COD_CENTRO'] ?? '');
            $gProductoCV[$codPro][$codCen][] = $item;
        }

        foreach ($fleEstCif as $item) {
            $codPro = (string) ($item['COD_SERVICIO'] ?? ($item['TXT_NOMBRE_SERVICIO'] ?? 'FLETE Y ESTIBA'));
            $codCen = (string) ($item['COD_CENTRO'] ?? '');
            $gProductoCV[$codPro][$codCen][] = $item;
        }

        $dataPT = $this->cp_sp_produccion_ptsub($codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso);
        foreach ($dataPT as $item) {
            $gPtsub[$item['COD_PRODUCTO']][$item['COD_CENTRO']][] = $item;
        }

        // 10. Consolidación mensual (1..12)
        $energiaMes       = [];
        $manobraMes       = [];
        $manobracargoMes  = [];
        $depreciacionMes  = [];

        for ($i = 1; $i <= 12; $i++) {
            $energiaMes[$i]      = $gEnergiaMes[$i] ?? 0.0;
            $manobraMes[$i]      = $gManobraMes[$i] ?? 0.0;
            $depreciacionMes[$i] = $gDepreciacionMes[$i] ?? 0.0;
            $manobracargoMes[$i] = [];

            foreach ($gcManobraMes as $cargo => $items) {
                $totalCargo = 0.0;
                foreach ($items as $it) {
                    if ((int) ($it['NRO_MES'] ?? 0) === $i) {
                        $totalCargo += (float) ($it['IMPORTE'] ?? 0);
                    }
                }
                $manobracargoMes[$i][$cargo] = $totalCargo;
            }
        }

        $sumaTotalPorMes = [];
        $mpInd           = [];
        $mpUni           = [];
        $mpPt            = [];

        foreach ($gProducto as $item) {
            foreach ($item as $centros) {
                foreach ($centros as $det) {
                    $nombre      = (string) ($det['NOM_PRODUCTO'] ?? '');
                    $precioTotal = (float) ($det['CAN_PRECIO_TOTAL'] ?? 0);
                    $nroMes      = (int) ($det['NRO_MES'] ?? 0);

                    $sumaTotalPorMes[$nroMes] = ($sumaTotalPorMes[$nroMes] ?? 0.0) + $precioTotal;

                    $tipoKx = trim((string) ($det['TIPO_KX'] ?? ''));
                    if ($tipoKx === 'CASCARA') {
                        $mpInd[$nombre][$nroMes] = ($mpInd[$nombre][$nroMes] ?? 0.0) + $precioTotal;
                    } elseif ($tipoKx === 'CASCARA_UNION' || stripos($nombre, 'ARROZ CASCARA VALOR') !== false) {
                        $mpUni[$nombre][$nroMes] = ($mpUni[$nombre][$nroMes] ?? 0.0) + $precioTotal;
                    } else {
                        $mpPt[$nombre][$nroMes] = ($mpPt[$nombre][$nroMes] ?? 0.0) + $precioTotal;
                    }
                }
            }
        }

        // Aplicar descuento cascarilla en PILADO en la matriz MP
        if ($procesoNormClean === 'PILADO' && !empty($cascarillaMesMap)) {
            $nombreCasc = 'Consumo Cascarilla (Descuento)';
            foreach ($cascarillaMesMap as $nroMes => $costoCasc) {
                if ($costoCasc > 0) {
                    $mpPt[$nombreCasc][$nroMes] = -$costoCasc;
                    $sumaTotalPorMes[$nroMes]   = ($sumaTotalPorMes[$nroMes] ?? 0.0) - $costoCasc;
                }
            }
        }

        $sumaProductoMesCV = [];
        $sumaTotalPorMesCV = [];

        foreach ($gProductoCV as $item) {
            foreach ($item as $centros) {
                foreach ($centros as $det) {
                    $nombre = mb_strtoupper((string) ($det['TXT_NOMBRE_SERVICIO'] ?? ''), 'UTF-8');
                    if (trim($nombre) === '') {
                        continue;
                    }
                    $precioTotal = (float) ($det['CAN_TOTAL_SERV'] ?? 0);
                    $nroMes      = (int) ($det['NRO_MES'] ?? 0);

                    $sumaProductoMesCV[$nombre][$nroMes] = ($sumaProductoMesCV[$nombre][$nroMes] ?? 0.0) + $precioTotal;
                    $sumaTotalPorMesCV[$nroMes]          = ($sumaTotalPorMesCV[$nroMes] ?? 0.0) + $precioTotal;
                }
            }
        }

        for ($i = 1; $i <= 12; $i++) {
            $montoEne = $energiaMes[$i] ?? 0.0;
            if ($montoEne != 0.0) {
                $sumaTotalPorMesCV[$i]                                 = ($sumaTotalPorMesCV[$i] ?? 0.0) + $montoEne;
                $sumaProductoMesCV['SERVICIO DE ELECTRICIDAD'][$i]     = ($sumaProductoMesCV['SERVICIO DE ELECTRICIDAD'][$i] ?? 0.0) + $montoEne;
            }
            $montoDep = $depreciacionMes[$i] ?? 0.0;
            if ($montoDep != 0.0) {
                $sumaTotalPorMesCV[$i]                        = ($sumaTotalPorMesCV[$i] ?? 0.0) + $montoDep;
                $sumaProductoMesCV['DEPRECIACIÓN'][$i]        = ($sumaProductoMesCV['DEPRECIACIÓN'][$i] ?? 0.0) + $montoDep;
            }
        }

        $sumaTotalPorMesGeneral = [];
        for ($i = 1; $i <= 12; $i++) {
            $sumaTotalPorMesGeneral[$i] = ($sumaTotalPorMesCV[$i] ?? 0.0)
                + ($manobraMes[$i] ?? 0.0)
                + ($sumaTotalPorMes[$i] ?? 0.0);
        }

        // 11. Filas listas para Tabulator (idénticas a hojaCostoProduccion.blade.php de meta)
        $filasResumen = $this->cp_construir_filas_resumen_hoc(
            $mpInd,
            $mpUni,
            $mpPt,
            $sumaTotalPorMes,
            $manobracargoMes,
            $sumaProductoMesCV,
            $sumaTotalPorMesCV,
            $sumaTotalPorMesGeneral,
            $codProceso
        );

        // 12. Hojas planas para exportación .xlsx real (ExcelJS 4 hojas exactas de meta)
        $excelMP = $this->cp_aplanar_excel_mp($gProducto);
        $excelMO = $this->cp_aplanar_excel_mo($manObra);
        $excelCI = $this->cp_aplanar_excel_ci($gProductoCV, $dEnergia, $depreciacion);

        return [
            'g_producto'             => $gProducto,
            'g_productoCV'           => $gProductoCV,
            'g_ptsub'                => $gPtsub,
            'data_PT'                => $dataPT,
            'd_energia'              => $dEnergia,
            'man_obra'               => $manObra,
            'depreciacion'           => $depreciacion,
            'manobra_mes'            => $manobraMes,
            'manobracargo_mes'       => $manobracargoMes,
            'mp_ind'                 => $mpInd,
            'mp_uni'                 => $mpUni,
            'mp_pt'                  => $mpPt,
            'sumaTotalPorMes'        => $sumaTotalPorMes,
            'sumaProductoMesCV'      => $sumaProductoMesCV,
            'sumaTotalPorMesCV'      => $sumaTotalPorMesCV,
            'sumaTotalPorMesGeneral' => $sumaTotalPorMesGeneral,
            'codProceso'             => $codProceso,
            'filas_resumen'          => $filasResumen,
            'excel_mp'               => $excelMP,
            'excel_mo'               => $excelMO,
            'excel_ci'               => $excelCI,
        ];
    }

    private function cp_fila_meses(string $concepto, string $tipoFila, array $valoresMes = []): array
    {
        $row   = ['concepto' => $concepto, '_tipo' => $tipoFila];
        $total = 0.0;
        for ($i = 1; $i <= 12; $i++) {
            $v           = round((float) ($valoresMes[$i] ?? 0.0), 2);
            $row['m' . $i] = ($tipoFila === 'seccion' || $tipoFila === 'subseccion') ? null : $v;
            $total      += $v;
        }
        $row['total'] = ($tipoFila === 'seccion' || $tipoFila === 'subseccion') ? null : round($total, 2);
        return $row;
    }

    private function cp_construir_filas_resumen_hoc(
        array $mpInd,
        array $mpUni,
        array $mpPt,
        array $sumaTotalPorMes,
        array $manobracargoMes,
        array $sumaProductoMesCV,
        array $sumaTotalPorMesCV,
        array $sumaTotalPorMesGeneral,
        string $codProceso
    ): array {
        $filas    = [];
        $esPilado = str_replace(' ', '', strtoupper($codProceso)) === 'PILADO';

        // MATERIA PRIMA
        $filas[] = $this->cp_fila_meses('MATERIA PRIMA', 'seccion');
        $filas[] = $this->cp_fila_meses('Variedad Individuales:', 'subseccion');
        foreach ($mpInd as $nombre => $meses) {
            $filas[] = $this->cp_fila_meses($nombre, 'item', $meses);
        }

        $filas[] = $this->cp_fila_meses('Variedad Unión:', 'subseccion');
        foreach ($mpUni as $nombre => $meses) {
            $filas[] = $this->cp_fila_meses($nombre, 'item', $meses);
        }

        $filas[] = $this->cp_fila_meses('Pt y Sub Pt:', 'subseccion');
        foreach ($mpPt as $nombre => $meses) {
            $isCasc  = $esPilado && str_contains(strtoupper($nombre), 'CASCARILLA');
            $filas[] = $this->cp_fila_meses($nombre, $isCasc ? 'descuento' : 'item', $meses);
        }
        $filas[] = $this->cp_fila_meses('TOTAL MATERIA PRIMA:', 'subtotal', $sumaTotalPorMes);

        // MANO DE OBRA
        $filas[]      = $this->cp_fila_meses('MANO DE OBRA', 'seccion');
        $cargosUnicos = [];
        for ($m = 1; $m <= 12; $m++) {
            foreach (($manobracargoMes[$m] ?? []) as $cargo => $monto) {
                $cargosUnicos[$cargo][$m] = $monto;
            }
        }
        foreach ($cargosUnicos as $cargo => $meses) {
            $filas[] = $this->cp_fila_meses($cargo, 'item', $meses);
        }
        $totMoMes = [];
        for ($m = 1; $m <= 12; $m++) {
            $totMoMes[$m] = array_sum($manobracargoMes[$m] ?? []);
        }
        $filas[] = $this->cp_fila_meses('TOTAL MANO DE OBRA:', 'subtotal', $totMoMes);

        // CIF
        $filas[] = $this->cp_fila_meses('COSTOS INDIRECTOS DE FABRICACIÓN', 'seccion');
        foreach ($sumaProductoMesCV as $nombre => $meses) {
            $filas[] = $this->cp_fila_meses($nombre, 'item', $meses);
        }
        $filas[] = $this->cp_fila_meses('TOTAL CIF:', 'subtotal', $sumaTotalPorMesCV);

        // TOTAL GENERAL
        $filas[] = $this->cp_fila_meses('TOTAL GENERAL:', 'total_general', $sumaTotalPorMesGeneral);

        return $filas;
    }

    private function cp_aplanar_excel_mp(array $gProducto): array
    {
        $rows = [];
        foreach ($gProducto as $centros) {
            foreach ($centros as $det) {
                foreach ($det as $item) {
                    $kg        = (float) ($item['CAN_PRODUCTO'] ?? 0);
                    $costoRaw  = (float) ($item['CAN_PRECIO_TOTAL'] ?? 0);
                    $cascDesc  = (float) ($item['CASCARILLA_DESCUENTO'] ?? 0);
                    $costoNeto = isset($item['CAN_PRECIO_TOTAL_NETO']) ? (float) $item['CAN_PRECIO_TOTAL_NETO'] : ($costoRaw - $cascDesc);

                    $rows[] = [
                        'TIPO_KX'            => $item['TIPO_KX'] ?? '',
                        'MES'                => $item['MES'] ?? '',
                        'FEC_EMISION'        => $item['FEC_EMISION'] ?? '',
                        'NRO_PROCESO'        => $item['NRO_PROCESO'] ?? '',
                        'OPERACION'          => $item['OPERACION'] ?? '',
                        'NOM_PRODUCTO'       => $item['NOM_PRODUCTO'] ?? '',
                        'NOM_CENTRO'         => $item['NOM_CENTRO'] ?? '',
                        'COD_LOTE'           => $item['COD_LOTE'] ?? '',
                        'NOM_ALMACEN'        => $item['NOM_ALMACEN'] ?? '',
                        'FEC_USUARIO_CREADO' => $item['FEC_USUARIO_CREADO'] ?? '',
                        'KG'                 => round($kg, 4),
                        'COSTO'              => round((float) ($item['CAN_PRECIO_COSTO'] ?? 0), 4),
                        'CASCARILLA'         => round($cascDesc, 4),
                        'COSTO_TOTAL'        => round($costoNeto, 4),
                    ];
                }
            }
        }
        return $rows;
    }

    private function cp_aplanar_excel_mo(array $manObra): array
    {
        $rows = [];
        foreach ($manObra as $item) {
            $rows[] = [
                'PERIODO'      => $item['PERIODO'] ?? '',
                'MES'          => $item['NRO_MES'] ?? '',
                'TRABAJADOR'   => trim(($item['AP_PAT'] ?? '') . ' ' . ($item['AP_MAT'] ?? '') . ' ' . ($item['NOMBRE'] ?? '')),
                'AREA'         => $item['PROCESO'] ?? '',
                'CARGO'        => $item['CARGO'] ?? '',
                'SUELDO_TOTAL' => round((float) ($item['IMPORTE'] ?? 0), 4),
            ];
        }
        return $rows;
    }

    private function cp_aplanar_excel_ci(array $gProductoCV, array $dEnergia, array $depreciacion): array
    {
        $aMeses = $this->cp_meses_mayus();
        $rows   = [];

        foreach ($gProductoCV as $centros) {
            foreach ($centros as $det) {
                foreach ($det as $item) {
                    $valCv  = (float) ($item['CAN_TOTAL_SERV'] ?? ($item['saldo'] ?? ($item['CAN_TOTAL'] ?? 0)));
                    $nroM   = (int) ($item['NRO_MES'] ?? ($item['mes'] ?? 0));
                    $nomM   = $aMeses[$nroM] ?? (string) ($item['NRO_MES'] ?? ($item['mes'] ?? ''));

                    $nomProd   = (string) ($item['NOM_PRODUCTO'] ?? '');
                    $glosa     = (string) ($item['GLOSA_DOC'] ?? ($item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? '')));
                    $codProdOr = !empty($item['COD_PRODUCCION']) ? (' (Orden: ' . $item['COD_PRODUCCION'] . ')') : '';

                    if ($nomProd !== '') {
                        $glosaExtra    = ($glosa !== '' && $glosa !== $nomProd && !in_array($glosa, ['ENVASES', 'BOBINAS', 'MATERIALES AUXILIARES'], true)) ? (' - ' . $glosa) : '';
                        $conceptoFinal = $nomProd . $codProdOr . $glosaExtra;
                    } else {
                        $txtServ       = (string) ($item['TXT_NOMBRE_SERVICIO'] ?? '');
                        $conceptoFinal = ($txtServ !== '' && $glosa !== '' && $glosa !== $txtServ) ? ($txtServ . ' - ' . $glosa) : $glosa;
                    }

                    $cantProd = (float) ($item['CAN_PRODUCTO'] ?? 0);
                    $costoU   = (float) ($item['CAN_PRECIO_COSTO'] ?? ($item['CAN_COSTO'] ?? ($item['CAN_PRECIO_UNITARIO'] ?? 0)));
                    if ($costoU == 0.0 && $cantProd > 0 && $valCv > 0) {
                        $costoU = $valCv / $cantProd;
                    }
                    if ($cantProd > 0) {
                        $refFinal = 'Cant: ' . number_format($cantProd, 2, '.', '') . ' | P.U: S/ ' . number_format($costoU, 4, '.', '');
                    } else {
                        $refFinal = !empty($item['referencia']) ? $item['referencia'] : (!empty($item['cod_tabla']) ? $item['cod_tabla'] : ($item['COD_PRODUCCION'] ?? ''));
                    }

                    $fecRaw = $item['FEC_EMISION_DOC'] ?? ($item['FEC_EMISION'] ?? ($item['FEC_MOV'] ?? ''));
                    $rows[] = [
                        'PROCESO'       => !empty($item['PROCESO']) ? $item['PROCESO'] : (!empty($item['proceso']) ? $item['proceso'] : (!empty($item['PROCESO_ORD']) ? $item['PROCESO_ORD'] : 'MATERIALES AUXILIARES')),
                        'MES'           => $nomM,
                        'FECHA_EMISION' => !empty($fecRaw) ? date('d-m-Y', strtotime($fecRaw)) : '',
                        'SERIE'         => $item['SERIE_DOC'] ?? '',
                        'NUMERO_COMP'   => $item['NUMERO_DOC'] ?? ($item['NRO_DOCUMENTO'] ?? ''),
                        'RUC_PROVEEDOR' => $item['RUC_PROVEEDOR'] ?? ($item['COD_EMPRESA_PROVEEDOR'] ?? ''),
                        'PROVEEDOR'     => $item['PROVEEDOR'] ?? ($item['TXT_EMPRESA_PROVEEDOR'] ?? ''),
                        'CONCEPTO'      => $conceptoFinal,
                        'REFERENCIA'    => $refFinal,
                        'MONTO_TOTAL'   => round($valCv, 4),
                    ];
                }
            }
        }

        foreach ($dEnergia as $item) {
            $valEn  = (float) ($item['CAN_TOTAL_SERV'] ?? 0);
            $nroM   = (int) ($item['NRO_MES'] ?? 0);
            $fecRaw = $item['FEC_EMISION_DOC'] ?? ($item['FEC_EMISION'] ?? '');
            $rows[] = [
                'PROCESO'       => $item['PROCESO'] ?? 'ENERGIA',
                'MES'           => $aMeses[$nroM] ?? (string) $nroM,
                'FECHA_EMISION' => !empty($fecRaw) ? date('d-m-Y', strtotime($fecRaw)) : '',
                'SERIE'         => $item['SERIE_DOC'] ?? '',
                'NUMERO_COMP'   => $item['NUMERO_DOC'] ?? '',
                'RUC_PROVEEDOR' => $item['RUC_PROVEEDOR'] ?? '',
                'PROVEEDOR'     => $item['PROVEEDOR'] ?? '',
                'CONCEPTO'      => $item['GLOSA_DOC'] ?? ($item['TXT_NOMBRE_SERVICIO'] ?? 'ENERGÍA ELÉCTRICA'),
                'REFERENCIA'    => $item['referencia'] ?? ($item['cod_tabla'] ?? ''),
                'MONTO_TOTAL'   => round($valEn, 4),
            ];
        }

        foreach ($depreciacion as $item) {
            $valDe  = (float) ($item['CAN_TOTAL'] ?? 0);
            $nroM   = (int) ($item['NRO_MES'] ?? 0);
            $fecRaw = $item['FEC_EMISION_DOC'] ?? ($item['FEC_SERVICIO'] ?? ($item['FEC_EMISION'] ?? ''));
            $rows[] = [
                'PROCESO'       => $item['PROCESO'] ?? 'DEPRECIACIÓN',
                'MES'           => $aMeses[$nroM] ?? (string) $nroM,
                'FECHA_EMISION' => !empty($fecRaw) ? date('d-m-Y', strtotime($fecRaw)) : '',
                'SERIE'         => $item['COD_SERVICIO'] ?? '',
                'NUMERO_COMP'   => $item['DOC'] ?? '',
                'RUC_PROVEEDOR' => '',
                'PROVEEDOR'     => '',
                'CONCEPTO'      => !empty($item['REFERENCIA']) ? $item['REFERENCIA'] : ($item['TXT_NOMBRE_PRODUCTO'] ?? 'DEPRECIACIÓN DE ACTIVO FIJO'),
                'REFERENCIA'    => $item['DOC'] ?? ($item['referencia'] ?? ''),
                'MONTO_TOTAL'   => round($valDe, 4),
            ];
        }

        return $rows;
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 2. VALIDACIÓN DE KARDEX (VAL)
    // ═══════════════════════════════════════════════════════════════════════

    public function cp_obtener_validacion(string $fechaIni, string $fechaFin, string $codEmpr, string $codCentro, string $proceso): array
    {
        [$codCentro, $proceso] = $this->cp_normalizar_centro_proceso($codCentro, $proceso);

        $fechaIni = date('Y-m-d', strtotime($fechaIni));
        $fechaFin = date('Y-m-d', strtotime($fechaFin));

        $dSaldoInicial = $this->cp_sp_saldo_inicial('S', $codEmpr, $codCentro, $fechaIni, $fechaFin, $proceso);
        $dProducido    = $this->cp_sp_produccion_ptsub($codEmpr, $codCentro, $fechaIni, $fechaFin, $proceso);

        $dIngresoTransfRaw = DB::connection('sqlsrv')->select("
            SELECT
                t1.COD_PRODUCTO,
                MONTH(FEC_EMISION) AS NRO_MES,
                COD_CENTRO,
                SUM(CASE WHEN COD_LOTE LIKE '%_SRV%' THEN 1.0 ELSE CAN_PRODUCTO END * CAN_PRECIO_COSTO) AS CAN_PRECIO_TOTAL,
                SUM(CAN_PRODUCTO) AS CAN_KG,
                t2.NOM_PRODUCTO
            FROM ALM.REGISTRO_KARDEX (NOLOCK) t1
            INNER JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE TIPO_KX = ?
              AND TIPO = 'E'
              AND OPERACION LIKE '%TRANSFERENCIA LOCAL%'
              AND FEC_EMISION BETWEEN ? AND ?
              AND t1.COD_EMPR = ?
              AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
              AND COD_ACTIVO = 1
            GROUP BY t1.COD_PRODUCTO, MONTH(FEC_EMISION), COD_CENTRO, t2.NOM_PRODUCTO
        ", [$proceso, $fechaIni, $fechaFin, $codEmpr, $codCentro, $codCentro]);

        $dIngresoTransferenciaLocal = array_map(fn ($r) => (array) $r, $dIngresoTransfRaw);

        $dOtrosIngresosRaw = DB::connection('sqlsrv')->select("
            SELECT
                t1.COD_PRODUCTO,
                MONTH(FEC_EMISION) AS NRO_MES,
                COD_CENTRO,
                SUM(CASE WHEN COD_LOTE LIKE '%_SRV%' THEN 1.0 ELSE CAN_PRODUCTO END * CAN_PRECIO_COSTO) AS CAN_PRECIO_TOTAL,
                SUM(CAN_PRODUCTO) AS CAN_KG,
                t2.NOM_PRODUCTO
            FROM ALM.REGISTRO_KARDEX (NOLOCK) t1
            INNER JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE TIPO_KX = ?
              AND TIPO = 'E'
              AND OPERACION NOT LIKE '%TRANSFERENCIA LOCAL%'
              AND FEC_EMISION BETWEEN ? AND ?
              AND t1.COD_EMPR = ?
              AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
              AND COD_ACTIVO = 1
            GROUP BY t1.COD_PRODUCTO, MONTH(FEC_EMISION), COD_CENTRO, t2.NOM_PRODUCTO
        ", [$proceso, $fechaIni, $fechaFin, $codEmpr, $codCentro, $codCentro]);

        $dOtrosIngresos = array_map(fn ($r) => (array) $r, $dOtrosIngresosRaw);

        // Restar Producido de OtrosIngresos (misma lógica exacta de meta)
        foreach ($dOtrosIngresos as $key => &$oi) {
            foreach ($dProducido as $prod) {
                if (
                    $oi['COD_PRODUCTO'] == $prod['COD_PRODUCTO']
                    && $oi['COD_CENTRO'] == $prod['COD_CENTRO']
                    && $oi['NRO_MES'] == $prod['NRO_MES']
                ) {
                    $oi['CAN_PRECIO_TOTAL'] = round((float) $oi['CAN_PRECIO_TOTAL'] - (float) $prod['CAN_PRECIO_TOTAL'], 2);
                    $prodKg                 = (float) ($prod['CAN_PRODUCTO'] ?? ($prod['CAN_KG'] ?? 0));
                    $oi['CAN_KG']           = round((float) $oi['CAN_KG'] - $prodKg, 4);
                }
            }
            if (
                (abs((float) $oi['CAN_PRECIO_TOTAL']) <= 0.01 && abs((float) $oi['CAN_KG']) < 0.01)
                || (abs((float) $oi['CAN_KG']) < 0.0001 && abs((float) $oi['CAN_PRECIO_TOTAL']) <= 0.05)
            ) {
                unset($dOtrosIngresos[$key]);
            }
        }
        unset($oi);
        $dOtrosIngresos = array_values($dOtrosIngresos);

        // Determinar centros activos a consultar
        $centrosAConsultar = [];
        if ($codCentro === '') {
            $activos = [];
            foreach ($dProducido as $item) {
                if (!empty($item['COD_CENTRO'])) {
                    $activos[$item['COD_CENTRO']] = true;
                }
            }
            foreach ($dOtrosIngresos as $item) {
                if (!empty($item['COD_CENTRO'])) {
                    $activos[$item['COD_CENTRO']] = true;
                }
            }
            $centrosAConsultar = array_keys($activos);
        } else {
            $centrosAConsultar = [$codCentro];
        }

        $dVendido        = [];
        $dSalidaMaquila  = [];
        $dSaldoFinal     = [];

        foreach ($centrosAConsultar as $cen) {
            if ($cen === '') {
                continue;
            }
            $dVendido       = array_merge($dVendido, $this->cp_sp_venta_maquila($codEmpr, $cen, $fechaIni, $fechaFin, $proceso));
            $dSalidaMaquila = array_merge($dSalidaMaquila, $this->cp_sp_salida_maquila('S', $codEmpr, $cen, $fechaIni, $fechaFin, $proceso, '1'));
            $dSaldoFinal    = array_merge($dSaldoFinal, $this->cp_sp_saldo_final($codEmpr, $cen, $fechaFin, $proceso));
        }

        // Lista única de productos ordenada alfabéticamente
        $productosUnicos = [];
        foreach (array_merge($dSaldoInicial, $dProducido, $dOtrosIngresos) as $item) {
            $codPro = (string) ($item['COD_PRODUCTO'] ?? '');
            if ($codPro !== '' && !isset($productosUnicos[$codPro])) {
                $productosUnicos[$codPro] = [
                    'COD_PRODUCTO' => $codPro,
                    'NOM_PRODUCTO' => (string) ($item['NOM_PRODUCTO'] ?? ''),
                ];
            }
        }
        $lsProductos = array_values($productosUnicos);
        usort($lsProductos, fn ($a, $b) => strcmp($a['NOM_PRODUCTO'], $b['NOM_PRODUCTO']));

        $maxMes = (int) date('n', strtotime($fechaFin));

        // ── Construcción de matrices numéricas por producto y mes ──
        $iniMap = [];
        foreach ($dSaldoInicial as $it) {
            $p = $it['COD_PRODUCTO'];
            $iniMap[$p]['kg']    = ($iniMap[$p]['kg'] ?? 0.0) + (float) ($it['CAN_KG'] ?? 0);
            $iniMap[$p]['saldo'] = ($iniMap[$p]['saldo'] ?? 0.0) + (float) ($it['CAN_SALDO'] ?? 0);
        }

        $prodMap = [];
        foreach ($dProducido as $it) {
            $p = $it['COD_PRODUCTO'];
            $m = (int) $it['NRO_MES'];
            $prodMap[$p][$m]['kg']    = ($prodMap[$p][$m]['kg'] ?? 0.0) + (float) ($it['CAN_KG'] ?? 0);
            $prodMap[$p][$m]['costo'] = ($prodMap[$p][$m]['costo'] ?? 0.0) + (float) ($it['CAN_PRECIO_TOTAL'] ?? 0);
        }

        $ingTransfMap = [];
        foreach ($dIngresoTransferenciaLocal as $it) {
            $p = $it['COD_PRODUCTO'];
            $m = (int) $it['NRO_MES'];
            $ingTransfMap[$p][$m]['kg']    = ($ingTransfMap[$p][$m]['kg'] ?? 0.0) + (float) ($it['CAN_KG'] ?? 0);
            $ingTransfMap[$p][$m]['costo'] = ($ingTransfMap[$p][$m]['costo'] ?? 0.0) + (float) ($it['CAN_PRECIO_TOTAL'] ?? 0);
        }

        $otrosIngMap = [];
        foreach ($dOtrosIngresos as $it) {
            $p = $it['COD_PRODUCTO'];
            $m = (int) $it['NRO_MES'];
            $otrosIngMap[$p][$m]['kg']    = ($otrosIngMap[$p][$m]['kg'] ?? 0.0) + (float) ($it['CAN_KG'] ?? 0);
            $otrosIngMap[$p][$m]['costo'] = ($otrosIngMap[$p][$m]['costo'] ?? 0.0) + (float) ($it['CAN_PRECIO_TOTAL'] ?? 0);
        }

        $vendidoMap = [];
        foreach ($dVendido as $it) {
            $p = $it['COD_PRODUCTO'];
            $m = (int) $it['NRO_MES'];
            $vendidoMap[$p][$m]['kg']    = ($vendidoMap[$p][$m]['kg'] ?? 0.0) + (float) ($it['CAN_PRODUCTO'] ?? 0);
            $vendidoMap[$p][$m]['costo'] = ($vendidoMap[$p][$m]['costo'] ?? 0.0) + (float) ($it['CAN_PRECIO_TOTAL'] ?? 0);
        }

        $salidaProcMap  = [];
        $salidaTotalMap = [];
        foreach ($dSalidaMaquila as $it) {
            $proc = (string) ($it['PROCESO_SALIDA'] ?? '');
            $p    = $it['COD_PRODUCTO'];
            $m    = (int) $it['NRO_MES'];
            $c    = (float) ($it['CAN_PRECIO_TOTAL'] ?? 0);
            $salidaProcMap[$proc][$p][$m] = ($salidaProcMap[$proc][$p][$m] ?? 0.0) + $c;
            $salidaTotalMap[$p][$m]       = ($salidaTotalMap[$p][$m] ?? 0.0) + $c;
        }

        $sfMap = [];
        foreach ($dSaldoFinal as $it) {
            $p = $it['COD_PRODUCTO'];
            $m = (int) $it['NRO_MES'];
            $sfMap[$p][$m]['kg']    = ($sfMap[$p][$m]['kg'] ?? 0.0) + (float) ($it['CAN_KG'] ?? 0);
            $sfMap[$p][$m]['costo'] = ($sfMap[$p][$m]['costo'] ?? 0.0) + (float) ($it['CAN_SALDO'] ?? 0);
        }

        // Construir filas estructuradas para Tabulator (idénticas a validacionCostoProduccionAjax.blade.php)
        $tablas = [
            'inventario_inicial'    => [],
            'produccion'            => [],
            'ingreso_transferencia' => [],
            'otros_ingresos'        => [],
            'vendidos'              => [],
            'salidas_maquila'       => [],
            'inventario_final'      => [],
            'validacion_kardex'     => [],
            'validacion_calculo'    => [],
            'max_mes'               => $maxMes,
        ];

        $totIniKg = 0.0;
        $totIniSo = 0.0;
        foreach ($lsProductos as $prod) {
            $pid = $prod['COD_PRODUCTO'];
            $kg  = round($iniMap[$pid]['kg'] ?? 0.0, 2);
            $so  = round($iniMap[$pid]['saldo'] ?? 0.0, 2);
            $totIniKg += $kg;
            $totIniSo += $so;
            $tablas['inventario_inicial'][] = [
                'producto' => $prod['NOM_PRODUCTO'],
                'kg'       => $kg,
                'valor'    => $so,
                '_tipo'    => 'item',
            ];
        }
        $tablas['inventario_inicial'][] = [
            'producto' => 'TOTAL INVENTARIO INICIAL',
            'kg'       => round($totIniKg, 2),
            'valor'    => round($totIniSo, 2),
            '_tipo'    => 'total',
        ];

        // Helper para tablas Producto + 12 meses (kg + soles)
        $armarTablaDual = function (array $mapa, bool $totalKgHabilitado) use ($lsProductos): array {
            $rows  = [];
            $totKg = array_fill(1, 12, 0.0);
            $totSo = array_fill(1, 12, 0.0);

            foreach ($lsProductos as $prod) {
                $pid = $prod['COD_PRODUCTO'];
                $row = ['producto' => $prod['NOM_PRODUCTO'], '_tipo' => 'item'];
                for ($m = 1; $m <= 12; $m++) {
                    $kg = $mapa[$pid][$m]['kg'] ?? 0.0;
                    $so = $mapa[$pid][$m]['costo'] ?? 0.0;
                    $totKg[$m] += $kg;
                    $totSo[$m] += $so;
                    $row['kg_' . $m] = round($kg, 2);
                    $row['so_' . $m] = round($so, 2);
                }
                $rows[] = $row;
            }

            $totRow = ['producto' => 'TOTALES', '_tipo' => 'total'];
            for ($m = 1; $m <= 12; $m++) {
                $totRow['kg_' . $m] = $totalKgHabilitado ? round($totKg[$m], 2) : null;
                $totRow['so_' . $m] = round($totSo[$m], 2);
            }
            $rows[] = $totRow;
            return $rows;
        };

        $tablas['produccion']            = $armarTablaDual($prodMap, true);
        $tablas['ingreso_transferencia'] = $armarTablaDual($ingTransfMap, false);
        $tablas['otros_ingresos']        = $armarTablaDual($otrosIngMap, false);
        $tablas['vendidos']              = $armarTablaDual($vendidoMap, false);
        $tablas['inventario_final']      = $armarTablaDual($sfMap, true);

        // Salidas por proceso (dinámico)
        foreach ($salidaProcMap as $procNombre => $prodMeses) {
            $rows    = [];
            $totMes  = array_fill(1, 12, 0.0);
            foreach ($lsProductos as $prod) {
                $pid = $prod['COD_PRODUCTO'];
                $row = ['producto' => $prod['NOM_PRODUCTO'], '_tipo' => 'item'];
                for ($m = 1; $m <= 12; $m++) {
                    $v           = $prodMeses[$pid][$m] ?? 0.0;
                    $totMes[$m] += $v;
                    $row['m' . $m] = round($v, 2);
                }
                $rows[] = $row;
            }
            $totRow = ['producto' => 'TOTAL PROCESO', '_tipo' => 'total'];
            for ($m = 1; $m <= 12; $m++) {
                $totRow['m' . $m] = round($totMes[$m], 2);
            }
            $rows[] = $totRow;
            $tablas['salidas_maquila'][] = [
                'proceso' => $procNombre,
                'rows'    => $rows,
            ];
        }

        // Validaciones: 8.1 Costo Producción según Kardex vs 8.2 Ecuación (If - Io + Sal + CV)
        $totKxMes   = array_fill(1, 12, 0.0);
        $totCalcMes = array_fill(1, 12, 0.0);
        $rowsKx     = [];
        $rowsCalc   = [];

        foreach ($lsProductos as $prod) {
            $pid     = $prod['COD_PRODUCTO'];
            $rowKx   = ['producto' => $prod['NOM_PRODUCTO'], '_tipo' => 'item'];
            $rowCalc = ['producto' => $prod['NOM_PRODUCTO'], '_tipo' => 'item'];
            $salIni  = $iniMap[$pid]['saldo'] ?? 0.0;

            for ($m = 1; $m <= 12; $m++) {
                $kx = $prodMap[$pid][$m]['costo'] ?? 0.0;
                $totKxMes[$m] += $kx;
                $rowKx['m' . $m] = round($kx, 2);

                if ($m <= $maxMes) {
                    $sf          = $sfMap[$pid][$m]['costo'] ?? 0.0;
                    $sfAnt       = $sfMap[$pid][$m - 1]['costo'] ?? 0.0;
                    $cosVen      = $vendidoMap[$pid][$m]['costo'] ?? 0.0;
                    $cosIngTrans = $ingTransfMap[$pid][$m]['costo'] ?? 0.0;
                    $cosIngOtros = $otrosIngMap[$pid][$m]['costo'] ?? 0.0;
                    $salMaq      = $salidaTotalMap[$pid][$m] ?? 0.0;

                    $calc = ($sf + $cosVen + $salMaq - $cosIngTrans - $cosIngOtros) - $sfAnt;
                    if ($m === 1) {
                        $calc -= $salIni;
                    }
                    if (abs($kx) < 0.0001 && abs($calc) < 0.05) {
                        $calc = 0.0;
                    }
                } else {
                    $calc = 0.0;
                }

                $totCalcMes[$m] += $calc;
                $rowCalc['m' . $m] = round($calc, 2);
            }

            $rowsKx[]   = $rowKx;
            $rowsCalc[] = $rowCalc;
        }

        $estadoMes  = [];
        $tooltipMes = [];
        for ($m = 1; $m <= 12; $m++) {
            $dif = abs($totKxMes[$m] - $totCalcMes[$m]);
            if ($m <= $maxMes) {
                if ($dif >= 1.00) {
                    $estadoMes['m' . $m]  = 'error';
                    $tooltipMes['m' . $m] = 'Diferencia mayor: S/. ' . number_format($dif, 4);
                } elseif ($dif >= 0.01) {
                    $estadoMes['m' . $m]  = 'redondeo';
                    $tooltipMes['m' . $m] = 'Diferencia por redondeo decimal: S/. ' . number_format($dif, 4);
                } else {
                    $estadoMes['m' . $m]  = 'ok';
                    $tooltipMes['m' . $m] = 'Cuadrado';
                }
            } else {
                $estadoMes['m' . $m]  = 'ok';
                $tooltipMes['m' . $m] = '';
            }
        }

        $rowTotKx   = ['producto' => 'TOTAL KARDEX', '_tipo' => 'total_val', '_estados' => $estadoMes, '_tooltips' => $tooltipMes];
        $rowTotCalc = ['producto' => 'TOTAL CÁLCULO', '_tipo' => 'total_val', '_estados' => $estadoMes, '_tooltips' => $tooltipMes];
        for ($m = 1; $m <= 12; $m++) {
            $rowTotKx['m' . $m]   = round($totKxMes[$m], 2);
            $rowTotCalc['m' . $m] = round($totCalcMes[$m], 2);
        }
        $rowsKx[]   = $rowTotKx;
        $rowsCalc[] = $rowTotCalc;

        $tablas['validacion_kardex']  = $rowsKx;
        $tablas['validacion_calculo'] = $rowsCalc;

        return [
            'tablas'       => $tablas,
            'ls_productos' => $lsProductos,
            'max_mes'      => $maxMes,
            'fecha_fin'    => $fechaFin,
        ];
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 3. COSTO DETALLE POR OPERACIÓN (DET)
    // ═══════════════════════════════════════════════════════════════════════

    public function cp_obtener_detalle_costo(string $fechaIni, string $fechaFin, string $codEmpr, string $codCentro, string $codProceso): array
    {
        [$codCentro, $codProceso] = $this->cp_normalizar_centro_proceso($codCentro, $codProceso);

        $fechaIni = date('Y-m-d', strtotime($fechaIni));
        $fechaFin = date('Y-m-d', strtotime($fechaFin));

        if ($codCentro === '') {
            $costosProduccion = [];
            foreach (['CEN0000000000001', 'CEN0000000000004', 'CEN0000000000006', 'CEN0000000000002'] as $cId) {
                $cRows = $this->cp_sp_detalle_produccion($codEmpr, $cId, $fechaIni, $fechaFin, $codProceso);
                if (!empty($cRows)) {
                    $costosProduccion = array_merge($costosProduccion, $cRows);
                }
            }
        } else {
            $costosProduccion = $this->cp_sp_detalle_produccion($codEmpr, $codCentro, $fechaIni, $fechaFin, $codProceso);
        }

        $columnas        = [];
        $filasRaw        = [];
        $esProcesoPilado = str_replace(' ', '', strtoupper($codProceso)) === 'PILADO';

        foreach ($costosProduccion as $item) {
            if (isset($item['activo']) && (string) $item['activo'] === '0') {
                continue;
            }

            $nroProduccion = (string) ($item['NRO_PRDC_USU'] ?? '');
            $fecha         = (string) ($item['FEC_PRDC'] ?? '');
            $colKey        = $nroProduccion . '|' . $fecha;

            if (!isset($columnas[$colKey])) {
                $columnas[$colKey] = [
                    'key'            => $colKey,
                    'field'          => 'op_' . count($columnas),
                    'fecha'          => $fecha,
                    'fecha_fmt'      => $fecha !== '' ? date('d-m-Y', strtotime($fecha)) : '-',
                    'nro_produccion' => $nroProduccion,
                ];
            }

            $tipoDet = (string) ($item['tipo_det'] ?? '');

            if (($item['tipo'] ?? '') === 'CP') {
                $isCascarillaDetectada = (
                    ($item['producto_id'] ?? '') === 'PRD0000000002138'
                    || str_contains(strtoupper((string) ($item['NOM_PRODUCTO'] ?? '')), 'CASCARILLA')
                    || $tipoDet === 'CASCARILLA'
                );
                $isCascarilla = $esProcesoPilado && $isCascarillaDetectada;

                if (!empty($item['servicio'])) {
                    $detalle = (string) $item['servicio'];
                } elseif (!empty($item['NOM_PRODUCTO'])) {
                    $detalle = (string) $item['NOM_PRODUCTO'];
                } else {
                    $detalle = (string) ($item['producto_id'] ?? '');
                }

                if ($isCascarilla && !str_contains(strtoupper($detalle), 'DESCUENTO')) {
                    $detalle = 'Consumo Cascarilla (Descuento)';
                }

                $valFloat = (float) ($item['valor'] ?? 0);
                if ($isCascarilla && $valFloat > 0) {
                    $valFloat = -$valFloat;
                } elseif ($isCascarillaDetectada && !$esProcesoPilado && $valFloat < 0) {
                    $valFloat = -$valFloat;
                }

                $filasRaw[$tipoDet][$detalle][$colKey] = ($filasRaw[$tipoDet][$detalle][$colKey] ?? 0.0) + $valFloat;
            }
        }

        // Armar grupos y subtotales exactos (MPR, MNO, OTROS, TOTALES)
        $grupos = [
            'MPR'   => ['MPR'],
            'MNO'   => ['MNO', 'MANO_OBRA'],
            'OTROS' => ['ENE', 'EST'],
        ];
        $tiposProcesados = ['MPR', 'MNO', 'MANO_OBRA', 'ENE', 'EST'];
        foreach (array_keys($filasRaw) as $t) {
            if (!in_array($t, $tiposProcesados, true)) {
                $grupos['OTROS'][] = $t;
            }
        }

        $totalesCol   = [];
        $totalGeneral = 0.0;
        foreach ($columnas as $colKey => $c) {
            $totalesCol[$colKey] = 0.0;
        }

        $filasTabla = [];
        foreach ($grupos as $nombreGrupo => $tiposDelGrupo) {
            $mostrarSubtotal = false;
            $subtotalesCol   = array_fill_keys(array_keys($columnas), 0.0);
            $subtotalGen     = 0.0;

            foreach ($tiposDelGrupo as $tipoFila) {
                if (!isset($filasRaw[$tipoFila])) {
                    continue;
                }
                $mostrarSubtotal = true;
                foreach ($filasRaw[$tipoFila] as $detalle => $valores) {
                    $row       = ['detalle' => $detalle, '_tipo' => 'item', '_grupo' => $nombreGrupo];
                    $totalFila = 0.0;
                    foreach ($columnas as $colKey => $colInfo) {
                        $val                      = (float) ($valores[$colKey] ?? 0.0);
                        $row[$colInfo['field']]   = round($val, 2);
                        $totalFila               += $val;
                        $subtotalesCol[$colKey]  += $val;
                        $subtotalGen             += $val;
                        $totalesCol[$colKey]     += $val;
                        $totalGeneral            += $val;
                    }
                    $row['total'] = round($totalFila, 2);
                    $filasTabla[] = $row;
                }
            }

            if ($mostrarSubtotal) {
                $etiqueta = $nombreGrupo === 'MPR'
                    ? 'SUB TOTAL MATERIA PRIMA'
                    : ($nombreGrupo === 'MNO' ? 'SUB TOTAL MANO DE OBRA' : 'SUB TOTAL OTROS COSTOS');
                $rowSub = ['detalle' => $etiqueta, '_tipo' => 'subtotal_det', '_grupo' => $nombreGrupo];
                foreach ($columnas as $colKey => $colInfo) {
                    $rowSub[$colInfo['field']] = round($subtotalesCol[$colKey], 2);
                }
                $rowSub['total'] = round($subtotalGen, 2);
                $filasTabla[]    = $rowSub;
            }
        }

        $rowTot = ['detalle' => 'TOTALES', '_tipo' => 'total_det'];
        foreach ($columnas as $colKey => $colInfo) {
            $rowTot[$colInfo['field']] = round($totalesCol[$colKey], 2);
        }
        $rowTot['total'] = round($totalGeneral, 2);
        $filasTabla[]    = $rowTot;

        return [
            'columnas'    => array_values($columnas),
            'columnas_map' => $columnas,
            'filas_raw'   => $filasRaw,
            'filas_tabla' => $filasTabla,
        ];
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 4. DESGLOSE MATEMÁTICO DE LOTE (MODAL CU)
    // ═══════════════════════════════════════════════════════════════════════

    public function cp_obtener_detalle_lote(string $nroProduccion, string $codEmpr): ?array
    {
        $loteInfo = DB::connection('sqlsrv')->select("
            SELECT TOP 1
                COD_PRODUCCION,
                FEC_EMISION,
                NRO_PROCESO AS NRO_DOCUMENTO
            FROM ALM.REGISTRO_KARDEX (NOLOCK)
            WHERE (NRO_PROCESO = ? OR COD_PRODUCCION = ?)
              AND COD_EMPR = ?
              AND COD_PRODUCCION <> ''
              AND COD_ACTIVO = 1
        ", [$nroProduccion, $nroProduccion, $codEmpr]);

        if (empty($loteInfo)) {
            return null;
        }

        $lote         = $loteInfo[0];
        $produccionId = (string) $lote->COD_PRODUCCION;

        $details = DB::connection('sqlsrv')->select("
            SELECT
                pd.produccion_id,
                pd.tipo,
                pd.tipo_det,
                pd.producto_id,
                pd.can_kg,
                pd.costo,
                pd.valor,
                pd.nro_item,
                p.NOM_PRODUCTO
            FROM web.costo_produccion_detalle (NOLOCK) pd
            LEFT JOIN ALM.PRODUCTO (NOLOCK) p ON pd.producto_id = p.COD_PRODUCTO
            WHERE pd.produccion_id = ?
              AND pd.activo = 1
            ORDER BY pd.tipo, pd.nro_item
        ", [$produccionId]);

        if (empty($details)) {
            return [
                'sin_detalle'   => true,
                'produccion_id' => $produccionId,
            ];
        }

        $loteDetalles = array_map(fn ($d) => (array) $d, $details);

        // Paso 1: CP
        $paso1 = [];
        $sumCP = 0.0;
        foreach ($loteDetalles as $cp) {
            if (($cp['tipo'] ?? '') !== 'CP') {
                continue;
            }
            $detail   = $cp['NOM_PRODUCTO'] ?? ($cp['producto_id'] ?? '');
            $qty      = $cp['can_kg'];
            $uCost    = $cp['costo'];
            $totalVal = (float) ($cp['valor'] ?? 0);

            switch ($cp['tipo_det'] ?? '') {
                case 'MPR':
                    $concept = 'Materia Prima';
                    break;
                case 'MNO':
                    $concept = 'Mano de Obra';
                    $detail  = 'Distribución Mano de Obra';
                    $qty     = '-';
                    $uCost   = '-';
                    break;
                case 'ENE':
                    $concept = 'Energía';
                    $detail  = 'Distribución Energía';
                    break;
                case 'DEP':
                    $concept = 'Depreciación';
                    $detail  = 'Distribución Depreciación';
                    $qty     = '-';
                    $uCost   = '-';
                    break;
                case 'ENV':
                    $concept = 'Envases';
                    $detail  = 'Distribución Envases';
                    $qty     = '-';
                    $uCost   = '-';
                    break;
                case 'BOB':
                    $concept = 'Bobinas';
                    $detail  = 'Distribución Bobinas';
                    $qty     = '-';
                    $uCost   = '-';
                    break;
                case 'CSV':
                    $concept = 'Servicios CIF';
                    break;
                case 'AUX':
                    $concept = 'Materiales Auxiliares';
                    if (empty($cp['NOM_PRODUCTO']) && empty($cp['producto_id'])) {
                        $detail = 'Distribución Mat. Aux.';
                    }
                    break;
                case 'FYE':
                    $concept = 'Flete y Estiba';
                    if (empty($cp['NOM_PRODUCTO']) && empty($cp['producto_id'])) {
                        $detail = 'Distribución Flete/Estiba';
                    }
                    break;
                default:
                    $concept = 'Otros';
            }

            $sumCP   += $totalVal;
            $paso1[] = [
                'concepto'   => $concept,
                'detalle'    => (string) $detail,
                'can_kg'     => is_numeric($qty) ? round((float) $qty, 2) : (string) $qty,
                'costo_unit' => is_numeric($uCost) ? round((float) $uCost, 4) : (string) $uCost,
                'total'      => round($totalVal, 2),
                '_tipo'      => 'item',
            ];
        }
        $paso1[] = [
            'concepto'   => '',
            'detalle'    => 'COSTO DE PRODUCCIÓN TOTAL (A)',
            'can_kg'     => '',
            'costo_unit' => '',
            'total'      => round($sumCP, 2),
            '_tipo'      => 'total',
        ];

        // Agrupar CU por producto
        $cuProducts = [];
        foreach ($loteDetalles as $d) {
            if (($d['tipo'] ?? '') === 'CU') {
                $cuProducts[$d['producto_id']][$d['tipo_det']] = $d;
            }
        }

        $factorEntry     = $cuProducts['FACTOR']['FAC'] ?? null;
        $sumVTP          = $factorEntry ? (float) $factorEntry['can_kg'] : 0.0;
        $totalCostoProd  = $factorEntry ? (float) $factorEntry['costo'] : 0.0;
        $factorProrrateo = $sumVTP > 0 ? ($totalCostoProd / $sumVTP) : 0.0;

        // Paso 2: VTP
        $paso2  = [];
        $sumRef = 0.0;
        foreach ($cuProducts as $prodId => $cuEntries) {
            if ($prodId === 'FACTOR' || !isset($cuEntries['VTP'])) {
                continue;
            }
            $vtp      = $cuEntries['VTP'];
            $prodKg   = (float) ($vtp['can_kg'] ?? 0);
            $refPrice = (float) ($vtp['costo'] ?? 0);
            $refVal   = $prodKg * $refPrice;
            $sumRef  += $refVal;

            $paso2[] = [
                'producto'       => (string) ($vtp['NOM_PRODUCTO'] ?? $prodId),
                'kg_producidos'  => round($prodKg, 2),
                'precio_ref'     => round($refPrice, 4),
                'valor_ref'      => round($refVal, 2),
                '_tipo'          => 'item',
            ];
        }
        $paso2[] = [
            'producto'      => 'VALOR TOTAL DE VENTA REFERENCIAL (B)',
            'kg_producidos' => null,
            'precio_ref'    => null,
            'valor_ref'     => round($sumRef, 2),
            '_tipo'         => 'total',
        ];

        // Paso 3: Prorrateo y CU Final
        $paso3 = [];
        foreach ($cuProducts as $prodId => $cuEntries) {
            if ($prodId === 'FACTOR' || !isset($cuEntries['AFV'])) {
                continue;
            }
            $afv              = $cuEntries['AFV'];
            $pka              = $cuEntries['PKA'] ?? null;
            $env              = $cuEntries['ENV'] ?? null;
            $pke              = $cuEntries['PKE'] ?? null;
            $refVal           = (float) ($afv['costo'] ?? 0);
            $allocatedCost    = (float) ($afv['can_kg'] ?? 0) * $refVal;
            $prodKg           = $pka ? (float) ($pka['can_kg'] ?? 0) : 0.0;
            $costoKgBeforeEnv = $env ? (float) ($env['costo'] ?? 0) : ($prodKg > 0 ? $allocatedCost / $prodKg : 0.0);
            $envCost          = $env ? (float) ($env['can_kg'] ?? 0) : 0.0;
            $finalCU          = $pke ? (float) ($pke['costo'] ?? 0) : ($prodKg > 0 ? ($allocatedCost + $envCost) / $prodKg : 0.0);

            $paso3[] = [
                'producto'        => (string) ($afv['NOM_PRODUCTO'] ?? $prodId),
                'valor_ref'       => round($refVal, 2),
                'factor'          => round($factorProrrateo, 8),
                'costo_asignado'  => round($allocatedCost, 2),
                'kg_producidos'   => round($prodKg, 2),
                'costo_kg_prorr'  => round($costoKgBeforeEnv, 4),
                'costo_envase'    => round($envCost, 4),
                'cu_final'        => round($finalCU, 4),
            ];
        }

        return [
            'sin_detalle'      => false,
            'lote'             => [
                'nro_documento'  => (string) $lote->NRO_DOCUMENTO,
                'cod_produccion' => $produccionId,
                'fec_emision'    => !empty($lote->FEC_EMISION) ? date('d-m-Y', strtotime($lote->FEC_EMISION)) : '-',
            ],
            'paso1'            => $paso1,
            'paso2'            => $paso2,
            'paso3'            => $paso3,
            'sum_cp'           => round($sumCP, 2),
            'sum_ref'          => round($sumRef, 2),
            'factor_prorrateo' => round($factorProrrateo, 8),
        ];
    }
}
