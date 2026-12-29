<?php

namespace App\Http\Controllers;

use App\Traits\CuadreModeloTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para Cuadre Modelo.
 */
class CuadreModeloController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use CuadreModeloTraits;

    /**
     * Muestra la vista principal de Cuadre Modelo.
     */
    public function actionListarCuadreModelo($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Cuadre Modelo');

        $anio         = date('Y');
        $empresaId    = Session::get('empresa')->COD_EMPR;
        $comboAnio    = $this->cm_combo_anio($empresaId);
        $comboPeriodo = $this->cm_combo_periodo($anio, $empresaId);

        return view('pages.cuadre_modelo.lista', [
            'idopcion'             => $idopcion,
            'combo_anio'           => $comboAnio,
            'combo_periodo'        => $comboPeriodo,
            'combo_asiento_modelo' => ['' => 'SELECCIONE OPCION'],
            'sel_periodo'          => '',
        ]);
    }

    /**
     * Retorna el combo de asientos modelo disponibles para el rango de periodos.
     */
    public function actionAjaxComboAsientoModelo(Request $request)
    {
        try {
            $anio            = (string) $request->input('anio', '');
            $periodoInicioId = (string) $request->input('periodo_inicio_id', '');
            $periodoFinId    = (string) $request->input('periodo_fin_id', '');
            $empresaId       = Session::get('empresa')->COD_EMPR;

            $periodoArray = $this->cm_obtener_periodos_rango($anio, $periodoInicioId, $periodoFinId, $empresaId);
            $modelos      = $this->cm_combo_asiento_modelo($periodoArray, $empresaId);

            return response()->json([
                'success' => true,
                'data'    => $modelos,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al cargar combo asiento modelo', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al cargar los asientos modelo.');
        }
    }

    /**
     * Validación masiva de descuadres de todos los asientos modelo del rango.
     */
    public function actionAjaxValidarCuadreModelo(Request $request)
    {
        $request->validate([
            'anio'              => 'required|string|max:4',
            'periodo_inicio_id' => 'required|string|max:30',
            'periodo_fin_id'    => 'required|string|max:30',
        ], [
            'anio.required'              => 'Seleccione un año.',
            'periodo_inicio_id.required' => 'Seleccione un periodo inicio.',
            'periodo_fin_id.required'    => 'Seleccione un periodo fin.',
        ]);

        try {
            set_time_limit(0);
            ini_set('memory_limit', '-1');

            $empresaId    = Session::get('empresa')->COD_EMPR;
            $periodoArray = $this->cm_obtener_periodos_rango(
                (string) $request->input('anio'),
                (string) $request->input('periodo_inicio_id'),
                (string) $request->input('periodo_fin_id'),
                $empresaId
            );
            $listadatos = $this->cm_validar_cuadre_modelo($periodoArray, $empresaId);

            return response()->json([
                'success' => true,
                'data'    => $listadatos,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al validar cuadre modelo', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al validar descuadres de modelos.');
        }
    }

    /**
     * Lista el cuadre consolidado por cuenta contable para el asiento modelo seleccionado.
     */
    public function actionAjaxListaCuadreModelo(Request $request)
    {
        $request->validate([
            'anio'              => 'required|string|max:4',
            'periodo_inicio_id' => 'required|string|max:30',
            'periodo_fin_id'    => 'required|string|max:30',
            'asiento_modelo_id' => 'required|string|max:40',
        ], [
            'anio.required'              => 'Seleccione un año.',
            'periodo_inicio_id.required' => 'Seleccione un periodo inicio.',
            'periodo_fin_id.required'    => 'Seleccione un periodo fin.',
            'asiento_modelo_id.required' => 'Seleccione un asiento modelo.',
        ]);

        try {
            set_time_limit(0);
            ini_set('memory_limit', '-1');

            $empresaId    = Session::get('empresa')->COD_EMPR;
            $periodoArray = $this->cm_obtener_periodos_rango(
                (string) $request->input('anio'),
                (string) $request->input('periodo_inicio_id'),
                (string) $request->input('periodo_fin_id'),
                $empresaId
            );
            $listadatos = $this->cm_listar_cuadre_modelo(
                $periodoArray,
                $empresaId,
                (string) $request->input('asiento_modelo_id')
            );

            return response()->json([
                'success' => true,
                'data'    => $listadatos,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en cuadre modelo', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al generar el cuadre modelo.');
        }
    }

    /**
     * Exporta consolidado o detalle por cuenta en JSON (para ExcelJS .xlsx) o .xls directo.
     */
    public function actionExportarCuadreModeloExcel(Request $request)
    {
        try {
            set_time_limit(0);
            ini_set('memory_limit', '-1');

            $anio            = (string) $request->input('anio', '');
            $periodoInicioId = (string) $request->input('periodo_inicio_id', '');
            $periodoFinId    = (string) $request->input('periodo_fin_id', '');
            $asientoModeloId = (string) $request->input('asiento_modelo_id', '');
            $nroCuenta       = $request->input('nro_cuenta');
            $empresaId       = Session::get('empresa')->COD_EMPR;

            $periodoArray = $this->cm_obtener_periodos_rango($anio, $periodoInicioId, $periodoFinId, $empresaId);

            if (!empty($nroCuenta)) {
                $listadatos = $this->cm_obtener_detalle_cuenta($periodoArray, $empresaId, $asientoModeloId, (string) $nroCuenta);
                $titulo     = 'Detalle_Cuadre_Modelo_' . $nroCuenta;
                $tipo       = 'detalle';
            } else {
                $listadatos = $this->cm_listar_cuadre_modelo($periodoArray, $empresaId, $asientoModeloId);
                $titulo     = 'Consolidado_Cuadre_Modelo';
                $tipo       = 'consolidado';
            }

            if ($request->ajax() || $request->input('formato') === 'json') {
                return response()->json([
                    'success' => true,
                    'titulo'  => $titulo,
                    'tipo'    => $tipo,
                    'data'    => $listadatos,
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            $html = view('pages.cuadre_modelo.excel', [
                'listadatos' => $listadatos,
                'titulo'     => $titulo,
                'es_detalle' => !empty($nroCuenta),
            ])->render();

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="' . $titulo . '.xls"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al exportar cuadre modelo', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            if ($request->ajax() || $request->input('formato') === 'json') {
                return $this->gn_error_respuesta($e, 'Error al exportar cuadre modelo.');
            }

            abort(500, 'Error al exportar cuadre modelo.');
        }
    }
}
