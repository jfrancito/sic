<?php

namespace App\Traits;

use App\Models\ConPeriodo;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva de la opción "Cuadre Caja Banco" (gestion-de-cuadre-caje-banco).
 */
trait CuadreCajaBancoTraits
{
    /**
     * Combo de periodos (desde 2026) para la empresa activa.
     */
    private function ccb_combo_periodo(string $empresaId): array
    {
        $periodos = ConPeriodo::where('COD_ANIO', '>=', 2026)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('COD_ANIO', 'desc')
            ->orderBy('COD_MES', 'desc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return $this->gn_combo_array('SELECCIONE OPCION', '', $periodos);
    }

    /**
     * Combo de cajas y bancos con movimientos en TTCC dentro del periodo.
     */
    private function ccb_combo_cajabanco_periodo(string $empresaId, string $periodoId): array
    {
        $periodo = ConPeriodo::where('COD_PERIODO', '=', $periodoId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$periodo) {
            return ['' => 'SELECCIONE OPCION'];
        }

        $fecInicio = date('Ymd', strtotime($periodo->FEC_INICIO));
        $fecFin    = date('Ymd', strtotime($periodo->FEC_FIN));

        $cajabanco = DB::table('TES.CAJA_BANCO as CB')
            ->leftJoin('WEB.cuentacontables as CC', 'CC.id', '=', 'CB.TXT_TIPO_REFERENCIA')
            ->where('CB.COD_EMPR', '=', $empresaId)
            ->whereIn('CB.COD_CAJA_BANCO', function ($query) use ($empresaId, $fecInicio, $fecFin) {
                $query->select('COD_CAJA_BANCO')
                    ->from('TTCC')
                    ->where('COD_EMPR', '=', $empresaId)
                    ->whereBetween('FEC_MOVIMIENTO_CAJABANCO', [$fecInicio, $fecFin]);
            })
            ->select(
                'CB.COD_CAJA_BANCO',
                DB::raw("CB.TXT_BANCO + '//' + CB.TXT_CAJA_BANCO + '//' + COALESCE(NULLIF(RTRIM(CC.nro_cuenta), ''), RTRIM(CB.TXT_REFERENCIA)) as TXT_BANCO")
            )
            ->pluck('TXT_BANCO', 'COD_CAJA_BANCO')
            ->toArray();

        return $this->gn_combo_array('SELECCIONE OPCION', '', $cajabanco);
    }

    /**
     * Obtiene el tablero de saldos (Operativo vs Contable) y las operaciones 1:1 del periodo.
     */
    private function ccb_obtener_cuadre(string $empresaId, string $periodoId, string $cajaBancoId): array
    {
        DB::statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');

        $periodo = ConPeriodo::where('COD_PERIODO', '=', $periodoId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$periodo) {
            throw new \RuntimeException('Periodo no encontrado para la empresa activa.');
        }

        $fecIni = date('Ymd', strtotime($periodo->FEC_INICIO));
        $fecFin = date('Ymd', strtotime($periodo->FEC_FIN));

        if ($cajaBancoId === '') {
            return [
                'operaciones' => [],
                'resumen'     => [
                    'banco_nombre'     => '',
                    'cuenta_banco'     => '',
                    'periodo_nombre'   => (string) $periodo->TXT_NOMBRE,
                    'periodo_rango'    => date('d/m/Y', strtotime($periodo->FEC_INICIO)) . ' al ' . date('d/m/Y', strtotime($periodo->FEC_FIN)),
                    'fecha_saldo_ini'  => date('d/m/Y', strtotime($periodo->FEC_INICIO . ' -1 day')),
                    'saldo_ini_op'     => 0.0,
                    'saldo_ini_ct'     => 0.0,
                    'dif_saldo_ini'    => 0.0,
                    'tot_ingreso_op'   => 0.0,
                    'tot_debe_ct'      => 0.0,
                    'dif_ingreso'      => 0.0,
                    'tot_egreso_op'    => 0.0,
                    'tot_haber_ct'     => 0.0,
                    'dif_egreso'       => 0.0,
                    'saldo_fin_op'     => 0.0,
                    'saldo_fin_ct'     => 0.0,
                    'dif_saldo_fin'    => 0.0,
                    'es_cuadrado'      => true,
                    'cant_total'       => 0,
                    'cant_con_asiento' => 0,
                    'cant_sin_asiento' => 0,
                    'cant_diferencia'  => 0,
                    'cant_cuadrados'   => 0,
                    'cant_sin_modelo'  => 0,
                ],
            ];
        }

        $banco = DB::table('TES.CAJA_BANCO as CB')
            ->leftJoin('WEB.cuentacontables as CC', 'CC.id', '=', 'CB.TXT_TIPO_REFERENCIA')
            ->where('CB.COD_EMPR', '=', $empresaId)
            ->where('CB.COD_CAJA_BANCO', '=', $cajaBancoId)
            ->select('CB.*', DB::raw("COALESCE(NULLIF(RTRIM(CC.nro_cuenta), ''), RTRIM(CB.TXT_REFERENCIA)) as CUENTA_RESUELTA"))
            ->first();

        $cuentaBanco = $banco ? trim((string) ($banco->CUENTA_RESUELTA ?? '')) : '';

        $saldoIniOpRow = DB::selectOne("
            SELECT ISNULL(SUM(CAN_DEBE_MN - CAN_HABER_MN), 0) as SALDO
            FROM TES.OPERACION_CAJA (NOLOCK)
            WHERE COD_EMPR = ? AND COD_CAJA_BANCO = ? AND FEC_MOVIMIENTO_CAJABANCO < ? AND COD_ESTADO = 1
              AND COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
        ", [$empresaId, $cajaBancoId, $fecIni]);
        $saldoIniOp = (float) ($saldoIniOpRow->SALDO ?? 0);

        $saldoIniCt = 0.0;
        if ($cuentaBanco !== '') {
            $saldoIniCtRow = DB::selectOne("
                SELECT ISNULL(SUM(AM.CAN_DEBE_MN - AM.CAN_HABER_MN), 0) as SALDO
                FROM WEB.asientomovimientos AM (NOLOCK)
                JOIN WEB.asientos A (NOLOCK) ON A.COD_ASIENTO = AM.COD_ASIENTO
                WHERE A.COD_EMPR = ? AND RTRIM(AM.TXT_CUENTA_CONTABLE) = ? AND A.FEC_ASIENTO < ? AND A.COD_ESTADO = 1 AND AM.COD_ESTADO = 1
            ", [$empresaId, $cuentaBanco, $fecIni]);
            $saldoIniCt = (float) ($saldoIniCtRow->SALDO ?? 0);
        }

        $operaciones = DB::select("
            SELECT
                OC.COD_OPERACION_CAJA,
                OC.FEC_MOVIMIENTO_CAJABANCO,
                OC.COD_CATEGORIA_OPERACION_CAJA,
                OC.TXT_CATEGORIA_OPERACION_CAJA,
                OC.NRO_VOUCHER,
                OC.TXT_GLOSA,
                OC.CAN_DEBE_MN as OP_INGRESO,
                OC.CAN_HABER_MN as OP_EGRESO,
                OC.CAN_TIPO_CAMBIO,
                OC.COD_CATEGORIA_MONEDA,
                OC.COD_ITEM_MOVIMIENTO,
                OC.TXT_ITEM_MOVIMIENTO,
                AST.COD_ASIENTO,
                AST.NRO_ASIENTO,
                AST.FEC_ASIENTO,
                AST.CANT_ASIENTOS,
                ISNULL(AM_BANCO.CT_DEBE, 0) as CT_DEBE,
                ISNULL(AM_BANCO.CT_HABER, 0) as CT_HABER,
                MR.COD_ASIENTO_MODELO as MODELO_DISPONIBLE,
                MR.TXT_ASIENTO_MODELO as NOM_MODELO_DISPONIBLE
            FROM TES.OPERACION_CAJA OC (NOLOCK)
            LEFT JOIN (
                SELECT
                    A.TXT_REFERENCIA,
                    COUNT(*) as CANT_ASIENTOS,
                    MAX(A.COD_ASIENTO) as COD_ASIENTO,
                    MAX(A.NRO_ASIENTO) as NRO_ASIENTO,
                    MAX(A.FEC_ASIENTO) as FEC_ASIENTO
                FROM WEB.asientos A (NOLOCK)
                WHERE A.COD_ESTADO = 1 AND A.COD_EMPR = ?
                GROUP BY A.TXT_REFERENCIA
            ) AST ON AST.TXT_REFERENCIA = OC.COD_OPERACION_CAJA
            LEFT JOIN (
                SELECT
                    A.TXT_REFERENCIA,
                    SUM(AM.CAN_DEBE_MN) as CT_DEBE,
                    SUM(AM.CAN_HABER_MN) as CT_HABER
                FROM WEB.asientomovimientos AM (NOLOCK)
                JOIN WEB.asientos A (NOLOCK) ON A.COD_ASIENTO = AM.COD_ASIENTO
                WHERE RTRIM(AM.TXT_CUENTA_CONTABLE) = ? AND A.COD_ESTADO = 1 AND AM.COD_ESTADO = 1 AND A.COD_EMPR = ?
                GROUP BY A.TXT_REFERENCIA
            ) AM_BANCO ON AM_BANCO.TXT_REFERENCIA = OC.COD_OPERACION_CAJA
            OUTER APPLY (
                SELECT TOP 1 MR.COD_ASIENTO_MODELO, MR.TXT_ASIENTO_MODELO
                FROM WEB.modeloregistros MR (NOLOCK)
                WHERE MR.COD_ITEM = OC.COD_ITEM_MOVIMIENTO AND MR.COD_EMPRESA = OC.COD_EMPR AND MR.COD_ESTADO = 1
            ) MR
            WHERE OC.COD_EMPR = ?
              AND OC.COD_CAJA_BANCO = ?
              AND OC.FEC_MOVIMIENTO_CAJABANCO BETWEEN ? AND ?
              AND OC.COD_ESTADO = 1
              AND OC.COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
            ORDER BY OC.FEC_MOVIMIENTO_CAJABANCO, OC.COD_OPERACION_CAJA
        ", [$empresaId, $cuentaBanco, $empresaId, $empresaId, $cajaBancoId, $fecIni, $fecFin]);

        $totIngresoOp   = 0.0;
        $totEgresoOp    = 0.0;
        $totDebeCt      = 0.0;
        $totHaberCt     = 0.0;
        $cantConAsiento = 0;
        $cantSinAsiento = 0;
        $cantDiferencia = 0;
        $cantSinModelo  = 0;

        $filas = [];
        foreach ($operaciones as $idx => $op) {
            $esIngreso = ((string) $op->COD_CATEGORIA_OPERACION_CAJA === 'OPC0000000000001');
            $ingOp     = (float) $op->OP_INGRESO;
            $egrOp     = (float) $op->OP_EGRESO;
            $debCt     = (float) $op->CT_DEBE;
            $habCt     = (float) $op->CT_HABER;

            $totIngresoOp += $ingOp;
            $totEgresoOp  += $egrOp;
            $totDebeCt    += $debCt;
            $totHaberCt   += $habCt;

            $montoOp  = $esIngreso ? $ingOp : $egrOp;
            $montoAst = $esIngreso ? $debCt : $habCt;
            $dif      = $montoOp - $montoAst;

            $hasAsiento = !empty($op->COD_ASIENTO);
            if ($hasAsiento) {
                $cantConAsiento++;
                if (abs($dif) > 0.01) {
                    $estadoVal = 'DIFERENCIA';
                    $cantDiferencia++;
                } else {
                    $estadoVal = 'CUADRADO';
                }
            } else {
                $cantSinAsiento++;
                if (!empty($op->MODELO_DISPONIBLE)) {
                    $estadoVal = 'SIN_ASIENTO_CON_MODELO';
                } else {
                    $estadoVal = 'SIN_ASIENTO_SIN_MODELO';
                    $cantSinModelo++;
                }
            }

            $asientoTexto = !empty($op->COD_ASIENTO)
                ? (string) $op->COD_ASIENTO
                : ($estadoVal === 'SIN_ASIENTO_CON_MODELO' ? 'PENDIENTE' : 'SIN MODELO');

            $filas[] = [
                'nro'                   => $idx + 1,
                'fecha'                 => date('d/m/Y', strtotime((string) $op->FEC_MOVIMIENTO_CAJABANCO)),
                'tipo'                  => $esIngreso ? 'INGRESO' : 'EGRESO',
                'es_ingreso'            => $esIngreso,
                'COD_OPERACION_CAJA'    => (string) $op->COD_OPERACION_CAJA,
                'NRO_VOUCHER'           => (string) ($op->NRO_VOUCHER ?? '-'),
                'TXT_ITEM_MOVIMIENTO'   => (string) ($op->TXT_ITEM_MOVIMIENTO ?? 'SIN ITEM'),
                'TXT_GLOSA'             => (string) ($op->TXT_GLOSA ?? ''),
                'monto_op'              => round($montoOp, 2),
                'asiento_estado'        => $asientoTexto,
                'COD_ASIENTO'           => (string) ($op->COD_ASIENTO ?? ''),
                'NRO_ASIENTO'           => (string) ($op->NRO_ASIENTO ?? ''),
                'NOM_MODELO_DISPONIBLE' => (string) ($op->NOM_MODELO_DISPONIBLE ?? ''),
                'monto_ast'             => round($montoAst, 2),
                'DIFERENCIA'            => round($dif, 2),
                'ESTADO_VALIDACION'     => $estadoVal,
                'cuenta_banco'          => $cuentaBanco,
            ];
        }

        $saldoFinOp  = $saldoIniOp + $totIngresoOp - $totEgresoOp;
        $saldoFinCt  = $saldoIniCt + $totDebeCt - $totHaberCt;
        $difSaldoFin = $saldoFinOp - $saldoFinCt;

        return [
            'operaciones' => $filas,
            'resumen'     => [
                'banco_nombre'       => (string) ($banco->TXT_CAJA_BANCO ?? ''),
                'cuenta_banco'       => $cuentaBanco,
                'periodo_nombre'     => (string) $periodo->TXT_NOMBRE,
                'periodo_rango'      => date('d/m/Y', strtotime($periodo->FEC_INICIO)) . ' al ' . date('d/m/Y', strtotime($periodo->FEC_FIN)),
                'fecha_saldo_ini'    => date('d/m/Y', strtotime($periodo->FEC_INICIO . ' -1 day')),
                'saldo_ini_op'       => round($saldoIniOp, 2),
                'saldo_ini_ct'       => round($saldoIniCt, 2),
                'dif_saldo_ini'      => round($saldoIniOp - $saldoIniCt, 2),
                'tot_ingreso_op'     => round($totIngresoOp, 2),
                'tot_debe_ct'        => round($totDebeCt, 2),
                'dif_ingreso'        => round($totIngresoOp - $totDebeCt, 2),
                'tot_egreso_op'      => round($totEgresoOp, 2),
                'tot_haber_ct'       => round($totHaberCt, 2),
                'dif_egreso'         => round($totEgresoOp - $totHaberCt, 2),
                'saldo_fin_op'       => round($saldoFinOp, 2),
                'saldo_fin_ct'       => round($saldoFinCt, 2),
                'dif_saldo_fin'      => round($difSaldoFin, 2),
                'es_cuadrado'        => abs($difSaldoFin) < 0.01,
                'cant_total'         => count($filas),
                'cant_con_asiento'   => $cantConAsiento,
                'cant_sin_asiento'   => $cantSinAsiento,
                'cant_diferencia'    => $cantDiferencia,
                'cant_cuadrados'     => max(0, $cantConAsiento - $cantDiferencia),
                'cant_sin_modelo'    => $cantSinModelo,
            ],
        ];
    }
}
