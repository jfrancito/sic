<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteComparativaNavaSicTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para el Reporte Comparativa Nava SIC Saldos.
 */
class ReporteComparativaNavaSicController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteComparativaNavaSicTraits;

    /**
     * Muestra la vista principal del Reporte Comparativa Nava SIC Saldos.
     */
    public function actionGestionReporte($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte Comparativa Nava SIC Saldos');

        return view('pages.reporte_comparativa_nava_sic.lista', [
            'idopcion'  => $idopcion,
            'fecha_fin' => date('Y-m-d'),
            'tc_venta'  => '0.00',
            'tc_compra' => '0.00',
        ]);
    }

    /**
     * Consulta los resultados de Comparativa Nava vs SIC y Detalle de Saldos en JSON.
     */
    public function actionAjaxBuscarReporte(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fecha_fin' => 'required|date',
            'tc_venta'  => 'required|numeric|min:0',
            'tc_compra' => 'required|numeric|min:0',
        ], [
            'fecha_fin.required' => 'Seleccione una fecha de corte.',
            'tc_venta.required'  => 'Ingrese el tipo de cambio venta.',
            'tc_compra.required' => 'Ingrese el tipo de cambio compra.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            $usuarioId = Session::get('usuario')->id ?? null;
            session_write_close();

            $fechaFin = (string) $request->input('fecha_fin');
            $tcVenta  = (float) $request->input('tc_venta');
            $tcCompra = (float) $request->input('tc_compra');

            $resultado = $this->cns_obtener_comparativa($fechaFin, $tcVenta, $tcCompra, $empresaId);

            return response()->json([
                'success' => true,
                'tabla1'  => $resultado['tabla1'],
                'tabla2'  => $resultado['tabla2'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al consultar reporte comparativa Nava SIC', [
                'empresa_id' => $empresaId ?? null,
                'usuario_id' => $usuarioId ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al consultar el reporte comparativo.');
        }
    }
}
