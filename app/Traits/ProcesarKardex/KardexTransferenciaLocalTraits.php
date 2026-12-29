<?php

namespace App\Traits\ProcesarKardex;

use App\Models\AlmRegistroKardex;
use App\Models\SaldoInicialKardex;
use DateTime;
use Illuminate\Support\Facades\DB;

/**
 * Trait especializado para el manejo de transferencias locales multi-proceso.
 *
 * Cuando una SALIDA POR TRANSFERENCIA LOCAL se distribuye en 2 o más procesos (TIPO_KX),
 * su INGRESO POR TRANSFERENCIA LOCAL correspondiente debe replicar exactamente los mismos
 * tramos por proceso, cantidad y costo unitario, garantizando:
 *  - Consistencia de stock por proceso en ALM.SALDO_INICIAL_KARDEX y WEB.KARDEX_SALDO.
 *  - Cuadre exacto (S/ 0.00) entre salidas y entradas de la transferencia local.
 *  - Cero regresión para transferencias locales de un solo proceso.
 */
trait KardexTransferenciaLocalTraits
{
    /**
     * Obtiene todos los tramos activos de la salida de una transferencia local agrupados por TIPO_KX.
     *
     * @param array  $row
     * @param string $ordenRef
     * @return array Lista de tramos: [['proceso' => string, 'cantidad' => float, 'costo' => float], ...]
     */
    protected function obtenerTramosSalidaTransferenciaLocal($row, $ordenRef)
    {
        $ordenRef = trim((string) $ordenRef);
        if ($ordenRef === '') {
            return [];
        }

        $codEmpr             = trim((string) ($row['COD_EMPR'] ?? ''));
        $codProd             = trim((string) ($row['COD_PRODUCTO'] ?? ''));
        $codLote             = trim((string) ($row['COD_LOTE'] ?? ''));
        $tieneLoteEspecifico = ($codLote !== '' && $codLote !== '0000000000000000');

        // 1. Consulta directa sobre ALM.REGISTRO_KARDEX por ORDEN_REF (CAST explícito habilita Index Seek en IX_REGISTRO_KARDEX_EmprProdOrdenRef)
        $sqlBase = "
            SELECT
                LTRIM(RTRIM(R.TIPO_KX)) AS TIPO_KX,
                SUM(CAST(R.CAN_PRODUCTO AS FLOAT)) AS CAN_TOTAL,
                CASE
                    WHEN SUM(CAST(R.CAN_PRODUCTO AS FLOAT)) > 0
                    THEN SUM(CAST(R.CAN_PRODUCTO AS FLOAT) * CAST(R.CAN_PRECIO_COSTO AS FLOAT)) / SUM(CAST(R.CAN_PRODUCTO AS FLOAT))
                    ELSE MAX(CAST(R.CAN_PRECIO_COSTO AS FLOAT))
                END AS COSTO_PROM
            FROM ALM.REGISTRO_KARDEX R (NOLOCK)
            WHERE R.COD_EMPR = CAST(? AS VARCHAR(16))
              AND R.COD_PRODUCTO = CAST(? AS VARCHAR(16))
              AND R.ORDEN_REF = CAST(? AS VARCHAR(16))
              AND R.TIPO = 'S'
              AND R.COD_ACTIVO = 1
              AND R.OPERACION LIKE '%TRANSFERENCIA LOCAL%'
              AND ISNULL(LTRIM(RTRIM(R.TIPO_KX)), '') <> ''
              AND LTRIM(RTRIM(R.TIPO_KX)) <> 'TEMPORAL'
              AND LTRIM(RTRIM(R.TIPO_KX)) NOT LIKE 'TRANSITO_%'
        ";

        $params = [$codEmpr, $codProd, $ordenRef];
        $sql    = $sqlBase;
        if ($tieneLoteEspecifico) {
            $sql .= ' AND R.COD_LOTE = CAST(? AS VARCHAR(20)) ';
            $params[] = $codLote;
        }
        $sql .= ' GROUP BY LTRIM(RTRIM(R.TIPO_KX)) ORDER BY SUM(CAST(R.CAN_PRODUCTO AS FLOAT)) DESC';

        $rows = DB::connection('sqlsrv')->select($sql, $params);

        // Fallback sin filtro de lote específico
        if (empty($rows) && $tieneLoteEspecifico) {
            $rows = DB::connection('sqlsrv')->select(
                $sqlBase . ' GROUP BY LTRIM(RTRIM(R.TIPO_KX)) ORDER BY SUM(CAST(R.CAN_PRODUCTO AS FLOAT)) DESC',
                [$codEmpr, $codProd, $ordenRef]
            );
        }

        // Fallback enlazando con dbo.tb_DatosKardex si ORDEN_REF no estaba poblado en ALM.REGISTRO_KARDEX
        if (empty($rows)) {
            $sqlDkBase = "
                SELECT
                    LTRIM(RTRIM(R.TIPO_KX)) AS TIPO_KX,
                    SUM(CAST(R.CAN_PRODUCTO AS FLOAT)) AS CAN_TOTAL,
                    CASE
                        WHEN SUM(CAST(R.CAN_PRODUCTO AS FLOAT)) > 0
                        THEN SUM(CAST(R.CAN_PRODUCTO AS FLOAT) * CAST(R.CAN_PRECIO_COSTO AS FLOAT)) / SUM(CAST(R.CAN_PRODUCTO AS FLOAT))
                        ELSE MAX(CAST(R.CAN_PRECIO_COSTO AS FLOAT))
                    END AS COSTO_PROM
                FROM ALM.REGISTRO_KARDEX R (NOLOCK)
                INNER JOIN dbo.tb_DatosKardex D (NOLOCK) ON R.COD_REGISTRO_INVENTARIO = CAST(D.COD_REGISTRO_INVENTARIO AS VARCHAR(16))
                WHERE D.ORDEN_REF = ?
                  AND D.TIPO = 'S'
                  AND D.COD_PRODUCTO = CAST(? AS CHAR(16))
                  AND D.COD_EMPR = CAST(? AS CHAR(16))
                  AND R.COD_EMPR = CAST(? AS VARCHAR(16))
                  AND R.COD_PRODUCTO = CAST(? AS VARCHAR(16))
                  AND R.TIPO = 'S'
                  AND R.COD_ACTIVO = 1
                  AND ISNULL(LTRIM(RTRIM(R.TIPO_KX)), '') <> ''
                  AND LTRIM(RTRIM(R.TIPO_KX)) <> 'TEMPORAL'
                  AND LTRIM(RTRIM(R.TIPO_KX)) NOT LIKE 'TRANSITO_%'
            ";
            $paramsDk = [$ordenRef, $codProd, $codEmpr, $codEmpr, $codProd];
            $sqlDk    = $sqlDkBase;
            if ($tieneLoteEspecifico) {
                $sqlDk .= ' AND (D.COD_LOTE = CAST(? AS CHAR(16)) OR R.COD_LOTE = CAST(? AS VARCHAR(20))) ';
                $paramsDk[] = $codLote;
                $paramsDk[] = $codLote;
            }
            $sqlDk .= ' GROUP BY LTRIM(RTRIM(R.TIPO_KX)) ORDER BY SUM(CAST(R.CAN_PRODUCTO AS FLOAT)) DESC';
            $rows = DB::connection('sqlsrv')->select($sqlDk, $paramsDk);

            if (empty($rows) && $tieneLoteEspecifico) {
                $rows = DB::connection('sqlsrv')->select(
                    $sqlDkBase . ' GROUP BY LTRIM(RTRIM(R.TIPO_KX)) ORDER BY SUM(CAST(R.CAN_PRODUCTO AS FLOAT)) DESC',
                    [$ordenRef, $codProd, $codEmpr, $codEmpr, $codProd]
                );
            }
        }

        $tramos = [];
        foreach ($rows as $r) {
            $proc  = str_replace(' ', '', trim((string) $r->TIPO_KX));
            $cant  = floatval($r->CAN_TOTAL);
            $costo = floatval($r->COSTO_PROM);
            if ($proc !== '' && $cant > 0.00001) {
                $tramos[] = [
                    'proceso'  => $proc,
                    'cantidad' => $cant,
                    'costo'    => $costo,
                ];
            }
        }

        return $tramos;
    }

    /**
     * Registra un INGRESO POR TRANSFERENCIA LOCAL dividido exactamente en los múltiples procesos
     * (TIPO_KX) de su salida correspondiente, actualizando ALM.REGISTRO_KARDEX,
     * ALM.SALDO_INICIAL_KARDEX (buscando siempre con IND_ACTIVO = 1) y WEB.KARDEX_SALDO.
     *
     * @param array  $row
     * @param array  $tramosSalida
     * @param string $fecha_operar YYYY-MM-DD
     * @param string $ordenRef
     * @return void
     */
    protected function procesarIngresoTransferenciaLocalMultiProceso($row, array $tramosSalida, $fecha_operar, $ordenRef)
    {
        $totalEntrada = floatval($row['CAN_PRODUCTO'] ?? 0);
        if ($totalEntrada <= 0.00001 || count($tramosSalida) <= 1) {
            return;
        }

        $totalSalida = 0.0;
        foreach ($tramosSalida as $t) {
            $totalSalida += floatval($t['cantidad']);
        }
        if ($totalSalida <= 0.00001) {
            return;
        }

        $factor          = $totalEntrada / $totalSalida;
        $numTramos       = count($tramosSalida);
        $acumulado       = 0.0;
        $procesosUsados  = [];
        $ordenRefGuardar = trim((string) $ordenRef);

        foreach ($tramosSalida as $idx => $tramo) {
            $procTramo  = str_replace(' ', '', trim((string) $tramo['proceso']));
            $costoTramo = floatval($tramo['costo']) > 0
                ? floatval($tramo['costo'])
                : floatval($row['CAN_PRECIO_COSTO'] ?? 0);

            if ($idx === $numTramos - 1) {
                $cantTramo = round($totalEntrada - $acumulado, 4);
            } else {
                $cantTramo = round(floatval($tramo['cantidad']) * $factor, 4);
                $acumulado += $cantTramo;
            }

            if ($cantTramo <= 0.00001) {
                continue;
            }

            $procesosUsados[] = $procTramo;

            // 1. Upsert en ALM.REGISTRO_KARDEX para este tramo (COD_REGISTRO_INVENTARIO + COD_PRODUCTO + COD_CENTRO + TIPO = 'E' + TIPO_KX)
            $existentes = DB::connection('sqlsrv')->table('ALM.REGISTRO_KARDEX')
                ->whereRaw('COD_REGISTRO_INVENTARIO = CAST(? AS VARCHAR(16))', [$row['COD_REGISTRO_INVENTARIO']])
                ->whereRaw('COD_PRODUCTO = CAST(? AS VARCHAR(16))', [$row['COD_PRODUCTO']])
                ->whereRaw('COD_EMPR = CAST(? AS VARCHAR(16))', [$row['COD_EMPR']])
                ->whereRaw('COD_CENTRO = CAST(? AS VARCHAR(16))', [$row['COD_CENTRO']])
                ->whereRaw("TIPO = CAST('E' AS VARCHAR(1))")
                ->where('TIPO_KX', $procTramo)
                ->where('COD_ACTIVO', 1)
                ->orderBy('ID', 'ASC')
                ->get();

            if ($existentes->count() > 0) {
                $principal = $existentes->first();
                DB::connection('sqlsrv')->table('ALM.REGISTRO_KARDEX')
                    ->where('ID', $principal->ID)
                    ->update([
                        'MES'              => $row['MES'],
                        'FEC_EMISION'      => $row['FEC_EMISION'],
                        'NRO_SERIE'        => $row['NRO_DOC'],
                        'NRO_PROCESO'      => $row['NRO_PROCESO'],
                        'OPERACION'        => $row['OPERACION'],
                        'RUC'              => $row['RUC'],
                        'CLIENTE'          => $row['CLIENTE'],
                        'CAN_PRODUCTO'     => $cantTramo,
                        'CAN_PRECIO_COSTO' => $costoTramo,
                        'NOM_PRODUCTO'     => $row['NOM_PRODUCTO'],
                        'NOM_CENTRO'       => $row['NOM_CENTRO'],
                        'COD_LOTE'         => $row['COD_LOTE'],
                        'COD_ALMACEN'      => $row['COD_ALMACEN'],
                        'COD_PRODUCCION'   => $row['COD_PRODUCCION'],
                        'ORDEN_REF'        => $ordenRefGuardar,
                    ]);

                // Si hubiese filas duplicadas del mismo TIPO_KX de ejecuciones previas, desactivarlas
                if ($existentes->count() > 1) {
                    $idsDuplicados = [];
                    foreach ($existentes as $idxDup => $rowDup) {
                        if ($idxDup > 0) {
                            $idsDuplicados[] = $rowDup->ID;
                        }
                    }
                    if (!empty($idsDuplicados)) {
                        DB::connection('sqlsrv')->table('ALM.REGISTRO_KARDEX')
                            ->whereIn('ID', $idsDuplicados)
                            ->update(['COD_ACTIVO' => 0]);
                    }
                }
            } else {
                $nuevoReg                          = new AlmRegistroKardex();
                $nuevoReg->TIPO                    = 'E';
                $nuevoReg->TIPO_KX                 = $procTramo;
                $nuevoReg->MES                     = $row['MES'];
                $nuevoReg->FEC_EMISION             = $row['FEC_EMISION'];
                $nuevoReg->NRO_SERIE               = $row['NRO_DOC'];
                $nuevoReg->NRO_PROCESO             = $row['NRO_PROCESO'];
                $nuevoReg->OPERACION               = $row['OPERACION'];
                $nuevoReg->RUC                     = $row['RUC'];
                $nuevoReg->CLIENTE                 = $row['CLIENTE'];
                $nuevoReg->COD_EMPR                = $row['COD_EMPR'];
                $nuevoReg->COD_CENTRO              = $row['COD_CENTRO'];
                $nuevoReg->CAN_PRODUCTO            = $cantTramo;
                $nuevoReg->CAN_PRECIO_COSTO        = $costoTramo;
                $nuevoReg->COD_PRODUCTO            = $row['COD_PRODUCTO'];
                $nuevoReg->NOM_PRODUCTO            = $row['NOM_PRODUCTO'];
                $nuevoReg->NOM_CENTRO              = $row['NOM_CENTRO'];
                $nuevoReg->COD_MOVIMIENTO          = '';
                $nuevoReg->COD_LOTE                = $row['COD_LOTE'];
                $nuevoReg->COD_ALMACEN             = $row['COD_ALMACEN'];
                $nuevoReg->COD_ACTIVO              = 1;
                $nuevoReg->FEC_USUARIO_CREADO      = $row['FEC_USUARIO_CREA_AUD'];
                $nuevoReg->COD_PRODUCCION          = $row['COD_PRODUCCION'];
                $nuevoReg->ORDEN_REF               = $ordenRefGuardar;
                $nuevoReg->COD_REGISTRO_INVENTARIO = $row['COD_REGISTRO_INVENTARIO'];
                $nuevoReg->save();
            }

            // 2. Actualizar ALM.SALDO_INICIAL_KARDEX para el almacén destino y NOM_MAQ = $procTramo
            // Regla estricta: siempre buscar saldo vigente con IND_ACTIVO = 1
            $this->actualizarSaldoInicialIngresoTransferenciaLocal($row, $procTramo, $cantTramo, $costoTramo, $fecha_operar);

            // 3. Actualizar WEB.KARDEX_SALDO para este proceso
            $this->LlenarKardexSaldo(
                $row['COD_EMPR'],
                $row['COD_CENTRO'],
                $row['COD_PRODUCTO'],
                $procTramo,
                $cantTramo,
                $costoTramo,
                $row['FEC_EMISION']
            );
        }

        // 4. Desactivar cualquier fila activa obsoleta (de otro TIPO_KX de pasadas previas) para esta entrada
        if (!empty($procesosUsados)) {
            DB::connection('sqlsrv')->table('ALM.REGISTRO_KARDEX')
                ->whereRaw('COD_REGISTRO_INVENTARIO = CAST(? AS VARCHAR(16))', [$row['COD_REGISTRO_INVENTARIO']])
                ->whereRaw('COD_PRODUCTO = CAST(? AS VARCHAR(16))', [$row['COD_PRODUCTO']])
                ->whereRaw('COD_EMPR = CAST(? AS VARCHAR(16))', [$row['COD_EMPR']])
                ->whereRaw('COD_CENTRO = CAST(? AS VARCHAR(16))', [$row['COD_CENTRO']])
                ->whereRaw("TIPO = CAST('E' AS VARCHAR(1))")
                ->where('COD_ACTIVO', 1)
                ->where('TIPO_KX', 'NOT LIKE', 'TRANSITO_%')
                ->whereNotIn('TIPO_KX', $procesosUsados)
                ->update(['COD_ACTIVO' => 0]);
        }
    }

    /**
     * Incrementa el saldo en ALM.SALDO_INICIAL_KARDEX para un tramo específico de ingreso por transferencia local.
     * Respeta estrictamente la búsqueda con IND_ACTIVO = 1.
     *
     * @param array  $row
     * @param string $nomMaq
     * @param float  $cantidadEntrada
     * @param float  $costoUnitario
     * @param string $fecha_operar YYYY-MM-DD
     * @return void
     */
    protected function actualizarSaldoInicialIngresoTransferenciaLocal($row, $nomMaq, $cantidadEntrada, $costoUnitario, $fecha_operar)
    {
        $inicial = SaldoInicialKardex::Where('FEC_ACTIVO', '<=', $fecha_operar)
            ->Where('IND_ACTIVO', 1)
            ->Where('COD_EMPR', $row['COD_EMPR'])
            ->Where('COD_CENTRO', $row['COD_CENTRO'])
            ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
            ->Where('COD_LOTE', $row['COD_LOTE'])
            ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
            ->Where('NOM_MAQ', $nomMaq)
            ->orderBy('FEC_ACTIVO', 'desc')
            ->first();

        $fechaFormatted = DateTime::createFromFormat('Y-m-d', $fecha_operar)->format('Y-m-d');
        $fecMod         = $this->fechaactual ?? date('d-m-Y H:i:s');

        if ($inicial) {
            $canActual        = floatval($inicial->CAN_FIN_MAT ?? 0);
            $fecTempFormatted = DateTime::createFromFormat('Y-m-d', $inicial->FEC_ACTIVO)->format('Y-m-d');

            if ($fecTempFormatted === $fechaFormatted) {
                $inicial->CAN_FIN_MAT = $canActual + $cantidadEntrada;
                $inicial->CAN_COSTO   = $costoUnitario;
                $inicial->FEC_MODIF   = $fecMod;
                $inicial->save();
            } else {
                $inicial->IND_ACTIVO = 0;
                $inicial->FEC_MODIF  = $fecMod;
                $inicial->save();

                $existeRegistro = SaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                    ->Where('COD_EMPR', $row['COD_EMPR'])
                    ->Where('COD_CENTRO', $row['COD_CENTRO'])
                    ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
                    ->Where('COD_LOTE', $row['COD_LOTE'])
                    ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
                    ->Where('NOM_MAQ', $nomMaq)
                    ->first();

                if ($existeRegistro) {
                    $existeRegistro->COD_FAMILIA = $row['COD_FAMILIA'];
                    $canActualExiste = ($existeRegistro->IND_ACTIVO == 1 && floatval($existeRegistro->CAN_FIN_MAT) > 0)
                        ? floatval($existeRegistro->CAN_FIN_MAT)
                        : max(floatval($existeRegistro->CAN_FIN_MAT), $canActual);
                    $existeRegistro->CAN_FIN_MAT = $canActualExiste + $cantidadEntrada;
                    $existeRegistro->CAN_COSTO   = $costoUnitario;
                    $existeRegistro->IND_ACTIVO  = 1;
                    $existeRegistro->FEC_MODIF   = $fecMod;
                    $existeRegistro->save();
                } else {
                    $nuevoRegistro              = new SaldoInicialKardex();
                    $nuevoRegistro->fill($inicial->getAttributes());
                    $nuevoRegistro->exists      = false;
                    $nuevoRegistro->NOM_MAQ     = $nomMaq;
                    $nuevoRegistro->CAN_FIN_MAT = $canActual + $cantidadEntrada;
                    $nuevoRegistro->CAN_COSTO   = $costoUnitario;
                    $nuevoRegistro->IND_ACTIVO  = 1;
                    $nuevoRegistro->FEC_ACTIVO  = $fecha_operar;
                    $nuevoRegistro->FEC_MODIF   = $fecMod;
                    $nuevoRegistro->save();
                }
            }
        } else {
            // Verificar si existe registro en la fecha exacta (inactivo o en cero) para evitar PK violation
            $existeRegistro = SaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                ->Where('COD_EMPR', $row['COD_EMPR'])
                ->Where('COD_CENTRO', $row['COD_CENTRO'])
                ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
                ->Where('COD_LOTE', $row['COD_LOTE'])
                ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
                ->Where('NOM_MAQ', $nomMaq)
                ->first();

            if ($existeRegistro) {
                $existeRegistro->COD_FAMILIA  = $row['COD_FAMILIA'];
                $existeRegistro->NOM_PRODUCTO = $row['NOM_PRODUCTO'];
                $existeRegistro->NOM_ALMACEN  = $row['NOM_ALMACEN'];
                $existeRegistro->CAN_FIN_MAT  = floatval($existeRegistro->CAN_FIN_MAT ?? 0) + $cantidadEntrada;
                $existeRegistro->CAN_COSTO    = $costoUnitario;
                $existeRegistro->IND_ACTIVO   = 1;
                $existeRegistro->FEC_MODIF    = $fecMod;
                $existeRegistro->save();
            } else {
                $registro               = new SaldoInicialKardex();
                $registro->COD_EMPR     = $row['COD_EMPR'];
                $registro->COD_CENTRO   = $row['COD_CENTRO'];
                $registro->COD_ALMACEN  = $row['COD_ALMACEN'];
                $registro->NOM_ALMACEN  = $row['NOM_ALMACEN'];
                $registro->COD_PRODUCTO = $row['COD_PRODUCTO'];
                $registro->NOM_PRODUCTO = $row['NOM_PRODUCTO'];
                $registro->COD_FAMILIA  = $row['COD_FAMILIA'];
                $registro->COD_LOTE     = $row['COD_LOTE'];
                $registro->NOM_MAQ      = $nomMaq;
                $registro->CAN_FIN_MAT  = $cantidadEntrada;
                $registro->CAN_COSTO    = $costoUnitario;
                $registro->IND_ACTIVO   = 1;
                $registro->FEC_ACTIVO   = $fecha_operar;
                $registro->FEC_MODIF    = $fecMod;
                $registro->save();
            }
        }
    }
}
