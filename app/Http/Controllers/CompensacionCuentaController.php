<?php

namespace App\Http\Controllers;

use App\Traits\CompensacionCuentaTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class CompensacionCuentaController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use CompensacionCuentaTraits;

    public function actionListarCompensaciones($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Gestión y Contabilización de Compensaciones de Cuentas');

        return view('pages.compensacion_cuenta.lista', [
            'idopcion'                => $idopcion,
            'fecha_inicio'            => date('Y-m-01'),
            'fecha_fin'               => date('Y-m-d'),
            'combo_tipo_compensacion' => $this->cc_combo_tipo_compensacion(),
            'combo_estado_asiento'    => $this->cc_combo_estado_asiento(),
        ]);
    }

    public function actionAjaxListarCompensaciones(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date',
        ], [
            'fecha_inicio.required' => 'El campo Fecha Inicio es obligatorio.',
            'fecha_fin.required'    => 'El campo Fecha Fin es obligatorio.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();

            $lista = $this->cc_listar_operativas(
                $empresaId,
                (string) $request->input('fecha_inicio'),
                (string) $request->input('fecha_fin')
            );

            return response()->json([
                'success' => true,
                'columns' => $this->cc_columnas_dinamicas($lista),
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxListarCompensaciones', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar compensaciones operativas.');
        }
    }

    public function actionAjaxBuscarCompensacionesContables(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date',
        ], [
            'fecha_inicio.required' => 'El campo Fecha Inicio es obligatorio.',
            'fecha_fin.required'    => 'El campo Fecha Fin es obligatorio.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();

            $fecIni = (string) $request->input('fecha_inicio');
            $fecFin = (string) $request->input('fecha_fin');
            $tipo = (string) $request->input('tipo_compensacion', 'TODOS');
            $estado = (string) $request->input('estado_asiento', 'TODOS');

            $detalle = $this->cc_listar_contables($empresaId, $fecIni, $fecFin, $tipo, $estado, 'DETALLE');
            $resumen = $this->cc_calcular_resumen($detalle);

            return response()->json([
                'success' => true,
                'resumen' => $resumen,
                'data'    => $detalle,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxBuscarCompensacionesContables', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar compensaciones contables.');
        }
    }

    public function actionAjaxVerDetalleCompensacion(Request $request)
    {
        $codAsientoOrigen = trim((string) $request->input('cod_asiento_origen', ''));
        $empresaId = Session::get('empresa')->COD_EMPR;

        if ($codAsientoOrigen === '') {
            return response()->json(['success' => false, 'message' => 'Código de asiento origen no especificado.'], 422);
        }

        $asientoOrigen = DB::connection('sqlsrv')->selectOne("
            SELECT ASI.COD_ASIENTO, ASI.NRO_ASIENTO, ASI.FEC_ASIENTO, ASI.TXT_GLOSA,
                   ASI.COD_CATEGORIA_MONEDA, ASI.TXT_CATEGORIA_MONEDA, ASI.CAN_TIPO_CAMBIO,
                   ASI.CAN_TOTAL_DEBE, ASI.CAN_TOTAL_HABER,
                   EMP.NOM_EMPR, CEN.NOM_CENTRO
            FROM CON.ASIENTO ASI (NOLOCK)
            LEFT JOIN STD.EMPRESA EMP (NOLOCK) ON EMP.COD_EMPR = ASI.COD_EMPR
            LEFT JOIN ALM.CENTRO CEN (NOLOCK) ON CEN.COD_CENTRO = ASI.COD_CENTRO
            WHERE ASI.COD_ASIENTO = ? AND ASI.COD_EMPR = ?
        ", [$codAsientoOrigen, $empresaId]);

        if (!$asientoOrigen) {
            return response()->json(['success' => false, 'message' => 'Compensación no encontrada.'], 404);
        }

        $movimientosOrigen = DB::connection('sqlsrv')->select("
            SELECT ASM.NRO_LINEA, ASM.TXT_CUENTA_CONTABLE, ASM.TXT_GLOSA,
                   ASM.CAN_DEBE_MN, ASM.CAN_HABER_MN, ASM.CAN_DEBE_ME, ASM.CAN_HABER_ME,
                   ASM.TXT_REFERENCIA,
                   CDO.NOM_CATEGORIA AS NOM_TIPO_DOC,
                   DOC.NRO_SERIE + '-' + DOC.NRO_DOC AS NRO_DOCUMENTO,
                   EMD.NOM_EMPR AS NOM_TERCERO,
                   EMD.NRO_DOCUMENTO AS RUC_TERCERO
            FROM CON.ASIENTO_MOVIMIENTO ASM (NOLOCK)
            LEFT JOIN CMP.DOCUMENTO_CTBLE DOC (NOLOCK) ON DOC.COD_DOCUMENTO_CTBLE = ASM.TXT_REFERENCIA
            LEFT JOIN CMP.CATEGORIA CDO (NOLOCK) ON CDO.COD_CATEGORIA = DOC.COD_CATEGORIA_TIPO_DOC
            LEFT JOIN STD.EMPRESA EMD (NOLOCK) ON EMD.COD_EMPR = DOC.COD_EMPR_DOC
            WHERE ASM.COD_ASIENTO = ?
            ORDER BY ASM.NRO_LINEA
        ", [$codAsientoOrigen]);

        $asientoWeb = DB::connection('sqlsrv')->table('WEB.asientos')
            ->where('COD_OBJETO_ORIGEN', '=', $codAsientoOrigen)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->first();

        $movimientosWeb = [];
        if ($asientoWeb) {
            $movimientosWeb = DB::connection('sqlsrv')->select("
                SELECT M.NRO_LINEA, M.TXT_CUENTA_CONTABLE, CTA.nombre AS NOM_CUENTA, M.TXT_GLOSA,
                       M.CAN_DEBE_MN, M.CAN_HABER_MN, M.CAN_DEBE_ME, M.CAN_HABER_ME, M.DOCUMENTO_REF
                FROM WEB.asientomovimientos M (NOLOCK)
                LEFT JOIN WEB.cuentacontables CTA (NOLOCK) ON CTA.id = M.COD_CUENTA_CONTABLE
                WHERE M.COD_ASIENTO = ? AND M.COD_ESTADO = 1
                ORDER BY M.NRO_LINEA
            ", [$asientoWeb->COD_ASIENTO]);
        }

        return response()->json([
            'success'            => true,
            'asiento_origen'     => $asientoOrigen,
            'movimientos_origen' => $movimientosOrigen,
            'asiento_web'        => $asientoWeb,
            'movimientos_web'    => $movimientosWeb,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxGenerarAsientoCompensacionIndividual(Request $request)
    {
        set_time_limit(0);
        $idopcion = $request->input('idopcion');
        if ($idopcion) {
            $validar = $this->user_url($idopcion, 'modificar');
            if ($validar !== 'true') {
                return response()->json(['success' => false, 'message' => 'Sin permiso para generar asientos.'], 403);
            }
        }

        $codAsientoOrigen = trim((string) $request->input('cod_asiento_origen', ''));
        if ($codAsientoOrigen === '') {
            return response()->json(['success' => false, 'message' => 'Código de compensación origen no especificado.'], 422);
        }

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id ?? 'USU0000000000001';
        Session::save();

        try {
            $resRow = $this->cc_ejecutar_sp_generar(
                $empresaId,
                '2000-01-01',
                '2099-12-31',
                'TODOS',
                $codAsientoOrigen,
                $usuarioId,
                1,
                0
            );

            $status = $resRow->STATUS ?? 'ERROR';
            $mensaje = $resRow->MENSAJE ?? 'Error desconocido al generar asiento.';

            if ($status !== 'SUCCESS') {
                return response()->json(['success' => false, 'message' => $mensaje], 422);
            }

            $asientoGen = DB::connection('sqlsrv')->table('WEB.asientos')
                ->where('COD_OBJETO_ORIGEN', '=', $codAsientoOrigen)
                ->where('COD_EMPR', '=', $empresaId)
                ->where('COD_ESTADO', '=', 1)
                ->first();

            if ($asientoGen) {
                $this->cc_generar_total_asientos((string) $asientoGen->COD_ASIENTO, $empresaId);
            }

            return response()->json([
                'success'     => true,
                'cod_asiento' => $asientoGen ? $asientoGen->COD_ASIENTO : '',
                'message'     => "Asiento contable generado exitosamente para la compensación {$codAsientoOrigen}."
                    . ($asientoGen ? " (Asiento: {$asientoGen->NRO_ASIENTO})" : ''),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxGenerarAsientoCompensacionIndividual', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al generar asiento de compensación.');
        }
    }

    public function actionAjaxGenerarAsientosCompensacionLote(Request $request)
    {
        set_time_limit(0);
        $idopcion = $request->input('idopcion');
        if ($idopcion) {
            $validar = $this->user_url($idopcion, 'modificar');
            if ($validar !== 'true') {
                return response()->json(['success' => false, 'message' => 'Sin permiso para generar asientos en lote.'], 403);
            }
        }

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id ?? 'USU0000000000001';
        $asientos = $request->input('asientos', 'TODOS_PENDIENTES');
        $fecIni = (string) $request->input('fecha_inicio', date('Y-m-01'));
        $fecFin = (string) $request->input('fecha_fin', date('Y-m-d'));
        $tipo = (string) $request->input('tipo_compensacion', 'TODOS');
        Session::save();

        if (is_string($asientos) && $asientos !== 'TODOS_PENDIENTES') {
            $decoded = json_decode($asientos, true);
            if (is_array($decoded)) {
                $asientos = $decoded;
            }
        }

        try {
            if ($asientos === 'TODOS_PENDIENTES') {
                $resRow = $this->cc_ejecutar_sp_generar(
                    $empresaId,
                    $fecIni,
                    $fecFin,
                    $tipo,
                    '',
                    $usuarioId,
                    0,
                    0
                );

                $status = $resRow->STATUS ?? 'ERROR';
                $totalGen = (int) ($resRow->TOTAL_ASIENTOS_GENERADOS ?? 0);
                $mensaje = $resRow->MENSAJE ?? 'Error al procesar pendientes.';

                if ($status !== 'SUCCESS') {
                    return response()->json([
                        'success'    => false,
                        'procesados' => $totalGen,
                        'message'    => $mensaje,
                    ], 422);
                }

                return response()->json([
                    'success'    => true,
                    'procesados' => $totalGen,
                    'message'    => "Se generaron exitosamente {$totalGen} asientos contables de compensación.",
                ]);
            }

            if (!is_array($asientos) || empty($asientos)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se seleccionaron compensaciones para procesar.',
                ], 422);
            }

            $procesados = 0;
            $errores = 0;
            foreach ($asientos as $codAsientoOrigen) {
                $cod = trim((string) $codAsientoOrigen);
                if ($cod === '') {
                    continue;
                }
                try {
                    $resRow = $this->cc_ejecutar_sp_generar(
                        $empresaId,
                        '2000-01-01',
                        '2099-12-31',
                        'TODOS',
                        $cod,
                        $usuarioId,
                        1,
                        0
                    );

                    if (($resRow->STATUS ?? '') === 'SUCCESS') {
                        $asientoGen = DB::connection('sqlsrv')->table('WEB.asientos')
                            ->where('COD_OBJETO_ORIGEN', '=', $cod)
                            ->where('COD_EMPR', '=', $empresaId)
                            ->where('COD_ESTADO', '=', 1)
                            ->first();
                        if ($asientoGen) {
                            $this->cc_generar_total_asientos((string) $asientoGen->COD_ASIENTO, $empresaId);
                        }
                        $procesados++;
                    } else {
                        $errores++;
                    }
                } catch (\Throwable $eItem) {
                    $errores++;
                    Log::error("Error lote individual {$cod}", ['error' => $eItem->getMessage()]);
                }
            }

            return response()->json([
                'success'    => true,
                'procesados' => $procesados,
                'errores'    => $errores,
                'message'    => "Se generaron {$procesados} asientos de compensación correctamente." . ($errores > 0 ? " ({$errores} errores)." : ''),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxGenerarAsientosCompensacionLote', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al generar asientos en lote.');
        }
    }

    public function actionExcelCompensaciones(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $empresaId = trim((string) Session::get('empresa')->COD_EMPR);
        Session::save();

        $lista = $this->cc_listar_operativas(
            $empresaId,
            (string) $request->input('fecha_inicio', date('Y-m-01')),
            (string) $request->input('fecha_fin', date('Y-m-d'))
        );

        $nombre = 'REPORTE-COMPENSACIONES-' . $empresaId . '.xlsx';
        $path = storage_path('reportescompensacion/tmp_' . uniqid('', true) . '_' . $nombre);
        $this->cc_escribir_xlsx_operativas($lista, $path);

        return response()->download($path, $nombre)->deleteFileAfterSend(true);
    }

    public function actionExcelCompensacionesContables(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $empresa = Session::get('empresa');
        $empresaId = $empresa->COD_EMPR;
        $nomEmpr = trim((string) ($empresa->NOM_EMPR ?? ''));
        session_write_close();

        $fecIni = (string) $request->input('fecha_inicio', date('Y-m-01'));
        $fecFin = (string) $request->input('fecha_fin', date('Y-m-d'));
        $tipoCompensacion = (string) $request->input('tipo_compensacion', 'TODOS');
        $estadoAsiento = (string) $request->input('estado_asiento', 'TODOS');

        $lista = $this->cc_listar_contables(
            $empresaId,
            $fecIni,
            $fecFin,
            $tipoCompensacion,
            $estadoAsiento,
            'DETALLE'
        );

        $nombre = 'Compensaciones_Contables_' . str_replace('-', '', $fecIni) . '_' . str_replace('-', '', $fecFin) . '.xlsx';
        $path = storage_path('reportescompensacion/tmp_' . uniqid('', true) . '_' . $nombre);
        $this->cc_escribir_xlsx_contables($lista, $nomEmpr, $fecIni, $fecFin, $tipoCompensacion, $estadoAsiento, $path);

        return response()->download($path, $nombre)->deleteFileAfterSend(true);
    }
}
