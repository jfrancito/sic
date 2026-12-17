<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteOrdenVentaTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * ReporteOrdenVentaController
 * Opción: gestion-reporte-orden-ventas (migrada desde ReporteOVController de meta).
 * SP: WEB.REPORTE_DIV_CON_SIN_CPE (PA, PB, R)
 */
class ReporteOrdenVentaController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteOrdenVentaTraits;

    /** Pantalla principal del Reporte Orden de Venta (inicia vacía igual que en meta). */
    public function actionListarOrdenVentas(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte Orden de Venta');

        return View::make('pages.reporte_orden_ventas.lista', [
            'fecha_inicio' => date('Y-m-d'),
            'fecha_fin'    => date('Y-m-d'),
            'idopcion'     => $idopcion,
        ]);
    }

    /** Consulta AJAX en JSON de las 3 pestañas (PA, PB y R). */
    public function actionAjaxListarOrdenVentas(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para consultar este reporte.'], 403);
        }

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ], [
            'fecha_inicio.required'    => 'Seleccione una fecha de inicio.',
            'fecha_fin.required'       => 'Seleccione una fecha fin.',
            'fecha_fin.after_or_equal' => 'La fecha fin no puede ser menor que la fecha de inicio.',
        ]);

        $codEmpresa  = Session::get('empresa')->COD_EMPR;
        $fechaInicio = (string) $request->input('fecha_inicio');
        $fechaFin    = (string) $request->input('fecha_fin');

        try {
            $pa = $this->rov_obtener_tabla($fechaInicio, $fechaFin, $codEmpresa, 'PA');
            $pb = $this->rov_obtener_tabla($fechaInicio, $fechaFin, $codEmpresa, 'PB');
            $r  = $this->rov_obtener_tabla($fechaInicio, $fechaFin, $codEmpresa, 'R');

            return response()->json([
                'success'            => true,
                'listadivsinconcpe'  => $pa,
                'listadivsinconcpea' => $pb,
                'listadivcontraos'   => $r,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Reporte Orden de Venta', [
                'empresa_id'   => $codEmpresa,
                'usuario_id'   => Session::get('usuario')->id ?? '',
                'fecha_inicio' => $fechaInicio,
                'fecha_fin'    => $fechaFin,
                'error'        => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al ejecutar el Reporte Orden de Venta');
        }
    }

    /** Ruta de respaldo servidor para descarga Excel (equivalente de ruta de meta con BOM UTF-8). */
    public function actionAjaxListarOrdenVentasExcel(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return redirect()->back()->with('errorurl', 'No tiene autorización para ver aquí');
        }

        $codEmpresa  = Session::get('empresa')->COD_EMPR;
        $fechaInicio = (string) ($request->input('startDate') ?: $request->input('fecha_inicio', date('Y-m-d')));
        $fechaFin    = (string) ($request->input('endDate') ?: $request->input('fecha_fin', date('Y-m-d')));

        try {
            $pa   = $this->rov_obtener_tabla($fechaInicio, $fechaFin, $codEmpresa, 'PA');
            $pb   = $this->rov_obtener_tabla($fechaInicio, $fechaFin, $codEmpresa, 'PB');
            $r    = $this->rov_obtener_tabla($fechaInicio, $fechaFin, $codEmpresa, 'R');
            $html = View::make('pages.reporte_orden_ventas.excel', [
                'listadivsinconcpe'  => $pa,
                'listadivsinconcpea' => $pb,
                'listadivcontraos'   => $r,
            ])->render();

            $nombre = 'ReporteOrdenVenta_' . str_replace('-', '', $fechaInicio) . '_' . str_replace('-', '', $fechaFin) . '.xls';

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error exportando Excel Orden de Venta', [
                'empresa_id' => $codEmpresa,
                'error'      => $e->getMessage(),
            ]);
            return redirect()->back()->with('errorurl', 'Error al generar Excel: ' . $e->getMessage());
        }
    }
}
