<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteContratoEstibaCanjeTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * ReporteContratoEstibaCanjeController
 * Opción: gestion-de-contrato-estiba-canje (migrada desde ReporteContratoEstibaCanjeController de meta).
 * SP: WEB.REPORTE_CONTRATOS_ESTIBAS_SIN_CANJE
 */
class ReporteContratoEstibaCanjeController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteContratoEstibaCanjeTraits;

    /** Pantalla principal del Reporte Contratos Estibas Sin Canje. */
    public function actionListarReporte(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte Contratos Estibas Sin Canje');

        return View::make('pages.contrato_estiba_canje.lista', [
            'fecha_inicio' => date('Y-m-d'),
            'fecha_fin'    => date('Y-m-d'),
            'idopcion'     => $idopcion,
        ]);
    }

    /** Consulta AJAX en JSON del reporte. */
    public function actionAjaxListarReporte(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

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

        $codEmpresa  = Session::get('empresa')->COD_EMPR;
        $fechaInicio = (string) $request->input('fecha_inicio');
        $fechaFin    = (string) $request->input('fecha_fin');

        try {
            $datos = $this->rce_obtener_reporte($codEmpresa, $fechaInicio, $fechaFin);

            return response()->json([
                'success' => true,
                'data'    => $datos,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Reporte Contrato Estiba Canje', [
                'empresa_id'   => $codEmpresa,
                'usuario_id'   => Session::get('usuario')->id ?? '',
                'fecha_inicio' => $fechaInicio,
                'fecha_fin'    => $fechaFin,
                'error'        => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al ejecutar el Reporte Contratos Estibas Sin Canje');
        }
    }

    /** Ruta equivalente de descarga Excel (devuelve JSON para generación .xlsx en cliente). */
    public function actionAjaxListarReporteExcel(Request $request)
    {
        return $this->actionAjaxListarReporte($request);
    }
}
