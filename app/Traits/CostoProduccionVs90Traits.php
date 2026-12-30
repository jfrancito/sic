<?php

namespace App\Traits;

use DateTime;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * CostoProduccionVs90Traits
 * Lógica y consultas SQL Server de la opción gestion-costo-produccion-vs-90
 * (migrada desde CostoProduccionVs90Controller y PlanContableTraits::generar_balance_general de meta).
 */
trait CostoProduccionVs90Traits
{
    /** Ejecuta WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA y filtra por nivel (paridad exacta con meta). */
    private function cp90_generar_balance_general(string $codAnio, string $codEmpresa, int $mesIni, int $mesFin, string $envio = 'D', int $nivel = 6): array
    {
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
     * Calcula el reporte completo Costo Producción vs 90 (centralizado para Tabulator y Excel).
     */
    public function cp90_obtener_reporte(string $empresaId, string $fechainicio, string $fechafin): array
    {
        $dateIni = DateTime::createFromFormat('Y-m-d', $fechainicio) ?: new DateTime($fechainicio);
        $dateFin = DateTime::createFromFormat('Y-m-d', $fechafin) ?: new DateTime($fechafin);

        $anio       = $dateIni->format('Y');
        $mesIni     = (int) $dateIni->format('m');
        $mesFin     = (int) $dateFin->format('m');
        $periodoIni = $dateIni->format('Ym');
        $periodoFin = $dateFin->format('Ym');

        // 1. Balance general detallado nivel 6
        $balanceDetalle = $this->cp90_generar_balance_general($anio, $empresaId, $mesIni, $mesFin, 'D', 6);

        // 2. CIF producción con proceso asociado
        $cifData = DB::connection('sqlsrv')->select("
            SELECT TXT_CUENTA_CONTABLE, SUM(saldo) AS total_cif
            FROM dbo.Cif_Produccion (NOLOCK)
            WHERE COD_EMPR = ? AND FEC_PERIODO BETWEEN ? AND ?
              AND PROCESO IS NOT NULL AND LTRIM(RTRIM(PROCESO)) <> ''
            GROUP BY TXT_CUENTA_CONTABLE
        ", [$empresaId, $fechainicio, $fechafin]);

        $cifMap = [];
        foreach ($cifData as $row) {
            $cifMap[trim((string) $row->TXT_CUENTA_CONTABLE)] = (float) $row->total_cif;
        }

        // 3. Remuneración (902111) desde dbo.sueldo_proceso
        $sueldoData = DB::connection('sqlsrv')->select("
            SELECT SUM(IMPORTE) AS total_sueldo
            FROM dbo.sueldo_proceso (NOLOCK)
            WHERE ID_EMPRESA = ? AND (PERIODO_COR BETWEEN ? AND ? OR FEC_PERIODO BETWEEN ? AND ?)
        ", [$empresaId, $periodoIni, $periodoFin, $fechainicio, $fechafin]);
        $totalSueldo = (float) ($sueldoData[0]->total_sueldo ?? 0.0);

        // 4. Consumo Arroz Cáscara (901111) desde ALM.REGISTRO_KARDEX
        $kardexData = DB::connection('sqlsrv')->select("
            SELECT SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS total_kardex
            FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
            WHERE RK.TIPO = 'S'
              AND RK.TIPO_KX IN ('CASCARA', 'CASCARA_UNION')
              AND RK.OPERACION LIKE '%CONSUMO PILADO%'
              AND RK.OPERACION NOT LIKE N'%UNIÓN%'
              AND RK.COD_EMPR = ?
              AND RK.FEC_EMISION BETWEEN ? AND ?
              AND RK.COD_ACTIVO = 1
        ", [$empresaId, $fechainicio, $fechafin]);
        $totalKardex = (float) ($kardexData[0]->total_kardex ?? 0.0);

        // 5. Materiales Auxiliares (901121) desde dbo.tb_ConsumoMatAux
        $materialesData = DB::connection('sqlsrv')->select("
            SELECT SUM(CANTIDAD_CONSUMIDA * CAN_COSTO) AS total_materiales
            FROM dbo.tb_ConsumoMatAux (NOLOCK)
            WHERE COD_EMPR = ?
              AND FEC_MOV BETWEEN ? AND ?
              AND ISNULL(REPLACE(PROCESO, ' ', ''), '') NOT IN ('GASTOSADMINISTRATIVOS', 'GASTOSVENTAS')
        ", [$empresaId, $fechainicio, $fechafin]);
        $totalMateriales = (float) ($materialesData[0]->total_materiales ?? 0.0);

        // 6. Envases (901124) — Kardex UNION Maquilas PRD0000000014330
        $envasesData = DB::connection('sqlsrv')->select("
            SELECT SUM(t.total_envases) AS total_envases
            FROM (
                SELECT SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO) AS total_envases
                FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
                WHERE RK.TIPO = 'S'
                  AND RK.COD_EMPR = ?
                  AND TIPO_KX IN ('ENVASES', 'COMPRAS_ENVASES')
                  AND RK.FEC_EMISION BETWEEN ? AND ?
                  AND RK.COD_ACTIVO = 1
                  AND RK.OPERACION LIKE '%CONSUMO%'
                UNION
                SELECT SUM(x.CAN_TOTAL) AS total_envases
                FROM (
                    SELECT doc.CAN_TOTAL
                    FROM prd.PRODUCCION (NOLOCK) p
                    INNER JOIN prd.REGISTRO_PRODUCCION_SERVICIO (NOLOCK) rpp ON p.COD_PRODUCCION = rpp.COD_PRODUCCION
                    INNER JOIN cmp.REFERENCIA_ASOC (NOLOCK) ovr ON rpp.COD_DOCUMENTO_CTBLE = ovr.COD_TABLA
                    INNER JOIN cmp.DOCUMENTO_CTBLE (NOLOCK) doc ON ovr.COD_TABLA_ASOC = doc.COD_DOCUMENTO_CTBLE
                    WHERE p.COD_EMPR = ?
                      AND p.COD_CENTRO IN ('CEN0000000000004', 'CEN0000000000006')
                      AND p.COD_EMPR_CLIENTE = ?
                      AND p.COD_EMPR_MAQUILA <> ?
                      AND rpp.COD_SERVICIO = 'PRD0000000014330'
                      AND p.FEC_PRDC BETWEEN ? AND ?
                      AND p.COD_ESTADO = 1
                      AND rpp.COD_ESTADO = 1
                      AND doc.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000001'
                ) AS x
            ) AS t WHERE t.total_envases IS NOT NULL
        ", [
            $empresaId, $fechainicio, $fechafin,
            $empresaId, $empresaId, $empresaId, $fechainicio, $fechafin,
        ]);
        $totalEnvases = (float) ($envasesData[0]->total_envases ?? 0.0);

        // 7. Bobinas (901125) desde ALM.REGISTRO_KARDEX
        $bobinasData = DB::connection('sqlsrv')->select("
            SELECT SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO) AS total_bobinas
            FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
            WHERE RK.TIPO = 'S'
              AND RK.TIPO_KX IN ('BOBINAS')
              AND RK.FEC_EMISION BETWEEN ? AND ?
              AND RK.COD_EMPR = ?
              AND RK.COD_ACTIVO = 1
              AND RK.OPERACION LIKE '%CONSUMO%'
        ", [$fechainicio, $fechafin, $empresaId]);
        $totalBobinas = (float) ($bobinasData[0]->total_bobinas ?? 0.0);

        // 8. Depreciación de activos fijos Producción (902232/33/34/37/38) — soporta rango multimensual
        $deprRaw = DB::connection('sqlsrv')->select("
            SELECT t2.tipo_activo, SUM(t1.monto) AS total
            FROM [WEB].[depreciacionesactivosfijos] (NOLOCK) t1
            JOIN [WEB].[activosfijos] (NOLOCK) t2 ON t2.id = t1.activo_fijo_id
            WHERE t2.cod_empresa = ?
              AND t1.anio = ?
              AND t1.mes BETWEEN ? AND ?
              AND LTRIM(RTRIM(t2.centro_costo)) COLLATE Latin1_General_CI_AI = 'Produccion'
            GROUP BY t2.tipo_activo
        ", [$empresaId, $anio, $mesIni, $mesFin]);

        $deprMap = [];
        foreach ($deprRaw as $row) {
            $deprMap[strtolower(trim((string) $row->tipo_activo))] = (float) $row->total;
        }

        // 9. Costo Prorrateado por cuenta desde web.costo_produccion_detalle
        $costoProrrateadoCpdMap = $this->cp90_obtener_costo_cpd_por_cuenta($empresaId, $fechainicio, $fechafin, $deprMap);

        // 10. Haberes automáticos de Kardex/Inventario en Clase 90
        $haberKardexMap = $this->cp90_obtener_haber_kardex_clase90($empresaId, $anio, $mesIni, $mesFin);

        // 11. Armar filas filtrando cuentas que inicien con '90' (exacto a meta)
        $filas = [];
        $totales = [
            'saldo_contable'        => 0.0,
            'costo_calculado'       => 0.0,
            'costo_prorrateado'     => 0.0,
            'diferencia'            => 0.0,
            'diferencia_calc_prorr' => 0.0,
        ];

        foreach ($balanceDetalle as $det) {
            $nroCuenta = trim((string) ($det[0] ?? ''));
            if (!str_starts_with($nroCuenta, '90')) {
                continue;
            }

            // En meta, $detalle[14] se muestra bajo la columna "Costo Calculado"
            if ($nroCuenta === '902111') {
                $colCostoCalc = $totalSueldo;
            } elseif ($nroCuenta === '901111') {
                $colCostoCalc = $totalKardex;
            } elseif ($nroCuenta === '901121') {
                $colCostoCalc = $totalMateriales;
            } elseif ($nroCuenta === '901124') {
                $colCostoCalc = $totalEnvases;
            } elseif ($nroCuenta === '901125') {
                $colCostoCalc = $totalBobinas;
            } elseif ($nroCuenta === '902232') {
                $colCostoCalc = $deprMap['maquinaria-leasing'] ?? 0.0;
            } elseif ($nroCuenta === '902233') {
                $colCostoCalc = $this->cp90_depreciacion_edificaciones_produccion($deprMap);
            } elseif ($nroCuenta === '902234') {
                $colCostoCalc = $this->cp90_depreciacion_maquinaria_produccion($deprMap);
            } elseif ($nroCuenta === '902237') {
                $colCostoCalc = $this->cp90_depreciacion_equipos_diversos_produccion($deprMap);
            } elseif ($nroCuenta === '902238') {
                $colCostoCalc = $deprMap['software - prod'] ?? 0.0;
            } else {
                $colCostoCalc = $cifMap[$nroCuenta] ?? 0.0;
            }

            // En meta, $detalle[16] se muestra bajo la columna "Costo Prorrateado"
            $colCostoProrr = isset($costoProrrateadoCpdMap[$nroCuenta]) ? round($costoProrrateadoCpdMap[$nroCuenta], 4) : 0.0;

            $sumasDebe     = (float) ($det[4] ?? 0.0);
            $sumasHaber    = (float) ($det[5] ?? 0.0);
            $haberKx       = (float) ($haberKardexMap[$nroCuenta] ?? 0.0);
            $haberNoKx     = max(0.0, round($sumasHaber - $haberKx, 4));
            $saldoContable = round($sumasDebe - $haberNoKx, 4);

            $diferencia = round($saldoContable - $colCostoCalc, 4);
            if (abs($diferencia) < 0.001) {
                $diferencia = 0.0;
            }

            $difCalcProrr = round($colCostoCalc - $colCostoProrr, 4);
            if (abs($difCalcProrr) < 0.001) {
                $difCalcProrr = 0.0;
            }

            $filas[] = [
                'nro_cuenta'            => $nroCuenta,
                'nombre'                => trim((string) ($det[1] ?? '')),
                'saldo_contable'        => $saldoContable,
                'costo_calculado'       => round($colCostoCalc, 4),
                'costo_prorrateado'     => $colCostoProrr,
                'diferencia'            => $diferencia,
                'diferencia_calc_prorr' => $difCalcProrr,
            ];
        }

        // 12. Incorporar cuentas 90* con costo operativo/prorrateado sin movimiento en Balance (paridad exacta con meta)
        $filas = $this->cp90_completar_cuentas_sin_saldo_contable(
            $filas,
            $empresaId,
            $anio,
            $fechainicio,
            $fechafin,
            $cifMap,
            $deprMap,
            $costoProrrateadoCpdMap,
            $totalSueldo,
            $totalKardex,
            $totalMateriales,
            $totalEnvases,
            $totalBobinas
        );

        // 13. Recalcular totales finales sobre todas las filas (Balance + operativas sin saldo contable)
        foreach ($filas as $f) {
            $totales['saldo_contable']        += (float) $f['saldo_contable'];
            $totales['costo_calculado']       += (float) $f['costo_calculado'];
            $totales['costo_prorrateado']     += (float) $f['costo_prorrateado'];
            $totales['diferencia']            += (float) $f['diferencia'];
            $totales['diferencia_calc_prorr'] += (float) $f['diferencia_calc_prorr'];
        }

        foreach ($totales as $k => $v) {
            $totales[$k] = round($v, 4);
        }

        return [
            'filas'       => $filas,
            'totales'     => $totales,
            'fechainicio' => $fechainicio,
            'fechafin'    => $fechafin,
        ];
    }

    /**
     * Suma la depreciación de Edificaciones de Producción (cuenta 902233) consolidando
     * la clasificación histórica ('Edificaciones Produccion'), la vigente ('Edificaciones')
     * y las edificaciones en curso asignadas a Producción.
     */
    private function cp90_depreciacion_edificaciones_produccion(array $deprMap): float
    {
        return (float) ($deprMap['edificaciones produccion'] ?? 0.0)
             + (float) ($deprMap['depreciación de edificaciones-produc'] ?? 0.0)
             + (float) ($deprMap['edificaciones'] ?? 0.0)
             + (float) ($deprMap['edificacion en curso'] ?? 0.0);
    }

    /**
     * Suma la depreciación de Maquinaria y Equipo de Explotación de Producción (cuenta 902234),
     * incluyendo maquinaria en montaje de sedes de producción.
     */
    private function cp90_depreciacion_maquinaria_produccion(array $deprMap): float
    {
        $total = (float) ($deprMap['maquinaria y equipo de explotacion - prod'] ?? 0.0)
               + (float) ($deprMap['maquinaria y equipo - prod'] ?? 0.0)
               + (float) ($deprMap['maq y equipo explotacion'] ?? 0.0);

        foreach ($deprMap as $tipo => $monto) {
            if (str_starts_with($tipo, 'maquinaria en montaje')) {
                $total += (float) $monto;
            }
        }

        return $total;
    }

    /**
     * Suma la depreciación de Equipos Diversos de Producción (cuenta 902237)
     * consolidando las variantes de clasificación del maestro de activos fijos.
     */
    private function cp90_depreciacion_equipos_diversos_produccion(array $deprMap): float
    {
        return (float) ($deprMap['equipos diversos - prod'] ?? 0.0)
             + (float) ($deprMap['equipos diversos - otros'] ?? 0.0)
             + (float) ($deprMap['equipos diversos - procesamiento'] ?? 0.0)
             + (float) ($deprMap['equipos diversos'] ?? 0.0);
    }

    /**
     * Incorpora cuentas Clase 90 que tienen costo operativo o prorrateado != 0
     * pero no aparecen en el Balance de Comprobación (Saldo Contable = 0.00),
     * garantizando paridad exacta con completarCuentasOperativasSinSaldoContable() de meta.
     */
    private function cp90_completar_cuentas_sin_saldo_contable(
        array $filas,
        string $empresaId,
        string $anio,
        string $fechainicio,
        string $fechafin,
        array $cifMap,
        array $deprMap,
        array $costoProrrateadoCpdMap,
        float $totalSueldo,
        float $totalKardex,
        float $totalMateriales,
        float $totalEnvases,
        float $totalBobinas
    ): array {
        $existentes = [];
        foreach ($filas as $f) {
            $existentes[trim((string) $f['nro_cuenta'])] = true;
        }

        $operativoFijo = [
            '902111' => $totalSueldo,
            '901111' => $totalKardex,
            '901121' => $totalMateriales,
            '901124' => $totalEnvases,
            '901125' => $totalBobinas,
            '902232' => (float) ($deprMap['maquinaria-leasing'] ?? 0.0),
            '902233' => $this->cp90_depreciacion_edificaciones_produccion($deprMap),
            '902234' => $this->cp90_depreciacion_maquinaria_produccion($deprMap),
            '902237' => $this->cp90_depreciacion_equipos_diversos_produccion($deprMap),
            '902238' => (float) ($deprMap['software - prod'] ?? 0.0),
        ];

        $candidatas = array_unique(array_merge(
            array_keys($cifMap),
            array_keys($costoProrrateadoCpdMap),
            array_keys($operativoFijo)
        ));

        $faltantes = [];
        foreach ($candidatas as $cta) {
            $cta = trim((string) $cta);
            if ($cta === '' || !str_starts_with($cta, '90') || isset($existentes[$cta])) {
                continue;
            }

            $colCostoCalc  = array_key_exists($cta, $operativoFijo)
                ? (float) $operativoFijo[$cta]
                : (float) ($cifMap[$cta] ?? 0.0);
            $colCostoProrr = isset($costoProrrateadoCpdMap[$cta])
                ? round((float) $costoProrrateadoCpdMap[$cta], 4)
                : 0.0;

            if (abs($colCostoCalc) < 0.001 && abs($colCostoProrr) < 0.001) {
                continue;
            }

            $faltantes[$cta] = [
                'costo_calculado'   => round($colCostoCalc, 4),
                'costo_prorrateado' => $colCostoProrr,
            ];
        }

        if (empty($faltantes)) {
            return $filas;
        }

        $ctasLista    = array_keys($faltantes);
        $placeholders = implode(',', array_fill(0, count($ctasLista), '?'));
        $nombresMap   = [];

        $rowsCta = DB::connection('sqlsrv')->select("
            SELECT LTRIM(RTRIM(nro_cuenta)) AS nro_cuenta, MAX(LTRIM(RTRIM(nombre))) AS nombre
            FROM WEB.cuentacontables WITH (NOLOCK)
            WHERE empresa_id = ? AND anio = ? AND LTRIM(RTRIM(nro_cuenta)) IN ($placeholders)
            GROUP BY LTRIM(RTRIM(nro_cuenta))
        ", array_merge([$empresaId, (int) $anio], $ctasLista));

        foreach ($rowsCta as $rc) {
            $nombresMap[trim((string) $rc->nro_cuenta)] = trim((string) $rc->nombre);
        }

        // Respaldo en dbo.Cif_Produccion si alguna cuenta no existiera en WEB.cuentacontables del año
        $sinNombre = array_values(array_diff($ctasLista, array_keys($nombresMap)));
        if (!empty($sinNombre)) {
            $ph2        = implode(',', array_fill(0, count($sinNombre), '?'));
            $rowsCifNom = DB::connection('sqlsrv')->select("
                SELECT LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) AS nro_cuenta, MAX(LTRIM(RTRIM(nombre))) AS nombre
                FROM dbo.Cif_Produccion WITH (NOLOCK)
                WHERE COD_EMPR = ? AND FEC_PERIODO BETWEEN ? AND ? AND LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) IN ($ph2)
                GROUP BY LTRIM(RTRIM(TXT_CUENTA_CONTABLE))
            ", array_merge([$empresaId, $fechainicio, $fechafin], $sinNombre));

            foreach ($rowsCifNom as $rn) {
                $nom = trim((string) ($rn->nombre ?? ''));
                if ($nom !== '') {
                    $nombresMap[trim((string) $rn->nro_cuenta)] = $nom;
                }
            }
        }

        foreach ($faltantes as $cta => $vals) {
            $colCostoCalc  = $vals['costo_calculado'];
            $colCostoProrr = $vals['costo_prorrateado'];
            $saldoContable = 0.0;

            $diferencia = round($saldoContable - $colCostoCalc, 4);
            if (abs($diferencia) < 0.001) {
                $diferencia = 0.0;
            }

            $difCalcProrr = round($colCostoCalc - $colCostoProrr, 4);
            if (abs($difCalcProrr) < 0.001) {
                $difCalcProrr = 0.0;
            }

            $filas[] = [
                'nro_cuenta'            => $cta,
                'nombre'                => $nombresMap[$cta] ?? 'Cuenta sin asiento contable',
                'saldo_contable'        => $saldoContable,
                'costo_calculado'       => $colCostoCalc,
                'costo_prorrateado'     => $colCostoProrr,
                'diferencia'            => $diferencia,
                'diferencia_calc_prorr' => $difCalcProrr,
            ];
        }

        usort($filas, static function (array $a, array $b): int {
            return strcmp(trim((string) $a['nro_cuenta']), trim((string) $b['nro_cuenta']));
        });

        return $filas;
    }

    /** Mapea web.costo_produccion_detalle por cuenta contable (exacto a obtenerCostoCalculadoPorCuenta de meta). */
    private function cp90_obtener_costo_cpd_por_cuenta(string $empresaId, string $fechainicio, string $fechafin, array $deprMap): array
    {
        $cifMapPeriodo = DB::connection('sqlsrv')->select("
            SELECT LTRIM(RTRIM(nombre)) AS nombre, LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) AS cta, SUM(saldo) AS total_saldo
            FROM dbo.Cif_Produccion (NOLOCK)
            WHERE COD_EMPR = ? AND FEC_PERIODO BETWEEN ? AND ? AND ISNULL(nombre, '') <> ''
            GROUP BY LTRIM(RTRIM(nombre)), LTRIM(RTRIM(TXT_CUENTA_CONTABLE))
            ORDER BY SUM(saldo) ASC
        ", [$empresaId, $fechainicio, $fechafin]);

        $mapNombreCta = [];
        foreach ($cifMapPeriodo as $cm) {
            $mapNombreCta[mb_strtoupper(trim((string) $cm->nombre), 'UTF-8')] = trim((string) $cm->cta);
        }

        $cifMapHist = DB::connection('sqlsrv')->select("
            SELECT LTRIM(RTRIM(nombre)) AS nombre, LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) AS cta, SUM(saldo) AS total_saldo
            FROM dbo.Cif_Produccion (NOLOCK)
            WHERE COD_EMPR = ? AND ISNULL(nombre, '') <> ''
            GROUP BY LTRIM(RTRIM(nombre)), LTRIM(RTRIM(TXT_CUENTA_CONTABLE))
            ORDER BY SUM(saldo) ASC
        ", [$empresaId]);

        $mapNombreCtaHist = [];
        foreach ($cifMapHist as $cm) {
            $mapNombreCtaHist[mb_strtoupper(trim((string) $cm->nombre), 'UTF-8')] = trim((string) $cm->cta);
        }

        $mapFijos = [
            'COSTO POR ESTIBA Y DESESTIBA DE PRODUCTO'                                    => '901144',
            'COSTO POR ESTIBA Y DESESTIBA DE PRODUCTO TERMINADO'                          => '901144',
            'COSTO POR ESTIBA Y DESESTIBA DE PRODUCTO TERMINADO Y SUBPRODUCTO TERMINADO'  => '901144',
            'COSTO POR ESTIBA Y DESESTIBA DE PRODUCTO TERMINADO Y SUBPRODUCTO TERMINADO ' => '901144',
            'COSTO POR FLETE - PRODUCTOS TERMINADOS Y'                                    => '901141',
            'COSTO POR FLETE - PRODUCTOS TERMINADOS Y SUBPRODUCTOS'                       => '901141',
            'COSTO - TRANSPORTE DE ARR'                                                   => '901141',
            'COSTOS POR ESTIBA'                                                           => '901153',
            'COSTO POR ESTIBA Y DESESTIBA DE ARROZ CA'                                    => '901152',
            'COSTO POR ESTIBA Y DESESTIBA DE ARROZ CASCARA'                               => '901152',
            'POR SERVICIO DE ESTIBA DE ARROZ CASCARA'                                     => '901152',
            'COSTO POR FLETE DE ARROZ CASCARA'                                            => '901151',
            'COSTO POR SECADO EN PAMPA'                                                   => '901311',
            'SERVICIO DE BALANZA'                                                         => '901312',
            'SERVICIO SECADO INDUSTRIAL DE ARROZ CASCARA'                                 => '901313',
            'SERVICIO DE PILADO DE ARROZ'                                                 => '901314',
            'SERVICIO DE SELECTORA'                                                       => '901315',
            'SERVICIO DE REPROCESO'                                                       => '901318',
            'SERVICIO DE AÑEJAMIENTO'                                                     => '901321',
            'POR SERVICIO DE AÑEJAMIENTO POR SACO DE'                                     => '901321',
            'SERVICIO DE AÑEJAMIENTO DE 49KG'                                             => '901321',
            'SERVICIO DE AÑEJAMIENTO POR SACO DE 49 K'                                    => '901321',
            'SERVICIO DE AÑEJAMIENTO POR SACO DE 49 Y'                                    => '901321',
            'SERVICIO DE AÑEJAMIENTO POR SACO DE 49KG'                                    => '901321',
            'SERVICIO DE ENVASADO DE ARROZ CASCARA'                                       => '901323',
            'GASTOS DE SERVICIOS PREST'                                                   => '901327',
            'SERVICIO DE ENVASADO DE PACAS Y CASCARIL'                                    => '901327',
            'SERVICIO DE ENVASADO DE PACAS Y CASCARILLA'                                  => '901327',
            'ASESORIA Y CONSULTORIA DE PRODUCCION'                                        => '901411',
            'SERVICIO DE TRANSPORTE PERSONAL - VIAJE'                                     => '901412',
            'ALOJAMIENTO - PRODUCCION'                                                    => ($empresaId === 'IACHEM0000007086' ? '901414' : '901413'),
            'ALIMENTACION - PRODUCCION'                                                   => '901415',
            'ESTACIONAMIENTO DE VEHICULOS'                                                => '901415',
            '**ANULADO**'                                                                 => '901415',
            'OTROS SERVICIOS DE PRODUCCION'                                               => '901911',
            'ANALISIS DE AFLATOXINAS Y PESTICIDAS EN'                                     => '902212',
            'ANALISIS DE AFLATOXINAS Y PESTICIDAS EN ARROZ'                               => '902212',
            'ANALISIS MICROBIOLOGICO-CALIDAD'                                             => '902214',
            'SEGURO DE EDIFICACIONES'                                                     => '902218',
            'MANTENIMIENTO DE INMUEBLE'                                                   => '902221',
            'MANTENIMIENTO DE INMUEBLES - PRODUCCION'                                     => '902221',
            'MANTENIMIENTO DE INMUEBLES - PRODUCCIÓN'                                     => '902221',
            'MANTENIMIENTO DE MAQUINAR'                                                   => '902222',
            'MANTENIMIENTO DE MAQUINARIA'                                                 => '902222',
            'ALQUILER DE TERRENOS'                                                        => '902241',
            'ALQUILER DE EDIFICACIONES - PRODUCCIÓN'                                      => '902242',
            'ALQUILER DE EDIFICACIONES - PRODUCCION'                                      => '902242',
            'ALQUILER DE MAQ. Y EQUIP'                                                    => '902242',
            'ALQUILER DE MAQUINARIAS Y EQUIPOS DE EXP'                                    => '902242',
            'ALQUILER DE MAQUINARIAS Y EQUIPOS DE EXPLOTACION'                            => '902243',
            'SUMINISTROS INM, MAQ Y E'                                                    => '902251',
            'SUMINISTROS INM, MAQ Y EQ'                                                   => '902251',
            'GAS PARA AÑEJADORA'                                                          => '903511',
        ];

        $rows = DB::connection('sqlsrv')->select("
            SELECT
                d.tipo_det,
                d.producto_id,
                p_alm.NOM_PRODUCTO,
                d.servicio,
                SUM(d.valor) AS total
            FROM web.costo_produccion_detalle d (NOLOCK)
            INNER JOIN prd.PRODUCCION p (NOLOCK) ON d.produccion_id = p.COD_PRODUCCION
            LEFT JOIN alm.PRODUCTO p_alm (NOLOCK) ON d.producto_id = p_alm.COD_PRODUCTO
            WHERE p.COD_EMPR = ?
              AND d.fecha BETWEEN ? AND ?
              AND d.tipo = 'CP'
              AND d.activo = 1
            GROUP BY d.tipo_det, d.producto_id, p_alm.NOM_PRODUCTO, d.servicio
        ", [$empresaId, $fechainicio, $fechafin]);

        $mapa             = [];
        $depreciacionCpd  = 0.0;

        foreach ($rows as $r) {
            $tipoDet   = trim((string) ($r->tipo_det ?? ''));
            $prod      = trim((string) ($r->producto_id ?? ''));
            $nomProd   = mb_strtoupper(trim((string) ($r->NOM_PRODUCTO ?? '')), 'UTF-8');
            $serv      = trim((string) ($r->servicio ?? ''));
            $servUpper = mb_strtoupper($serv, 'UTF-8');
            $monto     = (float) ($r->total ?? 0.0);

            $cta = null;
            if ($tipoDet === 'MPR') {
                if (str_contains($nomProd, 'CASCARA') || str_contains($nomProd, 'CÁSCARA')) {
                    $cta = '901111';
                }
            } elseif ($tipoDet === 'BOB') {
                $cta = '901125';
            } elseif ($tipoDet === 'ENV') {
                $cta = '901124';
            } elseif ($tipoDet === 'AUX' && ($prod === 'MATERIALES_AUX' || $serv === 'MATERIALES AUXILIARES DIRECTOS')) {
                $cta = '901121';
            } elseif ($tipoDet === 'MNO') {
                $cta = '902111';
            } elseif ($tipoDet === 'ENE') {
                $cta = '902211';
            } elseif ($tipoDet === 'DEP') {
                $depreciacionCpd += $monto;
                continue;
            } elseif (isset($mapNombreCta[$servUpper])) {
                $cta = $mapNombreCta[$servUpper];
            } elseif (isset($mapFijos[$servUpper])) {
                $cta = $mapFijos[$servUpper];
            } elseif (isset($mapNombreCtaHist[$servUpper])) {
                $cta = $mapNombreCtaHist[$servUpper];
            } elseif ($servUpper !== '') {
                foreach ($mapNombreCta as $nomCif => $ctaCif) {
                    if ($nomCif !== '' && (str_contains($servUpper, $nomCif) || str_contains($nomCif, $servUpper))) {
                        $cta = $ctaCif;
                        break;
                    }
                }
                if (!$cta) {
                    foreach ($mapNombreCtaHist as $nomCif => $ctaCif) {
                        if ($nomCif !== '' && (str_contains($servUpper, $nomCif) || str_contains($nomCif, $servUpper))) {
                            $cta = $ctaCif;
                            break;
                        }
                    }
                }
            }

            if ($cta !== null) {
                $mapa[$cta] = ($mapa[$cta] ?? 0.0) + $monto;
            }
        }

        // Asignar depreciación proporcionalmente a cuentas 90223X
        $deprLea = (float) ($deprMap['maquinaria-leasing'] ?? 0.0);
        $deprEdi = $this->cp90_depreciacion_edificaciones_produccion($deprMap);
        $deprMaq = $this->cp90_depreciacion_maquinaria_produccion($deprMap);
        $deprDiv = $this->cp90_depreciacion_equipos_diversos_produccion($deprMap);
        $deprSof = (float) ($deprMap['software - prod'] ?? 0.0);

        $sumBaseDepr = $deprLea + $deprEdi + $deprMaq + $deprDiv + $deprSof;
        $factorDepr  = ($sumBaseDepr > 0 && $depreciacionCpd > 0) ? ($depreciacionCpd / $sumBaseDepr) : 1.0;

        if ($depreciacionCpd > 0) {
            $mapa['902232'] = $deprLea > 0 ? ($deprLea * $factorDepr) : 0.0;
            $mapa['902233'] = $deprEdi > 0 ? ($deprEdi * $factorDepr) : 0.0;
            $mapa['902234'] = $deprMaq > 0 ? ($deprMaq * $factorDepr) : 0.0;
            $mapa['902237'] = $deprDiv > 0 ? ($deprDiv * $factorDepr) : 0.0;
            $mapa['902238'] = $deprSof > 0 ? ($deprSof * $factorDepr) : 0.0;
        }

        return $mapa;
    }

    /** Haberes automáticos de Kardex/Inventario en Clase 90 (excluirlos de Debe - Haber). */
    private function cp90_obtener_haber_kardex_clase90(string $empresaId, string $anio, int $mesIni, int $mesFin): array
    {
        $rows = DB::connection('sqlsrv')->select("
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
        ", [$empresaId, $anio, $mesIni, $mesFin]);

        $map = [];
        foreach ($rows as $hk) {
            $map[trim((string) $hk->nro_cuenta)] = (float) $hk->haber_kardex;
        }

        return $map;
    }
}
