<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReportePedidosVentasTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para el Reporte de Pedidos - Ventas (Pedido -> OV -> OS).
 */
class ReportePedidosVentasController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReportePedidosVentasTraits;

    /**
     * Muestra la vista principal del Reporte Pedidos - Ventas.
     */
    public function actionReportePedidosVentas($idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Reporte Pedidos - Ventas');

        $codEmpr       = Session::get('empresa')->COD_EMPR ?? '';
        $comboEmpresas = $this->rpv_combo_empresas();

        return view('pages.reporte_pedidos_ventas.lista', [
            'idopcion'      => $idopcion,
            'fecha_inicio'  => date('Y-m-d'),
            'fecha_fin'     => date('Y-m-d'),
            'sel_cod_empr'  => $codEmpr,
            'combo_empresa' => $comboEmpresas,
        ]);
    }

    /**
     * Consulta los registros de Pedidos - Ventas vía AJAX y devuelve JSON para Tabulator.
     */
    public function actionAjaxBuscarPedidosVentas(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
            'cod_empr'     => 'nullable|string|max:20',
        ], [
            'fecha_inicio.required'    => 'Seleccione una fecha de inicio.',
            'fecha_fin.required'       => 'Seleccione una fecha fin.',
            'fecha_fin.after_or_equal' => 'La fecha fin debe ser mayor o igual a la fecha de inicio.',
        ]);

        try {
            $usuarioId = Session::get('usuario')->id ?? null;
            session_write_close();

            $codEmpr     = trim((string) $request->input('cod_empr', ''));
            $fechaInicio = (string) $request->input('fecha_inicio', date('Y-m-d'));
            $fechaFin    = (string) $request->input('fecha_fin', date('Y-m-d'));

            $lista = $this->rpv_consultar_pedidos_ventas($codEmpr, $fechaInicio, $fechaFin);

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en Reporte Pedidos - Ventas', [
                'usuario_id' => $usuarioId ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al consultar el reporte de Pedidos - Ventas.');
        }
    }
}
