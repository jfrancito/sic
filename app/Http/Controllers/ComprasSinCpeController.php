<?php

namespace App\Http\Controllers;

use App\Traits\ComprasSinCpeTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * ComprasSinCpeController
 * Opción: gestion-de-compras-sin-cpe (migrada desde ComprasSinCpeController de meta).
 */
class ComprasSinCpeController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ComprasSinCpeTraits;

    /** Pantalla principal del Reporte de Compras Sin CPE. */
    public function actionListarComprasSinCpe(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte de Compras Sin CPE');

        return View::make('pages.compras_sin_cpe.lista', [
            'idopcion' => $idopcion,
        ]);
    }

    /** Consulta AJAX en JSON del reporte. */
    public function actionAjaxReporteComprasSinCpe(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para consultar este reporte.',
            ], 403, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }

        $codEmpresa = Session::get('empresa')->COD_EMPR;

        try {
            $datos = $this->csc_obtener_reporte($codEmpresa);

            return response()->json([
                'success' => true,
                'data'    => $datos,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en Reporte Compras Sin CPE', [
                'empresa_id' => $codEmpresa,
                'usuario_id' => Session::get('usuario')->id ?? '',
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al ejecutar el Reporte de Compras Sin CPE');
        }
    }

    /** Ruta equivalente de descarga Excel (devuelve JSON para generación .xlsx en cliente). */
    public function actionDescargarExcelComprasSinCpe(Request $request)
    {
        return $this->actionAjaxReporteComprasSinCpe($request);
    }
}
