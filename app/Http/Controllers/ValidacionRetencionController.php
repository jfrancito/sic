<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use App\Traits\ValidacionRetencionTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para Validación y Diagnóstico de Comprobantes de Retención y Asientos Contables.
 */
class ValidacionRetencionController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ValidacionRetencionTraits;

    /**
     * Muestra la pantalla principal de Validación de Comprobantes de Retención.
     */
    public function actionListarValidacionRetenciones($idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Validación de Comprobantes de Retención y Generación de Asientos');

        $comboEstadoValidacion = [
            'INCONSISTENCIAS' => 'Solo Inconsistencias (Sin Asiento, Duplicados, Descuadrados)',
            'TODOS'           => 'Todas las Retenciones',
            'SIN_ASIENTO'     => 'Sin Asiento (Falta Generar)',
            'DUPLICADO'       => 'Con Asientos Duplicados',
            'DESCUADRADO'     => 'Descuadre de Importes en Asiento',
            'CORRECTO'        => 'Completos y Correctos (Con Asiento Cuadrado)',
        ];

        return view('pages.validacion_retenciones.lista', [
            'idopcion'                => $idopcion,
            'fecha_inicio'            => date('Y-m-01'),
            'fecha_fin'               => date('Y-m-d'),
            'combo_estado_validacion' => $comboEstadoValidacion,
            'sel_estado_validacion'   => 'INCONSISTENCIAS',
        ]);
    }

    /**
     * Ejecuta el diagnóstico de retenciones y retorna datos + KPIs en JSON para Tabulator.
     */
    public function actionAjaxBuscarValidacionRetenciones(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fecha_inicio'      => 'required|date',
            'fecha_fin'         => 'required|date|after_or_equal:fecha_inicio',
            'estado_validacion' => 'nullable|string',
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
            $estadoVal   = (string) $request->input('estado_validacion', 'INCONSISTENCIAS');

            $res = $this->vr_validar_retenciones($fechaInicio, $fechaFin, $empresaId, $estadoVal);

            return response()->json([
                'success' => true,
                'data'    => $res['lista'],
                'kpi'     => $res['kpi'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en validación de retenciones', [
                'empresa_id' => $empresaId ?? null,
                'usuario_id' => $usuarioId ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al validar los comprobantes de retención.');
        }
    }

    /**
     * Retorna el HTML del modal de detalle de asientos de una retención.
     */
    public function actionAjaxVerDetalleAsientosRetencion(Request $request)
    {
        $request->validate([
            'cod_documento_ctble' => 'required|string',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $codDoc    = trim((string) $request->input('cod_documento_ctble'));
        $detalle   = $this->vr_detalle_asientos_retencion($codDoc, $empresaId);

        if (!$detalle['documento']) {
            return response()->json([
                'success' => false,
                'message' => 'Comprobante de retención no encontrado para la empresa activa.',
            ], 404);
        }

        $html = view('pages.validacion_retenciones.partials.modal_detalle', [
            'documento' => $detalle['documento'],
            'asientos'  => $detalle['asientos'],
        ])->render();

        return response()->json([
            'success' => true,
            'html'    => $html,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Genera el asiento de retención faltante para un documento individual.
     */
    public function actionAjaxGenerarAsientoIndividual(Request $request)
    {
        return $this->procesarRetencionIndividual($request, 0, 'Asiento de retención generado correctamente.');
    }

    /**
     * Regenera desde cero el asiento de retención para un documento individual.
     */
    public function actionAjaxRegenerarAsientoIndividual(Request $request)
    {
        return $this->procesarRetencionIndividual($request, 1, 'Asiento de retención regenerado exitosamente.');
    }

    private function procesarRetencionIndividual(Request $request, int $regenerar, string $mensajeOk)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true' && $this->user_url($idopcion, 'anadir') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para esta operación.'], 403);
        }

        $request->validate(['cod_documento_ctble' => 'required|string']);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuario   = Session::get('usuario')->name ?? (Session::get('usuario')->id ?? 'ADMIN');
        $codDoc    = trim((string) $request->input('cod_documento_ctble'));

        try {
            $existe = DB::table('CMP.DOCUMENTO_CTBLE')
                ->where('COD_DOCUMENTO_CTBLE', '=', $codDoc)
                ->where('COD_EMPR', '=', $empresaId)
                ->exists();

            if (!$existe) {
                return response()->json(['success' => false, 'message' => 'Comprobante no pertenece a la empresa activa.'], 403);
            }

            $res = $this->vr_ejecutar_generar_asientos($usuario, $regenerar, $codDoc);
            $status = strtoupper((string) ($res['STATUS'] ?? ($res['status'] ?? 'SUCCESS')));
            if ($status !== 'SUCCESS') {
                return response()->json([
                    'success' => false,
                    'message' => $res['MENSAJE'] ?? ($res['message'] ?? 'No se pudo generar el asiento.'),
                ], 422);
            }

            return response()->json([
                'success'                  => true,
                'message'                  => $mensajeOk,
                'total_asientos_generados' => (int) ($res['TOTAL_ASIENTOS_GENERADOS'] ?? 0),
                'monto'                    => (float) ($res['TOTAL_MONTO_RETENCION_MN'] ?? 0),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en procesamiento individual retención', ['empresa_id' => $empresaId, 'usuario' => $usuario, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al procesar el asiento de retención.');
        }
    }

    /**
     * Depura asientos duplicados de una retención individual.
     */
    public function actionAjaxSolucionarDuplicadosIndividual(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para depurar duplicados.'], 403);
        }

        $request->validate(['cod_documento_ctble' => 'required|string']);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuario   = Session::get('usuario')->name ?? (Session::get('usuario')->id ?? 'ADMIN');
        $codDoc    = trim((string) $request->input('cod_documento_ctble'));

        try {
            DB::beginTransaction();
            $inactivados = $this->vr_inactivar_duplicados_interno($codDoc, $empresaId, $usuario);
            DB::commit();

            return response()->json([
                'success'     => true,
                'inactivados' => $inactivados,
                'message'     => "Se depuraron los duplicados exitosamente. {$inactivados} asiento(s) excedente(s) inactivado(s).",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al depurar duplicados retención individual', ['empresa_id' => $empresaId, 'usuario' => $usuario, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al depurar duplicados de la retención.');
        }
    }

    /**
     * Depura masivamente todos los duplicados de retenciones en el rango de fechas.
     */
    public function actionAjaxDepurarDuplicadosMasivo(Request $request)
    {
        set_time_limit(0);
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para depurar duplicados.'], 403);
        }

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuario   = Session::get('usuario')->name ?? (Session::get('usuario')->id ?? 'ADMIN');

        try {
            DB::beginTransaction();
            $duplicados = $this->vr_validar_retenciones(
                (string) $request->input('fecha_inicio'),
                (string) $request->input('fecha_fin'),
                $empresaId,
                'DUPLICADO'
            )['lista'];

            $totalRet   = 0;
            $totalInact = 0;
            foreach ($duplicados as $row) {
                $codDoc = trim((string) ($row['COD_DOCUMENTO_CTBLE'] ?? ''));
                if ($codDoc === '') {
                    continue;
                }
                $inact = $this->vr_inactivar_duplicados_interno($codDoc, $empresaId, $usuario);
                if ($inact > 0) {
                    $totalRet++;
                    $totalInact += $inact;
                }
            }
            DB::commit();

            return response()->json([
                'success'                    => true,
                'total_ret_depuradas'        => $totalRet,
                'total_asientos_inactivados' => $totalInact,
                'message'                    => "Depuración masiva completada: {$totalRet} retención(es) depurada(s) y {$totalInact} asiento(s) inactivado(s).",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error en depuración masiva retenciones', ['empresa_id' => $empresaId, 'usuario' => $usuario, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al depurar duplicados masivamente.');
        }
    }

    /**
     * Genera masivamente los asientos faltantes de retenciones en el rango de fechas.
     */
    public function actionAjaxGenerarAsientosMasivo(Request $request)
    {
        return $this->procesarRetencionesMasivo($request, 0);
    }

    /**
     * Regenera masivamente todos los asientos de retenciones del período.
     */
    public function actionAjaxRegenerarAsientosMasivo(Request $request)
    {
        return $this->procesarRetencionesMasivo($request, 1);
    }

    private function procesarRetencionesMasivo(Request $request, int $regenerar)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true' && $this->user_url($idopcion, 'anadir') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para esta operación masiva.'], 403);
        }

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuario   = Session::get('usuario')->name ?? (Session::get('usuario')->id ?? 'ADMIN');
        session_write_close();

        try {
            $res = $this->vr_ejecutar_generar_asientos(
                $usuario,
                $regenerar,
                null,
                (string) $request->input('fecha_inicio'),
                (string) $request->input('fecha_fin'),
                $empresaId
            );

            $status = strtoupper((string) ($res['STATUS'] ?? ($res['status'] ?? 'SUCCESS')));
            if ($status !== 'SUCCESS') {
                return response()->json([
                    'success' => false,
                    'message' => $res['MENSAJE'] ?? ($res['message'] ?? 'Error en el proceso masivo.'),
                ], 422);
            }

            return response()->json([
                'success'                  => true,
                'message'                  => $res['MENSAJE'] ?? 'Proceso completado.',
                'total_asientos_generados' => (int) ($res['TOTAL_ASIENTOS_GENERADOS'] ?? 0),
                'total_monto_retencion_mn' => (float) ($res['TOTAL_MONTO_RETENCION_MN'] ?? 0),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en proceso masivo retenciones', ['empresa_id' => $empresaId, 'usuario' => $usuario, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al ejecutar el proceso masivo de retenciones.');
        }
    }
}
