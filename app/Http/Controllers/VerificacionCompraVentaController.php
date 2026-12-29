<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use App\Traits\VerificacionCompraVentaTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * VerificacionCompraVentaController
 * Opción: gestion-de-verificacion-compra-venta (migrada desde VerificacionCompraVentaController de meta).
 */
class VerificacionCompraVentaController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use VerificacionCompraVentaTraits;

    /** Pantalla principal del Reporte de Verificación Compra Venta. */
    public function actionListarVerificacion(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte de Verificación Compra Venta');

        return View::make('pages.verificacion_compra_venta.lista', [
            'fecha_inicio' => date('Y-m-01'),
            'fecha_fin'    => date('Y-m-d'),
            'idopcion'     => $idopcion,
        ]);
    }

    /** Consulta AJAX en JSON del reporte. */
    public function actionAjaxReporteVerificacion(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para consultar este reporte.',
            ], 403, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ], [
            'fecha_inicio.required'    => 'Seleccione una fecha de inicio.',
            'fecha_fin.required'       => 'Seleccione una fecha fin.',
            'fecha_fin.after_or_equal' => 'La fecha fin no puede ser menor que la fecha de inicio.',
        ]);

        $fechaInicio = (string) $request->input('fecha_inicio');
        $fechaFin    = (string) $request->input('fecha_fin');

        try {
            $datos = $this->vcv_obtener_reporte($fechaInicio, $fechaFin);

            return response()->json([
                'success' => true,
                'data'    => $datos,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Reporte Verificación Compra Venta', [
                'empresa_id'   => Session::get('empresa')->COD_EMPR ?? '',
                'usuario_id'   => Session::get('usuario')->id ?? '',
                'fecha_inicio' => $fechaInicio,
                'fecha_fin'    => $fechaFin,
                'error'        => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al ejecutar el Reporte de Verificación Compra Venta');
        }
    }

    /** Ruta equivalente de descarga Excel (devuelve JSON para generación .xlsx en cliente). */
    public function actionDescargarExcelVerificacion(Request $request)
    {
        return $this->actionAjaxReporteVerificacion($request);
    }
}
