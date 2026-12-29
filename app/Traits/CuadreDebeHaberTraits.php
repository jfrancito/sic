<?php

namespace App\Traits;

use App\Models\ConPeriodo;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de negocio y consultas para Cuadre Debe Haber.
 */
trait CuadreDebeHaberTraits
{
    /**
     * Combo de años disponibles para la empresa.
     */
    public function cdh_combo_anio(string $empresaId): array
    {
        $arrayAnio = ConPeriodo::where('COD_EMPR', '=', $empresaId)
            ->select('COD_ANIO')
            ->distinct()
            ->orderBy('COD_ANIO', 'desc')
            ->pluck('COD_ANIO', 'COD_ANIO')
            ->all();

        return ['' => 'SELECCIONE OPCION'] + $arrayAnio;
    }

    /**
     * Combo de periodos de un año para la empresa.
     */
    public function cdh_combo_periodo(string $anio, string $empresaId): array
    {
        $arrayPeriodo = ConPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('COD_MES', 'asc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->all();

        return ['' => 'SELECCIONE OPCION'] + $arrayPeriodo;
    }

    /**
     * Ejecuta el cuadre Debe/Haber entre cabecera de asientos y suma de movimientos.
     */
    public function cdh_listar_cuadre(string $anio, string $periodoInicioId, string $periodoFinId, string $empresaId): array
    {
        $periodoInicio = ConPeriodo::where('COD_PERIODO', '=', $periodoInicioId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();
        $periodoFin = ConPeriodo::where('COD_PERIODO', '=', $periodoFinId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$periodoInicio || !$periodoFin) {
            return [
                'data'    => [],
                'resumen' => [
                    'total_registros' => 0,
                    'total_ok'        => 0,
                    'total_con_error' => 0,
                    'count_v1'        => 0,
                    'count_v2'        => 0,
                    'count_v3'        => 0,
                ],
            ];
        }

        $mesDesde = min((int) $periodoInicio->COD_MES, (int) $periodoFin->COD_MES);
        $mesHasta = max((int) $periodoInicio->COD_MES, (int) $periodoFin->COD_MES);

        $periodoArray = ConPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_MES', '>=', $mesDesde)
            ->where('COD_MES', '<=', $mesHasta)
            ->orderBy('COD_PERIODO', 'asc')
            ->pluck('COD_PERIODO')
            ->toArray();

        if (empty($periodoArray)) {
            return [
                'data'    => [],
                'resumen' => [
                    'total_registros' => 0,
                    'total_ok'        => 0,
                    'total_con_error' => 0,
                    'count_v1'        => 0,
                    'count_v2'        => 0,
                    'count_v3'        => 0,
                ],
            ];
        }

        $placeholders = implode(',', array_fill(0, count($periodoArray), '?'));

        $sql = "
            SELECT
                A.COD_ASIENTO,
                A.COD_PERIODO,
                A.CAN_TOTAL_DEBE,
                A.CAN_TOTAL_HABER,
                A.TXT_EMPR_CLI,
                A.TXT_CATEGORIA_TIPO_DOCUMENTO,
                A.TXT_REFERENCIA,
                A.FEC_ASIENTO,
                ISNULL(M.SUMA_DEBE_MOV, 0) AS SUMA_DEBE_MOV,
                ISNULL(M.SUMA_HABER_MOV, 0) AS SUMA_HABER_MOV,
                ISNULL(M.CANT_MOVIMIENTOS, 0) AS CANT_MOVIMIENTOS
            FROM WEB.asientos A
            LEFT JOIN (
                SELECT
                    COD_ASIENTO,
                    SUM(CAN_DEBE_MN) AS SUMA_DEBE_MOV,
                    SUM(CAN_HABER_MN) AS SUMA_HABER_MOV,
                    COUNT(*) AS CANT_MOVIMIENTOS
                FROM WEB.asientomovimientos
                WHERE IND_PRODUCTO != 2 AND COD_ESTADO = 1
                GROUP BY COD_ASIENTO
            ) M ON M.COD_ASIENTO = A.COD_ASIENTO
            WHERE A.COD_PERIODO IN ($placeholders)
              AND A.COD_ESTADO = 1
              AND A.COD_EMPR = ?
            ORDER BY A.FEC_ASIENTO DESC
        ";

        $params     = array_merge($periodoArray, [$empresaId]);
        $listadatos = DB::connection('sqlsrv')->select($sql, $params);

        $totalRegistros = count($listadatos);
        $totalConError  = 0;
        $countV1        = 0;
        $countV2        = 0;
        $countV3        = 0;
        $errores        = [];
        $nro            = 0;

        foreach ($listadatos as $item) {
            $debeAsiento  = (float) $item->CAN_TOTAL_DEBE;
            $haberAsiento = (float) $item->CAN_TOTAL_HABER;
            $debeMov      = (float) $item->SUMA_DEBE_MOV;
            $haberMov     = (float) $item->SUMA_HABER_MOV;

            $v1            = abs($debeAsiento - $haberAsiento) < 0.01;
            $v2            = abs($debeMov - $haberMov) < 0.01;
            $v3Debe        = abs($debeMov - $debeAsiento) < 0.01;
            $v3Haber       = abs($haberMov - $haberAsiento) < 0.01;
            $v3            = $v3Debe && $v3Haber;
            $tieneError    = !$v1 || !$v2 || !$v3;

            if (!$v1) { $countV1++; }
            if (!$v2) { $countV2++; }
            if (!$v3) { $countV3++; }

            if ($tieneError) {
                $totalConError++;
                $nro++;
                $errores[] = [
                    'nro'                          => $nro,
                    'COD_ASIENTO'                  => $item->COD_ASIENTO,
                    'FEC_ASIENTO_FMT'              => $item->FEC_ASIENTO ? date('d/m/Y', strtotime((string) $item->FEC_ASIENTO)) : '',
                    'TXT_CATEGORIA_TIPO_DOCUMENTO' => $item->TXT_CATEGORIA_TIPO_DOCUMENTO,
                    'TXT_EMPR_CLI'                 => $item->TXT_EMPR_CLI,
                    'CAN_TOTAL_DEBE'               => round($debeAsiento, 2),
                    'CAN_TOTAL_HABER'              => round($haberAsiento, 2),
                    'V1_ASIENTO_CUADRA'            => $v1,
                    'SUMA_DEBE_MOV'                => round($debeMov, 2),
                    'SUMA_HABER_MOV'               => round($haberMov, 2),
                    'V2_MOV_CUADRA'                => $v2,
                    'V3_TODO_COINCIDE'             => $v3,
                    'DIF_ASIENTO'                  => round($debeAsiento - $haberAsiento, 2),
                    'DIF_MOV'                      => round($debeMov - $haberMov, 2),
                    'DIF_DEBE_VS_MOV'              => round($debeAsiento - $debeMov, 2),
                    'DIF_HABER_VS_MOV'             => round($haberAsiento - $haberMov, 2),
                ];
            }
        }

        return [
            'data'    => $errores,
            'resumen' => [
                'total_registros' => $totalRegistros,
                'total_ok'        => $totalRegistros - $totalConError,
                'total_con_error' => $totalConError,
                'count_v1'        => $countV1,
                'count_v2'        => $countV2,
                'count_v3'        => $countV3,
            ],
        ];
    }

    /**
     * Obtiene cabecera y movimientos de un asiento específico (filtrado por empresa anti-IDOR).
     */
    public function cdh_detalle_movimientos(string $codAsiento, string $empresaId): ?array
    {
        $asiento = DB::connection('sqlsrv')->table('WEB.asientos')
            ->where('COD_ASIENTO', '=', $codAsiento)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$asiento) {
            return null;
        }

        $movsRaw = DB::connection('sqlsrv')->table('WEB.asientomovimientos')
            ->where('COD_ASIENTO', '=', $codAsiento)
            ->where('COD_ESTADO', '=', 1)
            ->whereRaw('IND_PRODUCTO != 2')
            ->orderBy('COD_ASIENTO_MOVIMIENTO', 'asc')
            ->get();

        $sumaDebe  = 0.0;
        $sumaHaber = 0.0;
        $movimientos = [];
        $nro = 0;

        foreach ($movsRaw as $mov) {
            $nro++;
            $dMn = (float) ($mov->CAN_DEBE_MN ?? 0);
            $hMn = (float) ($mov->CAN_HABER_MN ?? 0);
            $sumaDebe  += $dMn;
            $sumaHaber += $hMn;

            $movimientos[] = [
                'nro'                 => $nro,
                'TXT_CUENTA_CONTABLE' => $mov->TXT_CUENTA_CONTABLE ?? '',
                'TXT_GLOSA'           => $mov->TXT_GLOSA ?? '',
                'CAN_DEBE_MN'         => round($dMn, 2),
                'CAN_HABER_MN'        => round($hMn, 2),
                'CAN_DEBE_ME'         => round((float) ($mov->CAN_DEBE_ME ?? 0), 2),
                'CAN_HABER_ME'        => round((float) ($mov->CAN_HABER_ME ?? 0), 2),
                'TXT_CENTRO_COSTO'    => $mov->TXT_CENTRO_COSTO ?? '',
            ];
        }

        return [
            'asiento' => [
                'COD_ASIENTO'                  => $asiento->COD_ASIENTO,
                'FEC_ASIENTO_FMT'              => $asiento->FEC_ASIENTO ? date('d/m/Y', strtotime((string) $asiento->FEC_ASIENTO)) : '-',
                'NRO_SERIE'                    => $asiento->NRO_SERIE ?? '',
                'NRO_DOC'                      => $asiento->NRO_DOC ?? '',
                'CAN_TOTAL_DEBE'               => round((float) ($asiento->CAN_TOTAL_DEBE ?? 0), 2),
                'CAN_TOTAL_HABER'              => round((float) ($asiento->CAN_TOTAL_HABER ?? 0), 2),
                'TXT_CATEGORIA_TIPO_DOCUMENTO' => $asiento->TXT_CATEGORIA_TIPO_DOCUMENTO ?? '',
                'TXT_GLOSA'                    => $asiento->TXT_GLOSA ?? '',
            ],
            'movimientos' => $movimientos,
            'resumen' => [
                'suma_debe'         => round($sumaDebe, 2),
                'suma_haber'        => round($sumaHaber, 2),
                'diferencia'        => round($sumaDebe - $sumaHaber, 2),
                'total_movimientos' => count($movimientos),
            ],
        ];
    }
}
