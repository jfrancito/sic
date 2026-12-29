<?php

namespace App\Traits\ProcesarKardex;

use App\Models\AlmRegistroKardex;
use App\Models\WebKardexSaldo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Trait modular para la gestión e inserción visible de Gastos Vinculados (Fletes de Compra 201111
 * e Importación 609154 / 609131) en el Kardex (ALM.REGISTRO_KARDEX) y WEB.KARDEX_SALDO.
 *
 * Convención nativa del sistema:
 *  - Cada factura de flete vinculada a un Contrato de Transporte (CTT -> GRR -> TPS/TPL -> OS/OI) se registra
 *    como fila visible de entrada (TIPO = 'E', TIPO_KX = 'COMERCIALIZACION' o proceso con stock activo,
 *    OPERACION = 'GASTO VINCULADO - FLETE') con CAN_PRODUCTO = 0, CAN_PRECIO_COSTO = monto exacto
 *    (Base + Rev. IGV) y COD_LOTE terminado en '_SRV'.
 *  - Compatible de forma nativa con reportekardexProductoTerminado (CAN_PRODUCTO == 0)
 *    y con el SP WEB.PRODUCCION_PT_INGRESO (IIF(COD_LOTE LIKE '%_SRV%', 1, CAN_PRODUCTO) * CAN_PRECIO_COSTO).
 *  - Habilitado de forma controlada por empresa (Internacional) para garantizar Cero Regresión en Comercial.
 */
trait KardexGastosVinculadosTraits
{
    /**
     * Determina si la empresa aplica la incorporación visible de gastos vinculados (fletes 201111) en Kardex.
     *
     * @param string $cod_empr
     * @return bool
     */
    protected function debeAplicarGastosVinculadosFlete($cod_empr)
    {
        return trim((string) $cod_empr) === 'IACHEM0000010394';
    }

    /**
     * Refresca ALM.GASTOS_VINCULADOS_KARDEX (cuenta 201111) y resuelve los tramos trazables 1-a-1
     * desde cada factura de flete (Contrato de Transporte CTT -> GRR -> TPS/TPL -> OS/OI) hacia los
     * productos y sede de origen correspondientes.
     *
     * @param string $cod_empr
     * @param string $fecha_ini YYYY-MM-DD
     * @param string $fecha_fin YYYY-MM-DD
     * @param string $cod_centro Opcional: filtrar por sede de origen ('' o 'TOD' = todas)
     * @return array Lista de tramos listos para insertar en Kardex / validación
     */
    protected function obtenerTramosGastosVinculadosFlete($cod_empr, $fecha_ini, $fecha_fin, $cod_centro = '')
    {
        if (!$this->debeAplicarGastosVinculadosFlete($cod_empr)) {
            return [];
        }

        $codCentroFiltro = (trim((string) $cod_centro) === 'TOD') ? '' : trim((string) $cod_centro);

        // 1. Refrescar tabla ALM.GASTOS_VINCULADOS_KARDEX para el periodo (seguro y anti-duplicados)
        try {
            DB::connection('sqlsrv')->select(
                "EXEC ALM.PA_POBLAR_GASTOS_VINCULADOS_KARDEX @COD_EMPR = ?, @FEC_INI = ?, @FEC_FIN = ?, @NRO_CUENTA = '201111'",
                [$cod_empr, $fecha_ini, $fecha_fin]
            );
        } catch (\Throwable $e) {
            Log::warning('KardexGastosVinculadosTraits: no se pudo ejecutar PA_POBLAR_GASTOS_VINCULADOS_KARDEX: ' . $e->getMessage());
        }

        // 2. Consolidar por comprobante (Base + Reversión IGV) únicamente facturas vinculadas a Contratos de Transporte (CTT)
        $facturas = DB::connection('sqlsrv')->select("
            SELECT
                LTRIM(RTRIM(ISNULL(NRO_SERIE, ''))) AS NRO_SERIE,
                LTRIM(RTRIM(ISNULL(NRO_DOC, ''))) AS NRO_DOC,
                MIN(CONVERT(VARCHAR(10), FEC_EMISION, 120)) AS FEC_EMISION,
                MAX(LTRIM(RTRIM(ISNULL(RUC_PROVEEDOR, '')))) AS RUC_PROVEEDOR,
                MAX(LTRIM(RTRIM(ISNULL(NOM_PROVEEDOR, '')))) AS NOM_PROVEEDOR,
                MAX(CASE WHEN TXT_REFERENCIA LIKE '%CTT%' THEN LTRIM(RTRIM(TXT_REFERENCIA)) ELSE '' END) AS COD_CTT,
                SUM(CAST(MONTO_TOTAL AS FLOAT)) AS MONTO_TOTAL
            FROM ALM.GASTOS_VINCULADOS_KARDEX WITH (NOLOCK)
            WHERE COD_EMPR = ?
              AND FEC_EMISION BETWEEN ? AND ?
              AND NRO_CUENTA = '201111'
              AND IND_ACTIVO = 1
            GROUP BY LTRIM(RTRIM(ISNULL(NRO_SERIE, ''))), LTRIM(RTRIM(ISNULL(NRO_DOC, '')))
            HAVING MAX(CASE WHEN TXT_REFERENCIA LIKE '%CTT%' THEN LTRIM(RTRIM(TXT_REFERENCIA)) ELSE '' END) <> ''
               AND SUM(CAST(MONTO_TOTAL AS FLOAT)) > 0.0001
            ORDER BY MIN(FEC_EMISION) ASC, LTRIM(RTRIM(ISNULL(NRO_SERIE, ''))) ASC, LTRIM(RTRIM(ISNULL(NRO_DOC, ''))) ASC
        ", [$cod_empr, $fecha_ini, $fecha_fin]);

        $mesesEs = [
            1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
            5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
            9 => 'SEPTIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE',
        ];

        $tramos = [];

        if (!empty($facturas)) {
            foreach ($facturas as $fac) {
                $ctt           = trim((string) $fac->COD_CTT);
                $montoFactura  = round(floatval($fac->MONTO_TOTAL), 4);
                $serieDoc      = trim($fac->NRO_SERIE . '-' . $fac->NRO_DOC, '-');
                $fecEmision    = trim((string) $fac->FEC_EMISION);
                $mesTxt        = $mesesEs[intval(date('m', strtotime($fecEmision)))] ?? '';

                // 3. Trazar 1-a-1: CTT -> GRR -> TPS (o fallback TPL) (mismo prefijo de centro del contrato) -> OS en tb_DatosKardex
                $prefijoCentro = substr($ctt, 0, 4); // ej. 'IIBE'
                $grr = DB::connection('sqlsrv')->selectOne("
                    SELECT TOP 1 LTRIM(RTRIM(COD_TABLA_ASOC)) AS V
                    FROM CMP.REFERENCIA_ASOC WITH (NOLOCK)
                    WHERE COD_TABLA = ? AND COD_TABLA_ASOC LIKE '%GRR%' AND COD_ESTADO = 1
                ", [$ctt]);

                $tps = null;
                if ($grr && !empty($grr->V)) {
                    $tps = DB::connection('sqlsrv')->selectOne("
                        SELECT TOP 1 LTRIM(RTRIM(COD_TABLA_ASOC)) AS V
                        FROM CMP.REFERENCIA_ASOC WITH (NOLOCK)
                        WHERE COD_TABLA = ? AND COD_TABLA_ASOC LIKE ? AND COD_ESTADO = 1
                    ", [$grr->V, $prefijoCentro . 'TPS%']);
                    if (!$tps) {
                        $tps = DB::connection('sqlsrv')->selectOne("
                            SELECT TOP 1 LTRIM(RTRIM(COD_TABLA_ASOC)) AS V
                            FROM CMP.REFERENCIA_ASOC WITH (NOLOCK)
                            WHERE COD_TABLA = ? AND COD_TABLA_ASOC LIKE '%TPS%' AND COD_ESTADO = 1
                        ", [$grr->V]);
                    }
                    // Fallback incremental: Transferencia Local de Producto Terminado (TPL)
                    if (!$tps) {
                        $tps = DB::connection('sqlsrv')->selectOne("
                            SELECT TOP 1 LTRIM(RTRIM(COD_TABLA_ASOC)) AS V
                            FROM CMP.REFERENCIA_ASOC WITH (NOLOCK)
                            WHERE COD_TABLA = ? AND COD_TABLA_ASOC LIKE ? AND COD_ESTADO = 1
                        ", [$grr->V, $prefijoCentro . 'TPL%']);
                    }
                    if (!$tps) {
                        $tps = DB::connection('sqlsrv')->selectOne("
                            SELECT TOP 1 LTRIM(RTRIM(COD_TABLA_ASOC)) AS V
                            FROM CMP.REFERENCIA_ASOC WITH (NOLOCK)
                            WHERE COD_TABLA = ? AND COD_TABLA_ASOC LIKE '%TPL%' AND COD_ESTADO = 1
                        ", [$grr->V]);
                    }
                }

                $osRow = null;
                if ($tps && !empty($tps->V)) {
                    $osRow = DB::connection('sqlsrv')->selectOne("
                        SELECT TOP 1 LTRIM(RTRIM(COD_TABLA_ASOC)) AS V
                        FROM CMP.REFERENCIA_ASOC WITH (NOLOCK)
                        WHERE COD_TABLA = ? AND COD_TABLA_ASOC LIKE ? AND COD_ESTADO = 1
                    ", [$tps->V, $prefijoCentro . 'OS%']);
                    if (!$osRow) {
                        $osRow = DB::connection('sqlsrv')->selectOne("
                            SELECT TOP 1 LTRIM(RTRIM(COD_TABLA_ASOC)) AS V
                            FROM CMP.REFERENCIA_ASOC WITH (NOLOCK)
                            WHERE COD_TABLA = ? AND COD_TABLA_ASOC LIKE '%OS%' AND COD_ESTADO = 1
                        ", [$tps->V]);
                    }
                }

                $prodsViaje = [];
                if ($osRow && !empty($osRow->V)) {
                    $prodsViaje = DB::connection('sqlsrv')->select("
                        SELECT
                            LTRIM(RTRIM(COD_PRODUCTO)) AS COD_PRODUCTO,
                            MAX(LTRIM(RTRIM(ISNULL(NOM_PRODUCTO, '')))) AS NOM_PRODUCTO,
                            MAX(LTRIM(RTRIM(COD_CENTRO))) AS COD_CENTRO,
                            MAX(LTRIM(RTRIM(ISNULL(NOM_CENTRO, '')))) AS NOM_CENTRO,
                            MAX(LTRIM(RTRIM(ISNULL(COD_ALMACEN, '')))) AS COD_ALMACEN,
                            MAX(LTRIM(RTRIM(ISNULL(COD_LOTE, '0000000000000000')))) AS COD_LOTE,
                            MIN(CONVERT(VARCHAR(10), FEC_EMISION, 120)) AS FEC_MOV_REF,
                            SUM(CAST(CAN_PRODUCTO AS FLOAT)) AS KG_TOTAL
                        FROM dbo.tb_DatosKardex WITH (NOLOCK)
                        WHERE COD_EMPR = ? AND COD_ORDEN = ? AND TIPO = 'S'
                        GROUP BY LTRIM(RTRIM(COD_PRODUCTO))
                        HAVING SUM(CAST(CAN_PRODUCTO AS FLOAT)) > 0
                        ORDER BY SUM(CAST(CAN_PRODUCTO AS FLOAT)) DESC, LTRIM(RTRIM(COD_PRODUCTO)) ASC
                    ", [$cod_empr, $osRow->V]);
                }

                // Fallback si el viaje aún no tiene OS: buscar la OI de destino en GRR
                if (empty($prodsViaje) && $grr && !empty($grr->V)) {
                    $oiRow = DB::connection('sqlsrv')->selectOne("
                        SELECT TOP 1 LTRIM(RTRIM(COD_TABLA_ASOC)) AS V
                        FROM CMP.REFERENCIA_ASOC WITH (NOLOCK)
                        WHERE COD_TABLA = ? AND COD_TABLA_ASOC LIKE '%OI%' AND COD_ESTADO = 1
                    ", [$grr->V]);
                    if ($oiRow && !empty($oiRow->V)) {
                        $prodsViaje = DB::connection('sqlsrv')->select("
                            SELECT
                                LTRIM(RTRIM(COD_PRODUCTO)) AS COD_PRODUCTO,
                                MAX(LTRIM(RTRIM(ISNULL(NOM_PRODUCTO, '')))) AS NOM_PRODUCTO,
                                MAX(LTRIM(RTRIM(COD_CENTRO))) AS COD_CENTRO,
                                MAX(LTRIM(RTRIM(ISNULL(NOM_CENTRO, '')))) AS NOM_CENTRO,
                                MAX(LTRIM(RTRIM(ISNULL(COD_ALMACEN, '')))) AS COD_ALMACEN,
                                MAX(LTRIM(RTRIM(ISNULL(COD_LOTE, '0000000000000000')))) AS COD_LOTE,
                                MIN(CONVERT(VARCHAR(10), FEC_EMISION, 120)) AS FEC_MOV_REF,
                                SUM(CAST(CAN_PRODUCTO AS FLOAT)) AS KG_TOTAL
                            FROM dbo.tb_DatosKardex WITH (NOLOCK)
                            WHERE COD_EMPR = ? AND COD_ORDEN = ? AND TIPO = 'E'
                            GROUP BY LTRIM(RTRIM(COD_PRODUCTO))
                            HAVING SUM(CAST(CAN_PRODUCTO AS FLOAT)) > 0
                            ORDER BY SUM(CAST(CAN_PRODUCTO AS FLOAT)) DESC, LTRIM(RTRIM(COD_PRODUCTO)) ASC
                        ", [$cod_empr, $oiRow->V]);
                    }
                }

                if (empty($prodsViaje)) {
                    continue;
                }

                $kgViajeTotal = 0.0;
                foreach ($prodsViaje as $pv) {
                    $kgViajeTotal += floatval($pv->KG_TOTAL);
                }
                if ($kgViajeTotal <= 0.0001) {
                    continue;
                }

                $numProds  = count($prodsViaje);
                $acumMonto = 0.0;

                foreach ($prodsViaje as $idxProd => $pv) {
                    $cenTramo = trim((string) $pv->COD_CENTRO);
                    if ($idxProd === $numProds - 1) {
                        $montoTramo = round($montoFactura - $acumMonto, 4);
                    } else {
                        $montoTramo = round($montoFactura * (floatval($pv->KG_TOTAL) / $kgViajeTotal), 4);
                        $acumMonto += $montoTramo;
                    }

                    if ($montoTramo <= 0.0001) {
                        continue;
                    }

                    if ($codCentroFiltro !== '' && $cenTramo !== $codCentroFiltro) {
                        continue;
                    }

                    $loteBase = trim((string) $pv->COD_LOTE);
                    if ($loteBase === '') {
                        $loteBase = '0000000000000000';
                    }
                    // Convención nativa: sufijo '_SRV' (máx 20 chars -> 16 + 4 = 20)
                    $codLoteSrv = substr($loteBase, 0, 16) . '_SRV';
                    $codProd    = trim((string) $pv->COD_PRODUCTO);

                    // Si la factura de flete se emitió después de la salida física (OS/OI) dentro del mismo mes,
                    // alinear la fecha del gasto vinculado a la fecha del despacho para que se absorba antes de dejar stock en 0.
                    $fecTramo  = $fecEmision;
                    $fecMovRef = isset($pv->FEC_MOV_REF) ? trim((string) $pv->FEC_MOV_REF) : '';
                    if ($fecMovRef !== '' && $fecMovRef >= $fecha_ini && $fecMovRef <= $fecha_fin && $fecMovRef < $fecTramo) {
                        $fecTramo = $fecMovRef;
                    }
                    $mesTramo = $mesesEs[intval(date('m', strtotime($fecTramo)))] ?? $mesTxt;

                    // Protección contra precisión DECIMAL(38,33) de ALM.REGISTRO_KARDEX.CAN_PRECIO_COSTO (máx 99,999.99)
                    $partesMonto   = [];
                    $restanteChunk = $montoTramo;
                    while ($restanteChunk > 90000.0) {
                        $partesMonto[] = 90000.0;
                        $restanteChunk = round($restanteChunk - 90000.0, 4);
                    }
                    if ($restanteChunk > 0.0001) {
                        $partesMonto[] = $restanteChunk;
                    }

                    foreach ($partesMonto as $idxChunk => $montoChunk) {
                        $hashKey   = strtoupper(substr(md5($cod_empr . '|' . $serieDoc . '|' . $codProd . '|' . $loteBase . '|' . $idxChunk), 0, 13));
                        $codRegInv = 'GVF' . $hashKey; // Exactamente 16 caracteres deterministas

                        $tramos[] = [
                            'cod_reg_inv'  => $codRegInv,
                            'fec_emision'  => $fecTramo,
                            'mes'          => $mesTramo,
                            'cod_empr'     => $cod_empr,
                            'cod_centro'   => $cenTramo,
                            'nom_centro'   => substr(trim((string) $pv->NOM_CENTRO), 0, 20),
                            'cod_almacen'  => trim((string) $pv->COD_ALMACEN),
                            'cod_lote'     => $codLoteSrv,
                            'cod_producto' => $codProd,
                            'nom_producto' => trim((string) $pv->NOM_PRODUCTO),
                            'tipo_kx'      => 'COMERCIALIZACION',
                            'operacion'    => 'GASTO VINCULADO - FLETE',
                            'nro_serie'    => $serieDoc,
                            'ruc'          => trim((string) $fac->RUC_PROVEEDOR),
                            'cliente'      => trim((string) $fac->NOM_PROVEEDOR),
                            'orden_ref'    => substr($ctt, 0, 16),
                            'monto'        => $montoChunk,
                            'kg_viaje'     => floatval($pv->KG_TOTAL),
                        ];
                    }
                }
            }
        }

        // 4. Anexar Gastos Vinculados de Importación (609154 y Derechos Aduaneros 609131 -> 201111)
        $tramosImp = $this->obtenerTramosGastosVinculadosImportacion($cod_empr, $fecha_ini, $fecha_fin, $codCentroFiltro);
        if (!empty($tramosImp)) {
            $tramos = array_merge($tramos, $tramosImp);
        }

        return $tramos;
    }

    /**
     * Obtiene los Gastos Vinculados de Importación (cuentas 609154 Costo por Importación de Arroz Pilado
     * y 609131 Derechos Aduaneros - Mercadería con destino al Debe de 201111) para inyectarlos como filas
     * visibles (CAN_PRODUCTO = 0, COD_LOTE = ..._SRV) que elevan el costo promedio del arroz parbolizado
     * importado (PRD0000000016144) en sede Lima (CEN0000000000002, proceso IMPORTACION).
     *
     * @param string $cod_empr
     * @param string $fecha_ini YYYY-MM-DD
     * @param string $fecha_fin YYYY-MM-DD
     * @param string $codCentroFiltro '' = todas las sedes, o código específico de sede
     * @return array
     */
    protected function obtenerTramosGastosVinculadosImportacion($cod_empr, $fecha_ini, $fecha_fin, $codCentroFiltro = '')
    {
        if (!$this->debeAplicarGastosVinculadosFlete($cod_empr)) {
            return [];
        }

        // Sede destino donde ingresa y mantiene stock el arroz importado (Lima)
        $cenImportacion = 'CEN0000000000002';
        if ($codCentroFiltro !== '' && $codCentroFiltro !== $cenImportacion) {
            return [];
        }

        $anio   = intval(date('Y', strtotime($fecha_ini)));
        $mesIni = intval(date('m', strtotime($fecha_ini)));
        $mesFin = intval(date('m', strtotime($fecha_fin)));

        // Consolidar Base + Reversión IGV por comprobante para asientos con cargo a 201111 originados en 609154 o 609131
        $facturasImp = DB::connection('sqlsrv')->select("
            SELECT
                ISNULL(NULLIF(LTRIM(RTRIM(ISNULL(AST.NRO_SERIE, ''))) + '-' + LTRIM(RTRIM(ISNULL(AST.NRO_DOC, ''))), '-'), AST.COD_ASIENTO) AS COMPROBANTE,
                MIN(CONVERT(VARCHAR(10), AST.FEC_ASIENTO, 120)) AS FEC_EMISION,
                MAX(LTRIM(RTRIM(ISNULL(COALESCE(EMP_CLI.NRO_DOCUMENTO, AST.COD_EMPR_CLI), '')))) AS RUC_PROVEEDOR,
                MAX(LTRIM(RTRIM(ISNULL(COALESCE(EMP_CLI.NOM_EMPR, AST.TXT_EMPR_CLI), '')))) AS NOM_PROVEEDOR,
                MIN(LTRIM(RTRIM(AST.COD_ASIENTO))) AS COD_ASIENTO_REF,
                SUM(ROUND(CAST(ASTMOV.CAN_DEBE_MN AS FLOAT), 4)) AS MONTO_TOTAL
            FROM WEB.asientos (NOLOCK) AS AST
            INNER JOIN CON.PERIODO (NOLOCK) AS PR ON AST.COD_PERIODO = PR.COD_PERIODO
            INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            LEFT JOIN STD.EMPRESA (NOLOCK) AS EMP_CLI ON EMP_CLI.COD_EMPR = IIF(ASTMOV.COD_EMPR_CLI_REF IS NULL OR ASTMOV.COD_EMPR_CLI_REF = '', AST.COD_EMPR_CLI, ASTMOV.COD_EMPR_CLI_REF)
            WHERE AST.COD_EMPR = ?
              AND PR.COD_ANIO = ?
              AND CAST(PR.COD_MES AS INT) BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000'
              AND LTRIM(RTRIM(ASTMOV.TXT_CUENTA_CONTABLE)) LIKE '201111%'
              AND ASTMOV.CAN_DEBE_MN > 0
              AND EXISTS (
                  SELECT 1
                  FROM WEB.asientomovimientos (NOLOCK) AS M609
                  WHERE M609.COD_ASIENTO = AST.COD_ASIENTO
                    AND M609.COD_ESTADO = 1
                    AND LTRIM(RTRIM(M609.TXT_CUENTA_CONTABLE)) IN ('609154', '609131')
                    AND M609.CAN_DEBE_MN > 0
              )
            GROUP BY ISNULL(NULLIF(LTRIM(RTRIM(ISNULL(AST.NRO_SERIE, ''))) + '-' + LTRIM(RTRIM(ISNULL(AST.NRO_DOC, ''))), '-'), AST.COD_ASIENTO)
            HAVING SUM(ROUND(CAST(ASTMOV.CAN_DEBE_MN AS FLOAT), 4)) > 0.0001
            ORDER BY MIN(AST.FEC_ASIENTO) ASC, COMPROBANTE ASC
        ", [$cod_empr, $anio, $mesIni, $mesFin]);

        if (empty($facturasImp)) {
            return [];
        }

        // Producto único de importación de Internacional (arroz parbolizado)
        $codProdImp = 'PRD0000000016144';
        $nomProdImp = DB::connection('sqlsrv')->table('ALM.PRODUCTO')
            ->where('COD_PRODUCTO', $codProdImp)
            ->value('NOM_PRODUCTO');
        if (empty($nomProdImp)) {
            $nomProdImp = 'ARROZ EXTRA D´SABORI SABOR INTERNACIONAL X 50 KG - PARBOLIZADO';
        }

        $mesesEs = [
            1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
            5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
            9 => 'SEPTIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE',
        ];

        $tramosImp = [];
        foreach ($facturasImp as $fac) {
            $comp      = trim((string) $fac->COMPROBANTE);
            $montoFact = round(floatval($fac->MONTO_TOTAL), 4);
            $fecEmi    = trim((string) $fac->FEC_EMISION);

            // Asegurar fecha dentro del rango del período procesado
            if ($fecEmi < $fecha_ini) {
                $fecEmi = $fecha_ini;
            } elseif ($fecEmi > $fecha_fin) {
                $fecEmi = $fecha_fin;
            }
            $mesTxt = $mesesEs[intval(date('m', strtotime($fecEmi)))] ?? '';

            // Protección contra precisión DECIMAL(38,33) de ALM.REGISTRO_KARDEX.CAN_PRECIO_COSTO (máx 99,999.99)
            $partesMonto = [];
            $restante    = $montoFact;
            while ($restante > 90000.0) {
                $partesMonto[] = 90000.0;
                $restante      = round($restante - 90000.0, 4);
            }
            if ($restante > 0.0001) {
                $partesMonto[] = $restante;
            }

            foreach ($partesMonto as $idxChunk => $montoChunk) {
                $hashKey   = strtoupper(substr(md5($cod_empr . '|IMP|' . $comp . '|' . $codProdImp . '|' . $fecEmi . '|' . $idxChunk), 0, 13));
                $codRegInv = 'GVI' . $hashKey; // Exactamente 16 caracteres deterministas

                $tramosImp[] = [
                    'cod_reg_inv'  => $codRegInv,
                    'fec_emision'  => $fecEmi,
                    'mes'          => $mesTxt,
                    'cod_empr'     => $cod_empr,
                    'cod_centro'   => $cenImportacion,
                    'nom_centro'   => 'LIMA',
                    'cod_almacen'  => 'IILMAL0000000019',
                    'cod_lote'     => '0000000000000000_SRV',
                    'cod_producto' => $codProdImp,
                    'nom_producto' => trim((string) $nomProdImp),
                    'tipo_kx'      => 'IMPORTACION',
                    'operacion'    => 'GASTO VINCULADO - IMPORTACION',
                    'nro_serie'    => $comp,
                    'ruc'          => trim((string) $fac->RUC_PROVEEDOR),
                    'cliente'      => trim((string) $fac->NOM_PROVEEDOR),
                    'orden_ref'    => substr(trim((string) $fac->COD_ASIENTO_REF), 0, 16),
                    'monto'        => $montoChunk,
                    'kg_viaje'     => 0.0,
                ];
            }
        }

        return $tramosImp;
    }

    /**
     * Indexa los tramos de gastos vinculados por fecha de emisión (YYYY-MM-DD)
     * para inyectarlos cronológicamente dentro de LlenarMateriaPrimaKardex.
     *
     * @param string $cod_empr
     * @param string $fecha_ini
     * @param string $fecha_fin
     * @param string $cod_centro
     * @return array Mapa [YYYY-MM-DD => [tramos...]] ordenado ascendentemente por fecha
     */
    protected function cargarGastosVinculadosFletePorFecha($cod_empr, $fecha_ini, $fecha_fin, $cod_centro)
    {
        $tramos   = $this->obtenerTramosGastosVinculadosFlete($cod_empr, $fecha_ini, $fecha_fin, $cod_centro);
        $porFecha = [];
        foreach ($tramos as $t) {
            $porFecha[$t['fec_emision']][] = $t;
        }
        ksort($porFecha);
        return $porFecha;
    }

    /**
     * Inyecta todos los tramos de gastos vinculados pendientes cuya fecha <= $fechaLimite.
     * Se invoca antes del primer movimiento TIPO = 'S' de cada fecha (y al finalizar el bucle)
     * para que las salidas por transferencia y ventas hereden automáticamente el costo con flete.
     *
     * @param array  $tramosPorFecha Referencia al mapa de tramos pendientes (se consumen conforme se aplican)
     * @param string $fechaLimite YYYY-MM-DD
     * @return void
     */
    protected function aplicarGastosVinculadosFleteHastaFecha(&$tramosPorFecha, $fechaLimite)
    {
        if (empty($tramosPorFecha)) {
            return;
        }

        foreach (array_keys($tramosPorFecha) as $fec) {
            if ($fec > $fechaLimite) {
                break;
            }
            $lista = $tramosPorFecha[$fec];
            unset($tramosPorFecha[$fec]);

            foreach ($lista as $tramo) {
                $this->registrarFilaGastoVinculadoFlete($tramo);
            }
        }
    }

    /**
     * Inserta o actualiza de forma idempotente una fila visible de Gasto Vinculado (CAN_PRODUCTO = 0)
     * en ALM.REGISTRO_KARDEX y actualiza el costo promedio ponderado en WEB.KARDEX_SALDO.
     *
     * @param array $tramo
     * @return void
     */
    protected function registrarFilaGastoVinculadoFlete(array $tramo)
    {
        // 0. Resolver el TIPO_KX real con stock activo antes de insertar en ALM.REGISTRO_KARDEX.
        // Evita dejar fletes huérfanos en 'COMERCIALIZACION' cuando la compra ingresó en otro proceso (ej. 'PILADO').
        $kxs = $this->ObtenerKardexSaldo(
            $tramo['cod_empr'],
            $tramo['cod_centro'],
            $tramo['cod_producto'],
            $tramo['tipo_kx'],
            $tramo['fec_emision']
        );

        if (!$kxs || floatval($kxs->cantidad ?? 0) <= 0.0001) {
            $procesosFallback = ['PILADO', 'IMPORTACION', 'REPROCESO', 'MEZCLAARTESANAL', 'AÑEJAMIENTO', 'EMBOLSADO'];
            foreach ($procesosFallback as $procAlt) {
                if ($procAlt === $tramo['tipo_kx']) {
                    continue;
                }
                $kxsAlt = $this->ObtenerKardexSaldo(
                    $tramo['cod_empr'],
                    $tramo['cod_centro'],
                    $tramo['cod_producto'],
                    $procAlt,
                    $tramo['fec_emision']
                );
                if ($kxsAlt && floatval($kxsAlt->cantidad ?? 0) > 0.0001) {
                    $tramo['tipo_kx'] = $procAlt;
                    $kxs = $kxsAlt;
                    break;
                }
            }
        }

        // 1. Upsert idempotente en ALM.REGISTRO_KARDEX
        $existente = DB::connection('sqlsrv')->table('ALM.REGISTRO_KARDEX')
            ->whereRaw('COD_REGISTRO_INVENTARIO = CAST(? AS VARCHAR(16))', [$tramo['cod_reg_inv']])
            ->whereRaw('COD_PRODUCTO = CAST(? AS VARCHAR(16))', [$tramo['cod_producto']])
            ->whereRaw('COD_EMPR = CAST(? AS VARCHAR(16))', [$tramo['cod_empr']])
            ->whereRaw('COD_CENTRO = CAST(? AS VARCHAR(16))', [$tramo['cod_centro']])
            ->whereRaw("TIPO = CAST('E' AS VARCHAR(1))")
            ->where('TIPO_KX', $tramo['tipo_kx'])
            ->where('COD_ACTIVO', 1)
            ->first();

        if ($existente) {
            DB::connection('sqlsrv')->table('ALM.REGISTRO_KARDEX')
                ->where('ID', $existente->ID)
                ->update([
                    'MES'              => $tramo['mes'],
                    'FEC_EMISION'      => $tramo['fec_emision'],
                    'NRO_SERIE'        => $tramo['nro_serie'],
                    'OPERACION'        => $tramo['operacion'],
                    'RUC'              => $tramo['ruc'],
                    'CLIENTE'          => $tramo['cliente'],
                    'CAN_PRODUCTO'     => 0,
                    'CAN_PRECIO_COSTO' => $tramo['monto'],
                    'NOM_PRODUCTO'     => $tramo['nom_producto'],
                    'NOM_CENTRO'       => $tramo['nom_centro'],
                    'COD_LOTE'         => $tramo['cod_lote'],
                    'COD_ALMACEN'      => $tramo['cod_almacen'],
                    'ORDEN_REF'        => $tramo['orden_ref'],
                ]);
        } else {
            $nuevo                          = new AlmRegistroKardex();
            $nuevo->TIPO                    = 'E';
            $nuevo->TIPO_KX                 = $tramo['tipo_kx'];
            $nuevo->MES                     = $tramo['mes'];
            $nuevo->FEC_EMISION             = $tramo['fec_emision'];
            $nuevo->NRO_SERIE               = $tramo['nro_serie'];
            $nuevo->NRO_PROCESO             = '';
            $nuevo->OPERACION               = $tramo['operacion'];
            $nuevo->RUC                     = $tramo['ruc'];
            $nuevo->CLIENTE                 = $tramo['cliente'];
            $nuevo->COD_EMPR                = $tramo['cod_empr'];
            $nuevo->COD_CENTRO              = $tramo['cod_centro'];
            $nuevo->CAN_PRODUCTO            = 0;
            $nuevo->CAN_PRECIO_COSTO        = $tramo['monto'];
            $nuevo->COD_PRODUCTO            = $tramo['cod_producto'];
            $nuevo->NOM_PRODUCTO            = $tramo['nom_producto'];
            $nuevo->NOM_CENTRO              = $tramo['nom_centro'];
            $nuevo->COD_MOVIMIENTO          = '';
            $nuevo->COD_LOTE                = $tramo['cod_lote'];
            $nuevo->COD_ALMACEN             = $tramo['cod_almacen'];
            $nuevo->COD_ACTIVO              = 1;
            $nuevo->FEC_USUARIO_CREADO      = $tramo['fec_emision'] . ' 00:00:00';
            $nuevo->COD_PRODUCCION          = '';
            $nuevo->ORDEN_REF               = $tramo['orden_ref'];
            $nuevo->COD_REGISTRO_INVENTARIO = $tramo['cod_reg_inv'];
            $nuevo->save();
        }

        // 2. Actualizar WEB.KARDEX_SALDO: sumar solo monto (+total) manteniendo cantidad física, elevando costo_uni
        if ($kxs) {
            $cant     = floatval($kxs->cantidad ?? 0);
            $totNuevo = floatval($kxs->total ?? 0) + floatval($tramo['monto']);
            $cuNuevo  = ($cant > 0.0001) ? ($totNuevo / $cant) : floatval($kxs->costo_uni ?? 0);

            if (stripos((string) $cuNuevo, 'e') !== false) {
                $cuNuevo = sprintf('%.10f', $cuNuevo);
            }

            $fecMod = $this->fechaactual ?? date('d-m-Y H:i:s');

            if (substr((string) $kxs->fecha, 0, 10) === $tramo['fec_emision']) {
                $kxs->costo_uni = $cuNuevo;
                $kxs->total     = $totNuevo;
                $kxs->fec_mod   = $fecMod;
                $kxs->save();
            } else {
                $nuevoKxs            = new WebKardexSaldo();
                $nuevoKxs->fill($kxs->getAttributes());
                $nuevoKxs->exists    = false;
                $nuevoKxs->fecha     = $tramo['fec_emision'];
                $nuevoKxs->cantidad  = $cant;
                $nuevoKxs->costo_uni = $cuNuevo;
                $nuevoKxs->total     = $totNuevo;
                $nuevoKxs->activo    = 1;
                $nuevoKxs->fec_mod   = $fecMod;
                $nuevoKxs->save();
            }
        }
    }
}
