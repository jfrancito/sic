<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteCuadrillaJaladaMotosTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * ReporteCuadrillaJaladaMotosController
 * Opción: gestion-de-le-cuadrilla-jalada-motos (migrada desde proyecto meta).
 * SP: WEB.REPORTE_CUADRILLA_JALADA_MOTOS
 */
class ReporteCuadrillaJaladaMotosController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteCuadrillaJaladaMotosTraits;

    /** Pantalla principal del reporte. */
    public function actionListarReporte(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte Cuadrilla Jalada Motos');

        $fechaInicio = date('Y-m-d');
        $fechaFin    = date('Y-m-d');
        $codEmpresa  = Session::get('empresa')->COD_EMPR;

        $listaReporte = [];
        try {
            $listaReporte = $this->cjm_ejecutar_reporte($codEmpresa, $fechaInicio, $fechaFin);
        } catch (\Throwable $e) {
            Log::error('Error inicial en Reporte Cuadrilla Jalada Motos', [
                'empresa_id' => $codEmpresa,
                'error'      => $e->getMessage(),
            ]);
        }

        return View::make('pages.cuadrilla_jalada_motos.lista', [
            'fecha_inicio'  => $fechaInicio,
            'fecha_fin'     => $fechaFin,
            'idopcion'      => $idopcion,
            'lista_reporte' => $listaReporte,
        ]);
    }

    /** Consulta AJAX en JSON para recargar Tabulator por rango de fechas. */
    public function actionAjaxListarReporte(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para consultar este reporte.'], 403);
        }

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ], [
            'fecha_inicio.required'    => 'La fecha de inicio es obligatoria.',
            'fecha_fin.required'       => 'La fecha fin es obligatoria.',
            'fecha_fin.after_or_equal' => 'La fecha fin no puede ser menor que la fecha de inicio.',
        ]);

        $codEmpresa  = Session::get('empresa')->COD_EMPR;
        $fechaInicio = (string) $request->input('fecha_inicio');
        $fechaFin    = (string) $request->input('fecha_fin');

        try {
            $lista = $this->cjm_ejecutar_reporte($codEmpresa, $fechaInicio, $fechaFin);

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Reporte Cuadrilla Jalada Motos', [
                'empresa_id'   => $codEmpresa,
                'usuario_id'   => Session::get('usuario')->id ?? '',
                'fecha_inicio' => $fechaInicio,
                'fecha_fin'    => $fechaFin,
                'error'        => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al ejecutar el reporte de Cuadrilla Jalada Motos');
        }
    }

    /** Respaldo servidor de descarga Excel (equivalente de ruta de meta con BOM UTF-8). */
    public function actionAjaxListarReporteExcel(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return redirect()->back()->with('errorurl', 'No tiene autorización para ver aquí');
        }

        $codEmpresa  = Session::get('empresa')->COD_EMPR;
        $fechaInicio = (string) $request->input('fecha_inicio', date('Y-m-d'));
        $fechaFin    = (string) $request->input('fecha_fin', date('Y-m-d'));

        try {
            $lista  = $this->cjm_ejecutar_reporte($codEmpresa, $fechaInicio, $fechaFin);
            $nombre = 'Reporte_Cuadrilla_Jalada_Motos_' . date('Ymd_His') . '.xls';
            $html   = View::make('pages.cuadrilla_jalada_motos.excel', [
                'lista_reporte' => $lista,
            ])->render();

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error exportando Excel Cuadrilla Jalada Motos', [
                'empresa_id' => $codEmpresa,
                'error'      => $e->getMessage(),
            ]);
            return redirect()->back()->with('errorurl', 'Error al generar Excel: ' . $e->getMessage());
        }
    }
}
