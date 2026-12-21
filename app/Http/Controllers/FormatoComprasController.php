<?php

namespace App\Http\Controllers;

use App\Traits\FormatoComprasTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * FormatoComprasController
 * Opción: gestion-asiento-formato-compras (migrada desde FormatoComprasController de meta).
 * SP: WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS
 */
class FormatoComprasController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use FormatoComprasTraits;

    /** Pantalla principal de Registro Compras (inicia vacía igual que en meta). */
    public function actionListarAsientoFormatoCompras(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Registro Compras');

        return View::make('pages.formato_compras.lista', [
            'fecha_inicio' => date('Y-m-d'),
            'fecha_fin'    => date('Y-m-d'),
            'idopcion'     => $idopcion,
        ]);
    }

    /** Consulta AJAX en JSON del formato de asientos de compras (Compras Emitidas). */
    public function actionAjaxListarAsientoFormatoCompras(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para consultar este reporte.',
            ], 403);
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
            $listaEmitidas = $this->fc_obtener_tabla_formato_compras($fechaInicio, $fechaFin, $codEmpresa, 'E');

            return response()->json([
                'success' => true,
                'data'    => $listaEmitidas,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Formato Compras', [
                'empresa_id'   => $codEmpresa,
                'usuario_id'   => Session::get('usuario')->id ?? '',
                'fecha_inicio' => $fechaInicio,
                'fecha_fin'    => $fechaFin,
                'error'        => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar el Registro de Compras');
        }
    }

    /** Ruta de respaldo servidor para descarga Excel (equivalente de meta con BOM UTF-8). */
    public function actionAjaxListarAsientoFormatoComprasExcel(Request $request)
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
            $listaEmitidas = $this->fc_obtener_tabla_formato_compras($fechaInicio, $fechaFin, $codEmpresa, 'E');

            $html = View::make('pages.formato_compras.excel', [
                'listaasientoscompras' => $listaEmitidas,
            ])->render();

            $nombre = 'FormatoAsientosCompras_' . str_replace('-', '', $fechaInicio) . '_' . str_replace('-', '', $fechaFin) . '.xls';

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error exportando Excel Formato Compras', [
                'empresa_id' => $codEmpresa,
                'usuario_id' => Session::get('usuario')->id ?? '',
                'error'      => $e->getMessage(),
            ]);

            return redirect()->back()->with('errorurl', 'Error al generar Excel: ' . $e->getMessage());
        }
    }
}
