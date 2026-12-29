<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use App\Traits\ValidacionComisionTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para Validación de Comisiones Bancarias y Generación de Asientos.
 */
class ValidacionComisionController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ValidacionComisionTraits;

    /**
     * Muestra la pantalla principal de Validación de Comisiones Bancarias.
     */
    public function actionListarValidacionComisiones($idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Validación de Comisiones Bancarias y Generación de Asientos');

        $comboBancos = $this->vc_combo_bancos();

        $comboEstadoValidacion = [
            'INCONSISTENCIAS'  => 'Solo Inconsistencias (Sin Asiento, Scotiabank Observado, Descuadres)',
            'TODOS'            => 'Todos los Comprobantes',
            'SIN_ASIENTO'      => 'Sin Asiento (Falta Generar - Todo Banco)',
            'SCOTIABANK_MIXTO' => 'Scotiabank Mixto (Requiere Desglose Interés / Comisión)',
            'SCOTIABANK_PURA'  => 'Scotiabank Comisión Pura (Pendientes)',
            'CON_ASIENTO'      => 'Con Asiento Correcto',
            'DUPLICADOS'       => 'Asientos Duplicados',
            'DESCUADRADOS'     => 'Asientos Descuadrados',
        ];

        return view('pages.validacion_comisiones.lista', [
            'idopcion'                => $idopcion,
            'fecha_inicio'            => date('Y-m-01'),
            'fecha_fin'               => date('Y-m-d'),
            'combo_bancos'            => $comboBancos,
            'sel_ruc_banco'           => '',
            'combo_estado_validacion' => $comboEstadoValidacion,
            'sel_estado_validacion'   => 'INCONSISTENCIAS',
        ]);
    }

    /**
     * Ejecuta el diagnóstico de comisiones bancarias y devuelve KPIs + lista en JSON.
     */
    public function actionAjaxBuscarValidacionComisiones(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fecha_inicio'      => 'required|date',
            'fecha_fin'         => 'required|date|after_or_equal:fecha_inicio',
            'ruc_banco'         => 'nullable|string|max:20',
            'estado_validacion' => 'nullable|string|max:40',
        ], [
            'fecha_inicio.required'    => 'Seleccione una fecha de inicio.',
            'fecha_fin.required'       => 'Seleccione una fecha fin.',
            'fecha_fin.after_or_equal' => 'La fecha fin debe ser mayor o igual a la fecha de inicio.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            $usuarioId = Session::get('usuario')->id ?? null;
            session_write_close();

            $fechaInicio = (string) $request->input('fecha_inicio', date('Y-m-01'));
            $fechaFin    = (string) $request->input('fecha_fin', date('Y-m-d'));
            $rucBanco    = trim((string) $request->input('ruc_banco', ''));
            $estadoVal   = (string) $request->input('estado_validacion', 'INCONSISTENCIAS');

            $res = $this->vc_validar_comisiones($empresaId, $fechaInicio, $fechaFin, $rucBanco, $estadoVal);

            return response()->json([
                'success' => true,
                'kpi'     => $res['kpi'],
                'data'    => $res['lista'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en validación de comisiones bancarias', [
                'empresa_id' => $empresaId ?? null,
                'usuario_id' => $usuarioId ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al validar las comisiones bancarias.');
        }
    }

    /**
     * Retorna el HTML del modal de detalle de asientos de una comisión bancaria.
     */
    public function actionAjaxVerDetalleAsientosComision(Request $request)
    {
        $request->validate([
            'id_documento' => 'required|string',
        ]);

        $empresaId   = Session::get('empresa')->COD_EMPR;
        $idDocumento = trim((string) $request->input('id_documento'));
        $detalle     = $this->vc_detalle_asientos_comision($idDocumento, $empresaId);

        if (!$detalle['documento']) {
            return response()->json([
                'success' => false,
                'message' => 'Comprobante de comisión no encontrado para la empresa activa.',
            ], 404);
        }

        $html = view('pages.validacion_comisiones.partials.modal_detalle', [
            'documento' => $detalle['documento'],
            'detalles'  => $detalle['detalles'],
            'asientos'  => $detalle['asientos'],
        ])->render();

        return response()->json([
            'success' => true,
            'html'    => $html,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Genera el asiento individual de una comisión bancaria.
     */
    public function actionAjaxGenerarAsientoComisionIndividual(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true' && $this->user_url($idopcion, 'anadir') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para generar asientos.'], 403);
        }

        $request->validate([
            'id_documento' => 'required|string',
        ]);

        $empresaId   = Session::get('empresa')->COD_EMPR;
        $codUsuario  = Session::get('usuario')->id ?? '1CIX00000001';
        $idDocumento = trim((string) $request->input('id_documento'));

        try {
            $res = $this->vc_generar_asiento_individual($idDocumento, $empresaId, $codUsuario);

            if ($res['status'] === 'WARNING') {
                return response()->json([
                    'success'  => false,
                    'warning'  => true,
                    'es_mixto' => true,
                    'message'  => $res['message'],
                ], 200);
            }

            if ($res['status'] !== 'SUCCESS') {
                return response()->json([
                    'success' => false,
                    'message' => $res['message'],
                ], $res['http'] ?? 422);
            }

            return response()->json([
                'success'     => true,
                'message'     => $res['message'],
                'cod_asiento' => $res['cod_asiento'] ?? '',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error generando asiento individual de comisión', [
                'empresa_id'   => $empresaId,
                'usuario_id'   => $codUsuario,
                'id_documento' => $idDocumento,
                'error'        => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al generar el asiento de comisión.');
        }
    }

    /**
     * Retorna el HTML del modal Resolver Scotiabank Mixto con montos sugeridos.
     */
    public function actionAjaxModalResolverScotiabank(Request $request)
    {
        $request->validate([
            'id_documento' => 'required|string',
        ]);

        $empresaId   = Session::get('empresa')->COD_EMPR;
        $idDocumento = trim((string) $request->input('id_documento'));
        $datos       = $this->vc_datos_resolver_scotiabank($idDocumento, $empresaId);

        if (!$datos) {
            return response()->json([
                'success' => false,
                'message' => 'Documento Scotiabank no encontrado para la empresa activa.',
            ], 404);
        }

        $html = view('pages.validacion_comisiones.partials.modal_resolver_scotiabank', $datos)->render();

        return response()->json([
            'success' => true,
            'html'    => $html,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Genera el asiento desglosado de Scotiabank (Comisión + Interés + ITF).
     */
    public function actionAjaxGenerarAsientoScotiabankDesglosado(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true' && $this->user_url($idopcion, 'anadir') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para generar asientos desglosados.'], 403);
        }

        $request->validate([
            'id_documento'        => 'required|string',
            'monto_comision'      => 'required|numeric|min:0',
            'monto_interes'       => 'required|numeric|min:0',
            'monto_itf'           => 'required|numeric|min:0',
            'nro_cuenta_comision' => 'nullable|string|max:20',
            'nro_cuenta_interes'  => 'nullable|string|max:20',
            'nro_cuenta_itf'      => 'nullable|string|max:20',
        ]);

        $empresaId   = Session::get('empresa')->COD_EMPR;
        $codUsuario  = Session::get('usuario')->id ?? '1CIX00000001';
        $idDocumento = trim((string) $request->input('id_documento'));

        try {
            $datosDoc = $this->vc_datos_resolver_scotiabank($idDocumento, $empresaId);
            if (!$datosDoc) {
                return response()->json(['success' => false, 'message' => 'El comprobante no pertenece a la empresa activa.'], 403);
            }

            $montoComision = (float) $request->input('monto_comision', 0);
            $montoInteres  = (float) $request->input('monto_interes', 0);
            $montoItf      = (float) $request->input('monto_itf', 0);
            $totalDoc      = (float) ($datosDoc['documento']->TOTAL_VENTA_ORIG ?? 0);

            if (abs(($montoComision + $montoInteres + $montoItf) - $totalDoc) > 0.05) {
                return response()->json([
                    'success' => false,
                    'message' => 'La suma del desglose (Comisión + Interés + ITF) debe coincidir con el total del documento.',
                ], 422);
            }

            $res = $this->vc_generar_asiento_scotiabank_desglosado(
                $idDocumento,
                $montoComision,
                $montoInteres,
                $montoItf,
                trim((string) $request->input('nro_cuenta_comision', '639101')) ?: '639101',
                trim((string) $request->input('nro_cuenta_interes', '673114')) ?: '673114',
                trim((string) $request->input('nro_cuenta_itf', '641201')) ?: '641201',
                $codUsuario
            );

            if ($res['status'] !== 'SUCCESS') {
                return response()->json([
                    'success' => false,
                    'message' => $res['message'],
                ], 422);
            }

            return response()->json([
                'success'     => true,
                'cod_asiento' => $res['cod_asiento'] ?? '',
                'message'     => $res['message'],
            ]);
        } catch (\Throwable $e) {
            Log::error('Error generando asiento Scotiabank desglosado', [
                'empresa_id'   => $empresaId,
                'usuario_id'   => $codUsuario,
                'id_documento' => $idDocumento,
                'error'        => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al generar el asiento desglosado de Scotiabank.');
        }
    }

    /**
     * Genera masivamente los asientos pendientes de comisiones bancarias (incluyendo Scotiabank pura).
     */
    public function actionAjaxGenerarAsientosComisionesMasivo(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true' && $this->user_url($idopcion, 'anadir') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para la generación masiva.'], 403);
        }

        $request->validate([
            'fecha_inicio'            => 'required|date',
            'fecha_fin'               => 'required|date|after_or_equal:fecha_inicio',
            'ruc_banco'               => 'nullable|string|max:20',
            'incluir_scotiabank_pura' => 'nullable|integer|in:0,1',
        ]);

        $empresaId  = Session::get('empresa')->COD_EMPR;
        $codUsuario = Session::get('usuario')->id ?? '1CIX00000001';
        session_write_close();

        try {
            $res = $this->vc_generar_asientos_masivo(
                (string) $request->input('fecha_inicio'),
                (string) $request->input('fecha_fin'),
                $empresaId,
                trim((string) $request->input('ruc_banco', '')),
                (int) $request->input('incluir_scotiabank_pura', 1),
                $codUsuario
            );

            $sum = $res['summary'] ?? [];
            $ok  = (int) ($sum['TOTAL_EXITOSOS'] ?? 0);
            $omi = (int) ($sum['TOTAL_OMITIDOS'] ?? 0);
            $fal = (int) ($sum['TOTAL_FALLIDOS'] ?? 0);

            return response()->json([
                'success' => true,
                'summary' => $sum,
                'details' => $res['details'] ?? [],
                'message' => "Proceso masivo completado. Exitosos: {$ok}, Omitidos: {$omi}, Fallidos: {$fal}.",
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en generación masiva de comisiones bancarias', [
                'empresa_id' => $empresaId,
                'usuario_id' => $codUsuario,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error en la generación masiva de comisiones.');
        }
    }
}
