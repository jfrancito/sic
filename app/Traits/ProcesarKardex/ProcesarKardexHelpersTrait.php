<?php

namespace App\Traits\ProcesarKardex;

use App\Models\CostoMateriaPrima;
use App\Models\CostoProduccionDetalle;
use App\Models\DescuentoServicioFacturado;
use App\Models\WebKardexSaldo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use PDO;

/**
 * ProcesarKardexHelpersTrait
 * Encapsula los helpers heredados de App\Biblioteca\Funcion y ReporteContabilidadController de meta
 * estrictamente utilizados por el motor de Procesar Kardex.
 */
trait ProcesarKardexHelpersTrait
{
    /** Prefijo maestro corporativo. */
    public function pk_prefijo_maestra(): string
    {
        return '1CIX';
    }

    /** Normaliza decimales evitando notación científica o NaN/INF al persistir en SQL Server. */
    protected function formatearDecimal($valor)
    {
        if ($valor === null || $valor === '') {
            return 0;
        }
        $valorFloat = (float) $valor;
        if (is_nan($valorFloat) || is_infinite($valorFloat)) {
            return 0;
        }
        if (stripos((string) $valorFloat, 'e') !== false) {
            $formateado = sprintf('%.18F', $valorFloat);
            $formateado = rtrim(rtrim($formateado, '0'), '.');
            return $formateado === '' ? 0 : $formateado;
        }

        return $valorFloat;
    }

    /** Obtiene el último saldo registrado en WEB.kardex_saldo hasta la fecha indicada. */
    public function ObtenerKardexSaldo($empresa_id, $centro_id, $producto_id, $proceso, $fecha)
    {
        return WebKardexSaldo::where('empresa_id', '=', $empresa_id)
            ->where('centro_id', '=', $centro_id)
            ->where('producto_id', '=', $producto_id)
            ->where('proceso', '=', $proceso)
            ->where('activo', '=', 1)
            ->whereRaw('fecha <= CONVERT(DATE, ?, 120)', [date('Y-m-d', strtotime((string) $fecha))])
            ->orderBy('fecha', 'desc')
            ->first();
    }

    /** Obtiene el costo unitario de materia prima en web.costo_materia_prima. */
    public function ObtenerCostoMPUnitario($empresa_id, $centro_id, $producto_id, $proceso, $produccion_id, $fecha)
    {
        $prodId16 = substr((string) $producto_id, 0, 16);

        return CostoMateriaPrima::where('empresa_id', '=', $empresa_id)
            ->where('centro_id', '=', $centro_id)
            ->where('producto_id', '=', $prodId16)
            ->where('proceso', '=', $proceso)
            ->where('produccion_id', '=', $produccion_id)
            ->whereRaw('fecha <= CONVERT(DATE, ?, 120)', [date('Y-m-d', strtotime((string) $fecha))])
            ->where('activo', '=', 1)
            ->where('cod_estado', '=', 1)
            ->first();
    }

    /** Guarda o actualiza el costo unitario de materia prima en web.costo_materia_prima. */
    public function GuardarCostoMPUnitario($empresa_id, $centro_id, $producto_id, $proceso, $produccion_id, $fecha, $total): void
    {
        $total = $this->formatearDecimal($total);
        $costo = $this->ObtenerCostoMPUnitario($empresa_id, $centro_id, $producto_id, $proceso, $produccion_id, $fecha);

        if ($costo) {
            $costo->costounitario = $total;
        } else {
            $costo                = new CostoMateriaPrima();
            $costo->empresa_id    = $empresa_id;
            $costo->centro_id     = $centro_id;
            $costo->producto_id   = substr((string) $producto_id, 0, 16);
            $costo->produccion_id = $produccion_id;
            $costo->proceso       = $proceso;
            $costo->fecha         = date('Y-m-d', strtotime((string) $fecha));
            $costo->costounitario = $total;
        }

        $costo->usuario_mod = Session::get('usuario') ? Session::get('usuario')->id : 'CLI';
        $costo->fecha_mod   = Carbon::now()->format('Ymd H:i:s');
        $costo->activo      = 1;
        $costo->cod_estado  = 1;
        $costo->save();
    }

    /** Obtiene un detalle existente en web.costo_produccion_detalle. */
    public function ObtenerCostoProduccionDetalle($produccion_id, $tipo, $tipo_det, $producto_id, $nro_item)
    {
        return CostoProduccionDetalle::where('produccion_id', '=', $produccion_id)
            ->where('tipo', '=', $tipo)
            ->where('tipo_det', '=', $tipo_det)
            ->where('producto_id', '=', $producto_id)
            ->where('nro_item', '=', $nro_item)
            ->where('activo', '=', 1)
            ->first();
    }

    /** Guarda o actualiza una línea de web.costo_produccion_detalle. */
    public function GuardarCostoProduccionDetalle($produccion_id, $tipo, $tipo_det, $producto_id, $nro_item, $can, $csto, $fecha = null, $servicio = null): void
    {
        $val   = 0;
        $costo = $this->ObtenerCostoProduccionDetalle($produccion_id, $tipo, $tipo_det, $producto_id, $nro_item);

        if ($tipo == 'CP') {
            if (in_array($tipo_det, ['ENE', 'DEP', 'CSV', 'AUX', 'FYE', 'MNO', 'ENV', 'BOB'], true)) {
                $val = $can;
            }
            if (in_array($tipo_det, ['EST', 'FLE', 'FAC'], true)) {
                $val = $csto;
            }
            if ($tipo_det == 'MPR') {
                $val = $can * $csto;
            }
        }

        $can  = $this->formatearDecimal($can);
        $csto = $this->formatearDecimal($csto);
        $val  = $this->formatearDecimal($val);

        if ($costo) {
            $costo->can_kg = $can;
            $costo->costo  = $csto;
            $costo->valor  = $val;
            if (!is_null($fecha)) {
                $costo->fecha = date('Y-m-d', strtotime((string) $fecha));
            }
            if (!is_null($servicio) && $servicio !== '') {
                $costo->servicio = $servicio;
            }
        } else {
            $costo                = new CostoProduccionDetalle();
            $costo->produccion_id = $produccion_id;
            $costo->producto_id   = $producto_id;
            $costo->tipo          = $tipo;
            $costo->tipo_det      = $tipo_det;
            $costo->nro_item      = $nro_item;
            $costo->can_kg        = $can;
            $costo->costo         = $csto;
            $costo->valor         = $val;
            $costo->activo        = 1;
            if (!is_null($fecha)) {
                $costo->fecha = date('Y-m-d', strtotime((string) $fecha));
            }
            if (!is_null($servicio) && $servicio !== '') {
                $costo->servicio = $servicio;
            }
        }

        $costo->fecha_mod = Carbon::now()->format('Ymd H:i:s');
        $costo->save();
    }

    /** Guarda o actualiza el descuento por servicio facturado en web.descuento_servicio_facturado. */
    public function GuardarDescuentoServicioFacturado(
        $empresa_id,
        $centro_id,
        $periodo,
        $proceso,
        $produccion_id,
        $tipo_serv,
        $monto_descontado,
        $monto_original = 0,
        $monto_final = 0,
        $fecha = null
    ): void {
        $monto_descontado = $this->formatearDecimal($monto_descontado);
        $monto_original   = $this->formatearDecimal($monto_original);
        $monto_final      = $this->formatearDecimal($monto_final);

        $registro = DescuentoServicioFacturado::where('empresa_id', '=', $empresa_id)
            ->where('centro_id', '=', $centro_id)
            ->where('periodo', '=', $periodo)
            ->where('proceso', '=', $proceso)
            ->where('produccion_id', '=', $produccion_id)
            ->where('tipo_serv', '=', $tipo_serv)
            ->where('activo', '=', 1)
            ->first();

        if (!$registro) {
            $registro                = new DescuentoServicioFacturado();
            $registro->empresa_id    = $empresa_id;
            $registro->centro_id     = $centro_id;
            $registro->periodo       = $periodo;
            $registro->proceso       = $proceso;
            $registro->produccion_id = $produccion_id;
            $registro->tipo_serv     = $tipo_serv;
            $registro->fecha_crea    = Carbon::now()->format('Ymd H:i:s');
            $registro->activo        = 1;
        }

        $registro->monto_descontado = $monto_descontado;
        $registro->monto_original   = $monto_original;
        $registro->monto_final      = $monto_final;
        if (!is_null($fecha)) {
            $registro->fecha = date('Y-m-d', strtotime((string) $fecha));
        }
        $registro->save();
    }

    /** Ejecuta el SP WEB.guardar_costo_produccion para consolidar el costo mensual. */
    public function GuardarCostoProduccion($codempr, $codcentro, $mes, $anio)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON;EXEC WEB.guardar_costo_produccion @COD_EMPR = ?, @COD_CENTRO = ?, @ANIO = ?, @MES = ?'
        );
        $stmt->bindValue(1, (string) $codempr, PDO::PARAM_STR);
        $stmt->bindValue(2, (string) $codcentro, PDO::PARAM_STR);
        $stmt->bindValue(3, (string) $anio, PDO::PARAM_STR);
        $stmt->bindValue(4, (string) $mes, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt;
    }

    /** Ejecutor genérico de SP para la reconciliación de Ecuación de Costo de Venta. */
    private function pk_exec_sp(string $sql, array $params): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;' . $sql);
        foreach (array_values($params) as $idx => $val) {
            $stmt->bindValue($idx + 1, (string) $val, PDO::PARAM_STR);
        }
        $stmt->execute();

        if ($stmt->columnCount() <= 0) {
            return [];
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Reconciliación de Ecuación de Costo de Venta (portada desde EcuacionCostoVentaTraits de meta).
     * Invocada al cierre de SincronizarCierreMesKardex dentro de ProcesarKardexMotorTrait.
     */
    public function ObtenerDataEcuacionCostoVenta($fecha_ini, $fecha_fin, $cod_empr, $cod_centro): array
    {
        if ($cod_centro === 'TOD') {
            $cod_centro = '';
        }

        $procesos = [
            'AÑEJAMIENTO',
            'EMBOLSADO',
            'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL',
            'PILADO',
            'REPROCESO',
            'COMERCIALIZACION',
            'IMPORTACION',
            'TEMPORAL_PILADO',
            'TEMPORAL_COMERCIALIZACION',
            'TEMPORAL_MEZCLAARTESANAL',
            'TEMPORAL_REPROCESO',
            'COMPACTADO',
            'CASCARILLA',
        ];

        $dSaldoInicial         = [];
        $dSaldoFinal           = [];
        $total_proceso         = [];
        $materia_prima         = [];
        $materia_prima_proceso = [];
        $mano_obra             = [];
        $cif                   = [];
        $g_SalidaDeMaquila     = [];
        $g_IngresoDeMaquila    = [];

        $det_rows = DB::connection('sqlsrv')->select("
            SELECT
                PRD.TXT_PROCESO_GEN AS PROCESO,
                MONTH(t1.fecha) AS NRO_MES,
                t1.tipo_det,
                t1.valor,
                t1.producto_id,
                P.NOM_PRODUCTO,
                PROD_OUT.NOM_PRODUCTO_SALIDA
            FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
            INNER JOIN PRD.PRODUCCION (NOLOCK) PRD ON t1.produccion_id = PRD.COD_PRODUCCION
            LEFT JOIN ALM.PRODUCTO (NOLOCK) P ON t1.producto_id = P.COD_PRODUCTO
            OUTER APPLY (
                SELECT TOP 1 PR_OUT.NOM_PRODUCTO AS NOM_PRODUCTO_SALIDA
                FROM PRD.REGISTRO_PRODUCCION_PRODUCTO RPP (NOLOCK)
                INNER JOIN ALM.PRODUCTO PR_OUT (NOLOCK) ON RPP.COD_PRODUCTO_COMP = PR_OUT.COD_PRODUCTO
                WHERE RPP.COD_PRODUCCION = PRD.COD_PRODUCCION AND RPP.IND_IN_OUT = 'O'
            ) PROD_OUT
            WHERE t1.activo = 1
              AND (PRD.COD_EMPR = ? OR ? = '')
              AND (? = '' OR PRD.COD_CENTRO = ?)
              AND t1.fecha BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
        ", [$cod_empr, $cod_empr, $cod_centro, $cod_centro, $fecha_ini, $fecha_fin]);

        foreach ($det_rows as $r) {
            $proc          = strtoupper(trim((string) ($r->PROCESO ?? '')));
            $nmes          = (int) $r->NRO_MES;
            $val           = (float) ($r->valor ?? 0);
            $tipo_det      = strtoupper(trim((string) ($r->tipo_det ?? '')));
            $nomProdSalida = strtoupper(trim((string) ($r->NOM_PRODUCTO_SALIDA ?? '')));
            $esPacaMezcla  = ($proc === 'MEZCLAARTESANAL' && str_contains($nomProdSalida, 'PACA'));
            $procDestino   = $esPacaMezcla ? 'COMPACTADO' : $proc;

            $isCascarillaDetectada = (
                ($r->producto_id ?? '') === 'PRD0000000002138'
                || str_contains(strtoupper((string) ($r->NOM_PRODUCTO ?? '')), 'CASCARILLA')
                || $tipo_det === 'CASCARILLA'
            );
            $esProcPilado = str_replace(' ', '', $procDestino) === 'PILADO';
            $isCascarilla = $esProcPilado && $isCascarillaDetectada;

            if ($isCascarilla && $val > 0) {
                $val = -$val;
            } elseif ($isCascarillaDetectada && !$esProcPilado && $val < 0) {
                $val = -$val;
            }

            if ($tipo_det === 'MPR' || $isCascarillaDetectada) {
                if ($esProcPilado) {
                    $materia_prima[$procDestino][$nmes] = ($materia_prima[$procDestino][$nmes] ?? 0.0) + $val;
                } else {
                    $materia_prima_proceso[$procDestino][$nmes] = ($materia_prima_proceso[$procDestino][$nmes] ?? 0.0) + $val;
                }
            } elseif ($tipo_det === 'MNO' || $tipo_det === 'MANO_OBRA') {
                $mano_obra[$procDestino][$nmes] = ($mano_obra[$procDestino][$nmes] ?? 0.0) + $val;
            } else {
                $cif[$procDestino][$nmes] = ($cif[$procDestino][$nmes] ?? 0.0) + $val;
            }
        }

        foreach ($procesos as $codProceso) {
            $saldoInicial = $this->pk_exec_sp(
                'EXEC WEB.VC_SALDO_INICIAL @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
                ['I', $cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso]
            );
            $saldoFinal = $this->pk_exec_sp(
                'EXEC WEB.VC_SALDO_INICIAL @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
                ['T', $cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso]
            );
            $tipoCp    = ($codProceso === 'CASCARILLA') ? 'C' : 'T';
            $cpProceso = $this->pk_exec_sp(
                'EXEC WEB.ObtenerCPKardex @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
                [$tipoCp, $cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso]
            );
            $dSalida = $this->pk_exec_sp(
                'EXEC WEB.PROCESOS_SALIDA_MAQUILA @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?, @ES_CONSUMO = ?',
                ['T', $cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso, '1']
            );
            $dIngreso = [];
            if ($codProceso !== 'CASCARILLA') {
                $dIngreso = $this->pk_exec_sp(
                    'EXEC WEB.PRODUCCION_PT_INGRESO @TIPO = ?, @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?',
                    ['T', $cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso]
                );
            }

            foreach ($saldoInicial as $item) {
                $dSaldoInicial[$item['PROCESO']][$item['NRO_MES']] = $item['CAN_SALDO'];
            }
            foreach ($saldoFinal as $item) {
                $dSaldoFinal[$item['PROCESO']][$item['NRO_MES']] = $item['CAN_SALDO'];
            }
            foreach ($dSalida as $item) {
                $g_SalidaDeMaquila[trim((string) $item['PROCESO'])][trim((string) $item['PROCESO_SALIDA'])][] = $item;
            }
            foreach ($dIngreso as $item) {
                $g_IngresoDeMaquila[trim((string) $item['PROCESO'])][trim((string) $item['PROCESO_INGRESO'])][] = $item;
            }

            if ($codProceso !== 'PILADO' && isset($materia_prima_proceso[$codProceso])) {
                foreach ($materia_prima_proceso[$codProceso] as $m => $val_mp) {
                    $found = false;
                    if (isset($g_IngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'])) {
                        foreach ($g_IngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'] as &$det) {
                            if ((int) $det['NRO_MES'] === $m) {
                                $det['CAN_PRECIO_TOTAL'] = $val_mp;
                                $found = true;
                            }
                        }
                        unset($det);
                    }
                    if (!$found) {
                        $g_IngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'][] = [
                            'PROCESO'          => $codProceso,
                            'PROCESO_INGRESO'  => 'TRANSFERENCIA PARA PRODUCCION',
                            'NRO_MES'          => $m,
                            'CAN_PRECIO_TOTAL' => $val_mp,
                        ];
                    }
                }
            }

            if (in_array($codProceso, ['AÑEJAMIENTO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'PILADO', 'REPROCESO', 'COMPACTADO'], true)) {
                $kardexRows = DB::connection('sqlsrv')->select("
                    SELECT
                        MONTH(FEC_EMISION) AS NRO_MES,
                        SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS CAN_TOTAL
                    FROM ALM.REGISTRO_KARDEX (NOLOCK)
                    WHERE COD_EMPR = ?
                      " . ($cod_centro !== '' ? 'AND COD_CENTRO = ?' : '') . "
                      AND TIPO_KX = ?
                      AND OPERACION = ?
                      AND TIPO = 'E'
                      AND FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                      AND COD_ACTIVO = 1
                    GROUP BY MONTH(FEC_EMISION)
                ", array_merge(
                    [$cod_empr],
                    $cod_centro !== '' ? [$cod_centro] : [],
                    [$codProceso, $codProceso, $fecha_ini, $fecha_fin]
                ));

                $kardexSum = [];
                foreach ($kardexRows as $kr) {
                    $kardexSum[(int) $kr->NRO_MES] = (float) $kr->CAN_TOTAL;
                }

                for ($m = 1; $m <= 12; $m++) {
                    $transVal = 0.0;
                    if (isset($g_IngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'])) {
                        foreach ($g_IngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'] as $det) {
                            if ((int) $det['NRO_MES'] === $m) {
                                $transVal += (float) $det['CAN_PRECIO_TOTAL'];
                            }
                        }
                    }
                    $total_proceso[$codProceso][$m] = ($kardexSum[$m] ?? 0.0) - $transVal;
                }
            } else {
                foreach ($cpProceso as $item) {
                    $nroMes = $item['NRO_MES'];
                    $total_proceso[$codProceso][$nroMes] = ($total_proceso[$codProceso][$nroMes] ?? 0.0) + (float) $item['CAN_TOTAL'];
                }
            }
        }

        return [
            'procesos'           => $procesos,
            'dSaldoInicial'      => $dSaldoInicial,
            'dSaldoFinal'        => $dSaldoFinal,
            'total_proceso'      => $total_proceso,
            'materia_prima'      => $materia_prima,
            'mano_obra'          => $mano_obra,
            'cif'                => $cif,
            'g_SalidaDeMaquila'  => $g_SalidaDeMaquila,
            'g_IngresoDeMaquila' => $g_IngresoDeMaquila,
        ];
    }
}
