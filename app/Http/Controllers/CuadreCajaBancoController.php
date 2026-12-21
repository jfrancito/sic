<?php

namespace App\Http\Controllers;

use App\Models\ConPeriodo;
use App\Traits\CuadreCajaBancoTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para la opción Cuadre Caja Banco (gestion-de-cuadre-caje-banco).
 */
class CuadreCajaBancoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use CuadreCajaBancoTraits;

    /**
     * Vista principal de Cuadre Caja Banco.
     */
    public function actionListarCuadreCajaBanco($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Cuadre Caja Banco');

        $empresaId    = Session::get('empresa')->COD_EMPR;
        $comboPeriodo = $this->ccb_combo_periodo($empresaId);

        return view('pages.cuadre_caja_banco.lista', [
            'idopcion'        => $idopcion,
            'combo_periodo'   => $comboPeriodo,
            'combo_cajabanco' => ['' => 'SELECCIONE OPCION'],
        ]);
    }

    /**
     * Retorna JSON con el combo de cajas/bancos con movimientos en el periodo seleccionado.
     */
    public function actionAjaxComboCajaBancoPeriodo(Request $request)
    {
        $periodoId = trim((string) $request->input('periodo_id', ''));
        $empresaId = Session::get('empresa')->COD_EMPR;

        try {
            $combo = $periodoId !== ''
                ? $this->ccb_combo_cajabanco_periodo($empresaId, $periodoId)
                : ['' => 'SELECCIONE OPCION'];

            return response()->json([
                'success' => true,
                'data'    => $combo,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al cargar combo caja/banco periodo', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al cargar las cajas y bancos del periodo.');
        }
    }

    /**
     * Retorna JSON con el tablero comparativo y las operaciones del cuadre para Tabulator.
     */
    public function actionAjaxListaCuadreCajaBanco(Request $request)
    {
        $request->validate([
            'periodo_id'    => 'required|string',
            'caja_banco_id' => 'required|string',
        ], [
            'periodo_id.required'    => 'Seleccione un periodo.',
            'caja_banco_id.required' => 'Seleccione una caja o banco.',
        ]);

        $empresaId   = Session::get('empresa')->COD_EMPR;
        $periodoId   = (string) $request->input('periodo_id');
        $cajaBancoId = (string) $request->input('caja_banco_id');

        try {
            $resultado = $this->ccb_obtener_cuadre($empresaId, $periodoId, $cajaBancoId);

            return response()->json([
                'success'     => true,
                'resumen'     => $resultado['resumen'],
                'operaciones' => $resultado['operaciones'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en lista cuadre caja banco', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar el cuadre de caja y banco.');
        }
    }

    /**
     * Genera asiento contable individual para una operación pendiente.
     */
    public function actionAjaxGenerarAsientoCuadreCajaBanco(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'anadir');
            if ($validarurl !== 'true') {
                return response()->json([
                    'success' => false,
                    'message' => 'No tiene permisos para generar asientos en esta opción.',
                ], 403);
            }
        }

        $request->validate([
            'cod_operacion' => 'required|string',
            'periodo_id'    => 'required|string',
        ]);

        $codOperacion = (string) $request->input('cod_operacion');
        $periodoId    = (string) $request->input('periodo_id');
        $empresaId    = Session::get('empresa')->COD_EMPR;
        $usuarioId    = Session::get('usuario')->id;

        try {
            $periodo = ConPeriodo::where('COD_PERIODO', $periodoId)
                ->where('COD_EMPR', $empresaId)
                ->first();

            if (!$periodo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Periodo no válido para la empresa activa.',
                ], 422);
            }

            $codAnio = $periodo->COD_ANIO;
            $codMes  = str_pad((string) $periodo->COD_MES, 2, '0', STR_PAD_LEFT);

            DB::beginTransaction();
            DB::select("SET NOCOUNT ON; EXEC [WEB].[SP_GENERAR_ASIENTOS_CAJA_BANCOS_OPTIMIZADO]
                @COD_EMPR = ?,
                @COD_ANIO = ?,
                @COD_MES = ?,
                @MODULO = 'GENERAL',
                @COD_OPERACION = ?", [
                $empresaId, $codAnio, $codMes, $codOperacion,
            ]);
            DB::commit();

            $asiento = DB::table('WEB.asientos')
                ->where('COD_EMPR', $empresaId)
                ->where('TXT_REFERENCIA', $codOperacion)
                ->where('COD_ESTADO', 1)
                ->first();

            if ($asiento) {
                return response()->json([
                    'success'     => true,
                    'status'      => 'success',
                    'message'     => 'Asiento generado correctamente: ' . $asiento->COD_ASIENTO . ' (Nro: ' . $asiento->NRO_ASIENTO . ')',
                    'cod_asiento' => $asiento->COD_ASIENTO,
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            return response()->json([
                'success' => false,
                'status'  => 'warning',
                'message' => 'El procedimiento finalizó pero no se generó asiento. Verifique si la operación tiene flujo/item configurado en Asiento Modelo.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al generar asiento individual cuadre caja/banco', [
                'empresa_id'    => $empresaId,
                'usuario_id'    => $usuarioId,
                'cod_operacion' => $codOperacion,
                'error'         => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al generar el asiento contable.');
        }
    }

    /**
     * Genera asientos en lote para las operaciones pendientes del periodo.
     */
    public function actionAjaxGenerarAsientosPendientesLote(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'anadir');
            if ($validarurl !== 'true') {
                return response()->json([
                    'success' => false,
                    'message' => 'No tiene permisos para generar asientos en lote.',
                ], 403);
            }
        }

        $request->validate([
            'periodo_id' => 'required|string',
        ]);

        $periodoId = (string) $request->input('periodo_id');
        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id;

        try {
            $periodo = ConPeriodo::where('COD_PERIODO', $periodoId)
                ->where('COD_EMPR', $empresaId)
                ->first();

            if (!$periodo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Periodo no válido para la empresa activa.',
                ], 422);
            }

            $codAnio = $periodo->COD_ANIO;
            $codMes  = str_pad((string) $periodo->COD_MES, 2, '0', STR_PAD_LEFT);

            DB::beginTransaction();
            DB::select("SET NOCOUNT ON; EXEC [WEB].[SP_GENERAR_ASIENTOS_CAJA_BANCOS_OPTIMIZADO]
                @COD_EMPR = ?,
                @COD_ANIO = ?,
                @COD_MES = ?,
                @MODULO = 'GENERAL'", [
                $empresaId, $codAnio, $codMes,
            ]);
            DB::commit();

            return response()->json([
                'success' => true,
                'status'  => 'success',
                'message' => 'Proceso de generación masiva ejecutado exitosamente para el periodo ' . $periodo->TXT_NOMBRE,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al generar asientos pendientes en lote', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al procesar la generación masiva de asientos.');
        }
    }

    /**
     * Retorna el HTML del detalle de asiento (para la pestaña Detalle) con opción de cambiar cuenta.
     */
    public function actionAjaxModalDetalleAsiento(Request $request)
    {
        $request->validate([
            'cod_asiento' => 'required|string',
        ]);

        $codAsiento     = (string) $request->input('cod_asiento');
        $cuentaBancoSel = (string) $request->input('cuenta_banco', '');
        $periodoId      = (string) $request->input('periodo_id', '');
        $empresaId      = Session::get('empresa')->COD_EMPR;

        try {
            $periodo = ConPeriodo::where('COD_PERIODO', $periodoId)
                ->where('COD_EMPR', $empresaId)
                ->first();
            $anio = $periodo ? $periodo->COD_ANIO : date('Y');

            $asiento = DB::table('WEB.asientos')
                ->where('COD_EMPR', $empresaId)
                ->where('COD_ASIENTO', $codAsiento)
                ->first();

            if (!$asiento) {
                return response()->json([
                    'success' => false,
                    'message' => 'Asiento no encontrado para la empresa activa.',
                ], 404);
            }

            $listaMovimientos = DB::table('WEB.asientomovimientos as AM')
                ->leftJoin('WEB.cuentacontables as CC', function ($join) use ($anio, $empresaId) {
                    $join->on('AM.COD_CUENTA_CONTABLE', '=', 'CC.id')
                        ->where('CC.anio', '=', $anio)
                        ->where('CC.empresa_id', '=', $empresaId);
                })
                ->where('AM.COD_ASIENTO', $codAsiento)
                ->where('AM.COD_ESTADO', 1)
                ->select('AM.*', 'CC.nro_cuenta as NRO_CUENTA_ORIGINAL')
                ->orderBy('AM.COD_ASIENTO_MOVIMIENTO', 'asc')
                ->get();

            $comboCuentas = DB::table('WEB.cuentacontables')
                ->where('anio', '=', $anio)
                ->where('empresa_id', '=', $empresaId)
                ->whereIn('nro_cuenta', ['000000', $cuentaBancoSel])
                ->select('id', DB::raw("nro_cuenta + ' - ' + nombre as txt_nombre"))
                ->pluck('txt_nombre', 'id')
                ->toArray();

            $html = view('pages.cuadre_caja_banco.partials.detalle_asiento', [
                'asiento'           => $asiento,
                'lista_movimientos' => $listaMovimientos,
                'combo_cuentas'     => $comboCuentas,
            ])->render();

            return response()->json([
                'success' => true,
                'html'    => $html,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al cargar detalle de asiento cuadre', [
                'empresa_id'  => $empresaId,
                'cod_asiento' => $codAsiento,
                'error'       => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al cargar el detalle del asiento.');
        }
    }

    /**
     * Guarda el cambio de cuenta contable en un movimiento de asiento (con transacción y anti-IDOR).
     */
    public function actionAjaxGuardarCambioCuenta(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'modificar');
            if ($validarurl !== 'true') {
                return response()->json([
                    'success' => false,
                    'message' => 'No tiene permisos para modificar movimientos de asiento.',
                ], 403);
            }
        }

        $request->validate([
            'cod_movimiento' => 'required|string',
            'cuenta_id'      => 'required|string',
        ]);

        $codMovimiento = (string) $request->input('cod_movimiento');
        $cuentaId      = (string) $request->input('cuenta_id');
        $empresaId     = Session::get('empresa')->COD_EMPR;
        $usuarioId     = (string) Session::get('usuario')->id;

        try {
            DB::beginTransaction();

            $movimiento = DB::table('WEB.asientomovimientos as AM')
                ->join('WEB.asientos as A', 'A.COD_ASIENTO', '=', 'AM.COD_ASIENTO')
                ->where('AM.COD_ASIENTO_MOVIMIENTO', '=', $codMovimiento)
                ->where('A.COD_EMPR', '=', $empresaId)
                ->select('AM.COD_ASIENTO_MOVIMIENTO')
                ->first();

            if (!$movimiento) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Movimiento no encontrado para la empresa activa.',
                ], 404);
            }

            $cuenta = DB::table('WEB.cuentacontables')
                ->where('id', '=', $cuentaId)
                ->where('empresa_id', '=', $empresaId)
                ->first();

            if (!$cuenta) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Cuenta contable no encontrada para la empresa activa.',
                ], 404);
            }

            DB::table('WEB.asientomovimientos')
                ->where('COD_ASIENTO_MOVIMIENTO', '=', $codMovimiento)
                ->update([
                    'COD_CUENTA_CONTABLE'   => $cuenta->id,
                    'TXT_CUENTA_CONTABLE'   => $cuenta->nro_cuenta,
                    'TXT_GLOSA'             => $cuenta->nombre,
                    'COD_USUARIO_MODIF_AUD' => $usuarioId,
                    'FEC_USUARIO_MODIF_AUD' => Carbon::now()->format('Ymd H:i:s'),
                ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Cuenta actualizada correctamente a: ' . $cuenta->nro_cuenta . ' (' . $cuenta->nombre . ')',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al actualizar cuenta en cuadre caja banco', [
                'empresa_id'     => $empresaId,
                'usuario_id'     => $usuarioId,
                'cod_movimiento' => $codMovimiento,
                'error'          => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al actualizar la cuenta contable.');
        }
    }

    /**
     * Vista independiente del detalle de un asiento (/detalle-asiento-cuadre/{id}).
     */
    public function actionDetalleAsientoCuadre($id)
    {
        $empresaId = Session::get('empresa')->COD_EMPR;

        $asiento = DB::table('WEB.asientos')
            ->where('COD_EMPR', $empresaId)
            ->where('COD_ASIENTO', $id)
            ->first();

        if (!$asiento) {
            abort(404, 'Asiento no encontrado para la empresa activa.');
        }

        $listaMovimientos = DB::table('WEB.asientomovimientos')
            ->where('COD_ASIENTO', $id)
            ->where('COD_ESTADO', 1)
            ->orderBy('COD_ASIENTO_MOVIMIENTO', 'asc')
            ->get();

        View::share('titulo', 'Detalle de Asiento - ' . $asiento->COD_ASIENTO);

        return view('pages.cuadre_caja_banco.detalle_asiento_page', [
            'asiento'           => $asiento,
            'lista_movimientos' => $listaMovimientos,
        ]);
    }
}
