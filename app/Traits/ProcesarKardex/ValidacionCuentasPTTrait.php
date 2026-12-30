<?php

namespace App\Traits\ProcesarKardex;

use Illuminate\Support\Facades\DB;
use DateTime;
use PDO;

/**
 * Trait ValidacionCuentasPTTrait
 *
 * Gestiona de forma modular y extensible las validaciones contables vs operativas
 * previas al procesamiento de Producto Terminado (PT / Maquilas).
 * Diseñado para admitir múltiples cuentas de control: empezando por la Clase 90 (Costo vs Prorrateado),
 * y permitiendo anexar validaciones de otras cuentas en fases posteriores.
 */
trait ValidacionCuentasPTTrait
{
    /**
     * Valida y concilia las cuentas de la Clase 90 del Balance de Comprobación
     * contra el Costo Prorrateado Operativo (Cif_Produccion, sueldo_proceso,
     * consumos de Kardex, materiales auxiliares, envases y depreciación).
     *
     * @param string $cod_empr Código de empresa (ej. IACHEM0000007086)
     * @param int|string $anio Año contable (ej. 2026)
     * @param int|string $mes Mes contable (1 a 12)
     * @return array Datos estructurados con métricas y detalle por cuenta
     */
    public function ConciliarCuenta90VsOperativo($cod_empr, $anio, $mes)
    {
        $mesNum = (int)$mes;
        $anioNum = (int)$anio;

        $fechainicio = date('Y-m-01', strtotime("$anioNum-$mesNum-01"));
        $fechafin    = date('Y-m-t', strtotime("$anioNum-$mesNum-01"));

        $date_ini = DateTime::createFromFormat('Y-m-d', $fechainicio);
        $periodoCor = $date_ini ? $date_ini->format('Ym') : sprintf('%04d%02d', $anioNum, $mesNum);

        // 1. Balance general de comprobación detallado (Nivel 6)
        $listabalancecomprobaciondetail = $this->obtenerBalanceGeneralDetalladoNivel6($anioNum, $cod_empr, $mesNum, $mesNum);

        // 2. Costo Prorrateado desde dbo.Cif_Produccion (solo registros con PROCESO asociado)
        $cif_data = DB::connection('sqlsrv')->select("
            SELECT LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) as cta, SUM(saldo) as total_cif
            FROM dbo.Cif_Produccion (NOLOCK)
            WHERE COD_EMPR = ? AND FEC_PERIODO BETWEEN ? AND ?
              AND PROCESO IS NOT NULL AND LTRIM(RTRIM(PROCESO)) <> ''
            GROUP BY TXT_CUENTA_CONTABLE
        ", [$cod_empr, $fechainicio, $fechafin]);

        $cif_map = [];
        foreach ($cif_data as $row) {
            $cuenta = trim($row->cta);
            $cif_map[$cuenta] = floatval($row->total_cif);
        }

        // 2.1 Identificar registros en Cif_Produccion que NO tienen proceso asociado (PROCESO IS NULL)
        $cif_sin_proceso_data = DB::connection('sqlsrv')->select("
            SELECT LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) as cta, COUNT(*) as cant, SUM(saldo) as total_sin_proceso
            FROM dbo.Cif_Produccion (NOLOCK)
            WHERE COD_EMPR = ? AND FEC_PERIODO BETWEEN ? AND ?
              AND (PROCESO IS NULL OR LTRIM(RTRIM(PROCESO)) = '')
            GROUP BY TXT_CUENTA_CONTABLE
        ", [$cod_empr, $fechainicio, $fechafin]);

        $cif_sin_proceso_map = [];
        $total_general_sin_proceso = 0.00;
        $cant_general_sin_proceso = 0;
        foreach ($cif_sin_proceso_data as $row) {
            $cuenta = trim($row->cta);
            $cif_sin_proceso_map[$cuenta] = [
                'total' => floatval($row->total_sin_proceso),
                'cant'  => intval($row->cant)
            ];
            $total_general_sin_proceso += floatval($row->total_sin_proceso);
            $cant_general_sin_proceso  += intval($row->cant);
        }

        // 2.2 Identificar registros en Cif_Produccion asignados a un Centro/Proceso sin producción en el periodo
        $cif_sin_prod_info      = $this->detectarCifSinProduccion($cod_empr, $fechainicio, $fechafin);
        $cif_sin_prod_map       = $cif_sin_prod_info['por_cuenta'];
        $total_general_sin_prod = $cif_sin_prod_info['total_general'];
        $cant_general_sin_prod  = $cif_sin_prod_info['cant_general'];
        $lista_sin_produccion   = $cif_sin_prod_info['lista'];

        // 3. Sueldos y Remuneraciones de Proceso (902111)
        $sueldo_data = DB::connection('sqlsrv')->select("
            SELECT SUM(IMPORTE) as total_sueldo
            FROM dbo.sueldo_proceso (NOLOCK)
            WHERE ID_EMPRESA = ? AND (PERIODO_COR = ? OR FEC_PERIODO BETWEEN ? AND ?)
        ", [$cod_empr, $periodoCor, $fechainicio, $fechafin]);
        $total_sueldo = isset($sueldo_data[0]->total_sueldo) ? floatval($sueldo_data[0]->total_sueldo) : 0.00;

        // Cuentas de la Clase 90 expresamente excluidas de la validación de PT (Consumo Cáscara, Mat. Auxiliares, Envases, Bobinas)
        $cuentas_excluidas = ['901111', '901121', '901124', '901125'];

        $total_kardex = 0.00;
        $total_materiales = 0.00;
        $total_envases = 0.00;

        // 4. Bobinas (901125) desde Kardex (solo consumos)
        $bobinas_data = DB::connection('sqlsrv')->select("
            SELECT SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO) AS total_bobinas
            FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
            WHERE RK.TIPO = 'S'
              AND RK.TIPO_KX IN ('BOBINAS')
              AND RK.FEC_EMISION BETWEEN ? AND ?
              AND RK.COD_EMPR = ?
              AND RK.COD_ACTIVO = 1
              AND RK.OPERACION LIKE '%CONSUMO%'
        ", [$fechainicio, $fechafin, $cod_empr]);
        $total_bobinas = isset($bobinas_data[0]->total_bobinas) ? floatval($bobinas_data[0]->total_bobinas) : 0.00;

        // 5. Depreciaciones de Activos Fijos (902232, 902233, 902234, 902237, 902238)
        $depr_raw = DB::connection('sqlsrv')->select("
            SELECT t2.tipo_activo, SUM(t1.monto) as total 
            FROM [WEB].[depreciacionesactivosfijos] (NOLOCK) t1
            JOIN [WEB].[activosfijos] (NOLOCK) t2 ON t2.id = t1.activo_fijo_id
            WHERE t2.cod_empresa = ?
              AND t1.anio = ?
              AND t1.mes = ?
              AND LTRIM(RTRIM(t2.centro_costo)) COLLATE Latin1_General_CI_AI = 'Produccion'
            GROUP BY t2.tipo_activo
        ", [$cod_empr, $anioNum, $mesNum]);

        $depr_map = [];
        foreach ($depr_raw as $row) {
            $tipo = strtolower(trim($row->tipo_activo));
            $depr_map[$tipo] = floatval($row->total);
        }

        // 6. Costo Calculado de Producción desde web.costo_produccion_detalle
        $costo_calculado_map = $this->obtenerCostoCalculadoPorCuentaPT($cod_empr, $fechainicio, $fechafin, $depr_map);

        // 7. Haberes de la Clase 90 originados desde Kardex (para no considerarlos en la resta Debe - Haber)
        $haber_kx_rows = DB::connection('sqlsrv')->select("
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
              AND PR.COD_MES = ?
              AND ASTMOV.TXT_CUENTA_CONTABLE LIKE '90%'
              AND ASTMOV.CAN_HABER_MN > 0
              AND (AST.COD_ASIENTO LIKE 'ASCBIV%' 
                   OR AST.TXT_TIPO_REFERENCIA = 'OPERACION' 
                   OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%' 
                   OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO')
            GROUP BY LTRIM(RTRIM(ASTMOV.TXT_CUENTA_CONTABLE))
        ", [$cod_empr, (string)$anioNum, (string)$mesNum]);

        $haber_kardex_map = [];
        foreach ($haber_kx_rows as $hk) {
            $haber_kardex_map[trim($hk->nro_cuenta)] = floatval($hk->haber_kardex);
        }

        // 8. Cruce y cálculo comparativo para cuentas clase 90 (omitiendo cuentas excluidas)
        $lista_cuentas = [];
        $cuentas_procesadas = [];
        $total_debe = 0.00;
        $total_haber = 0.00;
        $total_haber_considerado = 0.00;
        $total_prorrateado = 0.00;
        $total_calculado = 0.00;
        $cant_coinciden = 0;
        $cant_diferencias = 0;

        foreach ($listabalancecomprobaciondetail as $detalle) {
            $nro_cuenta = trim($detalle[0] ?? '');
            if (strpos($nro_cuenta, '90') === 0 && !in_array($nro_cuenta, $cuentas_excluidas)) {
                $cuentas_procesadas[$nro_cuenta] = true;
                $nombre_cuenta = trim($detalle[1] ?? '');
                $sumas_debe    = floatval($detalle[4] ?? 0);
                $sumas_haber   = floatval($detalle[5] ?? 0);

                if ($nro_cuenta === '902111') {
                    $costo_prorateado = $total_sueldo;
                } else if ($nro_cuenta === '901111') {
                    $costo_prorateado = $total_kardex;
                } else if ($nro_cuenta === '901121') {
                    $costo_prorateado = $total_materiales;
                } else if ($nro_cuenta === '901124') {
                    $costo_prorateado = $total_envases;
                } else if ($nro_cuenta === '901125') {
                    $costo_prorateado = $total_bobinas;
                } else if ($nro_cuenta === '902232') {
                    $costo_prorateado = isset($depr_map['maquinaria-leasing']) ? $depr_map['maquinaria-leasing'] : 0.00;
                } else if ($nro_cuenta === '902233') {
                    $costo_prorateado = $this->obtenerDepreciacionEdificacionesProduccionPT($depr_map);
                } else if ($nro_cuenta === '902234') {
                    $costo_prorateado = isset($depr_map['maquinaria y equipo de explotacion - prod']) ? $depr_map['maquinaria y equipo de explotacion - prod'] : (isset($depr_map['maquinaria y equipo - prod']) ? $depr_map['maquinaria y equipo - prod'] : (isset($depr_map['maq y equipo explotacion']) ? $depr_map['maq y equipo explotacion'] : 0.00));
                } else if ($nro_cuenta === '902237') {
                    $costo_prorateado = isset($depr_map['equipos diversos - prod']) ? $depr_map['equipos diversos - prod'] : (isset($depr_map['equipos diversos - otros']) ? $depr_map['equipos diversos - otros'] : (isset($depr_map['equipos diversos - procesamiento']) ? $depr_map['equipos diversos - procesamiento'] : 0.00));
                } else if ($nro_cuenta === '902238') {
                    $costo_prorateado = isset($depr_map['software - prod']) ? $depr_map['software - prod'] : 0.00;
                } else {
                    $costo_prorateado = isset($cif_map[$nro_cuenta]) ? $cif_map[$nro_cuenta] : 0.00;
                }

                // En el haber no considerar los asientos que se crearon desde el kardex
                $haber_kx         = isset($haber_kardex_map[$nro_cuenta]) ? floatval($haber_kardex_map[$nro_cuenta]) : 0.00;
                $haber_no_kx      = max(0.00, round($sumas_haber - $haber_kx, 2));
                $saldo_contable   = round($sumas_debe - $haber_no_kx, 2);

                $costo_calculado  = isset($costo_calculado_map[$nro_cuenta]) ? round($costo_calculado_map[$nro_cuenta], 2) : 0.00;
                $diferencia       = round($saldo_contable - $costo_prorateado, 2);
                $cuadrado         = (abs($diferencia) < 0.01);

                if ($cuadrado) {
                    $cant_coinciden++;
                } else {
                    $cant_diferencias++;
                }

                $total_debe                 += $sumas_debe;
                $total_haber                += $sumas_haber;
                $total_haber_considerado    += $haber_no_kx;
                $total_prorrateado          += $costo_prorateado;
                $total_calculado            += $costo_calculado;

                $sin_proc_info  = $cif_sin_proceso_map[$nro_cuenta] ?? null;
                $saldo_sin_proc = $sin_proc_info ? $sin_proc_info['total'] : 0.00;
                $cant_sin_proc  = $sin_proc_info ? $sin_proc_info['cant'] : 0;
                $tiene_sin_proc = ($cant_sin_proc > 0);

                $sin_prod_info  = $cif_sin_prod_map[$nro_cuenta] ?? null;
                $saldo_sin_prod = $sin_prod_info ? $sin_prod_info['total'] : 0.00;
                $cant_sin_prod  = $sin_prod_info ? $sin_prod_info['cant'] : 0;
                $tiene_sin_prod = ($cant_sin_prod > 0);
                $det_sin_prod   = $sin_prod_info ? $sin_prod_info['detalles'] : [];

                $lista_cuentas[] = [
                    'nro_cuenta'             => $nro_cuenta,
                    'nombre_cuenta'          => $nombre_cuenta,
                    'sumas_debe'             => $sumas_debe,
                    'sumas_haber'            => $sumas_haber,
                    'haber_kardex'           => $haber_kx,
                    'haber_considerado'      => $haber_no_kx,
                    'saldo_contable'         => $saldo_contable,
                    'costo_prorateado'       => $costo_prorateado,
                    'costo_calculado'        => $costo_calculado,
                    'saldo_sin_proceso'      => $saldo_sin_proc,
                    'cant_sin_proceso'       => $cant_sin_proc,
                    'tiene_sin_proceso'      => $tiene_sin_proc,
                    'saldo_sin_produccion'   => $saldo_sin_prod,
                    'cant_sin_produccion'    => $cant_sin_prod,
                    'tiene_sin_produccion'   => $tiene_sin_prod,
                    'detalle_sin_produccion' => $det_sin_prod,
                    'tiene_registros_cif'    => ((isset($cif_map[$nro_cuenta]) && abs($cif_map[$nro_cuenta]) >= 0.01) || $tiene_sin_proc),
                    'diferencia'             => $diferencia,
                    'cuadrado'               => $cuadrado,
                    'estado'                 => $cuadrado ? 'COINCIDE' : 'DIFERENCIA'
                ];
            }
        }

        // 8.1 Cruce complementario (FULL OUTER): incorporar cuentas 90* con monto operativo/calculado o sin proceso que no existen en el Balance
        $depr_por_cuenta = [
            '902232' => isset($depr_map['maquinaria-leasing']) ? $depr_map['maquinaria-leasing'] : 0.00,
            '902233' => $this->obtenerDepreciacionEdificacionesProduccionPT($depr_map),
            '902234' => isset($depr_map['maquinaria y equipo de explotacion - prod']) ? $depr_map['maquinaria y equipo de explotacion - prod'] : (isset($depr_map['maquinaria y equipo - prod']) ? $depr_map['maquinaria y equipo - prod'] : (isset($depr_map['maq y equipo explotacion']) ? $depr_map['maq y equipo explotacion'] : 0.00)),
            '902237' => isset($depr_map['equipos diversos - prod']) ? $depr_map['equipos diversos - prod'] : (isset($depr_map['equipos diversos - otros']) ? $depr_map['equipos diversos - otros'] : (isset($depr_map['equipos diversos - procesamiento']) ? $depr_map['equipos diversos - procesamiento'] : 0.00)),
            '902238' => isset($depr_map['software - prod']) ? $depr_map['software - prod'] : 0.00,
        ];

        $cuentas_candidatas = array_unique(array_merge(
            array_keys($cif_map),
            array_keys($cif_sin_proceso_map),
            array_keys($costo_calculado_map),
            array_keys($depr_por_cuenta),
            ['902111']
        ));

        $cuentas_faltantes = [];
        foreach ($cuentas_candidatas as $cta_cand) {
            $cta_cand = trim((string) $cta_cand);
            if ($cta_cand === '' || strpos($cta_cand, '90') !== 0 || in_array($cta_cand, $cuentas_excluidas) || isset($cuentas_procesadas[$cta_cand])) {
                continue;
            }

            if ($cta_cand === '902111') {
                $costo_pror_f = $total_sueldo;
            } elseif (isset($depr_por_cuenta[$cta_cand])) {
                $costo_pror_f = $depr_por_cuenta[$cta_cand];
            } else {
                $costo_pror_f = isset($cif_map[$cta_cand]) ? $cif_map[$cta_cand] : 0.00;
            }

            $costo_calc_f   = isset($costo_calculado_map[$cta_cand]) ? round($costo_calculado_map[$cta_cand], 2) : 0.00;
            $sin_proc_f     = $cif_sin_proceso_map[$cta_cand] ?? null;
            $saldo_sin_pr_f = $sin_proc_f ? $sin_proc_f['total'] : 0.00;
            $cant_sin_pr_f  = $sin_proc_f ? $sin_proc_f['cant'] : 0;

            if (abs($costo_pror_f) < 0.01 && abs($costo_calc_f) < 0.01 && $cant_sin_pr_f === 0) {
                continue;
            }

            $cuentas_faltantes[$cta_cand] = [
                'costo_prorateado'  => round($costo_pror_f, 2),
                'costo_calculado'   => $costo_calc_f,
                'saldo_sin_proceso' => $saldo_sin_pr_f,
                'cant_sin_proceso'  => $cant_sin_pr_f,
                'tiene_sin_proceso' => ($cant_sin_pr_f > 0),
            ];
        }

        if (!empty($cuentas_faltantes)) {
            $nombres_ctas = $this->obtenerNombresCuentasContables($cod_empr, $anioNum, array_keys($cuentas_faltantes), $fechainicio, $fechafin);

            foreach ($cuentas_faltantes as $nro_cta_f => $info_f) {
                $costo_prorateado = $info_f['costo_prorateado'];
                $costo_calculado  = $info_f['costo_calculado'];
                $diferencia       = round(0.00 - $costo_prorateado, 2);
                $cuadrado         = (abs($diferencia) < 0.01);

                if ($cuadrado) {
                    $cant_coinciden++;
                } else {
                    $cant_diferencias++;
                }

                $total_prorrateado += $costo_prorateado;
                $total_calculado   += $costo_calculado;

                $sin_prod_f = $cif_sin_prod_map[$nro_cta_f] ?? null;

                $lista_cuentas[] = [
                    'nro_cuenta'             => $nro_cta_f,
                    'nombre_cuenta'          => $nombres_ctas[$nro_cta_f] ?? 'Cuenta sin asiento contable',
                    'sumas_debe'             => 0.00,
                    'sumas_haber'            => 0.00,
                    'haber_kardex'           => 0.00,
                    'haber_considerado'      => 0.00,
                    'saldo_contable'         => 0.00,
                    'costo_prorateado'       => $costo_prorateado,
                    'costo_calculado'        => $costo_calculado,
                    'saldo_sin_proceso'      => $info_f['saldo_sin_proceso'],
                    'cant_sin_proceso'       => $info_f['cant_sin_proceso'],
                    'tiene_sin_proceso'      => $info_f['tiene_sin_proceso'],
                    'saldo_sin_produccion'   => $sin_prod_f ? $sin_prod_f['total'] : 0.00,
                    'cant_sin_produccion'    => $sin_prod_f ? $sin_prod_f['cant'] : 0,
                    'tiene_sin_produccion'   => ($sin_prod_f && $sin_prod_f['cant'] > 0),
                    'detalle_sin_produccion' => $sin_prod_f ? $sin_prod_f['detalles'] : [],
                    'tiene_registros_cif'    => ((isset($cif_map[$nro_cta_f]) && abs($cif_map[$nro_cta_f]) >= 0.01) || $info_f['tiene_sin_proceso']),
                    'diferencia'             => $diferencia,
                    'cuadrado'               => $cuadrado,
                    'estado'                 => $cuadrado ? 'COINCIDE' : 'DIFERENCIA'
                ];
            }

            // Ordenar lista final por número de cuenta ascendente
            usort($lista_cuentas, function ($a, $b) {
                return strcmp($a['nro_cuenta'], $b['nro_cuenta']);
            });
        }

        $total_saldo_contable = round($total_debe - $total_haber_considerado, 2);
        $diferencia_total = round($total_saldo_contable - $total_prorrateado, 2);

        return [
            'cod_empr'              => $cod_empr,
            'anio'                  => $anioNum,
            'mes'                   => $mesNum,
            'fechainicio'           => $fechainicio,
            'fechafin'              => $fechafin,
            'total_saldo_contable'      => $total_saldo_contable,
            'total_contable_debe'       => $total_debe,
            'total_contable_haber'      => $total_haber,
            'total_haber_considerado'   => $total_haber_considerado,
            'total_operativo'           => $total_prorrateado,
            'total_calculado'       => $total_calculado,
            'total_sin_proceso'     => $total_general_sin_proceso,
            'cant_sin_proceso'      => $cant_general_sin_proceso,
            'total_sin_produccion'  => round($total_general_sin_prod, 2),
            'cant_sin_produccion'   => $cant_general_sin_prod,
            'lista_sin_produccion'  => $lista_sin_produccion,
            'diferencia_total'      => $diferencia_total,
            'cuadrado_global'       => (abs($diferencia_total) < 0.01),
            'cant_coinciden'        => $cant_coinciden,
            'cant_diferencias'      => $cant_diferencias,
            'cant_total_cuentas'    => count($lista_cuentas),
            'lista_cuentas'         => $lista_cuentas
        ];
    }

    /**
     * Detecta registros en dbo.Cif_Produccion asignados a un proceso específico (distinto de los pools
     * globales PERMAI, ENERGIA, ORDEN_COMPRA, REMUNERACION) en un centro donde no existe producción
     * registrada en el periodo, respetando las reglas de redirección de centro de web.servicio_cif_produccion.
     *
     * @param string $cod_empr
     * @param string $fechainicio YYYY-MM-DD
     * @param string $fechafin YYYY-MM-DD
     * @return array
     */
    protected function detectarCifSinProduccion($cod_empr, $fechainicio, $fechafin)
    {
        $cif_rows = DB::connection('sqlsrv')->select("
            SELECT LTRIM(RTRIM(COD_CENTRO)) AS cod_centro,
                   LTRIM(RTRIM(PROCESO)) AS proceso,
                   LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) AS cta,
                   COUNT(*) AS cant,
                   SUM(CAST(saldo AS FLOAT)) AS total_cif
            FROM dbo.Cif_Produccion (NOLOCK)
            WHERE COD_EMPR = ?
              AND FEC_PERIODO BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
              AND PROCESO IS NOT NULL
              AND LTRIM(RTRIM(PROCESO)) <> ''
              AND UPPER(LTRIM(RTRIM(PROCESO))) NOT IN ('PERMAI', 'ENERGIA', 'ORDEN_COMPRA', 'REMUNERACION')
            GROUP BY LTRIM(RTRIM(COD_CENTRO)), LTRIM(RTRIM(PROCESO)), LTRIM(RTRIM(TXT_CUENTA_CONTABLE))
            HAVING ABS(SUM(CAST(saldo AS FLOAT))) > 0.009
            ORDER BY LTRIM(RTRIM(COD_CENTRO)), LTRIM(RTRIM(PROCESO)), LTRIM(RTRIM(TXT_CUENTA_CONTABLE))
        ", [$cod_empr, $fechainicio, $fechafin]);

        if (empty($cif_rows)) {
            return [
                'por_cuenta'    => [],
                'lista'         => [],
                'total_general' => 0.00,
                'cant_general'  => 0,
            ];
        }

        // Producciones reales registradas en el periodo por centro y proceso
        $prod_rows = DB::connection('sqlsrv')->select("
            SELECT LTRIM(RTRIM(COD_CENTRO)) AS cod_centro,
                   MAX(LTRIM(RTRIM(NOM_CENTRO))) AS nom_centro,
                   UPPER(REPLACE(LTRIM(RTRIM(PROCESO)), ' ', '')) AS proc_norm,
                   COUNT(*) AS cant
            FROM dbo.tb_DatosKardex (NOLOCK)
            WHERE COD_EMPR = ?
              AND COD_EMPR = COD_EMPR_PROPIETARIO
              AND FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
              AND TIPO = 'E'
              AND (OPERACION LIKE '%PRODUCCION%' OR ISNULL(COD_PRODUCCION, '') <> '')
              AND ISNULL(LTRIM(RTRIM(PROCESO)), '') <> ''
            GROUP BY LTRIM(RTRIM(COD_CENTRO)), UPPER(REPLACE(LTRIM(RTRIM(PROCESO)), ' ', ''))
        ", [$cod_empr, $fechainicio, $fechafin]);

        $prod_map = [];
        $nombres_centro = [
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000002' => 'LIMA',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
        ];
        foreach ($prod_rows as $pr) {
            $cen   = trim((string) $pr->cod_centro);
            $pnorm = strtoupper(str_replace(' ', '', trim((string) $pr->proc_norm)));
            $prod_map[$cen . '|' . $pnorm] = intval($pr->cant);
            if (!empty($pr->nom_centro)) {
                $nombres_centro[$cen] = trim((string) $pr->nom_centro);
            }
        }

        $por_cuenta    = [];
        $lista         = [];
        $total_general = 0.00;
        $cant_general  = 0;

        foreach ($cif_rows as $cr) {
            $cen       = trim((string) $cr->cod_centro);
            $proc      = trim((string) $cr->proceso);
            $proc_norm = strtoupper(str_replace(' ', '', $proc));
            $cta       = trim((string) $cr->cta);
            $cant      = intval($cr->cant);
            $monto     = round(floatval($cr->total_cif), 2);

            // Reglas de absorción de centro de web.servicio_cif_produccion
            $cen_efectivo = $cen;
            if ($cod_empr === 'IACHEM0000010394' && $cen === 'CEN0000000000006') {
                $cen_efectivo = 'CEN0000000000001';
            } elseif ($cod_empr === 'IACHEM0000007086' && $cen === 'CEN0000000000001' && $proc_norm !== 'EMBOLSADO') {
                $cen_efectivo = 'CEN0000000000004';
            }

            if (isset($prod_map[$cen_efectivo . '|' . $proc_norm])) {
                continue;
            }

            $nom_centro = $nombres_centro[$cen] ?? $cen;
            $item = [
                'cod_centro' => $cen,
                'nom_centro' => $nom_centro,
                'proceso'    => $proc,
                'nro_cuenta' => $cta,
                'cant'       => $cant,
                'total'      => $monto,
            ];
            $lista[] = $item;

            if (!isset($por_cuenta[$cta])) {
                $por_cuenta[$cta] = [
                    'total'    => 0.00,
                    'cant'     => 0,
                    'detalles' => [],
                ];
            }
            $por_cuenta[$cta]['total']      = round($por_cuenta[$cta]['total'] + $monto, 2);
            $por_cuenta[$cta]['cant']      += $cant;
            $por_cuenta[$cta]['detalles'][] = $item;

            $total_general = round($total_general + $monto, 2);
            $cant_general += $cant;
        }

        return [
            'por_cuenta'    => $por_cuenta,
            'lista'         => $lista,
            'total_general' => $total_general,
            'cant_general'  => $cant_general,
        ];
    }

    /**
     * Obtiene los nombres de cuentas contables (WEB.cuentacontables con respaldo en dbo.Cif_Produccion)
     * para cuentas operativas que no vinieron en el Balance de Comprobación.
     *
     * @param string $cod_empr
     * @param int    $anio
     * @param array  $cuentas
     * @param string $fechainicio
     * @param string $fechafin
     * @return array
     */
    private function obtenerNombresCuentasContables($cod_empr, $anio, $cuentas, $fechainicio, $fechafin)
    {
        $nombres_map = [];
        if (empty($cuentas)) {
            return $nombres_map;
        }

        $placeholders = implode(',', array_fill(0, count($cuentas), '?'));
        $rows = DB::connection('sqlsrv')->select("
            SELECT LTRIM(RTRIM(nro_cuenta)) AS nro_cuenta, MAX(LTRIM(RTRIM(nombre))) AS nombre
            FROM WEB.cuentacontables WITH (NOLOCK)
            WHERE empresa_id = ? AND anio = ? AND LTRIM(RTRIM(nro_cuenta)) IN ($placeholders)
            GROUP BY LTRIM(RTRIM(nro_cuenta))
        ", array_merge([$cod_empr, (int) $anio], $cuentas));

        foreach ($rows as $r) {
            if (!empty(trim((string) $r->nombre))) {
                $nombres_map[trim((string) $r->nro_cuenta)] = trim((string) $r->nombre);
            }
        }

        $faltantes = array_values(array_diff($cuentas, array_keys($nombres_map)));
        if (!empty($faltantes)) {
            $ph2 = implode(',', array_fill(0, count($faltantes), '?'));
            $rows_cif = DB::connection('sqlsrv')->select("
                SELECT LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) AS nro_cuenta, MAX(LTRIM(RTRIM(nombre))) AS nombre
                FROM dbo.Cif_Produccion WITH (NOLOCK)
                WHERE COD_EMPR = ? AND FEC_PERIODO BETWEEN ? AND ? AND LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) IN ($ph2)
                GROUP BY LTRIM(RTRIM(TXT_CUENTA_CONTABLE))
            ", array_merge([$cod_empr, $fechainicio, $fechafin], $faltantes));

            foreach ($rows_cif as $rc) {
                if (!empty(trim((string) $rc->nombre))) {
                    $nombres_map[trim((string) $rc->nro_cuenta)] = trim((string) $rc->nombre);
                }
            }
        }

        return $nombres_map;
    }

    /**
     * Consulta el balance general detallado a nivel 6 mediante el SP WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA
     */
    private function obtenerBalanceGeneralDetalladoNivel6($cod_anio, $cod_empresa, $cod_periodo_ini, $cod_periodo_fin)
    {
        $lista_balance = [];
        $envio = 'D';
        $nivel = 6;

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA 
            @COD_ANIO = ?,
            @COD_EMPRESA = ?,
            @COD_PERIODO_INI = ?,
            @COD_PERIODO_FIN = ?,
            @ENVIO = ?');

        $stmt->bindParam(1, $cod_anio, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_periodo_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $cod_periodo_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $envio, PDO::PARAM_STR);
        $stmt->execute();

        $data = $stmt->fetchAll();

        foreach ($data as $row) {
            if (isset($row[0]) && strlen(trim($row[0])) == $nivel) {
                $lista_balance[] = $row;
            }
        }

        return $lista_balance;
    }

    /**
     * Mapeo de Costo Calculado por cuenta contable desde web.costo_produccion_detalle
     */
    private function obtenerCostoCalculadoPorCuentaPT($empresa_id, $fechainicio, $fechafin, $depr_map = [])
    {
        $map_calculado = [];

        try {
            $cif_map_periodo = DB::connection('sqlsrv')->select("
                SELECT LTRIM(RTRIM(nombre)) as nombre, LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) as cta, SUM(saldo) as total_saldo
                FROM dbo.Cif_Produccion (NOLOCK)
                WHERE COD_EMPR = ? AND FEC_PERIODO BETWEEN ? AND ? AND ISNULL(nombre, '') <> ''
                GROUP BY LTRIM(RTRIM(nombre)), LTRIM(RTRIM(TXT_CUENTA_CONTABLE))
                ORDER BY SUM(saldo) ASC
            ", [$empresa_id, $fechainicio, $fechafin]);
            $map_nombre_cta = [];
            foreach ($cif_map_periodo as $cm) {
                $map_nombre_cta[mb_strtoupper(trim($cm->nombre), 'UTF-8')] = trim($cm->cta);
            }

            $cif_map_hist = DB::connection('sqlsrv')->select("
                SELECT LTRIM(RTRIM(nombre)) as nombre, LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) as cta, SUM(saldo) as total_saldo
                FROM dbo.Cif_Produccion (NOLOCK)
                WHERE COD_EMPR = ? AND ISNULL(nombre, '') <> ''
                GROUP BY LTRIM(RTRIM(nombre)), LTRIM(RTRIM(TXT_CUENTA_CONTABLE))
                ORDER BY SUM(saldo) ASC
            ", [$empresa_id]);
            $map_nombre_cta_hist = [];
            foreach ($cif_map_hist as $cm) {
                $map_nombre_cta_hist[mb_strtoupper(trim($cm->nombre), 'UTF-8')] = trim($cm->cta);
            }

            $map_fijos = [
                'COSTO POR ESTIBA Y DESESTIBA DE PRODUCTO' => '901144',
                'COSTO POR ESTIBA Y DESESTIBA DE PRODUCTO TERMINADO' => '901144',
                'COSTO POR ESTIBA Y DESESTIBA DE PRODUCTO TERMINADO Y SUBPRODUCTO TERMINADO' => '901144',
                'COSTO POR FLETE - PRODUCTOS TERMINADOS Y' => '901141',
                'COSTO POR FLETE - PRODUCTOS TERMINADOS Y SUBPRODUCTOS' => '901141',
                'COSTO - TRANSPORTE DE ARR' => '901141',
                'COSTOS POR ESTIBA' => '901153',
                'COSTO POR ESTIBA Y DESESTIBA DE ARROZ CA' => '901152',
                'COSTO POR ESTIBA Y DESESTIBA DE ARROZ CASCARA' => '901152',
                'POR SERVICIO DE ESTIBA DE ARROZ CASCARA' => '901152',
                'COSTO POR FLETE DE ARROZ CASCARA' => '901151',
                'COSTO POR SECADO EN PAMPA' => '901311',
                'SERVICIO DE BALANZA' => '901312',
                'SERVICIO SECADO INDUSTRIAL DE ARROZ CASCARA' => '901313',
                'SERVICIO DE PILADO DE ARROZ' => '901314',
                'SERVICIO DE SELECTORA' => '901315',
                'SERVICIO DE REPROCESO' => '901318',
                'SERVICIO DE AÑEJAMIENTO' => '901321',
                'SERVICIO DE ENVASADO DE ARROZ CASCARA' => '901323',
                'GASTOS DE SERVICIOS PREST' => '901327',
                'SERVICIO DE ENVASADO DE PACAS Y CASCARILLA' => '901327',
                'ASESORIA Y CONSULTORIA DE PRODUCCION' => '901411',
                'SERVICIO DE TRANSPORTE PERSONAL - VIAJE' => '901412',
                'ALOJAMIENTO - PRODUCCION' => '901413',
                'ALIMENTACION - PRODUCCION' => '901415',
                'OTROS SERVICIOS DE PRODUCCION' => '901911',
                'ANALISIS DE AFLATOXINAS Y PESTICIDAS EN' => '902212',
                'ANALISIS MICROBIOLOGICO-CALIDAD' => '902214',
                'SEGURO DE EDIFICACIONES' => '902218',
                'MANTENIMIENTO DE INMUEBLE' => '902221',
                'MANTENIMIENTO DE INMUEBLES - PRODUCCIÓN' => '902221',
                'MANTENIMIENTO DE MAQUINARIA' => '902222',
                'ALQUILER DE TERRENOS' => '902241',
                'ALQUILER DE EDIFICACIONES - PRODUCCIÓN' => '902242',
                'ALQUILER DE MAQUINARIAS Y EQUIPOS DE EXPLOTACION' => '902243',
                'SUMINISTROS INM, MAQ Y EQ' => '902251',
                'GAS PARA AÑEJADORA' => '903511',
            ];

            $rows = DB::connection('sqlsrv')->select("
                SELECT 
                    d.tipo_det,
                    d.producto_id,
                    p.NOM_PRODUCTO,
                    ISNULL(p.IND_MATERIAL_AUXILIAR, 0) as ind_mat_aux,
                    SUM(d.total) as total_rubro
                FROM web.costo_produccion_detalle d (NOLOCK)
                LEFT JOIN alm.PRODUCTO p (NOLOCK) ON p.COD_PRODUCTO = d.producto_id
                WHERE d.empresa_id = ?
                  AND d.fecha BETWEEN ? AND ?
                GROUP BY d.tipo_det, d.producto_id, p.NOM_PRODUCTO, p.IND_MATERIAL_AUXILIAR
            ", [$empresa_id, $fechainicio, $fechafin]);

            foreach ($rows as $r) {
                $tipo_det = trim($r->tipo_det ?? '');
                $nombre_p = mb_strtoupper(trim($r->NOM_PRODUCTO ?? ''), 'UTF-8');
                $tot      = floatval($r->total_rubro ?? 0);
                $ind_mat  = intval($r->ind_mat_aux ?? 0);

                $cta = null;
                if ($tipo_det === 'CASCARA') {
                    $cta = '901111';
                } elseif ($tipo_det === 'MOD') {
                    $cta = '902111';
                } elseif ($tipo_det === 'MATERIALES') {
                    if ($ind_mat == 1) {
                        $cta = '901121';
                    } else {
                        if (strpos($nombre_p, 'BOBINA') !== false) {
                            $cta = '901125';
                        } elseif (strpos($nombre_p, 'SACO') !== false || strpos($nombre_p, 'BOLSA') !== false || strpos($nombre_p, 'ENVASE') !== false) {
                            $cta = '901124';
                        } else {
                            $cta = '901121';
                        }
                    }
                } elseif ($tipo_det === 'SERVICIOS') {
                    if (isset($map_nombre_cta[$nombre_p])) {
                        $cta = $map_nombre_cta[$nombre_p];
                    } elseif (isset($map_fijos[$nombre_p])) {
                        $cta = $map_fijos[$nombre_p];
                    } elseif (isset($map_nombre_cta_hist[$nombre_p])) {
                        $cta = $map_nombre_cta_hist[$nombre_p];
                    } else {
                        foreach ($map_fijos as $patron => $cta_fija) {
                            if (strpos($nombre_p, $patron) !== false) {
                                $cta = $cta_fija;
                                break;
                            }
                        }
                    }
                }

                if ($cta) {
                    if (!isset($map_calculado[$cta])) {
                        $map_calculado[$cta] = 0.00;
                    }
                    $map_calculado[$cta] += $tot;
                }
            }

            if (isset($depr_map['maquinaria-leasing'])) $map_calculado['902232'] = $depr_map['maquinaria-leasing'];
            $depr_edi_pt = $this->obtenerDepreciacionEdificacionesProduccionPT($depr_map);
            if ($depr_edi_pt > 0) $map_calculado['902233'] = $depr_edi_pt;
            if (isset($depr_map['maquinaria y equipo de explotacion - prod'])) $map_calculado['902234'] = $depr_map['maquinaria y equipo de explotacion - prod'];
            if (isset($depr_map['equipos diversos - prod'])) $map_calculado['902237'] = $depr_map['equipos diversos - prod'];
            if (isset($depr_map['software - prod'])) $map_calculado['902238'] = $depr_map['software - prod'];

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error al calcular mapa prorrateado en ValidacionCuentasPTTrait', [
                'error' => $e->getMessage(),
            ]);
        }

        return $map_calculado;
    }

    /**
     * Suma la depreciación de Edificaciones de Producción (cuenta 902233) consolidando
     * la clasificación histórica ('Edificaciones Produccion') y la vigente desde Noviembre 2026 ('Edificaciones').
     * Nota: $depr_map ya viene filtrado previamente por centro_costo = 'Produccion'.
     *
     * @param array $depr_map
     * @return float
     */
    private function obtenerDepreciacionEdificacionesProduccionPT($depr_map)
    {
        return floatval(isset($depr_map['edificaciones produccion']) ? $depr_map['edificaciones produccion'] : 0.00)
             + floatval(isset($depr_map['depreciación de edificaciones-produc']) ? $depr_map['depreciación de edificaciones-produc'] : 0.00)
             + floatval(isset($depr_map['edificaciones']) ? $depr_map['edificaciones'] : 0.00);
    }

    /**
     * Concilia y valida los comprobantes de compras de COMERCIALIZACIÓN e IMPORTACIÓN
     * registrados en tb_DatosKardex (que ingresarán a ALM.REGISTRO_KARDEX)
     * frente a los asientos contables registrados en el Debe de la Cuenta 201111 (Mercaderías).
     *
     * @param string $cod_empr Código de empresa
     * @param string $fecha_ini Fecha de inicio (YYYY-MM-DD)
     * @param string $fecha_fin Fecha de fin (YYYY-MM-DD)
     * @return array Estructura con resumen, totales y detalle documento por documento
     */
    public function ConciliarComprasCuenta201111PT($cod_empr, $fecha_ini, $fecha_fin)
    {
        // 1. Obtener Compras Operativas de tb_DatosKardex para Comercialización e Importación
        $kardex_compras = DB::connection('sqlsrv')->select("
            SELECT 
                t1.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                MAX(t1.COD_CENTRO) AS COD_CENTRO,
                MAX(t1.NOM_CENTRO) AS NOM_CENTRO,
                ISNULL(NULLIF(t1.NRO_DOC, ''), 'S/N') AS COMPROBANTE,
                MAX(t1.RUC) AS RUC,
                MAX(t1.CLIENTE) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, t1.FEC_EMISION, 103)) AS FECHA_EMISION,
                MAX(t1.NOM_PRODUCTO) AS NOM_PRODUCTO,
                MAX(CASE 
                    WHEN t1.COD_PRODUCTO = 'PRD0000000016144' OR t1.TIP_CON = 'IMP' THEN 'IMPORTACION'
                    ELSE 'COMERCIALIZACION'
                END) AS PROCESO_KARDEX,
                MAX(t1.OPERACION) AS OPERACION,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT)) AS CANTIDAD,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(ISNULL(NULLIF(t1.COSTO_ORI, 0), t1.CAN_PRECIO_COSTO) AS FLOAT)) AS TOTAL_SOLES
            FROM dbo.tb_DatosKardex(NOLOCK) t1
            LEFT JOIN STD.EMPRESA(NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.TIPO = 'E'
              AND t1.COD_EMPR = t1.COD_EMPR_PROPIETARIO
              AND (t1.COD_OPERACION = 'CPR' OR t1.OPERACION LIKE '%COMPRA%' OR t1.OPERACION LIKE '%FACTURA%')
              AND (t1.PROCESO IN ('COMERCIALIZACION', 'IMPORTACION') 
                   OR t1.TIP_CON = 'IMP' 
                   OR t1.COD_PRODUCTO = 'PRD0000000016144'
                   OR (t1.TIP_CON NOT IN ('FER', 'ENV', 'BOB') AND t1.NOM_PRODUCTO NOT LIKE '%CASCARA%' AND t1.NOM_PRODUCTO NOT LIKE '%CÁSCARA%'))
            GROUP BY t1.COD_EMPR, ISNULL(NULLIF(t1.NRO_DOC, ''), 'S/N')
            ORDER BY MIN(t1.FEC_EMISION) ASC, COMPROBANTE ASC
        ", [$cod_empr, $fecha_ini, $fecha_fin]);

        // 1.1 Incorporar Gastos Vinculados (Fletes 201111 trazables 1-a-1) que ingresan como filas visibles al Kardex
        if (method_exists($this, 'obtenerTramosGastosVinculadosFlete')) {
            $tramosFleteVal = $this->obtenerTramosGastosVinculadosFlete($cod_empr, $fecha_ini, $fecha_fin, '');
            if (!empty($tramosFleteVal)) {
                $nomEmpGvk = DB::connection('sqlsrv')->table('STD.EMPRESA')->where('COD_EMPR', $cod_empr)->value('NOM_EMPR') ?? '';
                $fletesAgrupados = [];
                foreach ($tramosFleteVal as $tf) {
                    $compKey = trim((string)$tf['nro_serie']);
                    if (!isset($fletesAgrupados[$compKey])) {
                        $fletesAgrupados[$compKey] = (object)[
                            'COD_EMPR'       => $cod_empr,
                            'NOMBRE_EMPRESA' => $nomEmpGvk,
                            'COD_CENTRO'     => $tf['cod_centro'],
                            'NOM_CENTRO'     => $tf['nom_centro'],
                            'COMPROBANTE'    => $compKey,
                            'RUC'            => $tf['ruc'],
                            'PROVEEDOR'      => $tf['cliente'],
                            'FECHA_EMISION'  => date('d/m/Y', strtotime($tf['fec_emision'])),
                            'NOM_PRODUCTO'   => $tf['nom_producto'],
                            'PROCESO_KARDEX' => $tf['tipo_kx'] ?? 'COMERCIALIZACION',
                            'OPERACION'      => $tf['operacion'] ?? 'GASTO VINCULADO - FLETE',
                            'CANTIDAD'       => 0.0,
                            'TOTAL_SOLES'    => 0.0,
                        ];
                    }
                    $fletesAgrupados[$compKey]->TOTAL_SOLES = round($fletesAgrupados[$compKey]->TOTAL_SOLES + floatval($tf['monto']), 4);
                }
                foreach ($fletesAgrupados as $fg) {
                    $kardex_compras[] = $fg;
                }
            }
        }

        // 2. Obtener Asientos Contables en el Debe de la Cuenta 201111 (Mercaderías) filtrando por período contable (CON.PERIODO)
        $anio_201111    = date('Y', strtotime($fecha_ini));
        $mes_ini_201111 = intval(date('m', strtotime($fecha_ini)));
        $mes_fin_201111 = intval(date('m', strtotime($fecha_fin)));

        $contable_compras = DB::connection('sqlsrv')->select("
            SELECT 
                AST.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO) AS COMPROBANTE,
                MAX(COALESCE(EMP_CLI.NRO_DOCUMENTO, AST.COD_EMPR_CLI)) AS RUC,
                MAX(COALESCE(EMP_CLI.NOM_EMPR, AST.TXT_EMPR_CLI)) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, AST.FEC_ASIENTO, 103)) AS FECHA_EMISION,
                MIN(AST.NRO_ASIENTO) AS NUMERO_ASIENTO,
                MIN(AST.COD_ASIENTO) AS NRO_LIBRO,
                MIN(ASTMOV.TXT_GLOSA) AS GLOSA,
                MAX(ASTMOV.TXT_CUENTA_CONTABLE) AS CUENTA,
                SUM(ROUND(ASTMOV.CAN_DEBE_MN, 4)) AS DEBE_SOLES
            FROM WEB.asientos (NOLOCK) AS AST
            INNER JOIN CON.PERIODO (NOLOCK) AS PR ON AST.COD_PERIODO = PR.COD_PERIODO
            INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            LEFT JOIN STD.EMPRESA (NOLOCK) E ON AST.COD_EMPR = E.COD_EMPR
            LEFT JOIN STD.EMPRESA (NOLOCK) EMP_CLI ON EMP_CLI.COD_EMPR = IIF(ASTMOV.COD_EMPR_CLI_REF IS NULL OR ASTMOV.COD_EMPR_CLI_REF = '', AST.COD_EMPR_CLI, ASTMOV.COD_EMPR_CLI_REF)
            WHERE ASTMOV.TXT_CUENTA_CONTABLE LIKE '201111%'
              AND AST.COD_EMPR = ?
              AND PR.COD_ANIO = ?
              AND CAST(PR.COD_MES AS INT) BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000'
              AND AST.TXT_CATEGORIA_TIPO_ASIENTO NOT LIKE '%APERTURA%'
              AND (AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%COMPRA%' OR AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' OR AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%DIARIO%')
              AND ASTMOV.CAN_DEBE_MN > 0
              AND REPLACE(REPLACE(ISNULL(AST.NRO_SERIE, '') + ISNULL(AST.NRO_DOC, ''), '-', ''), '0', '') <> ''
            GROUP BY 
                AST.COD_EMPR,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO)
            ORDER BY MIN(AST.FEC_ASIENTO) ASC, COMPROBANTE ASC
        ", [$cod_empr, $anio_201111, $mes_ini_201111, $mes_fin_201111]);

        // Helpers de normalización
        $normalizar_doc = function($doc) {
            $doc = strtoupper(trim((string)$doc));
            if (empty($doc) || $doc === 'S/N') return 'S/N';
            if (preg_match('/^([A-Z0-9]+)[\s\-\_\/]+([0-9]+)$/', $doc, $m)) {
                $correlativo = ltrim($m[2], '0');
                if ($correlativo === '') $correlativo = '0';
                return $m[1] . '-' . $correlativo;
            }
            // Comprobantes con múltiples separadores numéricos en el correlativo (ej. 2026-0227-0228 -> 2026-2270228)
            if (preg_match('/^([A-Z0-9]+)[\s\-\_\/]+([0-9]+(?:[\s\-\_\/]+[0-9]+)+)$/', $doc, $m)) {
                $correlativo = ltrim(preg_replace('/[^0-9]/', '', $m[2]), '0');
                if ($correlativo === '') $correlativo = '0';
                return $m[1] . '-' . $correlativo;
            }
            if (preg_match('/^([A-Z0-9]{4})(0*)([1-9][0-9]*)$/', $doc, $m)) {
                return $m[1] . '-' . $m[3];
            }
            return preg_replace('/[^A-Z0-9]/', '', $doc);
        };

        $normalizar_ruc = function($ruc) {
            $r = preg_replace('/[^0-9]/', '', trim((string)$ruc));
            return (strlen($r) >= 8) ? $r : 'S/RUC';
        };

        // 3. Preparar listas
        $k_list = [];
        $total_kardex = 0.00;
        foreach ($kardex_compras as $k) {
            $k_arr = (array)$k;
            $raw_doc = $k_arr['COMPROBANTE'] ?? '';
            $sub_docs = [];
            foreach (explode(',', $raw_doc) as $p) {
                $n = $normalizar_doc($p);
                if ($n !== '' && $n !== 'S/N') {
                    $sub_docs[] = $n;
                }
            }
            $k_arr['DOC_NORM']   = $normalizar_doc($raw_doc);
            $k_arr['DOCS_NORM']  = array_unique($sub_docs);
            $k_arr['RUC_NORM']   = $normalizar_ruc($k_arr['RUC'] ?? '');
            $k_arr['MATCHED']    = false;
            $total_kardex += floatval($k_arr['TOTAL_SOLES'] ?? 0);
            $k_list[] = $k_arr;
        }

        // 3.1 Reversiones explícitas en el Haber de la 201111 del mismo período (ej. REVE INV-)
        //     para excluir 1 a 1 comprobantes revertidos al 100% que no existen en Kardex.
        $kDocsSet = [];
        foreach ($k_list as $k_item_doc) {
            if (!empty($k_item_doc['DOC_NORM']) && $k_item_doc['DOC_NORM'] !== 'S/N') {
                $kDocsSet[$k_item_doc['DOC_NORM']] = true;
            }
            foreach ($k_item_doc['DOCS_NORM'] as $dn) {
                $kDocsSet[$dn] = true;
            }
        }

        $reversiones_201111_raw = DB::connection('sqlsrv')->select("
            SELECT
                AST.COD_ASIENTO,
                MAX(COALESCE(EMP_CLI.NRO_DOCUMENTO, AST.COD_EMPR_CLI)) AS RUC,
                SUM(ROUND(ASTMOV.CAN_HABER_MN, 4)) AS HABER_SOLES
            FROM WEB.asientos (NOLOCK) AS AST
            INNER JOIN CON.PERIODO (NOLOCK) AS PR ON AST.COD_PERIODO = PR.COD_PERIODO
            INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            LEFT JOIN STD.EMPRESA (NOLOCK) EMP_CLI ON EMP_CLI.COD_EMPR = IIF(ASTMOV.COD_EMPR_CLI_REF IS NULL OR ASTMOV.COD_EMPR_CLI_REF = '', AST.COD_EMPR_CLI, ASTMOV.COD_EMPR_CLI_REF)
            WHERE ASTMOV.TXT_CUENTA_CONTABLE LIKE '201111%'
              AND AST.COD_EMPR = ?
              AND PR.COD_ANIO = ?
              AND CAST(PR.COD_MES AS INT) BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND AST.COD_ASIENTO NOT LIKE 'ASCBIV%'
              AND ASTMOV.CAN_HABER_MN > 0
              AND (
                  UPPER(LTRIM(RTRIM(ISNULL(AST.NRO_SERIE, '')))) LIKE 'REVE%'
                  OR UPPER(ISNULL(AST.TXT_GLOSA, '')) LIKE '%REVE INVOICE%'
              )
            GROUP BY AST.COD_ASIENTO
        ", [$cod_empr, $anio_201111, $mes_ini_201111, $mes_fin_201111]);

        $reversiones_201111 = [];
        foreach ($reversiones_201111_raw as $rev) {
            $reversiones_201111[] = [
                'RUC_NORM'    => $normalizar_ruc($rev->RUC ?? ''),
                'HABER_SOLES' => floatval($rev->HABER_SOLES ?? 0),
                'USADO'       => false,
            ];
        }

        $c_list = [];
        $total_contable = 0.00;
        foreach ($contable_compras as $c) {
            $c_arr = (array)$c;
            $raw_doc = trim($c_arr['COMPROBANTE'] ?? '');
            if (str_replace(['-', ' ', '0', '/'], '', $raw_doc) === '') {
                continue;
            }
            $c_arr['DOC_NORM'] = $normalizar_doc($raw_doc);
            $c_arr['RUC_NORM'] = $normalizar_ruc($c_arr['RUC'] ?? '');
            $c_arr['MATCHED']  = false;

            // Excluir 1 a 1 comprobantes ya revertidos en el mismo período (mismo proveedor y monto)
            // solo cuando el comprobante no está presente en Kardex.
            if (!isset($kDocsSet[$c_arr['DOC_NORM']]) && !empty($reversiones_201111)) {
                $es_revertido = false;
                $debe_c = floatval($c_arr['DEBE_SOLES'] ?? 0);
                foreach ($reversiones_201111 as &$rev_item) {
                    if ($rev_item['USADO']) {
                        continue;
                    }
                    if ($rev_item['RUC_NORM'] === $c_arr['RUC_NORM'] && abs($debe_c - $rev_item['HABER_SOLES']) < 0.01) {
                        $rev_item['USADO'] = true;
                        $es_revertido = true;
                        break;
                    }
                }
                unset($rev_item);
                if ($es_revertido) {
                    continue;
                }
            }

            $total_contable += floatval($c_arr['DEBE_SOLES'] ?? 0);
            $c_list[] = $c_arr;
        }

        $lista_conciliada = [];
        $cant_coinciden = 0;
        $cant_solo_kardex = 0;
        $cant_solo_contable = 0;

        // PASO 1: Coincidencia de comprobantes
        foreach ($k_list as &$k_item) {
            if ($k_item['MATCHED'] || empty($k_item['DOCS_NORM'])) continue;

            $matches_contables = [];
            foreach ($c_list as &$c_item) {
                if ($c_item['MATCHED']) continue;

                $matchDoc = in_array($c_item['DOC_NORM'], $k_item['DOCS_NORM']) || ($k_item['DOC_NORM'] === $c_item['DOC_NORM']);

                if ($matchDoc) {
                    $c_item['MATCHED'] = true;
                    $matches_contables[] = $c_item;
                }
            }
            unset($c_item);

            if (!empty($matches_contables)) {
                $k_item['MATCHED'] = true;
                $cant_coinciden++;

                $debe_consolidado = 0.0;
                $comprobantes_cta = [];
                $asientos_cta = [];
                $libros_cta = [];
                $glosas_cta = [];
                $fecha_cta = $matches_contables[0]['FECHA_EMISION'] ?? '';
                $prov_cta = $matches_contables[0]['PROVEEDOR'] ?? '';
                $ruc_cta = $matches_contables[0]['RUC'] ?? '';
                $cuenta_cta = $matches_contables[0]['CUENTA'] ?? '';

                foreach ($matches_contables as $mc) {
                    $debe_consolidado += floatval($mc['DEBE_SOLES'] ?? 0);
                    if (!empty($mc['COMPROBANTE']) && !in_array($mc['COMPROBANTE'], $comprobantes_cta)) {
                        $comprobantes_cta[] = trim($mc['COMPROBANTE']);
                    }
                    if (!empty($mc['NUMERO_ASIENTO']) && !in_array($mc['NUMERO_ASIENTO'], $asientos_cta)) {
                        $asientos_cta[] = trim($mc['NUMERO_ASIENTO']);
                    }
                    if (!empty($mc['NRO_LIBRO']) && !in_array($mc['NRO_LIBRO'], $libros_cta)) {
                        $libros_cta[] = trim($mc['NRO_LIBRO']);
                    }
                    if (!empty($mc['GLOSA']) && !in_array($mc['GLOSA'], $glosas_cta)) {
                        $glosas_cta[] = trim($mc['GLOSA']);
                    }
                }

                $k_tot = floatval($k_item['TOTAL_SOLES'] ?? 0);
                $diferencia = round($k_tot - $debe_consolidado, 2);
                $estado = (abs($diferencia) < 1.0) ? 'COINCIDE' : 'DIFERENCIA';

                $lista_conciliada[] = [
                    'tipo'               => $estado,
                    'comprobante'        => $k_item['COMPROBANTE'],
                    'proceso_kardex'     => $k_item['PROCESO_KARDEX'] ?? 'COMERCIALIZACION',
                    'kardex_centro'      => $k_item['NOM_CENTRO'] ?? '',
                    'kardex_fecha'       => $k_item['FECHA_EMISION'] ?? '',
                    'kardex_ruc'         => $k_item['RUC'] ?? '',
                    'kardex_proveedor'   => $k_item['PROVEEDOR'] ?? '',
                    'kardex_producto'    => $k_item['NOM_PRODUCTO'] ?? '',
                    'kardex_operacion'   => $k_item['OPERACION'] ?? '',
                    'kardex_cantidad'    => floatval($k_item['CANTIDAD'] ?? 0),
                    'kardex_total'       => $k_tot,
                    'contable_fecha'     => $fecha_cta,
                    'contable_asiento'   => implode(', ', $asientos_cta),
                    'contable_libro'     => implode(', ', $libros_cta),
                    'contable_cuenta'    => $cuenta_cta ?: '201111',
                    'contable_glosa'     => implode(' | ', $glosas_cta),
                    'contable_ruc'       => $ruc_cta,
                    'contable_proveedor' => $prov_cta,
                    'contable_total'     => $debe_consolidado,
                    'diferencia'         => $diferencia
                ];
            }
        }
        unset($k_item);

        // PASO 2: Items solo en tb_DatosKardex
        foreach ($k_list as $k_item) {
            if (!$k_item['MATCHED']) {
                $cant_solo_kardex++;
                $k_tot = floatval($k_item['TOTAL_SOLES'] ?? 0);
                $lista_conciliada[] = [
                    'tipo'               => 'SOLO_KARDEX',
                    'comprobante'        => $k_item['COMPROBANTE'],
                    'proceso_kardex'     => $k_item['PROCESO_KARDEX'] ?? 'COMERCIALIZACION',
                    'kardex_centro'      => $k_item['NOM_CENTRO'] ?? '',
                    'kardex_fecha'       => $k_item['FECHA_EMISION'] ?? '',
                    'kardex_ruc'         => $k_item['RUC'] ?? '',
                    'kardex_proveedor'   => $k_item['PROVEEDOR'] ?? '',
                    'kardex_producto'    => $k_item['NOM_PRODUCTO'] ?? '',
                    'kardex_operacion'   => $k_item['OPERACION'] ?? '',
                    'kardex_cantidad'    => floatval($k_item['CANTIDAD'] ?? 0),
                    'kardex_total'       => $k_tot,
                    'contable_fecha'     => '-',
                    'contable_asiento'   => '-',
                    'contable_libro'     => '-',
                    'contable_cuenta'    => '201111',
                    'contable_glosa'     => 'Sin asiento registrado en Cuenta 201111',
                    'contable_ruc'       => '-',
                    'contable_proveedor' => '-',
                    'contable_total'     => 0.00,
                    'diferencia'         => $k_tot
                ];
            }
        }

        // PASO 3: Items solo en Contabilidad (Debe 201111)
        foreach ($c_list as $c_item) {
            if (!$c_item['MATCHED']) {
                $cant_solo_contable++;
                $c_tot = floatval($c_item['DEBE_SOLES'] ?? 0);
                $lista_conciliada[] = [
                    'tipo'               => 'SOLO_CONTABLE',
                    'comprobante'        => $c_item['COMPROBANTE'],
                    'proceso_kardex'     => 'COMERCIALIZACION / IMPORTACION',
                    'kardex_centro'      => '-',
                    'kardex_fecha'       => '-',
                    'kardex_ruc'         => '-',
                    'kardex_proveedor'   => '-',
                    'kardex_producto'    => 'No registrado en tb_DatosKardex',
                    'kardex_operacion'   => '-',
                    'kardex_cantidad'    => 0,
                    'kardex_total'       => 0.00,
                    'contable_fecha'     => $c_item['FECHA_EMISION'] ?? '',
                    'contable_asiento'   => $c_item['NUMERO_ASIENTO'] ?? '',
                    'contable_libro'     => $c_item['NRO_LIBRO'] ?? '',
                    'contable_cuenta'    => $c_item['CUENTA'] ?? '201111',
                    'contable_glosa'     => $c_item['GLOSA'] ?? '',
                    'contable_ruc'       => $c_item['RUC'] ?? '',
                    'contable_proveedor' => $c_item['PROVEEDOR'] ?? '',
                    'contable_total'     => $c_tot,
                    'diferencia'         => -$c_tot
                ];
            }
        }

        return [
            'cod_empr'           => $cod_empr,
            'total_kardex'       => $total_kardex,
            'total_contable'     => $total_contable,
            'diferencia_total'   => round($total_kardex - $total_contable, 2),
            'cant_kardex'        => count($k_list),
            'cant_contable'      => count($c_list),
            'cant_coinciden'     => $cant_coinciden,
            'cant_solo_kardex'   => $cant_solo_kardex,
            'cant_solo_contable' => $cant_solo_contable,
            'lista_conciliada'   => $lista_conciliada
        ];
    }

    /**
     * Concilia y valida los comprobantes de compras de FERTILIZANTES
     * registrados en tb_DatosKardex (evaluando si ingresarán a ALM.REGISTRO_KARDEX
     * o si se omiten en CEN0000000000001 y CEN0000000000002 según LlenarMateriaPrimaKardex)
     * frente a los asientos contables registrados en el Debe de la Cuenta 201113 (Mercaderías Fertilizantes).
     *
     * @param string $cod_empr Código de empresa
     * @param string $fecha_ini Fecha de inicio (YYYY-MM-DD)
     * @param string $fecha_fin Fecha de fin (YYYY-MM-DD)
     * @return array Estructura con resumen, totales y detalle documento por documento
     */
    public function ConciliarComprasCuenta201113PT($cod_empr, $fecha_ini, $fecha_fin)
    {
        // 1. Obtener Compras de Fertilizantes en tb_DatosKardex
        $kardex_compras = DB::connection('sqlsrv')->select("
            SELECT 
                t1.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                MAX(t1.COD_CENTRO) AS COD_CENTRO,
                MAX(t1.NOM_CENTRO) AS NOM_CENTRO,
                ISNULL(NULLIF(t1.NRO_DOC, ''), 'S/N') AS COMPROBANTE,
                MAX(t1.RUC) AS RUC,
                MAX(t1.CLIENTE) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, t1.FEC_EMISION, 103)) AS FECHA_EMISION,
                MAX(t1.NOM_PRODUCTO) AS NOM_PRODUCTO,
                'FERTILIZANTES' AS PROCESO_KARDEX,
                MAX(t1.OPERACION) AS OPERACION,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT)) AS CANTIDAD,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(ISNULL(NULLIF(t1.COSTO_ORI, 0), t1.CAN_PRECIO_COSTO) AS FLOAT)) AS TOTAL_SOLES
            FROM dbo.tb_DatosKardex(NOLOCK) t1
            LEFT JOIN STD.EMPRESA(NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.TIPO = 'E'
              AND t1.COD_EMPR = t1.COD_EMPR_PROPIETARIO
              AND (t1.COD_OPERACION = 'CPR' OR t1.OPERACION LIKE '%COMPRA%' OR t1.OPERACION LIKE '%FACTURA%')
              AND (t1.TIP_CON = 'FER' OR t1.PROCESO = 'FERTILIZANTES' OR t1.PROCESO LIKE '%FERTILIZ%')
            GROUP BY t1.COD_EMPR, ISNULL(NULLIF(t1.NRO_DOC, ''), 'S/N')
            ORDER BY MIN(t1.FEC_EMISION) ASC, COMPROBANTE ASC
        ", [$cod_empr, $fecha_ini, $fecha_fin]);

        // 2. Obtener Asientos Contables en el Debe de la Cuenta 201113 (Mercaderías - Fertilizantes)
        $contable_compras = DB::connection('sqlsrv')->select("
            SELECT 
                AST.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO) AS COMPROBANTE,
                MAX(COALESCE(EMP_CLI.NRO_DOCUMENTO, AST.COD_EMPR_CLI)) AS RUC,
                MAX(COALESCE(EMP_CLI.NOM_EMPR, AST.TXT_EMPR_CLI)) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, AST.FEC_ASIENTO, 103)) AS FECHA_EMISION,
                MIN(AST.NRO_ASIENTO) AS NUMERO_ASIENTO,
                MIN(AST.COD_ASIENTO) AS NRO_LIBRO,
                MIN(ASTMOV.TXT_GLOSA) AS GLOSA,
                MAX(ASTMOV.TXT_CUENTA_CONTABLE) AS CUENTA,
                SUM(ROUND(ASTMOV.CAN_DEBE_MN, 4)) AS DEBE_SOLES
            FROM WEB.asientos (NOLOCK) AS AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            LEFT JOIN STD.EMPRESA (NOLOCK) E ON AST.COD_EMPR = E.COD_EMPR
            LEFT JOIN STD.EMPRESA (NOLOCK) EMP_CLI ON EMP_CLI.COD_EMPR = IIF(ASTMOV.COD_EMPR_CLI_REF IS NULL OR ASTMOV.COD_EMPR_CLI_REF = '', AST.COD_EMPR_CLI, ASTMOV.COD_EMPR_CLI_REF)
            WHERE ASTMOV.TXT_CUENTA_CONTABLE LIKE '201113%'
              AND AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000'
              AND AST.TXT_CATEGORIA_TIPO_ASIENTO NOT LIKE '%APERTURA%'
              AND (AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%COMPRA%' OR AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' OR AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%DIARIO%')
              AND ASTMOV.CAN_DEBE_MN > 0
              AND REPLACE(REPLACE(ISNULL(AST.NRO_SERIE, '') + ISNULL(AST.NRO_DOC, ''), '-', ''), '0', '') <> ''
            GROUP BY 
                AST.COD_EMPR,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO)
            ORDER BY MIN(AST.FEC_ASIENTO) ASC, COMPROBANTE ASC
        ", [$cod_empr, $fecha_ini, $fecha_fin]);

        // Helpers de normalización
        $normalizar_doc = function($doc) {
            $doc = strtoupper(trim((string)$doc));
            if (empty($doc) || $doc === 'S/N') return 'S/N';
            if (preg_match('/^([A-Z0-9]+)[\s\-\_\/]+([0-9]+)$/', $doc, $m)) {
                $correlativo = ltrim($m[2], '0');
                if ($correlativo === '') $correlativo = '0';
                return $m[1] . '-' . $correlativo;
            }
            // Comprobantes con múltiples separadores numéricos en el correlativo (ej. 2026-0227-0228 -> 2026-2270228)
            if (preg_match('/^([A-Z0-9]+)[\s\-\_\/]+([0-9]+(?:[\s\-\_\/]+[0-9]+)+)$/', $doc, $m)) {
                $correlativo = ltrim(preg_replace('/[^0-9]/', '', $m[2]), '0');
                if ($correlativo === '') $correlativo = '0';
                return $m[1] . '-' . $correlativo;
            }
            if (preg_match('/^([A-Z0-9]{4})(0*)([1-9][0-9]*)$/', $doc, $m)) {
                return $m[1] . '-' . $m[3];
            }
            return preg_replace('/[^A-Z0-9]/', '', $doc);
        };

        $normalizar_ruc = function($ruc) {
            $r = preg_replace('/[^0-9]/', '', trim((string)$ruc));
            return (strlen($r) >= 8) ? $r : 'S/RUC';
        };

        // 3. Preparar listas
        $k_list = [];
        $total_kardex = 0.00;
        foreach ($kardex_compras as $k) {
            $k_arr = (array)$k;
            $raw_doc = $k_arr['COMPROBANTE'] ?? '';
            $sub_docs = [];
            foreach (explode(',', $raw_doc) as $p) {
                $n = $normalizar_doc($p);
                if ($n !== '' && $n !== 'S/N') {
                    $sub_docs[] = $n;
                }
            }
            $k_arr['DOC_NORM']   = $normalizar_doc($raw_doc);
            $k_arr['DOCS_NORM']  = array_unique($sub_docs);
            $k_arr['RUC_NORM']   = $normalizar_ruc($k_arr['RUC'] ?? '');
            $k_arr['MATCHED']    = false;

            // Regla de LlenarMateriaPrimaKardex: se omiten en CEN0000000000001 (Chiclayo) y CEN0000000000002 (Lima)
            $centro = $k_arr['COD_CENTRO'] ?? '';
            $k_arr['OMITIDO_KARDEX'] = in_array($centro, ['CEN0000000000001', 'CEN0000000000002']);
            $k_arr['ESTADO_INGRESO_KX'] = $k_arr['OMITIDO_KARDEX'] ? 'NO INGRESA (Omitido en Chiclayo/Lima)' : 'SÍ INGRESA A KARDEX';

            $total_kardex += floatval($k_arr['TOTAL_SOLES'] ?? 0);
            $k_list[] = $k_arr;
        }

        $c_list = [];
        $total_contable = 0.00;
        foreach ($contable_compras as $c) {
            $c_arr = (array)$c;
            $c_arr['DOC_NORM']  = $normalizar_doc($c_arr['COMPROBANTE'] ?? '');
            $c_arr['RUC_NORM']  = $normalizar_ruc($c_arr['RUC'] ?? '');
            $c_arr['MATCHED']   = false;
            $total_contable += floatval($c_arr['DEBE_SOLES'] ?? 0);
            $c_list[] = $c_arr;
        }

        // 4. Conciliar ambas fuentes
        $lista_conciliada = [];
        $cant_coinciden = 0;
        $cant_solo_kardex = 0;
        $cant_solo_contable = 0;

        // PASO 1: Cruce exacto por documento
        foreach ($k_list as &$k_item) {
            foreach ($c_list as &$c_item) {
                if ($c_item['MATCHED']) continue;

                $match = false;
                if ($k_item['DOC_NORM'] !== 'S/N' && $k_item['DOC_NORM'] === $c_item['DOC_NORM']) {
                    $match = true;
                } elseif (!empty($k_item['DOCS_NORM']) && in_array($c_item['DOC_NORM'], $k_item['DOCS_NORM'])) {
                    $match = true;
                }

                if ($match) {
                    $k_item['MATCHED'] = true;
                    $c_item['MATCHED'] = true;
                    $cant_coinciden++;

                    $k_tot = floatval($k_item['TOTAL_SOLES'] ?? 0);
                    $c_tot = floatval($c_item['DEBE_SOLES'] ?? 0);
                    $dif   = round($k_tot - $c_tot, 2);

                    $lista_conciliada[] = [
                        'tipo'               => (abs($dif) < 1.00) ? 'COINCIDE' : 'DIFERENCIA',
                        'comprobante'        => $k_item['COMPROBANTE'],
                        'proceso_kardex'     => 'FERTILIZANTES',
                        'kardex_centro'      => ($k_item['COD_CENTRO'] ?? '') . ' - ' . ($k_item['NOM_CENTRO'] ?? ''),
                        'kardex_fecha'       => $k_item['FECHA_EMISION'] ?? '',
                        'kardex_ruc'         => $k_item['RUC'] ?? '',
                        'kardex_proveedor'   => $k_item['PROVEEDOR'] ?? '',
                        'kardex_producto'    => $k_item['NOM_PRODUCTO'] ?? '',
                        'kardex_operacion'   => $k_item['OPERACION'] ?? '',
                        'kardex_cantidad'    => floatval($k_item['CANTIDAD'] ?? 0),
                        'kardex_total'       => $k_tot,
                        'kardex_ingreso'     => $k_item['ESTADO_INGRESO_KX'],
                        'kardex_omitido'     => $k_item['OMITIDO_KARDEX'],
                        'contable_fecha'     => $c_item['FECHA_EMISION'] ?? '',
                        'contable_asiento'   => $c_item['NUMERO_ASIENTO'] ?? '',
                        'contable_libro'     => $c_item['NRO_LIBRO'] ?? '',
                        'contable_cuenta'    => $c_item['CUENTA'] ?? '201113',
                        'contable_glosa'     => $c_item['GLOSA'] ?? '',
                        'contable_ruc'       => $c_item['RUC'] ?? '',
                        'contable_proveedor' => $c_item['PROVEEDOR'] ?? '',
                        'contable_total'     => $c_tot,
                        'diferencia'         => $dif
                    ];
                    break;
                }
            }
        }
        unset($k_item, $c_item);

        // PASO 2: Items solo en tb_DatosKardex
        foreach ($k_list as $k_item) {
            if (!$k_item['MATCHED']) {
                $cant_solo_kardex++;
                $k_tot = floatval($k_item['TOTAL_SOLES'] ?? 0);
                $lista_conciliada[] = [
                    'tipo'               => 'SOLO_KARDEX',
                    'comprobante'        => $k_item['COMPROBANTE'],
                    'proceso_kardex'     => 'FERTILIZANTES',
                    'kardex_centro'      => ($k_item['COD_CENTRO'] ?? '') . ' - ' . ($k_item['NOM_CENTRO'] ?? ''),
                    'kardex_fecha'       => $k_item['FECHA_EMISION'] ?? '',
                    'kardex_ruc'         => $k_item['RUC'] ?? '',
                    'kardex_proveedor'   => $k_item['PROVEEDOR'] ?? '',
                    'kardex_producto'    => $k_item['NOM_PRODUCTO'] ?? '',
                    'kardex_operacion'   => $k_item['OPERACION'] ?? '',
                    'kardex_cantidad'    => floatval($k_item['CANTIDAD'] ?? 0),
                    'kardex_total'       => $k_tot,
                    'kardex_ingreso'     => $k_item['ESTADO_INGRESO_KX'],
                    'kardex_omitido'     => $k_item['OMITIDO_KARDEX'],
                    'contable_fecha'     => '-',
                    'contable_asiento'   => '-',
                    'contable_libro'     => '-',
                    'contable_cuenta'    => '201113',
                    'contable_glosa'     => 'Sin asiento registrado en Cuenta 201113',
                    'contable_ruc'       => '-',
                    'contable_proveedor' => '-',
                    'contable_total'     => 0.00,
                    'diferencia'         => $k_tot
                ];
            }
        }

        // PASO 3: Items solo en Contabilidad (Debe 201113)
        foreach ($c_list as $c_item) {
            if (!$c_item['MATCHED']) {
                $cant_solo_contable++;
                $c_tot = floatval($c_item['DEBE_SOLES'] ?? 0);
                $lista_conciliada[] = [
                    'tipo'               => 'SOLO_CONTABLE',
                    'comprobante'        => $c_item['COMPROBANTE'],
                    'proceso_kardex'     => 'FERTILIZANTES',
                    'kardex_centro'      => '-',
                    'kardex_fecha'       => '-',
                    'kardex_ruc'         => '-',
                    'kardex_proveedor'   => '-',
                    'kardex_producto'    => 'No registrado en tb_DatosKardex',
                    'kardex_operacion'   => '-',
                    'kardex_cantidad'    => 0,
                    'kardex_total'       => 0.00,
                    'kardex_ingreso'     => '-',
                    'kardex_omitido'     => false,
                    'contable_fecha'     => $c_item['FECHA_EMISION'] ?? '',
                    'contable_asiento'   => $c_item['NUMERO_ASIENTO'] ?? '',
                    'contable_libro'     => $c_item['NRO_LIBRO'] ?? '',
                    'contable_cuenta'    => $c_item['CUENTA'] ?? '201113',
                    'contable_glosa'     => $c_item['GLOSA'] ?? '',
                    'contable_ruc'       => $c_item['RUC'] ?? '',
                    'contable_proveedor' => $c_item['PROVEEDOR'] ?? '',
                    'contable_total'     => $c_tot,
                    'diferencia'         => -$c_tot
                ];
            }
        }

        return [
            'cod_empr'           => $cod_empr,
            'total_kardex'       => $total_kardex,
            'total_contable'     => $total_contable,
            'diferencia_total'   => round($total_kardex - $total_contable, 2),
            'cant_kardex'        => count($k_list),
            'cant_contable'      => count($c_list),
            'cant_coinciden'     => $cant_coinciden,
            'cant_solo_kardex'   => $cant_solo_kardex,
            'cant_solo_contable' => $cant_solo_contable,
            'lista_conciliada'   => $lista_conciliada
        ];
    }

    /**
     * Concilia y valida los comprobantes de compras de ENVASES (Sacos, Envases, Bolsas)
     * registrados en tb_DatosKardex (que ingresan a ALM.REGISTRO_KARDEX como ENVASES)
     * frente a los asientos contables registrados en el Debe de la Cuenta 261111 (Envases y Embalajes).
     *
     * @param string $cod_empr Código de empresa
     * @param string $fecha_ini Fecha de inicio (YYYY-MM-DD)
     * @param string $fecha_fin Fecha de fin (YYYY-MM-DD)
     * @return array Estructura con resumen, totales y detalle documento por documento
     */
    public function ConciliarComprasCuenta261111PT($cod_empr, $fecha_ini, $fecha_fin)
    {
        // 1. Obtener Compras de Envases en tb_DatosKardex (excluyendo Bobinas que van a la 261112)
        $kardex_compras = DB::connection('sqlsrv')->select("
            SELECT 
                t1.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                MAX(t1.COD_CENTRO) AS COD_CENTRO,
                MAX(t1.NOM_CENTRO) AS NOM_CENTRO,
                ISNULL(NULLIF(t1.NRO_DOC, ''), 'S/N') AS COMPROBANTE,
                MAX(t1.RUC) AS RUC,
                MAX(t1.CLIENTE) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, t1.FEC_EMISION, 103)) AS FECHA_EMISION,
                MAX(t1.NOM_PRODUCTO) AS NOM_PRODUCTO,
                'ENVASES' AS PROCESO_KARDEX,
                MAX(t1.OPERACION) AS OPERACION,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT)) AS CANTIDAD,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(ISNULL(NULLIF(t1.COSTO_ORI, 0), t1.CAN_PRECIO_COSTO) AS FLOAT)) AS TOTAL_SOLES
            FROM dbo.tb_DatosKardex(NOLOCK) t1
            LEFT JOIN STD.EMPRESA(NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.TIPO = 'E'
              AND t1.COD_EMPR = t1.COD_EMPR_PROPIETARIO
              AND (t1.COD_OPERACION = 'CPR' OR t1.OPERACION LIKE '%COMPRA%' OR t1.OPERACION LIKE '%FACTURA%')
              AND (t1.TIP_CON = 'ENV' OR t1.PROCESO IN ('ENVASES', 'COMPRAS_ENVASES') OR t1.NOM_PRODUCTO LIKE '%ENVASE%' OR t1.NOM_PRODUCTO LIKE '%SACO%')
              AND t1.NOM_PRODUCTO NOT LIKE '%BOBINA%'
            GROUP BY t1.COD_EMPR, ISNULL(NULLIF(t1.NRO_DOC, ''), 'S/N')
            ORDER BY MIN(t1.FEC_EMISION) ASC, COMPROBANTE ASC
        ", [$cod_empr, $fecha_ini, $fecha_fin]);

        // 2. Obtener Asientos Contables en el Debe de la Cuenta 261111 (Envases y Embalajes)
        $contable_compras = DB::connection('sqlsrv')->select("
            SELECT 
                AST.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO) AS COMPROBANTE,
                MAX(COALESCE(EMP_CLI.NRO_DOCUMENTO, AST.COD_EMPR_CLI)) AS RUC,
                MAX(COALESCE(EMP_CLI.NOM_EMPR, AST.TXT_EMPR_CLI)) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, AST.FEC_ASIENTO, 103)) AS FECHA_EMISION,
                MIN(AST.NRO_ASIENTO) AS NUMERO_ASIENTO,
                MIN(AST.COD_ASIENTO) AS NRO_LIBRO,
                MIN(ASTMOV.TXT_GLOSA) AS GLOSA,
                MAX(ASTMOV.TXT_CUENTA_CONTABLE) AS CUENTA,
                SUM(ROUND(ASTMOV.CAN_DEBE_MN, 4)) AS DEBE_SOLES
            FROM WEB.asientos (NOLOCK) AS AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            LEFT JOIN STD.EMPRESA (NOLOCK) E ON AST.COD_EMPR = E.COD_EMPR
            LEFT JOIN STD.EMPRESA (NOLOCK) EMP_CLI ON EMP_CLI.COD_EMPR = IIF(ASTMOV.COD_EMPR_CLI_REF IS NULL OR ASTMOV.COD_EMPR_CLI_REF = '', AST.COD_EMPR_CLI, ASTMOV.COD_EMPR_CLI_REF)
            WHERE ASTMOV.TXT_CUENTA_CONTABLE LIKE '261111%'
              AND AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000'
              AND AST.TXT_CATEGORIA_TIPO_ASIENTO NOT LIKE '%APERTURA%'
              AND (AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%COMPRA%' OR AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' OR AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%DIARIO%')
              AND ASTMOV.CAN_DEBE_MN > 0
              AND REPLACE(REPLACE(ISNULL(AST.NRO_SERIE, '') + ISNULL(AST.NRO_DOC, ''), '-', ''), '0', '') <> ''
            GROUP BY 
                AST.COD_EMPR,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO)
            ORDER BY MIN(AST.FEC_ASIENTO) ASC, COMPROBANTE ASC
        ", [$cod_empr, $fecha_ini, $fecha_fin]);

        // Helpers de normalización
        $normalizar_doc = function($doc) {
            $doc = strtoupper(trim((string)$doc));
            if (empty($doc) || $doc === 'S/N') return 'S/N';
            if (preg_match('/^([A-Z0-9]+)[\s\-\_\/]+([0-9]+)$/', $doc, $m)) {
                $correlativo = ltrim($m[2], '0');
                if ($correlativo === '') $correlativo = '0';
                return $m[1] . '-' . $correlativo;
            }
            // Comprobantes con múltiples separadores numéricos en el correlativo (ej. 2026-0227-0228 -> 2026-2270228)
            if (preg_match('/^([A-Z0-9]+)[\s\-\_\/]+([0-9]+(?:[\s\-\_\/]+[0-9]+)+)$/', $doc, $m)) {
                $correlativo = ltrim(preg_replace('/[^0-9]/', '', $m[2]), '0');
                if ($correlativo === '') $correlativo = '0';
                return $m[1] . '-' . $correlativo;
            }
            if (preg_match('/^([A-Z0-9]{4})(0*)([1-9][0-9]*)$/', $doc, $m)) {
                return $m[1] . '-' . $m[3];
            }
            return preg_replace('/[^A-Z0-9]/', '', $doc);
        };

        $normalizar_ruc = function($ruc) {
            $r = preg_replace('/[^0-9]/', '', trim((string)$ruc));
            return (strlen($r) >= 8) ? $r : 'S/RUC';
        };

        // 3. Preparar listas
        $k_list = [];
        $total_kardex = 0.00;
        foreach ($kardex_compras as $k) {
            $k_arr = (array)$k;
            $raw_doc = $k_arr['COMPROBANTE'] ?? '';
            $sub_docs = [];
            foreach (explode(',', $raw_doc) as $p) {
                $n = $normalizar_doc($p);
                if ($n !== '' && $n !== 'S/N') {
                    $sub_docs[] = $n;
                }
            }
            $k_arr['DOC_NORM']   = $normalizar_doc($raw_doc);
            $k_arr['DOCS_NORM']  = array_unique($sub_docs);
            $k_arr['RUC_NORM']   = $normalizar_ruc($k_arr['RUC'] ?? '');
            $k_arr['MATCHED']    = false;
            $k_arr['ESTADO_INGRESO_KX'] = 'SÍ INGRESA A KARDEX';

            $total_kardex += floatval($k_arr['TOTAL_SOLES'] ?? 0);
            $k_list[] = $k_arr;
        }

        $c_list = [];
        $total_contable = 0.00;
        foreach ($contable_compras as $c) {
            $c_arr = (array)$c;
            $c_arr['DOC_NORM']  = $normalizar_doc($c_arr['COMPROBANTE'] ?? '');
            $c_arr['RUC_NORM']  = $normalizar_ruc($c_arr['RUC'] ?? '');
            $c_arr['MATCHED']   = false;
            $total_contable += floatval($c_arr['DEBE_SOLES'] ?? 0);
            $c_list[] = $c_arr;
        }

        // 4. Conciliar ambas fuentes
        $lista_conciliada = [];
        $cant_coinciden = 0;
        $cant_solo_kardex = 0;
        $cant_solo_contable = 0;

        // PASO 1: Cruce exacto por documento
        foreach ($k_list as &$k_item) {
            foreach ($c_list as &$c_item) {
                if ($c_item['MATCHED']) continue;

                $match = false;
                if ($k_item['DOC_NORM'] !== 'S/N' && $k_item['DOC_NORM'] === $c_item['DOC_NORM']) {
                    $match = true;
                } elseif (!empty($k_item['DOCS_NORM']) && in_array($c_item['DOC_NORM'], $k_item['DOCS_NORM'])) {
                    $match = true;
                }

                if ($match) {
                    $k_item['MATCHED'] = true;
                    $c_item['MATCHED'] = true;
                    $cant_coinciden++;

                    $k_tot = floatval($k_item['TOTAL_SOLES'] ?? 0);
                    $c_tot = floatval($c_item['DEBE_SOLES'] ?? 0);
                    $dif   = round($k_tot - $c_tot, 2);

                    $lista_conciliada[] = [
                        'tipo'               => (abs($dif) < 1.00) ? 'COINCIDE' : 'DIFERENCIA',
                        'comprobante'        => $k_item['COMPROBANTE'],
                        'proceso_kardex'     => 'ENVASES',
                        'kardex_centro'      => ($k_item['COD_CENTRO'] ?? '') . ' - ' . ($k_item['NOM_CENTRO'] ?? ''),
                        'kardex_fecha'       => $k_item['FECHA_EMISION'] ?? '',
                        'kardex_ruc'         => $k_item['RUC'] ?? '',
                        'kardex_proveedor'   => $k_item['PROVEEDOR'] ?? '',
                        'kardex_producto'    => $k_item['NOM_PRODUCTO'] ?? '',
                        'kardex_operacion'   => $k_item['OPERACION'] ?? '',
                        'kardex_cantidad'    => floatval($k_item['CANTIDAD'] ?? 0),
                        'kardex_total'       => $k_tot,
                        'kardex_ingreso'     => $k_item['ESTADO_INGRESO_KX'],
                        'contable_fecha'     => $c_item['FECHA_EMISION'] ?? '',
                        'contable_asiento'   => $c_item['NUMERO_ASIENTO'] ?? '',
                        'contable_libro'     => $c_item['NRO_LIBRO'] ?? '',
                        'contable_cuenta'    => $c_item['CUENTA'] ?? '261111',
                        'contable_glosa'     => $c_item['GLOSA'] ?? '',
                        'contable_ruc'       => $c_item['RUC'] ?? '',
                        'contable_proveedor' => $c_item['PROVEEDOR'] ?? '',
                        'contable_total'     => $c_tot,
                        'diferencia'         => $dif
                    ];
                    break;
                }
            }
        }
        unset($k_item, $c_item);

        // PASO 2: Items solo en tb_DatosKardex
        foreach ($k_list as $k_item) {
            if (!$k_item['MATCHED']) {
                $cant_solo_kardex++;
                $k_tot = floatval($k_item['TOTAL_SOLES'] ?? 0);
                $lista_conciliada[] = [
                    'tipo'               => 'SOLO_KARDEX',
                    'comprobante'        => $k_item['COMPROBANTE'],
                    'proceso_kardex'     => 'ENVASES',
                    'kardex_centro'      => ($k_item['COD_CENTRO'] ?? '') . ' - ' . ($k_item['NOM_CENTRO'] ?? ''),
                    'kardex_fecha'       => $k_item['FECHA_EMISION'] ?? '',
                    'kardex_ruc'         => $k_item['RUC'] ?? '',
                    'kardex_proveedor'   => $k_item['PROVEEDOR'] ?? '',
                    'kardex_producto'    => $k_item['NOM_PRODUCTO'] ?? '',
                    'kardex_operacion'   => $k_item['OPERACION'] ?? '',
                    'kardex_cantidad'    => floatval($k_item['CANTIDAD'] ?? 0),
                    'kardex_total'       => $k_tot,
                    'kardex_ingreso'     => $k_item['ESTADO_INGRESO_KX'],
                    'contable_fecha'     => '-',
                    'contable_asiento'   => '-',
                    'contable_libro'     => '-',
                    'contable_cuenta'    => '261111',
                    'contable_glosa'     => 'Sin asiento registrado en Cuenta 261111',
                    'contable_ruc'       => '-',
                    'contable_proveedor' => '-',
                    'contable_total'     => 0.00,
                    'diferencia'         => $k_tot
                ];
            }
        }

        // PASO 3: Items solo en Contabilidad (Debe 261111)
        foreach ($c_list as $c_item) {
            if (!$c_item['MATCHED']) {
                $cant_solo_contable++;
                $c_tot = floatval($c_item['DEBE_SOLES'] ?? 0);
                $lista_conciliada[] = [
                    'tipo'               => 'SOLO_CONTABLE',
                    'comprobante'        => $c_item['COMPROBANTE'],
                    'proceso_kardex'     => 'ENVASES',
                    'kardex_centro'      => '-',
                    'kardex_fecha'       => '-',
                    'kardex_ruc'         => '-',
                    'kardex_proveedor'   => '-',
                    'kardex_producto'    => 'No registrado en tb_DatosKardex',
                    'kardex_operacion'   => '-',
                    'kardex_cantidad'    => 0,
                    'kardex_total'       => 0.00,
                    'kardex_ingreso'     => '-',
                    'contable_fecha'     => $c_item['FECHA_EMISION'] ?? '',
                    'contable_asiento'   => $c_item['NUMERO_ASIENTO'] ?? '',
                    'contable_libro'     => $c_item['NRO_LIBRO'] ?? '',
                    'contable_cuenta'    => $c_item['CUENTA'] ?? '261111',
                    'contable_glosa'     => $c_item['GLOSA'] ?? '',
                    'contable_ruc'       => $c_item['RUC'] ?? '',
                    'contable_proveedor' => $c_item['PROVEEDOR'] ?? '',
                    'contable_total'     => $c_tot,
                    'diferencia'         => -$c_tot
                ];
            }
        }

        return [
            'cod_empr'           => $cod_empr,
            'total_kardex'       => $total_kardex,
            'total_contable'     => $total_contable,
            'diferencia_total'   => round($total_kardex - $total_contable, 2),
            'cant_kardex'        => count($k_list),
            'cant_contable'      => count($c_list),
            'cant_coinciden'     => $cant_coinciden,
            'cant_solo_kardex'   => $cant_solo_kardex,
            'cant_solo_contable' => $cant_solo_contable,
            'lista_conciliada'   => $lista_conciliada
        ];
    }

    /**
     * Concilia y valida los comprobantes de compras de BOBINAS
     * registrados en tb_DatosKardex (que ingresan a ALM.REGISTRO_KARDEX como BOBINAS)
     * frente a los asientos contables registrados en el Debe de la Cuenta 261112 (Envases y Embalajes - Bobinas).
     *
     * @param string $cod_empr Código de empresa
     * @param string $fecha_ini Fecha de inicio (YYYY-MM-DD)
     * @param string $fecha_fin Fecha de fin (YYYY-MM-DD)
     * @return array Estructura con resumen, totales y detalle documento por documento
     */
    public function ConciliarComprasCuenta261112PT($cod_empr, $fecha_ini, $fecha_fin)
    {
        // 1. Obtener Compras de Bobinas en tb_DatosKardex
        $kardex_compras = DB::connection('sqlsrv')->select("
            SELECT 
                t1.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                MAX(t1.COD_CENTRO) AS COD_CENTRO,
                MAX(t1.NOM_CENTRO) AS NOM_CENTRO,
                ISNULL(NULLIF(t1.NRO_DOC, ''), 'S/N') AS COMPROBANTE,
                MAX(t1.RUC) AS RUC,
                MAX(t1.CLIENTE) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, t1.FEC_EMISION, 103)) AS FECHA_EMISION,
                MAX(t1.NOM_PRODUCTO) AS NOM_PRODUCTO,
                'BOBINAS' AS PROCESO_KARDEX,
                MAX(t1.OPERACION) AS OPERACION,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT)) AS CANTIDAD,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(ISNULL(NULLIF(t1.COSTO_ORI, 0), t1.CAN_PRECIO_COSTO) AS FLOAT)) AS TOTAL_SOLES
            FROM dbo.tb_DatosKardex(NOLOCK) t1
            LEFT JOIN STD.EMPRESA(NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.TIPO = 'E'
              AND t1.COD_EMPR = t1.COD_EMPR_PROPIETARIO
              AND (t1.COD_OPERACION = 'CPR' OR t1.OPERACION LIKE '%COMPRA%' OR t1.OPERACION LIKE '%FACTURA%')
              AND (t1.TIP_CON = 'BOB' OR t1.PROCESO = 'BOBINAS' OR t1.NOM_PRODUCTO LIKE '%BOBINA%')
            GROUP BY t1.COD_EMPR, ISNULL(NULLIF(t1.NRO_DOC, ''), 'S/N')
            ORDER BY MIN(t1.FEC_EMISION) ASC, COMPROBANTE ASC
        ", [$cod_empr, $fecha_ini, $fecha_fin]);

        // 2. Obtener Asientos Contables en el Debe de la Cuenta 261112 (Envases y Embalajes - Bobinas)
        $contable_compras = DB::connection('sqlsrv')->select("
            SELECT 
                AST.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO) AS COMPROBANTE,
                MAX(COALESCE(EMP_CLI.NRO_DOCUMENTO, AST.COD_EMPR_CLI)) AS RUC,
                MAX(COALESCE(EMP_CLI.NOM_EMPR, AST.TXT_EMPR_CLI)) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, AST.FEC_ASIENTO, 103)) AS FECHA_EMISION,
                MIN(AST.NRO_ASIENTO) AS NUMERO_ASIENTO,
                MIN(AST.COD_ASIENTO) AS NRO_LIBRO,
                MIN(ASTMOV.TXT_GLOSA) AS GLOSA,
                MAX(ASTMOV.TXT_CUENTA_CONTABLE) AS CUENTA,
                SUM(ROUND(ASTMOV.CAN_DEBE_MN, 4)) AS DEBE_SOLES
            FROM WEB.asientos (NOLOCK) AS AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            LEFT JOIN STD.EMPRESA (NOLOCK) E ON AST.COD_EMPR = E.COD_EMPR
            LEFT JOIN STD.EMPRESA (NOLOCK) EMP_CLI ON EMP_CLI.COD_EMPR = IIF(ASTMOV.COD_EMPR_CLI_REF IS NULL OR ASTMOV.COD_EMPR_CLI_REF = '', AST.COD_EMPR_CLI, ASTMOV.COD_EMPR_CLI_REF)
            WHERE ASTMOV.TXT_CUENTA_CONTABLE LIKE '261112%'
              AND AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000'
              AND AST.TXT_CATEGORIA_TIPO_ASIENTO NOT LIKE '%APERTURA%'
              AND (AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%COMPRA%' OR AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' OR AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%DIARIO%')
              AND ASTMOV.CAN_DEBE_MN > 0
              AND REPLACE(REPLACE(ISNULL(AST.NRO_SERIE, '') + ISNULL(AST.NRO_DOC, ''), '-', ''), '0', '') <> ''
            GROUP BY 
                AST.COD_EMPR,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO)
            ORDER BY MIN(AST.FEC_ASIENTO) ASC, COMPROBANTE ASC
        ", [$cod_empr, $fecha_ini, $fecha_fin]);

        // Helpers de normalización
        $normalizar_doc = function($doc) {
            $doc = strtoupper(trim((string)$doc));
            if (empty($doc) || $doc === 'S/N') return 'S/N';
            if (preg_match('/^([A-Z0-9]+)[\s\-\_\/]+([0-9]+)$/', $doc, $m)) {
                $correlativo = ltrim($m[2], '0');
                if ($correlativo === '') $correlativo = '0';
                return $m[1] . '-' . $correlativo;
            }
            // Comprobantes con múltiples separadores numéricos en el correlativo (ej. 2026-0227-0228 -> 2026-2270228)
            if (preg_match('/^([A-Z0-9]+)[\s\-\_\/]+([0-9]+(?:[\s\-\_\/]+[0-9]+)+)$/', $doc, $m)) {
                $correlativo = ltrim(preg_replace('/[^0-9]/', '', $m[2]), '0');
                if ($correlativo === '') $correlativo = '0';
                return $m[1] . '-' . $correlativo;
            }
            if (preg_match('/^([A-Z0-9]{4})(0*)([1-9][0-9]*)$/', $doc, $m)) {
                return $m[1] . '-' . $m[3];
            }
            return preg_replace('/[^A-Z0-9]/', '', $doc);
        };

        $normalizar_ruc = function($ruc) {
            $r = preg_replace('/[^0-9]/', '', trim((string)$ruc));
            return (strlen($r) >= 8) ? $r : 'S/RUC';
        };

        // 3. Preparar listas
        $k_list = [];
        $total_kardex = 0.00;
        foreach ($kardex_compras as $k) {
            $k_arr = (array)$k;
            $raw_doc = $k_arr['COMPROBANTE'] ?? '';
            $sub_docs = [];
            foreach (explode(',', $raw_doc) as $p) {
                $n = $normalizar_doc($p);
                if ($n !== '' && $n !== 'S/N') {
                    $sub_docs[] = $n;
                }
            }
            $k_arr['DOC_NORM']   = $normalizar_doc($raw_doc);
            $k_arr['DOCS_NORM']  = array_unique($sub_docs);
            $k_arr['RUC_NORM']   = $normalizar_ruc($k_arr['RUC'] ?? '');
            $k_arr['MATCHED']    = false;
            $k_arr['ESTADO_INGRESO_KX'] = 'SÍ INGRESA A KARDEX';

            $total_kardex += floatval($k_arr['TOTAL_SOLES'] ?? 0);
            $k_list[] = $k_arr;
        }

        $c_list = [];
        $total_contable = 0.00;
        foreach ($contable_compras as $c) {
            $c_arr = (array)$c;
            $c_arr['DOC_NORM']  = $normalizar_doc($c_arr['COMPROBANTE'] ?? '');
            $c_arr['RUC_NORM']  = $normalizar_ruc($c_arr['RUC'] ?? '');
            $c_arr['MATCHED']   = false;
            $total_contable += floatval($c_arr['DEBE_SOLES'] ?? 0);
            $c_list[] = $c_arr;
        }

        // 4. Conciliar ambas fuentes
        $lista_conciliada = [];
        $cant_coinciden = 0;
        $cant_solo_kardex = 0;
        $cant_solo_contable = 0;

        // PASO 1: Cruce exacto por documento
        foreach ($k_list as &$k_item) {
            foreach ($c_list as &$c_item) {
                if ($c_item['MATCHED']) continue;

                $match = false;
                if ($k_item['DOC_NORM'] !== 'S/N' && $k_item['DOC_NORM'] === $c_item['DOC_NORM']) {
                    $match = true;
                } elseif (!empty($k_item['DOCS_NORM']) && in_array($c_item['DOC_NORM'], $k_item['DOCS_NORM'])) {
                    $match = true;
                }

                if ($match) {
                    $k_item['MATCHED'] = true;
                    $c_item['MATCHED'] = true;
                    $cant_coinciden++;

                    $k_tot = floatval($k_item['TOTAL_SOLES'] ?? 0);
                    $c_tot = floatval($c_item['DEBE_SOLES'] ?? 0);
                    $dif   = round($k_tot - $c_tot, 2);

                    $lista_conciliada[] = [
                        'tipo'               => (abs($dif) < 1.00) ? 'COINCIDE' : 'DIFERENCIA',
                        'comprobante'        => $k_item['COMPROBANTE'],
                        'proceso_kardex'     => 'BOBINAS',
                        'kardex_centro'      => ($k_item['COD_CENTRO'] ?? '') . ' - ' . ($k_item['NOM_CENTRO'] ?? ''),
                        'kardex_fecha'       => $k_item['FECHA_EMISION'] ?? '',
                        'kardex_ruc'         => $k_item['RUC'] ?? '',
                        'kardex_proveedor'   => $k_item['PROVEEDOR'] ?? '',
                        'kardex_producto'    => $k_item['NOM_PRODUCTO'] ?? '',
                        'kardex_operacion'   => $k_item['OPERACION'] ?? '',
                        'kardex_cantidad'    => floatval($k_item['CANTIDAD'] ?? 0),
                        'kardex_total'       => $k_tot,
                        'kardex_ingreso'     => $k_item['ESTADO_INGRESO_KX'],
                        'contable_fecha'     => $c_item['FECHA_EMISION'] ?? '',
                        'contable_asiento'   => $c_item['NUMERO_ASIENTO'] ?? '',
                        'contable_libro'     => $c_item['NRO_LIBRO'] ?? '',
                        'contable_cuenta'    => $c_item['CUENTA'] ?? '261112',
                        'contable_glosa'     => $c_item['GLOSA'] ?? '',
                        'contable_ruc'       => $c_item['RUC'] ?? '',
                        'contable_proveedor' => $c_item['PROVEEDOR'] ?? '',
                        'contable_total'     => $c_tot,
                        'diferencia'         => $dif
                    ];
                    break;
                }
            }
        }
        unset($k_item, $c_item);

        // PASO 2: Items solo en tb_DatosKardex
        foreach ($k_list as $k_item) {
            if (!$k_item['MATCHED']) {
                $cant_solo_kardex++;
                $k_tot = floatval($k_item['TOTAL_SOLES'] ?? 0);
                $lista_conciliada[] = [
                    'tipo'               => 'SOLO_KARDEX',
                    'comprobante'        => $k_item['COMPROBANTE'],
                    'proceso_kardex'     => 'BOBINAS',
                    'kardex_centro'      => ($k_item['COD_CENTRO'] ?? '') . ' - ' . ($k_item['NOM_CENTRO'] ?? ''),
                    'kardex_fecha'       => $k_item['FECHA_EMISION'] ?? '',
                    'kardex_ruc'         => $k_item['RUC'] ?? '',
                    'kardex_proveedor'   => $k_item['PROVEEDOR'] ?? '',
                    'kardex_producto'    => $k_item['NOM_PRODUCTO'] ?? '',
                    'kardex_operacion'   => $k_item['OPERACION'] ?? '',
                    'kardex_cantidad'    => floatval($k_item['CANTIDAD'] ?? 0),
                    'kardex_total'       => $k_tot,
                    'kardex_ingreso'     => $k_item['ESTADO_INGRESO_KX'],
                    'contable_fecha'     => '-',
                    'contable_asiento'   => '-',
                    'contable_libro'     => '-',
                    'contable_cuenta'    => '261112',
                    'contable_glosa'     => 'Sin asiento registrado en Cuenta 261112',
                    'contable_ruc'       => '-',
                    'contable_proveedor' => '-',
                    'contable_total'     => 0.00,
                    'diferencia'         => $k_tot
                ];
            }
        }

        // PASO 3: Items solo en Contabilidad (Debe 261112)
        foreach ($c_list as $c_item) {
            if (!$c_item['MATCHED']) {
                $cant_solo_contable++;
                $c_tot = floatval($c_item['DEBE_SOLES'] ?? 0);
                $lista_conciliada[] = [
                    'tipo'               => 'SOLO_CONTABLE',
                    'comprobante'        => $c_item['COMPROBANTE'],
                    'proceso_kardex'     => 'BOBINAS',
                    'kardex_centro'      => '-',
                    'kardex_fecha'       => '-',
                    'kardex_ruc'         => '-',
                    'kardex_proveedor'   => '-',
                    'kardex_producto'    => 'No registrado en tb_DatosKardex',
                    'kardex_operacion'   => '-',
                    'kardex_cantidad'    => 0,
                    'kardex_total'       => 0.00,
                    'kardex_ingreso'     => '-',
                    'contable_fecha'     => $c_item['FECHA_EMISION'] ?? '',
                    'contable_asiento'   => $c_item['NUMERO_ASIENTO'] ?? '',
                    'contable_libro'     => $c_item['NRO_LIBRO'] ?? '',
                    'contable_cuenta'    => $c_item['CUENTA'] ?? '261112',
                    'contable_glosa'     => $c_item['GLOSA'] ?? '',
                    'contable_ruc'       => $c_item['RUC'] ?? '',
                    'contable_proveedor' => $c_item['PROVEEDOR'] ?? '',
                    'contable_total'     => $c_tot,
                    'diferencia'         => -$c_tot
                ];
            }
        }

        return [
            'cod_empr'           => $cod_empr,
            'total_kardex'       => $total_kardex,
            'total_contable'     => $total_contable,
            'diferencia_total'   => round($total_kardex - $total_contable, 2),
            'cant_kardex'        => count($k_list),
            'cant_contable'      => count($c_list),
            'cant_coinciden'     => $cant_coinciden,
            'cant_solo_kardex'   => $cant_solo_kardex,
            'cant_solo_contable' => $cant_solo_contable,
            'lista_conciliada'   => $lista_conciliada
        ];
    }
}
