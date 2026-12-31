<?php

namespace App\Http\Controllers;

use App\Traits\ConciliacionCajaBancoTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para Conciliación Operaciones Caja Banco.
 */
class ConciliacionCajaBancoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ConciliacionCajaBancoTraits;

    /**
     * Muestra la vista principal de Conciliación Operaciones Caja Banco.
     */
    public function actionGestionConciliacionOperacionCajaBanco($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Conciliación Operaciones Caja Banco');

        $empresaId = Session::get('empresa')->COD_EMPR;

        return view('pages.conciliacion_caja_banco.lista', [
            'idopcion'              => $idopcion,
            'fechainicio'           => date('Y-01-01'),
            'fechafin'              => date('Y-m-d'),
            'combo_centro'          => $this->ccb_combo_centro(),
            'combo_cuenta_contable' => $this->ccb_combo_cuenta_contable($empresaId),
            'combo_caja_banco'      => $this->ccb_combo_caja_banco($empresaId),
        ]);
    }

    /**
     * Retorna el combo de cajas/bancos filtrado por cuenta contable de referencia.
     */
    public function actionAjaxComboCajaBancoXReferencia(Request $request)
    {
        $empresaId     = Session::get('empresa')->COD_EMPR;
        $txtReferencia = trim((string) $request->input('txt_referencia', ''));

        return response()->json([
            'success' => true,
            'data'    => $this->ccb_combo_caja_banco($empresaId, $txtReferencia),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Ejecuta la búsqueda de conciliación en cualquiera de los 3 modos y retorna JSON.
     */
    public function actionAjaxBuscarConciliacionOperacionCajaBanco(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fechainicio' => 'required|date',
            'fechafin'    => 'required|date|after_or_equal:fechainicio',
            'tipo_vista'  => 'nullable|in:operativo_vs_contable,contable_vs_operativo,comparativo_balance_vs_osiris',
        ], [
            'fechainicio.required'    => 'Seleccione una fecha de inicio.',
            'fechafin.required'       => 'Seleccione una fecha fin.',
            'fechafin.after_or_equal' => 'La fecha fin debe ser mayor o igual a la fecha de inicio.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            $usuarioId = Session::get('usuario')->id ?? null;
            session_write_close();

            $fechaIni      = (string) $request->input('fechainicio');
            $fechaFin      = (string) $request->input('fechafin');
            $codCentro     = (string) $request->input('cod_centro', '');
            $codCajaBanco  = (string) $request->input('cod_caja_banco', '');
            $txtReferencia = (string) $request->input('txt_referencia', '');
            $tipoVista     = (string) $request->input('tipo_vista', 'operativo_vs_contable');

            if ($tipoVista === 'comparativo_balance_vs_osiris') {
                $comp = $this->ccb_comparativo_balance_vs_osiris($empresaId, $fechaIni, $fechaFin, $codCentro, $txtReferencia, $codCajaBanco);
                return response()->json([
                    'success'             => true,
                    'tipo_vista'          => $tipoVista,
                    'cuentas_comparativo' => $comp['cuentas_comparativo'],
                    'lista_todas_cajas'   => $comp['lista_todas_cajas'],
                    'totales'             => $comp['totales'],
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            if ($tipoVista === 'contable_vs_operativo') {
                $data = $this->ccb_contable_vs_operativo($empresaId, $fechaIni, $fechaFin, $codCentro, $codCajaBanco, $txtReferencia);
                return response()->json([
                    'success'    => true,
                    'tipo_vista' => $tipoVista,
                    'data'       => $data,
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            $data = $this->ccb_operativo_vs_contable($empresaId, $fechaIni, $fechaFin, $codCentro, $codCajaBanco, $txtReferencia);

            return response()->json([
                'success'    => true,
                'tipo_vista' => $tipoVista,
                'data'       => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en conciliación operación caja banco', [
                'empresa_id' => $empresaId ?? null,
                'usuario_id' => $usuarioId ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al consultar la conciliación.');
        }
    }

    /**
     * Retorna el HTML del panel de detalle operativo y contable para una operación o asiento.
     */
    public function actionAjaxDetalleOperacionCajaBanco(Request $request)
    {
        $request->validate([
            'cod_operacion' => 'required|string',
        ]);

        $empresaId    = Session::get('empresa')->COD_EMPR;
        $codOperacion = trim((string) $request->input('cod_operacion'));
        $detalle      = $this->ccb_detalle_operacion($codOperacion, $empresaId);

        $html = view('pages.conciliacion_caja_banco.partials.detalle_operacion', [
            'cod_operacion'          => $codOperacion,
            'operativo'              => $detalle['operativo'],
            'asiento_operativo_movs' => $detalle['asiento_operativo_movs'],
            'asientos_contables'     => $detalle['asientos_contables'],
            'cuenta_esperada'        => $detalle['cuenta_esperada'],
            'anomalias'              => $detalle['anomalias'],
        ])->render();

        return response()->json([
            'success' => true,
            'html'    => $html,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Invierte Debe y Haber (MN y ME) de un asiento contable y actualiza su cabecera.
     */
    public function actionAjaxInvertirDebeHaberAsiento(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para modificar asientos.'], 403);
        }

        $request->validate([
            'cod_asiento' => 'required|string',
        ]);

        $empresaId  = Session::get('empresa')->COD_EMPR;
        $usuarioId  = Session::get('usuario')->id;
        $codAsiento = trim((string) $request->input('cod_asiento'));
        $ahora      = $this->ccb_ahora_sql();

        try {
            DB::beginTransaction();

            $asiento = DB::table('WEB.asientos')
                ->where('COD_ASIENTO', '=', $codAsiento)
                ->where('COD_EMPR', '=', $empresaId)
                ->first();

            if (!$asiento) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Asiento no encontrado para la empresa activa.'], 404);
            }

            $movs = DB::table('WEB.asientomovimientos')
                ->where('COD_ASIENTO', '=', $codAsiento)
                ->where('COD_EMPR', '=', $empresaId)
                ->where('COD_ESTADO', '=', 1)
                ->get();

            foreach ($movs as $m) {
                DB::table('WEB.asientomovimientos')
                    ->where('COD_ASIENTO_MOVIMIENTO', '=', $m->COD_ASIENTO_MOVIMIENTO)
                    ->where('COD_EMPR', '=', $empresaId)
                    ->update([
                        'CAN_DEBE_MN'           => $m->CAN_HABER_MN,
                        'CAN_HABER_MN'          => $m->CAN_DEBE_MN,
                        'CAN_DEBE_ME'           => $m->CAN_HABER_ME,
                        'CAN_HABER_ME'          => $m->CAN_DEBE_ME,
                        'COD_USUARIO_MODIF_AUD' => $usuarioId,
                        'FEC_USUARIO_MODIF_AUD' => $ahora,
                    ]);
            }

            DB::table('WEB.asientos')
                ->where('COD_ASIENTO', '=', $codAsiento)
                ->where('COD_EMPR', '=', $empresaId)
                ->update([
                    'CAN_TOTAL_DEBE'        => $asiento->CAN_TOTAL_HABER,
                    'CAN_TOTAL_HABER'       => $asiento->CAN_TOTAL_DEBE,
                    'COD_USUARIO_MODIF_AUD' => $usuarioId,
                    'FEC_USUARIO_MODIF_AUD' => $ahora,
                ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Debe y Haber invertidos correctamente en el asiento ' . $codAsiento . '.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al invertir Debe/Haber', ['empresa_id' => $empresaId, 'usuario_id' => $usuarioId, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al invertir Debe y Haber del asiento.');
        }
    }

    /**
     * Sincroniza la cuenta 10 de un asiento con la cuenta contable configurada en TES.CAJA_BANCO.
     */
    public function actionAjaxSincronizarCuentaAsientoOperativo(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para modificar asientos.'], 403);
        }

        $request->validate([
            'cod_asiento'   => 'required|string',
            'cod_operacion' => 'required|string',
            'cod_asiento_movimiento' => 'nullable|string',
        ]);

        $empresaId  = Session::get('empresa')->COD_EMPR;
        $usuarioId  = Session::get('usuario')->id;
        $codAsiento = trim((string) $request->input('cod_asiento'));
        $codOp      = trim((string) $request->input('cod_operacion'));
        $codMov     = trim((string) $request->input('cod_asiento_movimiento', ''));
        $ahora      = $this->ccb_ahora_sql();

        try {
            DB::beginTransaction();

            $op = DB::table('TES.OPERACION_CAJA as OC')
                ->join('TES.CAJA_BANCO as CB', function ($j) {
                    $j->on('CB.COD_EMPR', '=', 'OC.COD_EMPR')->on('CB.COD_CAJA_BANCO', '=', 'OC.COD_CAJA_BANCO');
                })
                ->where('OC.COD_OPERACION_CAJA', '=', $codOp)
                ->where('OC.COD_EMPR', '=', $empresaId)
                ->select('CB.TXT_REFERENCIA', 'OC.FEC_MOVIMIENTO_CAJABANCO')
                ->first();

            if (!$op || empty($op->TXT_REFERENCIA)) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'No se encontró una cuenta contable de referencia en TES.CAJA_BANCO.'], 404);
            }

            $nroCuenta = trim((string) $op->TXT_REFERENCIA);
            $anio      = !empty($op->FEC_MOVIMIENTO_CAJABANCO) ? date('Y', strtotime($op->FEC_MOVIMIENTO_CAJABANCO)) : date('Y');

            $cuenta = DB::table('WEB.cuentacontables')
                ->where('nro_cuenta', '=', $nroCuenta)
                ->where('empresa_id', '=', $empresaId)
                ->where('activo', '=', 1)
                ->orderByRaw("CASE WHEN anio = ? THEN 0 ELSE 1 END, anio DESC", [$anio])
                ->first();

            if (!$cuenta) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'No existe la cuenta contable ' . $nroCuenta . ' en el Plan Contable.'], 404);
            }

            $query = DB::table('WEB.asientomovimientos')
                ->where('COD_ASIENTO', '=', $codAsiento)
                ->where('COD_EMPR', '=', $empresaId)
                ->where('COD_ESTADO', '=', 1);

            if ($codMov !== '') {
                $query->where('COD_ASIENTO_MOVIMIENTO', '=', $codMov);
            } else {
                $query->where('TXT_CUENTA_CONTABLE', 'like', '10%');
            }

            $actualizados = $query->update([
                'COD_CUENTA_CONTABLE'   => $cuenta->id,
                'TXT_CUENTA_CONTABLE'   => $nroCuenta,
                'COD_USUARIO_MODIF_AUD' => $usuarioId,
                'FEC_USUARIO_MODIF_AUD' => $ahora,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Se sincronizaron {$actualizados} línea(s) a la cuenta {$nroCuenta}.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al sincronizar cuenta 10', ['empresa_id' => $empresaId, 'usuario_id' => $usuarioId, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al sincronizar la cuenta contable.');
        }
    }

    /**
     * Cambia la cuenta contable de un movimiento específico de un asiento.
     */
    public function actionAjaxCambiarCuentaMovimientoAsiento(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para modificar asientos.'], 403);
        }

        $request->validate([
            'cod_asiento_movimiento' => 'required|string',
            'nro_cuenta'             => 'required|string|max:20',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id;
        $codMov    = trim((string) $request->input('cod_asiento_movimiento'));
        $nroCuenta = trim((string) $request->input('nro_cuenta'));
        $ahora     = $this->ccb_ahora_sql();

        try {
            DB::beginTransaction();

            $cuenta = DB::table('WEB.cuentacontables')
                ->where('nro_cuenta', '=', $nroCuenta)
                ->where('empresa_id', '=', $empresaId)
                ->where('activo', '=', 1)
                ->orderBy('anio', 'desc')
                ->first();

            if (!$cuenta) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'No se encontró la cuenta ' . $nroCuenta . ' en el Plan Contable.'], 404);
            }

            $updated = DB::table('WEB.asientomovimientos')
                ->where('COD_ASIENTO_MOVIMIENTO', '=', $codMov)
                ->where('COD_EMPR', '=', $empresaId)
                ->update([
                    'COD_CUENTA_CONTABLE'   => $cuenta->id,
                    'TXT_CUENTA_CONTABLE'   => $nroCuenta,
                    'COD_USUARIO_MODIF_AUD' => $usuarioId,
                    'FEC_USUARIO_MODIF_AUD' => $ahora,
                ]);

            if (!$updated) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Movimiento no encontrado para la empresa activa.'], 404);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Cuenta actualizada a {$nroCuenta} - {$cuenta->nombre}.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al cambiar cuenta movimiento', ['empresa_id' => $empresaId, 'usuario_id' => $usuarioId, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al cambiar la cuenta del movimiento.');
        }
    }

    /**
     * Recalcula los importes ME y MN de un asiento en dólares usando los valores reales de TES.OPERACION_CAJA.
     */
    public function actionAjaxRecalcularAsientoDolaresOperacion(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para modificar asientos.'], 403);
        }

        $request->validate([
            'cod_asiento'   => 'required|string',
            'cod_operacion' => 'required|string',
        ]);

        $empresaId  = Session::get('empresa')->COD_EMPR;
        $usuarioId  = Session::get('usuario')->id;
        $codAsiento = trim((string) $request->input('cod_asiento'));
        $codOp      = trim((string) $request->input('cod_operacion'));
        $ahora      = $this->ccb_ahora_sql();

        try {
            DB::beginTransaction();

            $op = DB::table('TES.OPERACION_CAJA')
                ->where('COD_OPERACION_CAJA', '=', $codOp)
                ->where('COD_EMPR', '=', $empresaId)
                ->first();

            if (!$op) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Operación de caja no encontrada.'], 404);
            }

            $tc     = (float) ($op->CAN_TIPO_CAMBIO ?? 1);
            $realMe = max((float) ($op->CAN_DEBE_ME ?? 0), (float) ($op->CAN_HABER_ME ?? 0));
            if ($tc <= 0 || $realMe <= 0) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'La operación no tiene tipo de cambio o monto en dólares válido.'], 422);
            }

            $movs = DB::table('WEB.asientomovimientos')
                ->where('COD_ASIENTO', '=', $codAsiento)
                ->where('COD_EMPR', '=', $empresaId)
                ->where('COD_ESTADO', '=', 1)
                ->get();

            $wrongMe = 0.0;
            foreach ($movs as $m) {
                if (str_starts_with(trim((string) $m->TXT_CUENTA_CONTABLE), '10')) {
                    $wrongMe += max((float) $m->CAN_DEBE_ME, (float) $m->CAN_HABER_ME);
                }
            }

            $factor = $wrongMe > 0 ? ($realMe / $wrongMe) : 1.0;

            $totDebeMn  = 0.0;
            $totHaberMn = 0.0;

            foreach ($movs as $m) {
                $nuevoDebeMe  = round((float) $m->CAN_DEBE_ME * $factor, 4);
                $nuevoHaberMe = round((float) $m->CAN_HABER_ME * $factor, 4);
                $nuevoDebeMn  = round($nuevoDebeMe * $tc, 4);
                $nuevoHaberMn = round($nuevoHaberMe * $tc, 4);

                DB::table('WEB.asientomovimientos')
                    ->where('COD_ASIENTO_MOVIMIENTO', '=', $m->COD_ASIENTO_MOVIMIENTO)
                    ->where('COD_EMPR', '=', $empresaId)
                    ->update([
                        'CAN_DEBE_ME'           => $nuevoDebeMe,
                        'CAN_HABER_ME'          => $nuevoHaberMe,
                        'CAN_DEBE_MN'           => $nuevoDebeMn,
                        'CAN_HABER_MN'          => $nuevoHaberMn,
                        'COD_USUARIO_MODIF_AUD' => $usuarioId,
                        'FEC_USUARIO_MODIF_AUD' => $ahora,
                    ]);

                if ((int) ($m->IND_PRODUCTO ?? 0) !== 2) {
                    $totDebeMn  += $nuevoDebeMn;
                    $totHaberMn += $nuevoHaberMn;
                }
            }

            DB::table('WEB.asientos')
                ->where('COD_ASIENTO', '=', $codAsiento)
                ->where('COD_EMPR', '=', $empresaId)
                ->update([
                    'CAN_TIPO_CAMBIO'       => $tc,
                    'CAN_TOTAL_DEBE'        => round($totDebeMn, 4),
                    'CAN_TOTAL_HABER'       => round($totHaberMn, 4),
                    'COD_USUARIO_MODIF_AUD' => $usuarioId,
                    'FEC_USUARIO_MODIF_AUD' => $ahora,
                ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Asiento ' . $codAsiento . ' recalculado en dólares correctamente.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al recalcular dólares', ['empresa_id' => $empresaId, 'usuario_id' => $usuarioId, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al recalcular el asiento en dólares.');
        }
    }

    /**
     * Diagnostica en lote las operaciones observadas para indicar la acción exacta a ejecutar.
     */
    public function actionAjaxDiagnosticarLoteCajaBanco(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'operaciones'   => 'required|array|min:1',
            'operaciones.*' => 'string',
        ]);

        try {
            $empresaId   = Session::get('empresa')->COD_EMPR;
            $operaciones = (array) $request->input('operaciones', []);

            $diagnosticos = $this->ccb_diagnosticar_operaciones($empresaId, $operaciones);

            return response()->json([
                'success'      => true,
                'diagnosticos' => $diagnosticos,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en diagnóstico masivo caja banco', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al diagnosticar las operaciones observadas.');
        }
    }

    /**
     * Ejecuta acciones correctivas en lote sobre las operaciones seleccionadas.
     * Modos: auto (aplica el diagnóstico exacto de cada fila), sincronizar_cuenta,
     * invertir_debe_haber, recalcular_usd, generar_regenerar.
     */
    public function actionAjaxAccionMasivaCajaBanco(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para modificar o generar asientos en lote.',
            ], 403);
        }

        $request->validate([
            'accion'        => 'required|in:auto,sincronizar_cuenta,invertir_debe_haber,recalcular_usd,generar_regenerar',
            'operaciones'   => 'required|array|min:1',
            'operaciones.*' => 'string',
        ]);

        $empresaId   = Session::get('empresa')->COD_EMPR;
        $usuarioId   = (string) (Session::get('usuario')->id ?? 'ADMIN');
        $accion      = (string) $request->input('accion');
        $operaciones = array_values(array_unique(array_filter(array_map(
            fn ($c) => trim((string) $c),
            (array) $request->input('operaciones', [])
        ))));

        try {
            $diagMap  = $this->ccb_diagnosticar_operaciones($empresaId, $operaciones);
            $exitosos = 0;
            $omitidos = 0;
            $errores  = 0;
            $detalle  = [];

            foreach ($operaciones as $codOp) {
                $diag       = $diagMap[$codOp] ?? null;
                $codAsientos = $diag['cod_asientos'] ?? [];
                $accionDiag = $diag['accion_codigo'] ?? 'SIN_OPERATIVO';

                $accionEjecutar = $accion;
                if ($accion === 'auto') {
                    $accionEjecutar = match ($accionDiag) {
                        'SINCRONIZAR_CUENTA'     => 'sincronizar_cuenta',
                        'INVERTIR_DEBE_HABER'    => 'invertir_debe_haber',
                        'SINCRONIZAR_Y_INVERTIR' => 'sincronizar_y_invertir',
                        'RECALCULAR_USD'         => 'recalcular_usd',
                        'GENERAR_ASIENTO',
                        'REGENERAR_ASIENTO'      => 'generar_regenerar',
                        default                  => 'omitir',
                    };
                }

                if ($accionEjecutar === 'omitir') {
                    $omitidos++;
                    $detalle[] = [
                        'cod_operacion' => $codOp,
                        'accion'        => $accionDiag,
                        'estado'        => 'omitido',
                        'mensaje'       => $diag['detalle'] ?? 'No requiere corrección automática.',
                    ];
                    continue;
                }

                if ($accionEjecutar === 'generar_regenerar') {
                    $res = $this->ccb_ejecutar_generar_regenerar_asiento($empresaId, $usuarioId, $codOp, true);
                    if ($res['ok']) {
                        $exitosos++;
                    } else {
                        $errores++;
                    }
                    $detalle[] = [
                        'cod_operacion' => $codOp,
                        'accion'        => 'Generar/Regenerar',
                        'estado'        => $res['ok'] ? 'ok' : 'error',
                        'mensaje'       => $res['msg'],
                    ];
                    continue;
                }

                if (empty($codAsientos)) {
                    $omitidos++;
                    $detalle[] = [
                        'cod_operacion' => $codOp,
                        'accion'        => $accionEjecutar,
                        'estado'        => 'omitido',
                        'mensaje'       => 'No tiene asiento activo en WEB.asientos (use Generar Asiento).',
                    ];
                    continue;
                }

                $okOp = true;
                $msgs = [];

                foreach ($codAsientos as $codAst) {
                    if ($accionEjecutar === 'sincronizar_cuenta') {
                        $res = $this->ccb_ejecutar_sincronizar_cuenta($empresaId, $usuarioId, $codAst, $codOp);
                    } elseif ($accionEjecutar === 'invertir_debe_haber') {
                        $res = $this->ccb_ejecutar_invertir_asiento($empresaId, $usuarioId, $codAst);
                    } elseif ($accionEjecutar === 'sincronizar_y_invertir') {
                        $r1 = $this->ccb_ejecutar_sincronizar_cuenta($empresaId, $usuarioId, $codAst, $codOp);
                        $r2 = $this->ccb_ejecutar_invertir_asiento($empresaId, $usuarioId, $codAst);
                        $res = [
                            'ok'  => $r1['ok'] && $r2['ok'],
                            'msg' => $r1['msg'] . ' ' . $r2['msg'],
                        ];
                    } elseif ($accionEjecutar === 'recalcular_usd') {
                        $res = $this->ccb_ejecutar_recalcular_dolares($empresaId, $usuarioId, $codAst, $codOp);
                    } else {
                        $res = ['ok' => false, 'msg' => 'Acción no reconocida.'];
                    }

                    if (!$res['ok']) {
                        $okOp = false;
                    }
                    $msgs[] = $res['msg'];
                }

                if ($okOp) {
                    $exitosos++;
                } else {
                    $errores++;
                }

                $detalle[] = [
                    'cod_operacion' => $codOp,
                    'accion'        => $accionEjecutar,
                    'estado'        => $okOp ? 'ok' : 'error',
                    'mensaje'       => implode(' | ', $msgs),
                ];
            }

            return response()->json([
                'success'  => true,
                'total'    => count($operaciones),
                'exitosos' => $exitosos,
                'omitidos' => $omitidos,
                'errores'  => $errores,
                'detalle'  => $detalle,
                'message'  => "Proceso completado: {$exitosos} corregida(s), {$omitidos} omitida(s), {$errores} con observación.",
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en acción masiva caja banco', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'accion'     => $accion,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Ocurrió un error al ejecutar la acción masiva.');
        }
    }
}
