<?php

namespace App\Http\Controllers;

use App\Traits\CostoProduccionVs90Traits;
use App\Traits\GeneralesTraits;
use App\Traits\ProcesarKardex\EmpresaAutorizacionTrait;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * CostoProduccionVs90Controller
 * Opción: gestion-costo-produccion-vs-90 (migrada desde CostoProduccionVs90Controller de meta).
 */
class CostoProduccionVs90Controller extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use CostoProduccionVs90Traits;
    use EmpresaAutorizacionTrait;

    /** Pantalla principal de Costo Producción vs 90 (fechas por defecto: mes anterior). */
    public function actionListarCostoProduccionVs90(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Costo Producción vs 90');

        $fechainicio = date('Y-m-01', strtotime('first day of previous month'));
        $fechafin    = date('Y-m-t', strtotime('last day of previous month'));

        return View::make('pages.costo_produccion_vs_90.lista', [
            'fechainicio' => $fechainicio,
            'fechafin'    => $fechafin,
            'idopcion'    => $idopcion,
        ]);
    }

    /** Consulta AJAX JSON para poblar Tabulator y exportar ExcelJS. */
    public function actionAjaxBuscarCostoProduccionVs90(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para consultar este reporte.'], 403);
        }

        $request->validate([
            'fechainicio' => 'required|date_format:Y-m-d',
            'fechafin'    => 'required|date_format:Y-m-d|after_or_equal:fechainicio',
        ], [
            'fechainicio.required'    => 'Seleccione una fecha de inicio.',
            'fechafin.required'       => 'Seleccione una fecha fin.',
            'fechafin.after_or_equal' => 'La fecha fin no puede ser menor que la fecha inicio.',
        ]);

        $empresa     = Session::get('empresa');
        $empresaId   = $empresa->COD_EMPR;
        $fechainicio = (string) $request->input('fechainicio');
        $fechafin    = (string) $request->input('fechafin');

        try {
            $resultado = $this->cp90_obtener_reporte($empresaId, $fechainicio, $fechafin);

            return response()->json([
                'success' => true,
                'message' => 'Carga de datos exitosa.',
                'empresa' => $empresa->NOM_EMPR,
                'data'    => $resultado['filas'],
                'totales' => $resultado['totales'],
                'archivo' => 'COSTO_PRODUCCION_VS_90_' . $empresa->NOM_EMPR . '_' . $fechainicio . '_al_' . $fechafin,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Costo Producción vs 90 (AJAX)', [
                'empresa_id'  => $empresaId,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'fechainicio' => $fechainicio,
                'fechafin'    => $fechafin,
                'error'       => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar Costo Producción vs 90');
        }
    }

    /** Ruta de respaldo servidor (.xls con BOM UTF-8 — equivalente de ruta de meta). */
    public function actionDescargarCostoProduccionVs90Excel(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return redirect()->back()->with('errorurl', 'No tiene autorización para ver aquí');
        }

        $empresa     = Session::get('empresa');
        $empresaId   = $empresa->COD_EMPR;
        $fechainicio = (string) $request->input('fechainicio', date('Y-m-01', strtotime('first day of previous month')));
        $fechafin    = (string) $request->input('fechafin', date('Y-m-t', strtotime('last day of previous month')));

        try {
            $resultado = $this->cp90_obtener_reporte($empresaId, $fechainicio, $fechafin);
            $html      = View::make('pages.costo_produccion_vs_90.excel', [
                'filas'     => $resultado['filas'],
                'totales'   => $resultado['totales'],
                'titulo'    => $empresa->NOM_EMPR,
                'subtitulo' => "Del {$fechainicio} Al {$fechafin}",
            ])->render();

            $nombre = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', 'COSTO-PRODUCCION-VS-90-' . $empresa->NOM_EMPR) . '.xls';

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en descarga Excel Costo Producción vs 90', [
                'empresa_id'  => $empresaId,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'fechainicio' => $fechainicio,
                'fechafin'    => $fechafin,
                'error'       => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', $this->pk_mensaje_error_seguro($e, 'Error al descargar el Excel de Costo Producción vs 90.'));
        }
    }
}
