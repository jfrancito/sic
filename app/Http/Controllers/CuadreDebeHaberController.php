<?php

namespace App\Http\Controllers;

use App\Traits\CuadreDebeHaberTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para Cuadre Debe Haber.
 */
class CuadreDebeHaberController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use CuadreDebeHaberTraits;

    /**
     * Muestra la vista principal de Cuadre Debe Haber.
     */
    public function actionListarCuadreDebeHaber($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Cuadre Debe Haber');

        $anio         = date('Y');
        $empresaId    = Session::get('empresa')->COD_EMPR;
        $comboAnio    = $this->cdh_combo_anio($empresaId);
        $comboPeriodo = $this->cdh_combo_periodo($anio, $empresaId);

        return view('pages.cuadre_debe_haber.lista', [
            'idopcion'      => $idopcion,
            'combo_anio'    => $comboAnio,
            'combo_periodo' => $comboPeriodo,
            'sel_periodo'   => '',
        ]);
    }

    /**
     * Retorna el cuadre Debe/Haber y conteos globales en JSON para Tabulator.
     */
    public function actionAjaxListaCuadreDebeHaber(Request $request)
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

            $empresaId = Session::get('empresa')->COD_EMPR;
            $resultado = $this->cdh_listar_cuadre(
                (string) $request->input('anio'),
                (string) $request->input('periodo_inicio_id'),
                (string) $request->input('periodo_fin_id'),
                $empresaId
            );

            return response()->json([
                'success' => true,
                'data'    => $resultado['data'],
                'resumen' => $resultado['resumen'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en cuadre debe haber', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al generar el cuadre Debe Haber.');
        }
    }

    /**
     * Retorna cabecera y movimientos de un asiento para el modal de detalle.
     */
    public function actionAjaxDetalleMovimientosDH(Request $request)
    {
        $request->validate([
            'cod_asiento' => 'required|string|max:40',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            $detalle   = $this->cdh_detalle_movimientos((string) $request->input('cod_asiento'), $empresaId);

            if ($detalle === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró el asiento solicitado para la empresa actual.',
                ], 404);
            }

            return response()->json([
                'success'     => true,
                'asiento'     => $detalle['asiento'],
                'movimientos' => $detalle['movimientos'],
                'resumen'     => $detalle['resumen'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error detalle movimientos DH', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al cargar el detalle de movimientos.');
        }
    }
}
