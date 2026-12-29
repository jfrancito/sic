<?php

namespace App\Traits\ProcesarKardex;

use App\Models\AlmRegistroKardex;
use App\Models\SaldoInicialKardex;
use DateTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Trait especializado para la gestión modular y automatizada de Kardex TRÁNSITO y TEMPORAL por proceso y zona.
 * Sigue el principio de Responsabilidad Única (S.O.L.I.D.) y garantiza Cero Regresión.
 *
 * Flujo:
 * Kardex [Proceso] (Origen) >> Transito [Proceso] (Origen) >> Temporal [Proceso] (Destino)
 */
trait KardexTransitoTemporalTraits
{
    /**
     * Determina si una operación corresponde a una transferencia entre sedes de producto terminado / subproductos (no local).
     * Excluye transferencias locales y movimientos de materiales, envases o suministros.
     *
     * @param string      $operacion
     * @param string|null $tipCon
     * @return bool
     */
    public function esTransferenciaEntreSedes($operacion, $tipCon = null)
    {
        $ope = strtoupper(trim((string) $operacion));

        // Debe contener TRANSFERENCIA y no ser LOCAL ni de PROPIETARIO
        if (stripos($ope, 'TRANSFERENCIA') === false
            || stripos($ope, 'LOCAL') !== false
            || stripos($ope, 'PROPIETARIO') !== false) {
            return false;
        }

        // Excluir expresamente transferencias de materiales, envases o suministros auxiliares
        if (stripos($ope, 'MATERIALES') !== false || stripos($ope, 'SUMINISTROS') !== false) {
            return false;
        }

        // Excluir si el tipo de concepto es expresamente de materiales / envases / fertilizantes
        if (!empty($tipCon) && in_array(strtoupper(trim($tipCon)), ['ENV', 'FER', 'BOB', 'MAT'])) {
            return false;
        }

        return true;
    }

    /**
     * Normaliza el nombre del proceso base eliminando prefijos de TRANSITO_ o TEMPORAL_.
     *
     * @param string $proceso
     * @return string
     */
    public function normalizarNombreProcesoBase($proceso)
    {
        $proc = strtoupper(trim(str_replace(' ', '', (string) $proceso)));
        if (empty($proc) || $proc === 'TEMPORAL' || $proc === 'TODOS' || $proc === 'SIN_PROCESO') {
            return 'PILADO';
        }

        // Remover prefijos existentes si ya los tuviera
        if (strpos($proc, 'TRANSITO_') === 0) {
            $proc = substr($proc, 9);
        } elseif (strpos($proc, 'TRANSITO') === 0) {
            $proc = substr($proc, 8);
        }

        if (strpos($proc, 'TEMPORAL_') === 0) {
            $proc = substr($proc, 9);
        } elseif (strpos($proc, 'TEMPORAL') === 0) {
            $proc = substr($proc, 8);
        }

        return !empty($proc) ? $proc : 'PILADO';
    }

    /**
     * Obtiene la clave de proceso para el Kardex de Tránsito.
     * Ej. PILADO -> TRANSITO_PILADO, COMERCIALIZACION -> TRANSITO_COMERCIALIZACION
     *
     * @param string $procesoBase
     * @return string
     */
    public function obtenerNombreProcesoTransito($procesoBase)
    {
        $base = $this->normalizarNombreProcesoBase($procesoBase);
        return 'TRANSITO_' . $base;
    }

    /**
     * Obtiene la clave de proceso para el Kardex Temporal.
     * Ej. PILADO -> TEMPORAL_PILADO, COMERCIALIZACION -> TEMPORAL_COMERCIALIZACION
     *
     * @param string $procesoBase
     * @return string
     */
    public function obtenerNombreProcesoTemporal($procesoBase)
    {
        $base = $this->normalizarNombreProcesoBase($procesoBase);
        return 'TEMPORAL_' . $base;
    }

    /**
     * Construye el resumen consolidado (proceso principal, costo unitario promedio ponderado
     * y detalle individual de salidas) a partir de las filas de salida asociadas a una transferencia.
     *
     * @param array $salidas Filas únicas de salida en ALM.REGISTRO_KARDEX
     * @return array|null
     */
    private function construirResumenSalidasTransferencia($salidas)
    {
        if (empty($salidas)) {
            return null;
        }

        // Deduplicar por (COD_REGISTRO_INVENTARIO + TIPO_KX) preservando el orden
        $unicas = [];
        foreach ($salidas as $s) {
            if (empty($s->TIPO_KX)) {
                continue;
            }
            $clave = trim((string) $s->COD_REGISTRO_INVENTARIO) . '|' . $this->normalizarNombreProcesoBase($s->TIPO_KX);
            if (!isset($unicas[$clave])) {
                $unicas[$clave] = $s;
            }
        }

        if (empty($unicas)) {
            return null;
        }

        $detalle        = [];
        $cantPorProceso = [];
        $sumaCant       = 0.0;
        $sumaSoles      = 0.0;

        foreach ($unicas as $s) {
            $procBase = $this->normalizarNombreProcesoBase($s->TIPO_KX);
            $cant     = floatval($s->CAN_PRODUCTO ?? 0);
            $costo    = floatval($s->CAN_PRECIO_COSTO ?? 0);

            $detalle[] = [
                'proceso'         => $procBase,
                'costo'           => $costo,
                'registro_salida' => trim((string) $s->COD_REGISTRO_INVENTARIO),
                'centro_salida'   => trim((string) $s->COD_CENTRO),
                'fecha_salida'    => $s->FEC_EMISION ?? null,
                'cantidad'        => $cant,
                'lote_salida'     => isset($s->COD_LOTE) ? trim((string) $s->COD_LOTE) : null,
                'almacen_salida'  => isset($s->COD_ALMACEN) ? trim((string) $s->COD_ALMACEN) : null,
            ];

            if (!isset($cantPorProceso[$procBase])) {
                $cantPorProceso[$procBase] = 0.0;
            }
            $cantPorProceso[$procBase] += $cant;

            if ($cant > 0) {
                $sumaCant  += $cant;
                $sumaSoles += ($cant * $costo);
            }
        }

        // Proceso principal para el ingreso TEMPORAL_* en destino: el de mayor cantidad en la transferencia
        $procesoPrincipal = $detalle[0]['proceso'];
        $maxCantProc      = -1.0;
        foreach ($cantPorProceso as $procNom => $cantAcum) {
            if ($cantAcum > $maxCantProc) {
                $maxCantProc      = $cantAcum;
                $procesoPrincipal = $procNom;
            }
        }

        $costoPonderado = ($sumaCant > 0.0001)
            ? ($sumaSoles / $sumaCant)
            : $detalle[0]['costo'];

        $primera = $detalle[0];

        return [
            'proceso'         => $procesoPrincipal,
            'costo'           => $costoPonderado,
            'registro_salida' => $primera['registro_salida'],
            'centro_salida'   => $primera['centro_salida'],
            'fecha_salida'    => $primera['fecha_salida'],
            'cantidad_salida' => $sumaCant > 0 ? $sumaCant : $primera['cantidad'],
            'lote_salida'     => $primera['lote_salida'],
            'almacen_salida'  => $primera['almacen_salida'],
            'salidas_detalle' => $detalle,
        ];
    }

    /**
     * Resuelve el proceso, costo promedio ponderado y detalle de salidas de origen
     * de una transferencia de ingreso entrante a una sede destino (soporta 1 o múltiples lotes/procesos).
     *
     * @param array $row Fila del registro inventario / tb_DatosKardex de entrada
     * @return array [proceso, costo, registro_salida, centro_salida, fecha_salida, cantidad_salida, lote_salida, salidas_detalle]
     */
    public function resolverProcesoSalidaTransferencia($row)
    {
        $codRegInv         = $row['COD_REGISTRO_INVENTARIO'] ?? '';
        $codProducto       = $row['COD_PRODUCTO'] ?? '';
        $codEmpr           = $row['COD_EMPR'] ?? '';
        $codCentroDestino  = trim($row['COD_CENTRO'] ?? '');
        $fecEmisionIngreso = trim($row['FEC_EMISION'] ?? '');
        $ordenRef          = trim($row['ORDEN_REF'] ?? '');
        $codLote           = trim($row['COD_LOTE'] ?? '');

        // 1. PRIORIDAD: Buscar TODAS las Salidas por Transferencia por ORDEN_REF en ALM.REGISTRO_KARDEX (con CAST para Index Seek)
        if (!empty($ordenRef)) {
            $paramsRef       = [$codEmpr, $codProducto, $ordenRef];
            $filtroCentroRef = '';
            if (!empty($codCentroDestino)) {
                $filtroCentroRef = ' AND R.COD_CENTRO <> CAST(? AS VARCHAR(16)) ';
                $paramsRef[]     = $codCentroDestino;
            }
            // Primero búsqueda directa indexada sobre ALM.REGISTRO_KARDEX (evita JOIN innecesario a tb_DatosKardex.ORDEN_REF VARCHAR(MAX))
            $salidasRef = DB::connection('sqlsrv')->select("
                SELECT DISTINCT R.TIPO_KX, R.CAN_PRECIO_COSTO, R.COD_REGISTRO_INVENTARIO, R.COD_CENTRO, R.FEC_EMISION, R.CAN_PRODUCTO, R.COD_LOTE, R.COD_ALMACEN
                FROM ALM.REGISTRO_KARDEX R (NOLOCK)
                WHERE R.COD_EMPR = CAST(? AS VARCHAR(16))
                  AND R.COD_PRODUCTO = CAST(? AS VARCHAR(16))
                  AND R.ORDEN_REF = CAST(? AS VARCHAR(16))
                  AND R.TIPO = 'S'
                  AND R.TIPO_KX NOT LIKE 'TRANSITO_%'
                  AND R.COD_ACTIVO = 1
                  {$filtroCentroRef}
                ORDER BY R.FEC_EMISION ASC, R.COD_REGISTRO_INVENTARIO ASC
            ", $paramsRef);

            if (empty($salidasRef)) {
                $paramsRefDk = [$ordenRef, $codProducto, $codEmpr];
                if (!empty($codCentroDestino)) {
                    $paramsRefDk[] = $codCentroDestino;
                }
                $salidasRef = DB::connection('sqlsrv')->select("
                    SELECT DISTINCT R.TIPO_KX, R.CAN_PRECIO_COSTO, R.COD_REGISTRO_INVENTARIO, R.COD_CENTRO, R.FEC_EMISION, R.CAN_PRODUCTO, R.COD_LOTE, R.COD_ALMACEN
                    FROM ALM.REGISTRO_KARDEX R (NOLOCK)
                    INNER JOIN dbo.tb_DatosKardex D (NOLOCK) ON R.COD_REGISTRO_INVENTARIO = D.COD_REGISTRO_INVENTARIO
                    WHERE D.ORDEN_REF = ?
                      AND D.TIPO = 'S'
                      AND D.COD_PRODUCTO = CAST(? AS CHAR(16))
                      AND D.COD_EMPR = CAST(? AS CHAR(16))
                      AND R.TIPO = 'S'
                      AND R.TIPO_KX NOT LIKE 'TRANSITO_%'
                      AND R.COD_ACTIVO = 1
                      {$filtroCentroRef}
                    ORDER BY R.FEC_EMISION ASC, R.COD_REGISTRO_INVENTARIO ASC
                ", $paramsRefDk);
            }

            $resumen = $this->construirResumenSalidasTransferencia($salidasRef);
            if ($resumen !== null) {
                return $resumen;
            }
        }

        // 2. Trazabilidad vía CMP.REFERENCIA_ASOC (Flujo 4 saltos y 3 saltos)
        // Se separa y cachea en memoria el mapeo inmutable ERP (RI ingreso -> RI(s) salida),
        // consultando siempre en vivo ALM.REGISTRO_KARDEX mediante Index Seek sobre IX_REGISTRO_KARDEX_CodRegInv.
        if (!empty($codRegInv)) {
            static $cacheRefSalidasErp = [];
            $cacheKeyRef               = trim((string) $codRegInv);

            if (!array_key_exists($cacheKeyRef, $cacheRefSalidasErp)) {
                $riSal4 = DB::connection('sqlsrv')->select("
                    SELECT DISTINCT LTRIM(RTRIM(RIS.COD_REGISTRO_INVENTARIO)) AS RI_SAL, LTRIM(RTRIM(RII.COD_PRODUCTO)) AS COD_PROD
                    FROM ALM.REGISTRO_INVENTARIO(NOLOCK) RII
                    INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     RFI ON RII.COD_ORDEN     = RFI.COD_TABLA AND RFI.COD_ESTADO = 1
                    INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     TPL ON RFI.COD_TABLA_ASOC = TPL.COD_TABLA AND TPL.COD_ESTADO = 1
                    INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     TPS ON TPL.COD_TABLA_ASOC = TPS.COD_TABLA AND TPS.COD_ESTADO = 1
                    INNER JOIN ALM.REGISTRO_INVENTARIO(NOLOCK) RIS ON TPS.COD_TABLA_ASOC = RIS.COD_ORDEN AND RIS.COD_ESTADO = 1
                    WHERE RII.COD_REGISTRO_INVENTARIO = CAST(? AS CHAR(16))
                      AND TPS.COD_TABLA_ASOC LIKE '%OS%'
                      AND RIS.COD_PRODUCTO = RII.COD_PRODUCTO
                ", [$cacheKeyRef]);

                if (!empty($riSal4)) {
                    $cacheRefSalidasErp[$cacheKeyRef] = $riSal4;
                } else {
                    $riSal3 = DB::connection('sqlsrv')->select("
                        SELECT DISTINCT LTRIM(RTRIM(RIS.COD_REGISTRO_INVENTARIO)) AS RI_SAL, LTRIM(RTRIM(RII.COD_PRODUCTO)) AS COD_PROD
                        FROM ALM.REGISTRO_INVENTARIO(NOLOCK) RII
                        INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     RFI ON RII.COD_ORDEN     = RFI.COD_TABLA AND RFI.COD_ESTADO = 1
                        INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     TPL ON RFI.COD_TABLA_ASOC = TPL.COD_TABLA AND TPL.COD_ESTADO = 1
                        INNER JOIN ALM.REGISTRO_INVENTARIO(NOLOCK) RIS ON TPL.COD_TABLA_ASOC = RIS.COD_ORDEN AND RIS.COD_ESTADO = 1
                        WHERE RII.COD_REGISTRO_INVENTARIO = CAST(? AS CHAR(16))
                          AND TPL.COD_TABLA_ASOC LIKE '%OS%'
                          AND RIS.COD_PRODUCTO = RII.COD_PRODUCTO
                    ", [$cacheKeyRef]);
                    $cacheRefSalidasErp[$cacheKeyRef] = $riSal3;
                }
            }

            $riSalLista = $cacheRefSalidasErp[$cacheKeyRef];
            if (!empty($riSalLista)) {
                $riCodes = [];
                foreach ($riSalLista as $rsItem) {
                    if (!empty($rsItem->RI_SAL)) {
                        $riCodes[] = $rsItem->RI_SAL;
                    }
                }
                if (!empty($riCodes)) {
                    $placeholders     = implode(', ', array_fill(0, count($riCodes), 'CAST(? AS VARCHAR(16))'));
                    $paramsKx         = $riCodes;
                    $paramsKx[]       = $codProducto;
                    $filtroCentroAsoc = '';
                    if (!empty($codCentroDestino)) {
                        $filtroCentroAsoc = ' AND KX.COD_CENTRO <> CAST(? AS VARCHAR(16)) ';
                        $paramsKx[]       = $codCentroDestino;
                    }
                    $salidasAsoc = DB::connection('sqlsrv')->select("
                        SELECT DISTINCT KX.TIPO_KX, KX.CAN_PRECIO_COSTO, KX.COD_REGISTRO_INVENTARIO, KX.COD_CENTRO, KX.FEC_EMISION, KX.CAN_PRODUCTO, KX.COD_LOTE, KX.COD_ALMACEN
                        FROM ALM.REGISTRO_KARDEX(NOLOCK) KX
                        WHERE KX.COD_REGISTRO_INVENTARIO IN ({$placeholders})
                          AND KX.COD_PRODUCTO = CAST(? AS VARCHAR(16))
                          AND KX.TIPO = 'S'
                          AND KX.TIPO_KX NOT LIKE 'TRANSITO_%'
                          AND KX.COD_ACTIVO = 1
                          {$filtroCentroAsoc}
                        ORDER BY KX.FEC_EMISION ASC, KX.COD_REGISTRO_INVENTARIO ASC
                    ", $paramsKx);

                    $resumen = $this->construirResumenSalidasTransferencia($salidasAsoc);
                    if ($resumen !== null) {
                        return $resumen;
                    }
                }
            }
        }

        // 3. Búsqueda por Lote específico si aplica (solo transferencias entre sedes, otra sede y fecha <= recepción)
        if (!empty($codLote) && $codLote !== '0000000000000000') {
            $paramsLote      = [$codEmpr, $codProducto, $codLote];
            $filtroExtraLote = '';
            if (!empty($codCentroDestino)) {
                $filtroExtraLote .= ' AND KX.COD_CENTRO <> CAST(? AS VARCHAR(16)) ';
                $paramsLote[]     = $codCentroDestino;
            }
            if (!empty($fecEmisionIngreso)) {
                $filtroExtraLote .= ' AND KX.FEC_EMISION <= CONVERT(DATE, ?, 120) ';
                $paramsLote[]     = $fecEmisionIngreso;
            }
            $salidaLote = DB::connection('sqlsrv')->select("
                SELECT TOP 1 KX.TIPO_KX, KX.CAN_PRECIO_COSTO, KX.COD_REGISTRO_INVENTARIO, KX.COD_CENTRO, KX.FEC_EMISION, KX.CAN_PRODUCTO, KX.COD_LOTE, KX.COD_ALMACEN
                FROM ALM.REGISTRO_KARDEX(NOLOCK) KX
                WHERE KX.COD_EMPR = CAST(? AS VARCHAR(16))
                  AND KX.COD_PRODUCTO = CAST(? AS VARCHAR(16))
                  AND KX.COD_LOTE = CAST(? AS VARCHAR(20))
                  AND KX.TIPO = 'S'
                  AND KX.OPERACION LIKE '%TRANSFERENCIA%'
                  AND KX.OPERACION NOT LIKE '%LOCAL%'
                  AND KX.TIPO_KX NOT LIKE 'TRANSITO_%'
                  AND KX.COD_ACTIVO = 1
                  {$filtroExtraLote}
                ORDER BY KX.FEC_EMISION DESC
            ", $paramsLote);

            $resumen = $this->construirResumenSalidasTransferencia($salidaLote);
            if ($resumen !== null) {
                return $resumen;
            }
        }

        // 4. Fallback: Si el registro ya trae proceso asignado o de lo contrario PILADO
        $procFallback = !empty($row['PROCESO']) && $row['PROCESO'] !== 'TEMPORAL'
            ? $this->normalizarNombreProcesoBase($row['PROCESO'])
            : 'PILADO';

        return [
            'proceso'         => $procFallback,
            'costo'           => floatval($row['CAN_PRECIO_COSTO'] ?? 0),
            'registro_salida' => null,
            'centro_salida'   => null,
            'fecha_salida'    => null,
            'cantidad_salida' => 0,
            'lote_salida'     => null,
            'almacen_salida'  => null,
            'salidas_detalle' => [],
        ];
    }

    /**
     * Calcula una fecha de auditoría agregando un desfase en segundos (+1 segundo por defecto).
     * Mantiene los milisegundos si están presentes y permite ordenar cronológicamente
     * los registros generados de tránsito después del movimiento físico original.
     *
     * @param string|\DateTimeInterface|null $fechaBase
     * @param int                            $segundos
     * @return string
     */
    private function calcularFechaAuditoriaConDesfase($fechaBase, $segundos = 1)
    {
        if (empty($fechaBase)) {
            return date('Y-m-d H:i:s');
        }

        try {
            if ($fechaBase instanceof \DateTimeInterface) {
                $dt = clone $fechaBase;
            } else {
                $strFecha = trim((string) $fechaBase);
                if (strlen($strFecha) === 10) {
                    $strFecha .= ' 00:00:00';
                }
                $dt = new \DateTime($strFecha);
            }

            $sign = $segundos >= 0 ? "+{$segundos}" : "{$segundos}";
            $dt->modify("{$sign} second");

            $micro = $dt->format('u');
            if ($micro > 0) {
                return $dt->format('Y-m-d H:i:s.v');
            }

            return $dt->format('Y-m-d H:i:s');
        } catch (\Throwable $th) {
            $ts = strtotime((string) $fechaBase);
            if ($ts !== false) {
                return date('Y-m-d H:i:s', $ts + $segundos);
            }
            return date('Y-m-d H:i:s');
        }
    }

    /**
     * Registra automáticamente la ENTRADA a TRÁNSITO en la sede origen cuando sale una transferencia entre sedes.
     * Con la misma información de la salida: centro de origen, cantidad, costo unitario y fecha.
     *
     * @param array  $rowSalida          Datos del registro de salida
     * @param string $procesoBase        Proceso de donde salió (ej. PILADO)
     * @param float  $costoUnitario      Costo unitario asignado
     * @param float  $cantidad           Cantidad transferida
     * @param bool   $acumularEnRegistro Si es true y ya existe la fila de entrada a tránsito para el mismo documento y proceso, acumula cantidad y recalcula costo ponderado.
     * @return AlmRegistroKardex|null
     */
    public function registrarEntradaTransitoOrigen($rowSalida, $procesoBase, $costoUnitario, $cantidad, $acumularEnRegistro = false)
    {
        try {
            $tipoKxTransito = $this->obtenerNombreProcesoTransito($procesoBase);
            $codRegInv      = $rowSalida['COD_REGISTRO_INVENTARIO'] ?? '';
            $codEmpr        = $rowSalida['COD_EMPR'] ?? '';
            $codCentro      = $rowSalida['COD_CENTRO'] ?? '';
            $codProducto    = $rowSalida['COD_PRODUCTO'] ?? '';
            $fechaOperar    = $rowSalida['FEC_EMISION'] ?? date('Y-m-d');

            if (empty($codRegInv) || empty($codProducto) || $cantidad <= 0) {
                return null;
            }

            $fecAud = !empty($rowSalida['FEC_USUARIO_CREA_AUD'])
                ? $rowSalida['FEC_USUARIO_CREA_AUD']
                : (!empty($rowSalida['FEC_USUARIO_CREADO'])
                    ? $rowSalida['FEC_USUARIO_CREADO']
                    : (!empty($rowSalida['FEC_EMISION'])
                        ? $rowSalida['FEC_EMISION'] . ' 00:00:00'
                        : date('Y-m-d H:i:s')));
            $fecUsuarioCreado = $this->calcularFechaAuditoriaConDesfase($fecAud, 1);

            // 1. Registrar o actualizar movimiento en ALM.REGISTRO_KARDEX
            $regTransito = AlmRegistroKardex::where('COD_REGISTRO_INVENTARIO', $codRegInv)
                ->where('COD_PRODUCTO', $codProducto)
                ->where('COD_EMPR', $codEmpr)
                ->where('COD_CENTRO', $codCentro)
                ->where('TIPO_KX', $tipoKxTransito)
                ->where('TIPO', 'E')
                ->where('COD_ACTIVO', 1)
                ->first();

            if (!$regTransito) {
                $regTransito                          = new AlmRegistroKardex();
                $regTransito->COD_REGISTRO_INVENTARIO = $codRegInv;
                $regTransito->TIPO                    = 'E';
                $regTransito->TIPO_KX                 = $tipoKxTransito;
                $regTransito->MES                     = $rowSalida['MES'] ?? date('F');
                $regTransito->FEC_EMISION             = $fechaOperar;
                $regTransito->NRO_SERIE               = $rowSalida['NRO_DOC'] ?? '';
                $regTransito->NRO_PROCESO             = $rowSalida['NRO_PROCESO'] ?? '';
                $regTransito->OPERACION               = 'INGRESO A TRANSITO POR TRANSFERENCIA';
                $regTransito->RUC                     = $rowSalida['RUC'] ?? '';
                $regTransito->CLIENTE                 = $rowSalida['CLIENTE'] ?? 'TRANSITO INTERNO';
                $regTransito->COD_EMPR                = $codEmpr;
                $regTransito->COD_CENTRO              = $codCentro;
                $regTransito->CAN_PRODUCTO            = $cantidad;
                $regTransito->CAN_PRECIO_COSTO        = $costoUnitario;
                $regTransito->COD_PRODUCTO            = $codProducto;
                $regTransito->NOM_PRODUCTO            = $rowSalida['NOM_PRODUCTO'] ?? '';
                $regTransito->NOM_CENTRO              = $rowSalida['NOM_CENTRO'] ?? '';
                $regTransito->COD_MOVIMIENTO          = $rowSalida['COD_MOVIMIENTO'] ?? '';
                $regTransito->COD_LOTE                = $rowSalida['COD_LOTE'] ?? '0000000000000000';
                $regTransito->COD_ALMACEN             = $rowSalida['COD_ALMACEN'] ?? '';
                $regTransito->COD_ACTIVO              = 1;
                $regTransito->FEC_USUARIO_CREADO      = $fecUsuarioCreado;
                $regTransito->COD_PRODUCCION          = $rowSalida['COD_PRODUCCION'] ?? '';
                $regTransito->ORDEN_REF               = $rowSalida['ORDEN_REF'] ?? '';
                $regTransito->save();
            } else {
                if ($acumularEnRegistro) {
                    $cantPrev   = floatval($regTransito->CAN_PRODUCTO);
                    $solesPrev  = $cantPrev * floatval($regTransito->CAN_PRECIO_COSTO);
                    $cantNueva  = $cantPrev + floatval($cantidad);
                    $costoNuevo = ($cantNueva > 0.0001)
                        ? (($solesPrev + (floatval($cantidad) * floatval($costoUnitario))) / $cantNueva)
                        : floatval($costoUnitario);

                    $regTransito->CAN_PRODUCTO     = $cantNueva;
                    $regTransito->CAN_PRECIO_COSTO = $costoNuevo;
                } else {
                    $regTransito->CAN_PRODUCTO     = $cantidad;
                    $regTransito->CAN_PRECIO_COSTO = $costoUnitario;
                }
                $regTransito->FEC_EMISION        = $fechaOperar;
                $regTransito->FEC_USUARIO_CREADO = $fecUsuarioCreado;
                $regTransito->OPERACION          = 'INGRESO A TRANSITO POR TRANSFERENCIA';
                $regTransito->save();
            }

            // 2. Actualizar o crear saldo en ALM.SALDO_INICIAL_KARDEX
            $this->actualizarSaldoInicialTransitoTemporal(
                $codEmpr,
                $codCentro,
                $rowSalida['COD_ALMACEN'] ?? '',
                $rowSalida['NOM_ALMACEN'] ?? '',
                $codProducto,
                $rowSalida['NOM_PRODUCTO'] ?? '',
                $rowSalida['COD_FAMILIA'] ?? '',
                $rowSalida['COD_LOTE'] ?? '0000000000000000',
                $tipoKxTransito,
                $fechaOperar,
                $cantidad,
                $costoUnitario,
                'E'
            );

            // 3. Actualizar saldo acumulado en WEB.kardex_saldo
            if (method_exists($this, 'LlenarKardexSaldo')) {
                $this->LlenarKardexSaldo($codEmpr, $codCentro, $codProducto, $tipoKxTransito, $cantidad, $costoUnitario, $fechaOperar);
            }

            return $regTransito;
        } catch (\Throwable $e) {
            Log::error('Error en registrarEntradaTransitoOrigen: ' . $e->getMessage(), [
                'row' => $rowSalida,
            ]);
            return null;
        }
    }

    /**
     * Registra la SALIDA de TRÁNSITO en la sede origen cuando la transferencia es recibida en destino.
     * Soporta tanto transferencias simples (1 salida) como transferencias consolidadas multi-lote / multi-proceso,
     * descargando cada proceso TRANSITO_* por su cantidad y costo exactos para garantizar cuadre en cero.
     *
     * @param array  $rowIngreso    Datos del registro de ingreso en destino
     * @param string $procesoBase   Proceso base resuelto (ej. PILADO)
     * @param float  $costoUnitario Costo unitario
     * @param float  $cantidad      Cantidad recibida
     * @param array  $salidaInfo    Información de la(s) salida(s) resuelta(s)
     * @return AlmRegistroKardex|null
     */
    public function registrarSalidaTransitoOrigen($rowIngreso, $procesoBase, $costoUnitario, $cantidad, $salidaInfo = [])
    {
        try {
            $cantidadTotal = floatval($cantidad);
            if ($cantidadTotal <= 0.0001) {
                return null;
            }

            // Si no se recibió detalle de salidas, intentar resolverlo para cubrir recepciones multi-lote/multi-proceso
            if (empty($salidaInfo) || empty($salidaInfo['salidas_detalle'])) {
                $resuelto = $this->resolverProcesoSalidaTransferencia($rowIngreso);
                if (!empty($resuelto['salidas_detalle'])) {
                    $salidaInfo = $resuelto;
                }
            }

            $salidasDetalle = !empty($salidaInfo['salidas_detalle']) && is_array($salidaInfo['salidas_detalle'])
                ? $salidaInfo['salidas_detalle']
                : [];

            // Caso 1: Existen 1 o más salidas individuales trazadas en origen (cubre multi-lote y multi-proceso)
            if (count($salidasDetalle) > 0) {
                $codEmpr     = $rowIngreso['COD_EMPR'] ?? '';
                $codProducto = $rowIngreso['COD_PRODUCTO'] ?? '';
                $fechaOperar = $rowIngreso['FEC_EMISION'] ?? date('Y-m-d');

                $restante       = $cantidadTotal;
                $ultimoRegistro = null;
                $totalItems     = count($salidasDetalle);

                foreach ($salidasDetalle as $idx => $sal) {
                    if ($restante <= 0.0001) {
                        break;
                    }

                    $procSal     = !empty($sal['proceso']) ? $sal['proceso'] : $procesoBase;
                    $centroSal   = !empty($sal['centro_salida']) ? $sal['centro_salida'] : ($salidaInfo['centro_salida'] ?? null);
                    $regSal      = !empty($sal['registro_salida']) ? $sal['registro_salida'] : ($rowIngreso['COD_REGISTRO_INVENTARIO'] ?? '');
                    $costoSal    = (isset($sal['costo']) && floatval($sal['costo']) > 0) ? floatval($sal['costo']) : floatval($costoUnitario);
                    $cantSalOrig = floatval($sal['cantidad'] ?? 0);

                    if (empty($centroSal)) {
                        continue;
                    }

                    // Calcular cuánto de esta salida ya fue descargado en otras fechas (para recepciones parciales)
                    $tipoKxTransitoSal       = $this->obtenerNombreProcesoTransito($procSal);
                    $yaDescargadoOtrasFechas = 0.0;
                    if (!empty($regSal) && $totalItems > 1) {
                        $yaDescargadoOtrasFechas = floatval(DB::connection('sqlsrv')->table('ALM.REGISTRO_KARDEX')
                            ->where('COD_REGISTRO_INVENTARIO', $regSal)
                            ->where('COD_PRODUCTO', $codProducto)
                            ->where('COD_EMPR', $codEmpr)
                            ->where('COD_CENTRO', $centroSal)
                            ->where('TIPO_KX', $tipoKxTransitoSal)
                            ->where('TIPO', 'S')
                            ->where('COD_ACTIVO', 1)
                            ->where('FEC_EMISION', '<>', $fechaOperar)
                            ->sum('CAN_PRODUCTO'));
                    }

                    $disponibleSalida = ($cantSalOrig > 0)
                        ? max(0.0, $cantSalOrig - $yaDescargadoOtrasFechas)
                        : $restante;

                    // Si no es el último ítem y esta salida ya fue descargada por completo en otra fecha, pasar a la siguiente
                    if ($disponibleSalida <= 0.0001 && $idx < ($totalItems - 1)) {
                        continue;
                    }

                    $cantDescargar = ($idx < ($totalItems - 1))
                        ? min($restante, $disponibleSalida)
                        : (($disponibleSalida > 0.0001 && $totalItems > 1) ? min($restante, $disponibleSalida) : $restante);

                    if ($cantDescargar <= 0.0001) {
                        continue;
                    }

                    $ultimoRegistro = $this->ejecutarDescargaTransitoUnitaria(
                        $rowIngreso,
                        $procSal,
                        $costoSal,
                        $cantDescargar,
                        $centroSal,
                        $regSal,
                        $sal['lote_salida'] ?? null,
                        $sal['almacen_salida'] ?? null
                    );

                    $restante -= $cantDescargar;
                }

                return $ultimoRegistro;
            }

            // Caso 2 (Fallback): sin salidas trazadas en detalle, resolver centro origen y descargar en una sola línea
            $codCentroOrigen = $salidaInfo['centro_salida'] ?? null;
            if (empty($codCentroOrigen)) {
                $ordenRef = trim($rowIngreso['ORDEN_REF'] ?? '');
                if (!empty($ordenRef)) {
                    $codCentroOrigen = DB::connection('sqlsrv')->table('dbo.tb_DatosKardex')
                        ->where('ORDEN_REF', $ordenRef)
                        ->where('TIPO', 'S')
                        ->where('COD_PRODUCTO', $rowIngreso['COD_PRODUCTO'] ?? '')
                        ->value('COD_CENTRO');
                }
            }

            if (empty($codCentroOrigen)) {
                return null;
            }

            $codRegSalidaTransito = !empty($salidaInfo['registro_salida'])
                ? $salidaInfo['registro_salida']
                : ($rowIngreso['COD_REGISTRO_INVENTARIO'] ?? '');

            return $this->ejecutarDescargaTransitoUnitaria(
                $rowIngreso,
                $procesoBase,
                floatval($costoUnitario),
                $cantidadTotal,
                $codCentroOrigen,
                $codRegSalidaTransito,
                $salidaInfo['lote_salida'] ?? null,
                $salidaInfo['almacen_salida'] ?? null
            );
        } catch (\Throwable $e) {
            Log::error('Error en registrarSalidaTransitoOrigen: ' . $e->getMessage(), [
                'row' => $rowIngreso,
            ]);
            // No silenciar errores de integridad de stock/saldo negativo para impedir filas huérfanas en ALM.REGISTRO_KARDEX
            if (stripos($e->getMessage(), 'saldo negativo') !== false || stripos($e->getMessage(), 'No existe saldo inicial') !== false) {
                throw $e;
            }
            return null;
        }
    }

    /**
     * Ejecuta una descarga unitaria e idempotente de Kardex Tránsito en el centro origen:
     * actualiza primero el saldo inicial/acumulado por el delta neto y luego registra/actualiza
     * la fila en ALM.REGISTRO_KARDEX.
     *
     * @param array       $rowIngreso
     * @param string      $procesoBase
     * @param float       $costoUnitario
     * @param float       $cantidad
     * @param string      $codCentroOrigen
     * @param string      $codRegSalidaTransito
     * @param string|null $loteSalida
     * @param string|null $almacenSalida
     * @return AlmRegistroKardex|null
     */
    protected function ejecutarDescargaTransitoUnitaria($rowIngreso, $procesoBase, $costoUnitario, $cantidad, $codCentroOrigen, $codRegSalidaTransito, $loteSalida = null, $almacenSalida = null)
    {
        $tipoKxTransito = $this->obtenerNombreProcesoTransito($procesoBase);
        $codEmpr        = $rowIngreso['COD_EMPR'] ?? '';
        $codProducto    = $rowIngreso['COD_PRODUCTO'] ?? '';
        $fechaOperar    = $rowIngreso['FEC_EMISION'] ?? date('Y-m-d');

        if (empty($codCentroOrigen) || empty($codRegSalidaTransito) || $cantidad <= 0.0001) {
            return null;
        }

        $fecAud = !empty($rowIngreso['FEC_USUARIO_CREA_AUD'])
            ? $rowIngreso['FEC_USUARIO_CREA_AUD']
            : (!empty($rowIngreso['FEC_USUARIO_CREADO'])
                ? $rowIngreso['FEC_USUARIO_CREADO']
                : (!empty($rowIngreso['FEC_EMISION'])
                    ? $rowIngreso['FEC_EMISION'] . ' 00:00:00'
                    : date('Y-m-d H:i:s')));
        $fecUsuarioCreado = $this->calcularFechaAuditoriaConDesfase($fecAud, 1);

        $loteSalidaTransito = (!empty($loteSalida) && $loteSalida !== '0000000000000000')
            ? $loteSalida
            : ((!empty($rowIngreso['COD_LOTE']) && $rowIngreso['COD_LOTE'] !== '0000000000000000')
                ? $rowIngreso['COD_LOTE']
                : '0000000000000000');

        $codAlmacenDescarga = !empty($almacenSalida) ? $almacenSalida : ($rowIngreso['COD_ALMACEN'] ?? '');

        // Verificar si ya existe esta misma descarga en ALM.REGISTRO_KARDEX para aplicar solo el delta (idempotencia en Pasada 2)
        $regDescarga = AlmRegistroKardex::where('COD_REGISTRO_INVENTARIO', $codRegSalidaTransito)
            ->where('COD_PRODUCTO', $codProducto)
            ->where('COD_EMPR', $codEmpr)
            ->where('COD_CENTRO', $codCentroOrigen)
            ->where('TIPO_KX', $tipoKxTransito)
            ->where('TIPO', 'S')
            ->where('FEC_EMISION', $fechaOperar)
            ->where('COD_ACTIVO', 1)
            ->first();

        $cantPrevia    = $regDescarga ? floatval($regDescarga->CAN_PRODUCTO ?? 0) : 0.0;
        $deltaCantidad = $cantidad - $cantPrevia;

        // 1. Validar y descargar primero en ALM.SALDO_INICIAL_KARDEX del centro ORIGEN (antes de grabar en REGISTRO_KARDEX)
        if (abs($deltaCantidad) > 0.0001) {
            $this->actualizarSaldoInicialTransitoTemporal(
                $codEmpr,
                $codCentroOrigen,
                $codAlmacenDescarga,
                $rowIngreso['NOM_ALMACEN'] ?? '',
                $codProducto,
                $rowIngreso['NOM_PRODUCTO'] ?? '',
                $rowIngreso['COD_FAMILIA'] ?? '',
                $loteSalidaTransito,
                $tipoKxTransito,
                $fechaOperar,
                abs($deltaCantidad),
                $costoUnitario,
                $deltaCantidad > 0 ? 'S' : 'E'
            );
        }

        // 2. Registrar o actualizar salida en ALM.REGISTRO_KARDEX en el centro ORIGEN
        if (!$regDescarga) {
            $regDescarga                          = new AlmRegistroKardex();
            $regDescarga->COD_REGISTRO_INVENTARIO = $codRegSalidaTransito;
            $regDescarga->TIPO                    = 'S';
            $regDescarga->TIPO_KX                 = $tipoKxTransito;
            $regDescarga->MES                     = $rowIngreso['MES'] ?? date('F');
            $regDescarga->FEC_EMISION             = $fechaOperar;
            $regDescarga->NRO_SERIE               = $rowIngreso['NRO_DOC'] ?? '';
            $regDescarga->NRO_PROCESO             = $rowIngreso['NRO_PROCESO'] ?? '';
            $regDescarga->OPERACION               = 'SALIDA DE TRANSITO POR RECEPCION EN DESTINO';
            $regDescarga->RUC                     = $rowIngreso['RUC'] ?? '';
            $regDescarga->CLIENTE                 = $rowIngreso['NOM_CENTRO'] ?? 'DESTINO';
            $regDescarga->COD_EMPR                = $codEmpr;
            $regDescarga->COD_CENTRO              = $codCentroOrigen;
            $regDescarga->CAN_PRODUCTO            = $cantidad;
            $regDescarga->CAN_PRECIO_COSTO        = $costoUnitario;
            $regDescarga->COD_PRODUCTO            = $codProducto;
            $regDescarga->NOM_PRODUCTO            = $rowIngreso['NOM_PRODUCTO'] ?? '';
            $regDescarga->NOM_CENTRO              = $rowIngreso['NOM_CENTRO'] ?? '';
            $regDescarga->COD_MOVIMIENTO          = $rowIngreso['COD_MOVIMIENTO'] ?? '';
            $regDescarga->COD_LOTE                = $loteSalidaTransito;
            $regDescarga->COD_ALMACEN             = $codAlmacenDescarga;
            $regDescarga->COD_ACTIVO              = 1;
            $regDescarga->FEC_USUARIO_CREADO      = $fecUsuarioCreado;
            $regDescarga->COD_PRODUCCION          = $rowIngreso['COD_PRODUCCION'] ?? '';
            $regDescarga->ORDEN_REF               = $rowIngreso['ORDEN_REF'] ?? '';
            $regDescarga->save();
        } else {
            $regDescarga->CAN_PRODUCTO       = $cantidad;
            $regDescarga->CAN_PRECIO_COSTO   = $costoUnitario;
            $regDescarga->FEC_EMISION        = $fechaOperar;
            $regDescarga->FEC_USUARIO_CREADO = $fecUsuarioCreado;
            $regDescarga->COD_LOTE           = $loteSalidaTransito;
            $regDescarga->COD_ALMACEN        = $codAlmacenDescarga;
            $regDescarga->OPERACION          = 'SALIDA DE TRANSITO POR RECEPCION EN DESTINO';
            $regDescarga->save();
        }

        // 3. Actualizar saldo acumulado en WEB.kardex_saldo del centro ORIGEN (solo por el delta neto)
        if (abs($deltaCantidad) > 0.0001 && method_exists($this, 'LlenarKardexSaldo')) {
            $this->LlenarKardexSaldo($codEmpr, $codCentroOrigen, $codProducto, $tipoKxTransito, -$deltaCantidad, $costoUnitario, $fechaOperar);
        }

        return $regDescarga;
    }

    /**
     * Actualiza o crea el registro en ALM.SALDO_INICIAL_KARDEX para un proceso de Tránsito o Temporal.
     */
    protected function actualizarSaldoInicialTransitoTemporal($codEmpr, $codCentro, $codAlmacen, $nomAlmacen, $codProducto, $nomProducto, $codFamilia, $codLote, $procesoNom, $fechaOperar, $cantidad, $costoUnitario, $tipoMov = 'E')
    {
        $fechaActualAud = $this->fechaactual ?? date('d-m-Y H:i:s');

        $inicial = SaldoInicialKardex::whereRaw('FEC_ACTIVO <= CONVERT(DATE, ?, 120)', [$fechaOperar])
            ->where('IND_ACTIVO', 1)
            ->whereRaw('COD_EMPR = CAST(? AS CHAR(16))', [$codEmpr])
            ->whereRaw('COD_CENTRO = CAST(? AS CHAR(16))', [$codCentro])
            ->whereRaw('COD_PRODUCTO = CAST(? AS CHAR(16))', [$codProducto])
            ->where('NOM_MAQ', $procesoNom)
            ->orderBy('FEC_ACTIVO', 'desc')
            ->first();

        // Si la sede origen ya procesó fechas posteriores del mismo mes, el único registro con IND_ACTIVO = 1
        // tiene FEC_ACTIVO > $fechaOperar. Se busca siempre con IND_ACTIVO = 1 y se valida stock real a la fecha.
        if (!$inicial) {
            $activoPosterior = SaldoInicialKardex::whereRaw('FEC_ACTIVO > CONVERT(DATE, ?, 120)', [$fechaOperar])
                ->where('IND_ACTIVO', 1)
                ->whereRaw('COD_EMPR = CAST(? AS CHAR(16))', [$codEmpr])
                ->whereRaw('COD_CENTRO = CAST(? AS CHAR(16))', [$codCentro])
                ->whereRaw('COD_PRODUCTO = CAST(? AS CHAR(16))', [$codProducto])
                ->where('NOM_MAQ', $procesoNom)
                ->orderBy('FEC_ACTIVO', 'desc')
                ->first();

            if ($activoPosterior) {
                $canActivo = floatval($activoPosterior->CAN_FIN_MAT ?? 0);

                if ($tipoMov === 'S') {
                    // Validar stock disponible real en tránsito a la fecha de recepción (saldo inicial del mes + movimientos <= $fechaOperar)
                    $anioOp    = (int) date('Y', strtotime($fechaOperar));
                    $mesOp     = (int) date('n', strtotime($fechaOperar));
                    $inicioMes = date('Y-m-01', strtotime($fechaOperar));

                    $saldoIniMes = floatval(DB::connection('sqlsrv')->table('WEB.KardexSaldoHistorico')
                        ->whereRaw('empresa_id = CAST(? AS VARCHAR(16))', [$codEmpr])
                        ->whereRaw('centro_id = CAST(? AS VARCHAR(16))', [$codCentro])
                        ->whereRaw('producto_id = CAST(? AS VARCHAR(16))', [$codProducto])
                        ->whereRaw('proceso = CAST(? AS VARCHAR(60))', [$procesoNom])
                        ->where('ANIO_HISTORIA', $anioOp)
                        ->where('MES_HISTORIA', $mesOp)
                        ->sum('cantidad'));

                    $movNetoFecha = DB::connection('sqlsrv')->selectOne("
                        SELECT ISNULL(SUM(CASE WHEN TIPO = 'E' THEN CAST(CAN_PRODUCTO AS FLOAT) ELSE -CAST(CAN_PRODUCTO AS FLOAT) END), 0) AS NETO
                        FROM ALM.REGISTRO_KARDEX (NOLOCK)
                        WHERE COD_EMPR = CAST(? AS VARCHAR(16))
                          AND COD_CENTRO = CAST(? AS VARCHAR(16))
                          AND COD_PRODUCTO = CAST(? AS VARCHAR(16))
                          AND TIPO_KX = ?
                          AND COD_ACTIVO = 1
                          AND FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                    ", [$codEmpr, $codCentro, $codProducto, $procesoNom, $inicioMes, $fechaOperar]);

                    $disponibleFecha = $saldoIniMes + floatval($movNetoFecha->NETO ?? 0);

                    if (($disponibleFecha - $cantidad) < -0.0001) {
                        $saldoResFec = $disponibleFecha - $cantidad;
                        throw new \Exception("Error: No se permite saldo negativo ({$saldoResFec}) en Tránsito a la fecha '{$fechaOperar}' para Producto '{$codProducto}', Centro '{$codCentro}', Proceso '{$procesoNom}' (Disponible a la fecha: {$disponibleFecha}, Salida: {$cantidad}). El proceso ha sido cancelado.");
                    }

                    if (($canActivo - $cantidad) < -0.0001) {
                        $saldoResAct = $canActivo - $cantidad;
                        throw new \Exception("Error: No se permite saldo negativo ({$saldoResAct}) en ALM.SALDO_INICIAL_KARDEX (Tránsito Activo) para Producto '{$codProducto}', Centro '{$codCentro}', Proceso '{$procesoNom}', Fecha '{$fechaOperar}' (Stock activo: {$canActivo}, Salida: {$cantidad}). El proceso ha sido cancelado.");
                    }
                }

                $activoPosterior->CAN_FIN_MAT = ($tipoMov === 'E') ? ($canActivo + $cantidad) : max(0, $canActivo - $cantidad);
                $activoPosterior->FEC_MODIF   = $fechaActualAud;
                $activoPosterior->save();
                return;
            }
        }

        if ($inicial) {
            $canActual = floatval($inicial->CAN_FIN_MAT ?? 0);
            if ($tipoMov === 'S' && ($canActual - $cantidad) < -0.0001) {
                $saldoRes = $canActual - $cantidad;
                throw new \Exception("Error: No se permite saldo negativo ({$saldoRes}) en ALM.SALDO_INICIAL_KARDEX (Tránsito) para Producto '{$codProducto}', Centro '{$codCentro}', Proceso '{$procesoNom}', Fecha '{$fechaOperar}' (Stock disponible: {$canActual}, Salida: {$cantidad}). El proceso ha sido cancelado.");
            }
            $nuevaCant = ($tipoMov === 'E') ? ($canActual + $cantidad) : max(0, $canActual - $cantidad);

            $fec_mov_f = DateTime::createFromFormat('Y-m-d', $inicial->FEC_ACTIVO)->format('Y-m-d');
            $fec_op_f  = DateTime::createFromFormat('Y-m-d', $fechaOperar)->format('Y-m-d');

            if ($fec_mov_f === $fec_op_f) {
                $inicial->CAN_FIN_MAT = $nuevaCant;
                $inicial->CAN_COSTO   = $costoUnitario;
                $inicial->FEC_MODIF   = $fechaActualAud;
                $inicial->save();
            } else {
                $inicial->IND_ACTIVO = 0;
                $inicial->FEC_MODIF  = $fechaActualAud;
                $inicial->save();

                $existeMismaFecha = SaldoInicialKardex::whereRaw('FEC_ACTIVO = CONVERT(DATE, ?, 120)', [$fechaOperar])
                    ->whereRaw('COD_EMPR = CAST(? AS CHAR(16))', [$codEmpr])
                    ->whereRaw('COD_CENTRO = CAST(? AS CHAR(16))', [$codCentro])
                    ->whereRaw('COD_PRODUCTO = CAST(? AS CHAR(16))', [$codProducto])
                    ->where('NOM_MAQ', $procesoNom)
                    ->first();

                if ($existeMismaFecha) {
                    $canExiste = ($existeMismaFecha->IND_ACTIVO == 1 && floatval($existeMismaFecha->CAN_FIN_MAT) > 0)
                        ? floatval($existeMismaFecha->CAN_FIN_MAT)
                        : max(floatval($existeMismaFecha->CAN_FIN_MAT), $canActual);
                    if ($tipoMov === 'S' && ($canExiste - $cantidad) < -0.0001) {
                        $saldoResEx = $canExiste - $cantidad;
                        throw new \Exception("Error: No se permite saldo negativo ({$saldoResEx}) en ALM.SALDO_INICIAL_KARDEX (Tránsito - Fecha Existente) para Producto '{$codProducto}', Centro '{$codCentro}', Proceso '{$procesoNom}', Fecha '{$fechaOperar}' (Stock disponible: {$canExiste}, Salida: {$cantidad}). El proceso ha sido cancelado.");
                    }
                    $existeMismaFecha->CAN_FIN_MAT = ($tipoMov === 'E') ? ($canExiste + $cantidad) : max(0, $canExiste - $cantidad);
                    $existeMismaFecha->CAN_COSTO   = $costoUnitario;
                    $existeMismaFecha->IND_ACTIVO  = 1;
                    $existeMismaFecha->FEC_MODIF   = $fechaActualAud;
                    $existeMismaFecha->save();
                } else {
                    $nuevo              = new SaldoInicialKardex();
                    $nuevo->fill($inicial->getAttributes());
                    $nuevo->exists      = false;
                    $nuevo->NOM_MAQ     = $procesoNom;
                    $nuevo->CAN_FIN_MAT = $nuevaCant;
                    $nuevo->CAN_COSTO   = $costoUnitario;
                    $nuevo->IND_ACTIVO  = 1;
                    $nuevo->FEC_ACTIVO  = $fechaOperar;
                    $nuevo->FEC_MODIF   = $fechaActualAud;
                    $nuevo->save();
                }
            }
        } else {
            if ($tipoMov === 'S' && $cantidad > 0.0001) {
                throw new \Exception("Error: No existe saldo inicial en ALM.SALDO_INICIAL_KARDEX (Tránsito) para realizar la salida de {$cantidad} del Producto '{$codProducto}', Centro '{$codCentro}', Proceso '{$procesoNom}', Fecha '{$fechaOperar}'. El proceso ha sido cancelado.");
            }
            // No existía saldo previo para este proceso
            $nuevo               = new SaldoInicialKardex();
            $nuevo->COD_EMPR     = $codEmpr;
            $nuevo->COD_CENTRO   = $codCentro;
            $nuevo->COD_ALMACEN  = $codAlmacen;
            $nuevo->NOM_ALMACEN  = $nomAlmacen;
            $nuevo->COD_PRODUCTO = $codProducto;
            $nuevo->NOM_PRODUCTO = $nomProducto;
            $nuevo->COD_FAMILIA  = $codFamilia;
            $nuevo->COD_LOTE     = $codLote;
            $nuevo->NOM_MAQ      = $procesoNom;
            $nuevo->CAN_FIN_MAT  = ($tipoMov === 'E') ? $cantidad : 0;
            $nuevo->CAN_COSTO    = $costoUnitario;
            $nuevo->IND_ACTIVO   = 1;
            $nuevo->FEC_ACTIVO   = $fechaOperar;
            $nuevo->FEC_MODIF    = $fechaActualAud;
            $nuevo->save();
        }
    }
}
