<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteIntegridadVentasTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class ReporteIntegridadVentasController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteIntegridadVentasTraits;

    public function actionListarReporteIntegridadVenta($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte Integridad Venta');

        $hoy = date('Y-m-d');

        return view('pages.reporte_integridad_ventas.lista', [
            'idopcion'     => $idopcion,
            'fecha_inicio' => $hoy,
            'fecha_fin'    => $hoy,
        ]);
    }

    public function actionAjaxListarReporteIntegridadVenta(Request $request)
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

            $lista = $this->riv_obtener_integridad_ventas(
                (string) $request->input('fecha_inicio'),
                (string) $request->input('fecha_fin'),
                $empresaId
            );

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxListarReporteIntegridadVenta', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar integridad de ventas.');
        }
    }

    public function actionAjaxListarReporteIntegridadVentaExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'startDate' => 'required|date',
            'endDate'   => 'required|date',
        ], [
            'startDate.required' => 'El campo Fecha Inicio es obligatorio.',
            'endDate.required'   => 'El campo Fecha Fin es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        Session::save();

        $lista = $this->riv_obtener_integridad_ventas(
            (string) $request->input('startDate'),
            (string) $request->input('endDate'),
            $empresaId
        );

        $archivoTemp = 'ReporteIntegridadVenta_' . date('Ymd_His') . '.xlsx';
        $path = storage_path('reportesintegridad/ventas/' . $archivoTemp);
        $this->riv_escribir_xlsx($lista, $path);

        return response()->download($path, 'ReporteIntegridadVenta.xlsx')->deleteFileAfterSend(true);
    }
}
