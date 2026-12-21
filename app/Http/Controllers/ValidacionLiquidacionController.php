<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use App\Traits\ValidacionLiquidacionTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para Validación y Diagnóstico de Liquidaciones de Compra y Asientos Contables.
 */
class ValidacionLiquidacionController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ValidacionLiquidacionTraits;

    /**
     * Muestra la pantalla principal de Validación de Liquidaciones de Compra.
     */
    public function actionListarValidacionLiquidaciones($idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Validación de Liquidaciones de Compra y Generación de Asientos');

        $comboTipoLiquidacion = [
            'TODOS'     => '(TODOS LOS TIPOS DE LIQUIDACIÓN)',
            'ANTICIPO'  => 'Solo Anticipos (Requiere 2 Asientos: Compras + Diario)',
            'DEDUCCION' => 'Solo Deducciones (Requiere 2 Asientos: Compras + Diario)',
            'ESTANDAR'  => 'Solo Normales / Estándar (Requiere 1 Asiento: Compras)',
        ];

        $comboEstadoValidacion = [
            'INCONSISTENCIAS' => 'Solo Inconsistencias (Falta Asiento, Duplicados, Descuadrados)',
            'TODOS'           => 'Todas las Liquidaciones',
            'FALTA_ASIENTOS'  => 'Faltan Asientos (Sin Asientos o Falta Diario/Compras)',
            'DUPLICADOS'      => 'Con Asientos Duplicados',
            'DESCUADRADO'     => 'Descuadre de Importes en Asiento',
            'CORRECTO'        => 'Completos y Correctos (Todos sus Asientos)',
        ];

        return view('pages.validacion_liquidaciones.lista', [
            'idopcion'                => $idopcion,
            'fecha_inicio'            => date('Y-m-01'),
            'fecha_fin'               => date('Y-m-d'),
            'combo_tipo_liquidacion'  => $comboTipoLiquidacion,
            'combo_estado_validacion' => $comboEstadoValidacion,
            'sel_tipo_liquidacion'    => 'TODOS',
            'sel_estado_validacion'   => 'INCONSISTENCIAS',
        ]);
    }

    /**
     * Ejecuta el diagnóstico de liquidaciones y retorna datos + KPIs en JSON para Tabulator.
     */
    public function actionAjaxBuscarValidacionLiquidaciones(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fecha_inicio'      => 'required|date',
            'fecha_fin'         => 'required|date|after_or_equal:fecha_inicio',
            'tipo_liquidacion'  => 'nullable|string',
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
            $tipoLiq     = (string) $request->input('tipo_liquidacion', 'TODOS');
            $estadoVal   = (string) $request->input('estado_validacion', 'INCONSISTENCIAS');

            $res = $this->vl_validar_liquidaciones($fechaInicio, $fechaFin, $empresaId, $tipoLiq, $estadoVal);

            return response()->json([
                'success' => true,
                'data'    => $res['lista'],
                'kpi'     => $res['kpi'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en validación de liquidaciones', [
                'empresa_id' => $empresaId ?? null,
                'usuario_id' => $usuarioId ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al validar las liquidaciones.');
        }
    }

    /**
     * Retorna el HTML del modal de detalle de asientos de una liquidación.
     */
    public function actionAjaxVerDetalleAsientosLiquidacion(Request $request)
    {
        $request->validate([
            'cod_documento_ctble' => 'required|string',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $codDoc    = trim((string) $request->input('cod_documento_ctble'));
        $detalle   = $this->vl_detalle_asientos_liquidacion($codDoc, $empresaId);

        if (!$detalle['documento']) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró la liquidación solicitada para la empresa activa.',
            ], 404);
        }

        $html = view('pages.validacion_liquidaciones.partials.modal_detalle', [
            'documento' => $detalle['documento'],
            'asientos'  => $detalle['asientos'],
        ])->render();

        return response()->json([
            'success' => true,
            'html'    => $html,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Genera asiento(s) faltante(s) de una liquidación individual.
     */
    public function actionAjaxGenerarAsientoIndividual(Request $request)
    {
        return $this->procesarAsientoIndividual($request, 0, 'Asiento(s) generado(s) correctamente.');
    }

    /**
     * Regenera desde cero los asientos de una liquidación individual.
     */
    public function actionAjaxRegenerarAsientoIndividual(Request $request)
    {
        return $this->procesarAsientoIndividual($request, 1, 'Asientos regenerados exitosamente.');
    }

    private function procesarAsientoIndividual(Request $request, int $regenerar, string $mensajeOk)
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
            $res = $this->vl_ejecutar_generar_asientos('2000-01-01', '2099-12-31', $empresaId, $usuario, $regenerar, $codDoc);
            if (($res['status'] ?? 'SUCCESS') === 'ERROR') {
                return response()->json(['success' => false, 'message' => $res['error_message'] ?? ($res['mensaje'] ?? 'Error al procesar.')], 422);
            }

            return response()->json([
                'success'                => true,
                'message'                => $mensajeOk,
                'total_asientos_creados' => (int) ($res['total_asientos_creados'] ?? 0),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en procesamiento individual liquidación', ['empresa_id' => $empresaId, 'usuario' => $usuario, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al procesar el asiento de la liquidación.');
        }
    }

    /**
     * Depura asientos duplicados de una liquidación individual.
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
            $inactivados = $this->vl_inactivar_duplicados_interno($codDoc, $empresaId, $usuario);
            DB::commit();

            return response()->json([
                'success'     => true,
                'inactivados' => $inactivados,
                'message'     => "Se depuraron los duplicados exitosamente. {$inactivados} asiento(s) excedente(s) inactivado(s).",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al depurar duplicados individual', ['empresa_id' => $empresaId, 'usuario' => $usuario, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al depurar los asientos duplicados.');
        }
    }

    /**
     * Depura masivamente todos los duplicados del periodo consultado.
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
            $duplicados = $this->vl_validar_liquidaciones(
                (string) $request->input('fecha_inicio'),
                (string) $request->input('fecha_fin'),
                $empresaId,
                'TODOS',
                'DUPLICADOS'
            )['lista'];

            $totalLiq = 0;
            $totalInact = 0;
            foreach ($duplicados as $row) {
                $codDoc = trim((string) ($row['COD_DOCUMENTO_CTBLE'] ?? ''));
                if ($codDoc === '') {
                    continue;
                }
                $inact = $this->vl_inactivar_duplicados_interno($codDoc, $empresaId, $usuario);
                if ($inact > 0) {
                    $totalLiq++;
                    $totalInact += $inact;
                }
            }
            DB::commit();

            return response()->json([
                'success'                    => true,
                'total_liq_depuradas'        => $totalLiq,
                'total_asientos_inactivados' => $totalInact,
                'message'                    => "Depuración masiva completada: {$totalLiq} liquidación(es) depurada(s) y {$totalInact} asiento(s) inactivado(s).",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error en depuración masiva de duplicados', ['empresa_id' => $empresaId, 'usuario' => $usuario, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al depurar duplicados masivamente.');
        }
    }

    /**
     * Genera masivamente los asientos faltantes del periodo.
     */
    public function actionAjaxGenerarAsientosMasivo(Request $request)
    {
        return $this->procesarAsientosMasivo($request, 0);
    }

    /**
     * Regenera masivamente todos los asientos del periodo.
     */
    public function actionAjaxRegenerarAsientosMasivo(Request $request)
    {
        return $this->procesarAsientosMasivo($request, 1);
    }

    private function procesarAsientosMasivo(Request $request, int $regenerar)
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
            $res = $this->vl_ejecutar_generar_asientos(
                (string) $request->input('fecha_inicio'),
                (string) $request->input('fecha_fin'),
                $empresaId,
                $usuario,
                $regenerar,
                null
            );

            if (($res['status'] ?? 'SUCCESS') === 'ERROR') {
                return response()->json(['success' => false, 'message' => $res['error_message'] ?? ($res['mensaje'] ?? 'Error en el proceso masivo.')], 422);
            }

            return response()->json(array_merge(['success' => true], $res));
        } catch (\Throwable $e) {
            Log::error('Error en proceso masivo liquidaciones', ['empresa_id' => $empresaId, 'usuario' => $usuario, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al ejecutar el proceso masivo de liquidaciones.');
        }
    }
}
