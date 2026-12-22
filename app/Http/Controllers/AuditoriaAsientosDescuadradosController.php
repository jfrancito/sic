<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteContableTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class AuditoriaAsientosDescuadradosController extends Controller
{
    use UserTraits, GeneralesTraits, ReporteContableTraits;

    public function actionListar($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Auditoría de Asientos Descuadrados');

        $codEmpr = Session::get('empresa')->COD_EMPR;
        $anio    = (int) date('Y');

        $anios = DB::connection('sqlsrv')->table('CON.PERIODO')
            ->where('COD_EMPR', $codEmpr)
            ->where('COD_ESTADO', 1)
            ->select('COD_ANIO')
            ->distinct()
            ->orderBy('COD_ANIO', 'desc')
            ->pluck('COD_ANIO', 'COD_ANIO')
            ->toArray();

        $comboAnio = ['' => 'SELECCIONE OPCION'] + $anios;
        $comboMes  = [
            '1' => '01 - Enero', '2' => '02 - Febrero', '3' => '03 - Marzo', '4' => '04 - Abril',
            '5' => '05 - Mayo', '6' => '06 - Junio', '7' => '07 - Julio', '8' => '08 - Agosto',
            '9' => '09 - Septiembre', '10' => '10 - Octubre', '11' => '11 - Noviembre', '12' => '12 - Diciembre',
        ];

        return View::make('pages.auditoria_asientos_descuadrados.lista', [
            'idopcion'   => $idopcion,
            'anio'       => $anio,
            'combo_anio' => $comboAnio,
            'combo_mes'  => $comboMes,
        ]);
    }

    public function actionAjaxBuscar(Request $request)
    {
        $codEmpr = Session::get('empresa')->COD_EMPR;
        $anio    = (int) $request->input('anio', date('Y'));
        $mesIni  = (int) $request->input('mes_ini', 1);
        $mesFin  = (int) $request->input('mes_fin', 12);

        $asientos = DB::connection('sqlsrv')->select("
            SELECT
                a.COD_ASIENTO,
                a.NRO_ASIENTO,
                CONVERT(VARCHAR(10), a.FEC_ASIENTO, 120) AS FEC_ASIENTO,
                p.COD_MES,
                p.TXT_NOMBRE AS PERIODO_NOMBRE,
                a.TXT_GLOSA,
                a.CAN_TIPO_CAMBIO,
                SUM(am.CAN_DEBE_MN) AS TOTAL_DEBE,
                SUM(am.CAN_HABER_MN) AS TOTAL_HABER,
                SUM(am.CAN_DEBE_MN) - SUM(am.CAN_HABER_MN) AS DIFERENCIA
            FROM WEB.asientos a
            INNER JOIN WEB.asientomovimientos am ON am.COD_ASIENTO = a.COD_ASIENTO
            INNER JOIN CON.PERIODO p ON p.COD_PERIODO = a.COD_PERIODO
            WHERE a.COD_EMPR = ?
              AND p.COD_ANIO = ?
              AND CAST(p.COD_MES AS INT) BETWEEN ? AND ?
              AND a.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND a.COD_ESTADO = '1'
              AND am.COD_ESTADO = '1'
            GROUP BY a.COD_ASIENTO, a.NRO_ASIENTO, a.FEC_ASIENTO, p.COD_MES, p.TXT_NOMBRE, a.TXT_GLOSA, a.CAN_TIPO_CAMBIO
            HAVING ABS(SUM(am.CAN_DEBE_MN) - SUM(am.CAN_HABER_MN)) > 0.0001
            ORDER BY ABS(SUM(am.CAN_DEBE_MN) - SUM(am.CAN_HABER_MN)) DESC
        ", [$codEmpr, $anio, $mesIni, $mesFin]);

        return response()->json(['success' => true, 'data' => $asientos], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxDetalle(Request $request)
    {
        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $codAsiento = trim((string) $request->input('cod_asiento', ''));
        $anio       = (int) $request->input('anio', date('Y'));

        $cabecera = DB::connection('sqlsrv')->selectOne("
            SELECT COD_ASIENTO, NRO_ASIENTO, CONVERT(VARCHAR(10), FEC_ASIENTO, 120) AS FEC_ASIENTO,
                   TXT_GLOSA, CAN_TIPO_CAMBIO, COD_CATEGORIA_MONEDA
            FROM WEB.asientos
            WHERE COD_ASIENTO = ? AND COD_EMPR = ?
        ", [$codAsiento, $codEmpr]);

        $movimientos = DB::connection('sqlsrv')->select("
            SELECT COD_ASIENTO_MOVIMIENTO, NRO_LINEA, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                   CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME
            FROM WEB.asientomovimientos
            WHERE COD_ASIENTO = ? AND COD_ESTADO = '1'
            ORDER BY NRO_LINEA ASC
        ", [$codAsiento]);

        $cuentas = DB::connection('sqlsrv')->select("
            SELECT id, nro_cuenta, nombre
            FROM WEB.cuentacontables
            WHERE empresa_id = ? AND anio = ? AND activo = 1 AND LEN(nro_cuenta) >= 6
            ORDER BY nro_cuenta ASC
        ", [$codEmpr, $anio]);

        return response()->json([
            'success'     => true,
            'cabecera'    => $cabecera,
            'movimientos' => $movimientos,
            'cuentas'     => $cuentas,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxAgregarLinea(Request $request)
    {
        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $codAsiento = trim((string) $request->input('cod_asiento', ''));
        $cuentaId   = trim((string) $request->input('cuenta_id', ''));
        $nroCuenta  = trim((string) $request->input('nro_cuenta', ''));
        $glosa      = trim((string) $request->input('glosa', 'REGULARIZACION DE ASIENTO')) ?: 'REGULARIZACION DE ASIENTO';
        $tipo       = trim((string) $request->input('tipo', 'D'));
        $montoMn    = round((float) $request->input('monto_mn', 0), 4);
        $montoMe    = round((float) $request->input('monto_me', 0), 4);
        $usuario    = Session::get('usuario')->id;

        if ($montoMn <= 0 || $cuentaId === '' || $codAsiento === '') {
            return response()->json(['success' => false, 'message' => 'Datos incompletos o monto inválido.'], 422);
        }

        $base = DB::connection('sqlsrv')->selectOne("
            SELECT TOP 1 *
            FROM WEB.asientomovimientos
            WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1'
            ORDER BY NRO_LINEA DESC
        ", [$codAsiento, $codEmpr]);

        if (!$base) {
            return response()->json(['success' => false, 'message' => 'No se encontró movimiento base para el asiento.'], 404);
        }

        $maxLinea = DB::connection('sqlsrv')->selectOne("SELECT ISNULL(MAX(NRO_LINEA), 0) AS max_linea FROM WEB.asientomovimientos WHERE COD_ASIENTO = ?", [$codAsiento]);
        $nuevoId  = 'AJ' . substr(str_replace('.', '', uniqid('', true)), 0, 14);
        $debeMn   = $tipo === 'D' ? $montoMn : 0.0;
        $haberMn  = $tipo === 'H' ? $montoMn : 0.0;
        $debeMe   = $tipo === 'D' ? $montoMe : 0.0;
        $haberMe  = $tipo === 'H' ? $montoMe : 0.0;

        DB::connection('sqlsrv')->insert("
            INSERT INTO WEB.asientomovimientos (
                COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                COD_CUENTA_CONTABLE, IND_PRODUCTO, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                NRO_LINEA, COD_CUO, IND_EXTORNO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_USUARIO_MODIF_AUD, FEC_USUARIO_MODIF_AUD,
                COD_ESTADO, COD_DOC_CTBLE_REF, COD_ORDEN_REF, COD_PRODUCTO, TXT_NOMBRE_PRODUCTO,
                COD_LOTE, NRO_LINEA_PRODUCTO, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF, CODIGO_CONTABLE
            ) VALUES (
                ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, GETDATE(), ?, GETDATE(),
                1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
        ", [
            $nuevoId, $base->COD_EMPR, $base->COD_CENTRO, $codAsiento,
            $cuentaId, $nroCuenta, $glosa, $debeMn, $haberMn, $debeMe, $haberMe,
            ((int) $maxLinea->max_linea) + 1, $base->COD_CUO, $base->IND_EXTORNO, $base->TXT_TIPO_REFERENCIA, $base->TXT_REFERENCIA,
            $usuario, $usuario,
            $base->COD_DOC_CTBLE_REF, $base->COD_ORDEN_REF, $base->COD_PRODUCTO, $base->TXT_NOMBRE_PRODUCTO,
            $base->COD_LOTE, $base->NRO_LINEA_PRODUCTO, $base->COD_EMPR_CLI_REF, $base->TXT_EMPR_CLI_REF, $base->DOCUMENTO_REF, $base->CODIGO_CONTABLE,
        ]);

        return response()->json(['success' => true, 'message' => 'Línea de regularización agregada correctamente.']);
    }

    public function actionAjaxAnularAsiento(Request $request)
    {
        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $codAsiento = trim((string) $request->input('cod_asiento', ''));
        $usuario    = Session::get('usuario')->id;

        DB::connection('sqlsrv')->transaction(function () use ($codEmpr, $codAsiento, $usuario) {
            DB::connection('sqlsrv')->update("UPDATE WEB.asientos SET COD_ESTADO = '0', COD_USUARIO_MODIF_AUD = ?, FEC_USUARIO_MODIF_AUD = GETDATE() WHERE COD_ASIENTO = ? AND COD_EMPR = ?", [$usuario, $codAsiento, $codEmpr]);
            DB::connection('sqlsrv')->update("UPDATE WEB.asientomovimientos SET COD_ESTADO = '0', COD_USUARIO_MODIF_AUD = ?, FEC_USUARIO_MODIF_AUD = GETDATE() WHERE COD_ASIENTO = ? AND COD_EMPR = ?", [$usuario, $codAsiento, $codEmpr]);
        });

        return response()->json(['success' => true, 'message' => 'Asiento anulado correctamente.']);
    }

    public function actionAjaxComprasSinAsiento(Request $request)
    {
        $codEmpr = Session::get('empresa')->COD_EMPR;
        $anio    = (int) $request->input('anio', date('Y'));
        $mesIni  = (int) $request->input('mes_ini', 1);
        $mesFin  = (int) $request->input('mes_fin', 12);

        $docs = DB::connection('sqlsrv')->select("
            SELECT * FROM (
                SELECT
                    d.COD_DOCUMENTO_CTBLE,
                    CONVERT(VARCHAR(10), d.FEC_EMISION, 120) AS FEC_EMISION,
                    p.COD_MES,
                    p.TXT_NOMBRE AS PERIODO_NOMBRE,
                    d.NRO_SERIE,
                    d.NRO_DOC,
                    d.TXT_EMPR_EMISOR,
                    d.CAN_TOTAL,
                    d.TXT_GLOSA,
                    COALESCE(
                        (SELECT TOP 1 a0.COD_ASIENTO FROM WEB.asientos a0 WITH (NOLOCK) WHERE a0.COD_EMPR = d.COD_EMPR AND a0.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' AND a0.COD_ESTADO = '0' AND a0.COD_OBJETO_ORIGEN = d.COD_DOCUMENTO_CTBLE),
                        (SELECT TOP 1 a0.COD_ASIENTO FROM WEB.asientomovimientos am0 WITH (NOLOCK) INNER JOIN WEB.asientos a0 WITH (NOLOCK) ON a0.COD_ASIENTO = am0.COD_ASIENTO WHERE am0.DOCUMENTO_REF = d.COD_DOCUMENTO_CTBLE AND a0.COD_EMPR = d.COD_EMPR AND a0.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' AND a0.COD_ESTADO = '0')
                    ) AS ASIENTO_INACTIVO
                FROM CMP.DOCUMENTO_CTBLE d WITH (NOLOCK)
                INNER JOIN CON.PERIODO p WITH (NOLOCK) ON p.COD_PERIODO = d.COD_PERIODO
                WHERE d.COD_EMPR = ? AND d.IND_COMPRA_VENTA = 'C' AND d.COD_ESTADO = '1'
                  AND p.COD_ANIO = ? AND CAST(p.COD_MES AS INT) BETWEEN ? AND ?
                  AND NOT EXISTS (SELECT 1 FROM WEB.asientos a WITH (NOLOCK) WHERE a.COD_EMPR = d.COD_EMPR AND a.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' AND a.COD_ESTADO = '1' AND a.COD_OBJETO_ORIGEN = d.COD_DOCUMENTO_CTBLE)
                  AND NOT EXISTS (SELECT 1 FROM WEB.asientomovimientos am WITH (NOLOCK) INNER JOIN WEB.asientos a WITH (NOLOCK) ON a.COD_ASIENTO = am.COD_ASIENTO WHERE am.DOCUMENTO_REF = d.COD_DOCUMENTO_CTBLE AND am.COD_ESTADO = '1' AND a.COD_EMPR = d.COD_EMPR AND a.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' AND a.COD_ESTADO = '1')
            ) t
            WHERE t.ASIENTO_INACTIVO IS NOT NULL
            ORDER BY t.FEC_EMISION DESC, t.NRO_SERIE, t.NRO_DOC
        ", [$codEmpr, $anio, $mesIni, $mesFin]);

        return response()->json(['success' => true, 'data' => $docs], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxReactivarAsiento(Request $request)
    {
        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $codAsiento = trim((string) $request->input('cod_asiento', ''));
        $usuario    = Session::get('usuario')->id;

        DB::connection('sqlsrv')->transaction(function () use ($codEmpr, $codAsiento, $usuario) {
            DB::connection('sqlsrv')->update("UPDATE WEB.asientos SET COD_ESTADO = '1', COD_USUARIO_MODIF_AUD = ?, FEC_USUARIO_MODIF_AUD = GETDATE() WHERE COD_ASIENTO = ? AND COD_EMPR = ?", [$usuario, $codAsiento, $codEmpr]);
            DB::connection('sqlsrv')->update("UPDATE WEB.asientomovimientos SET COD_ESTADO = '1', COD_USUARIO_MODIF_AUD = ?, FEC_USUARIO_MODIF_AUD = GETDATE() WHERE COD_ASIENTO = ? AND COD_EMPR = ?", [$usuario, $codAsiento, $codEmpr]);
        });

        return response()->json(['success' => true, 'message' => 'Asiento reactivado correctamente.']);
    }

    public function actionAjaxTcDiferente(Request $request)
    {
        $codEmpr = Session::get('empresa')->COD_EMPR;
        $anio    = (int) $request->input('anio', date('Y'));
        $mesIni  = (int) $request->input('mes_ini', 1);
        $mesFin  = (int) $request->input('mes_fin', 12);

        $asientos = DB::connection('sqlsrv')->select("
            SELECT
                a.COD_ASIENTO,
                CONVERT(VARCHAR(10), a.FEC_ASIENTO, 120) AS FEC_ASIENTO,
                p.TXT_NOMBRE AS PERIODO_NOMBRE,
                a.NRO_SERIE,
                a.NRO_DOC,
                a.TXT_GLOSA,
                a.CAN_TIPO_CAMBIO AS TC_ASIENTO,
                tc.CAN_VENTA AS TC_SUNAT,
                a.CAN_TOTAL_DEBE
            FROM WEB.asientos a WITH (NOLOCK)
            INNER JOIN CON.PERIODO p WITH (NOLOCK) ON p.COD_PERIODO = a.COD_PERIODO
            INNER JOIN CMP.TIPO_CAMBIO tc WITH (NOLOCK) ON tc.FEC_CAMBIO = a.FEC_ASIENTO
            WHERE a.COD_EMPR = ? AND p.COD_ANIO = ? AND CAST(p.COD_MES AS INT) BETWEEN ? AND ?
              AND a.COD_ESTADO = '1' AND a.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004'
              AND (a.COD_CATEGORIA_MONEDA = 'MON0000000000002' OR a.TXT_GLOSA LIKE '%DOLAR%')
              AND a.CAN_TIPO_CAMBIO <> 1
              AND ABS(a.CAN_TIPO_CAMBIO - tc.CAN_VENTA) > 0.0001
            ORDER BY a.FEC_ASIENTO DESC, a.NRO_SERIE, a.NRO_DOC
        ", [$codEmpr, $anio, $mesIni, $mesFin]);

        return response()->json(['success' => true, 'data' => $asientos], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxRecalcularTc(Request $request)
    {
        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $codAsiento = trim((string) $request->input('cod_asiento', ''));
        $tcSunat    = (float) $request->input('tc_sunat', 0);
        $usuario    = Session::get('usuario')->id;

        if ($tcSunat <= 0 || $codAsiento === '') {
            return response()->json(['success' => false, 'message' => 'Tipo de cambio o asiento inválido.'], 422);
        }

        DB::connection('sqlsrv')->transaction(function () use ($codEmpr, $codAsiento, $tcSunat, $usuario) {
            DB::connection('sqlsrv')->update("
                UPDATE WEB.asientomovimientos
                SET CAN_DEBE_MN = ROUND(CAN_DEBE_ME * ?, 2),
                    CAN_HABER_MN = ROUND(CAN_HABER_ME * ?, 2),
                    COD_USUARIO_MODIF_AUD = ?,
                    FEC_USUARIO_MODIF_AUD = GETDATE()
                WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1'
            ", [$tcSunat, $tcSunat, $usuario, $codAsiento, $codEmpr]);

            $sums = DB::connection('sqlsrv')->selectOne("
                SELECT
                    ISNULL(SUM(CASE WHEN ISNULL(IND_PRODUCTO, 0) <> 2 THEN CAN_DEBE_MN ELSE 0 END), 0) AS DEBE_OP,
                    ISNULL(SUM(CASE WHEN ISNULL(IND_PRODUCTO, 0) <> 2 THEN CAN_HABER_MN ELSE 0 END), 0) AS HABER_OP
                FROM WEB.asientomovimientos
                WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1'
            ", [$codAsiento, $codEmpr]);

            $dif = round(((float) $sums->DEBE_OP) - ((float) $sums->HABER_OP), 2);
            if (abs($dif) > 0.0001 && abs($dif) <= 0.05) {
                $col = $dif > 0 ? 'CAN_HABER_MN' : 'CAN_DEBE_MN';
                $adj = abs($dif);
                $linea = DB::connection('sqlsrv')->selectOne("
                    SELECT TOP 1 COD_ASIENTO_MOVIMIENTO, {$col} AS VAL_ACTUAL, IND_PRODUCTO
                    FROM WEB.asientomovimientos
                    WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1' AND ISNULL(IND_PRODUCTO, 0) <> 2 AND {$col} > 0
                    ORDER BY CASE WHEN ISNULL(IND_PRODUCTO, 0) = 1 THEN 0 ELSE 1 END, {$col} DESC
                ", [$codAsiento, $codEmpr]);

                if ($linea) {
                    $oldVal = (float) $linea->VAL_ACTUAL;
                    $newVal = round($oldVal + $adj, 2);
                    DB::connection('sqlsrv')->update("UPDATE WEB.asientomovimientos SET {$col} = ? WHERE COD_ASIENTO_MOVIMIENTO = ? AND COD_EMPR = ?", [$newVal, $linea->COD_ASIENTO_MOVIMIENTO, $codEmpr]);
                    if ((int) $linea->IND_PRODUCTO === 1) {
                        DB::connection('sqlsrv')->update("
                            UPDATE WEB.asientomovimientos
                            SET CAN_DEBE_MN = CASE WHEN ABS(CAN_DEBE_MN - ?) < 0.001 THEN ? ELSE CAN_DEBE_MN END,
                                CAN_HABER_MN = CASE WHEN ABS(CAN_HABER_MN - ?) < 0.001 THEN ? ELSE CAN_HABER_MN END
                            WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1' AND IND_PRODUCTO = 2
                        ", [$oldVal, $newVal, $oldVal, $newVal, $codAsiento, $codEmpr]);
                    }
                }
            }

            DB::connection('sqlsrv')->update("
                UPDATE a
                SET a.CAN_TIPO_CAMBIO = ?,
                    a.CAN_TOTAL_DEBE = ISNULL(m.TOT_DEBE, a.CAN_TOTAL_DEBE),
                    a.CAN_TOTAL_HABER = ISNULL(m.TOT_HABER, a.CAN_TOTAL_HABER),
                    a.COD_USUARIO_MODIF_AUD = ?,
                    a.FEC_USUARIO_MODIF_AUD = GETDATE()
                FROM WEB.asientos a
                OUTER APPLY (
                    SELECT SUM(CAN_DEBE_MN) AS TOT_DEBE, SUM(CAN_HABER_MN) AS TOT_HABER
                    FROM WEB.asientomovimientos WITH (NOLOCK)
                    WHERE COD_ASIENTO = a.COD_ASIENTO AND COD_ESTADO = '1' AND ISNULL(IND_PRODUCTO, 0) <> 2
                ) m
                WHERE a.COD_ASIENTO = ? AND a.COD_EMPR = ?
            ", [$tcSunat, $usuario, $codAsiento, $codEmpr]);
        });

        return response()->json(['success' => true, 'message' => 'Tipo de cambio recalculado correctamente.']);
    }
}
