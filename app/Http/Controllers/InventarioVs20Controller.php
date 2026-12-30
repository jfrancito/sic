<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\InventarioVs20Traits;
use App\Traits\ProcesarKardex\EmpresaAutorizacionTrait;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * InventarioVs20Controller
 * Opción: gestion-inventario-vs-20 (migrada desde InventarioVs20Controller de meta).
 */
class InventarioVs20Controller extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use InventarioVs20Traits;
    use EmpresaAutorizacionTrait;

    /** Pantalla principal de Inventario vs 20 (por defecto: mes anterior). */
    public function actionGestionInventarioVs20(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Inventario vs 20');

        $fechainicio = date('Y-m-01', strtotime('first day of previous month'));
        $fechafin    = date('Y-m-t', strtotime('last day of previous month'));

        return View::make('pages.inventario_vs_20.lista', [
            'fechainicio' => $fechainicio,
            'fechafin'    => $fechafin,
            'idopcion'    => $idopcion,
        ]);
    }

    /** Consulta AJAX JSON del cuadro comparativo principal (16 columnas exactas de meta). */
    public function actionAjaxBuscarInventarioVs20(Request $request)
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
        $empresaId   = (string) $empresa->COD_EMPR;
        $fechainicio = (string) $request->input('fechainicio');
        $fechafin    = (string) $request->input('fechafin');

        try {
            $comparativa = $this->iv20_obtener_comparativa($empresaId, $fechainicio, $fechafin);

            return response()->json([
                'success'     => true,
                'message'     => 'Carga de datos exitosa.',
                'empresa'     => (string) $empresa->NOM_EMPR,
                'fechainicio' => $fechainicio,
                'fechafin'    => $fechafin,
                'data'        => $comparativa,
                'archivo'     => 'INVENTARIO_VS_20_' . $empresa->NOM_EMPR . '_' . $fechafin,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Inventario vs 20 (AJAX)', [
                'empresa_id'  => $empresaId,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'fechainicio' => $fechainicio,
                'fechafin'    => $fechafin,
                'error'       => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar Inventario vs 20');
        }
    }

    /** Ruta de respaldo servidor (.xls con BOM UTF-8 — equivalente de ruta de meta). */
    public function actionDescargarInventarioVs20Excel(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return redirect()->back()->with('errorurl', 'No tiene autorización para ver aquí');
        }

        $empresa     = Session::get('empresa');
        $empresaId   = (string) $empresa->COD_EMPR;
        $fechainicio = (string) $request->input('fechainicio', date('Y-m-01', strtotime('first day of previous month')));
        $fechafin    = (string) $request->input('fechafin', date('Y-m-t', strtotime('last day of previous month')));

        try {
            $comparativa = $this->iv20_obtener_comparativa($empresaId, $fechainicio, $fechafin);
            $html        = View::make('pages.inventario_vs_20.excel', [
                'comparativa' => $comparativa,
                'fechainicio' => $fechainicio,
                'fechafin'    => $fechafin,
                'empresa'     => (string) $empresa->NOM_EMPR,
            ])->render();

            $nombre = preg_replace(
                '/[^A-Za-z0-9_\-\.]/',
                '_',
                'INVENTARIO_VS_20_' . $empresa->NOM_EMPR . '_' . $fechafin
            ) . '.xls';

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en descarga Excel Inventario vs 20', [
                'empresa_id'  => $empresaId,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'fechainicio' => $fechainicio,
                'fechafin'    => $fechafin,
                'error'       => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', $this->pk_mensaje_error_seguro($e, 'Error al descargar el Excel de Inventario vs 20.'));
        }
    }

    /** Modal 1: Conciliación comparativa de compras por cuenta (JSON). */
    public function actionAjaxVerComprasCuenta(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver este detalle.'], 403);
        }

        $request->validate([
            'cuenta'      => 'required|string|max:20',
            'fechainicio' => 'required|date_format:Y-m-d',
            'fechafin'    => 'required|date_format:Y-m-d|after_or_equal:fechainicio',
        ]);

        $empresa     = Session::get('empresa');
        $empresaId   = (string) $empresa->COD_EMPR;
        $cuenta      = trim((string) $request->input('cuenta'));
        $fechainicio = (string) $request->input('fechainicio');
        $fechafin    = (string) $request->input('fechafin');

        try {
            $data = $this->iv20_detalle_compras($cuenta, $fechainicio, $fechafin, $empresaId, (string) $empresa->NOM_EMPR);

            return response()->json([
                'success' => true,
                'message' => 'Comparativa de compras generada exitosamente.',
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en modal Compras Inventario vs 20', [
                'empresa_id' => $empresaId,
                'cuenta'     => $cuenta,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar el detalle de compras');
        }
    }

    /** Modal 2: Salidas por ventas y consumos por cuenta (JSON). */
    public function actionAjaxVerVentasCuenta(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver este detalle.'], 403);
        }

        $request->validate([
            'cuenta'      => 'required|string|max:20',
            'fechainicio' => 'required|date_format:Y-m-d',
            'fechafin'    => 'required|date_format:Y-m-d|after_or_equal:fechainicio',
        ]);

        $empresa     = Session::get('empresa');
        $empresaId   = (string) $empresa->COD_EMPR;
        $cuenta      = trim((string) $request->input('cuenta'));
        $fechainicio = (string) $request->input('fechainicio');
        $fechafin    = (string) $request->input('fechafin');

        try {
            $data = $this->iv20_detalle_ventas($cuenta, $fechainicio, $fechafin, $empresaId, (string) $empresa->NOM_EMPR);

            return response()->json([
                'success' => true,
                'message' => 'Detalle de salidas por venta generado exitosamente.',
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en modal Ventas Inventario vs 20', [
                'empresa_id' => $empresaId,
                'cuenta'     => $cuenta,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar el detalle de ventas y consumos');
        }
    }

    /** Modal 3: Ingresos internos por cuenta (JSON). */
    public function actionAjaxVerIngresosInternosCuenta(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver este detalle.'], 403);
        }

        $request->validate([
            'cuenta'      => 'required|string|max:20',
            'fechainicio' => 'required|date_format:Y-m-d',
            'fechafin'    => 'required|date_format:Y-m-d|after_or_equal:fechainicio',
        ]);

        $empresa     = Session::get('empresa');
        $empresaId   = (string) $empresa->COD_EMPR;
        $cuenta      = trim((string) $request->input('cuenta'));
        $fechainicio = (string) $request->input('fechainicio');
        $fechafin    = (string) $request->input('fechafin');

        try {
            $data = $this->iv20_detalle_ingresos_internos($cuenta, $fechainicio, $fechafin, $empresaId, (string) $empresa->NOM_EMPR);

            return response()->json([
                'success' => true,
                'message' => 'Detalle de ingresos internos generado exitosamente.',
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en modal Ingresos Internos Inventario vs 20', [
                'empresa_id' => $empresaId,
                'cuenta'     => $cuenta,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar el detalle de ingresos internos');
        }
    }

    /** Modal 4: Salidas internas por cuenta (JSON). */
    public function actionAjaxVerSalidasInternasCuenta(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver este detalle.'], 403);
        }

        $request->validate([
            'cuenta'      => 'required|string|max:20',
            'fechainicio' => 'required|date_format:Y-m-d',
            'fechafin'    => 'required|date_format:Y-m-d|after_or_equal:fechainicio',
        ]);

        $empresa     = Session::get('empresa');
        $empresaId   = (string) $empresa->COD_EMPR;
        $cuenta      = trim((string) $request->input('cuenta'));
        $fechainicio = (string) $request->input('fechainicio');
        $fechafin    = (string) $request->input('fechafin');

        try {
            $data = $this->iv20_detalle_salidas_internas($cuenta, $fechainicio, $fechafin, $empresaId, (string) $empresa->NOM_EMPR);

            return response()->json([
                'success' => true,
                'message' => 'Detalle de salidas internas generado exitosamente.',
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en modal Salidas Internas Inventario vs 20', [
                'empresa_id' => $empresaId,
                'cuenta'     => $cuenta,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar el detalle de salidas internas');
        }
    }

    /** Modal 5: Salidas contables (Haber: Kx vs Otros) por cuenta (JSON). */
    public function actionAjaxVerSalidasContablesCuenta(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver este detalle.'], 403);
        }

        $request->validate([
            'cuenta'      => 'required|string|max:20',
            'tipo_salida' => 'nullable|in:kx,otros,todos',
            'fechainicio' => 'required|date_format:Y-m-d',
            'fechafin'    => 'required|date_format:Y-m-d|after_or_equal:fechainicio',
        ]);

        $empresa     = Session::get('empresa');
        $empresaId   = (string) $empresa->COD_EMPR;
        $cuenta      = trim((string) $request->input('cuenta'));
        $tipoSalida  = (string) $request->input('tipo_salida', 'todos');
        $fechainicio = (string) $request->input('fechainicio');
        $fechafin    = (string) $request->input('fechafin');

        try {
            $data = $this->iv20_detalle_salidas_contables($cuenta, $tipoSalida, $fechainicio, $fechafin, $empresaId, (string) $empresa->NOM_EMPR);

            return response()->json([
                'success' => true,
                'message' => 'Detalle de salidas contables generado exitosamente.',
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en modal Salidas Contables Inventario vs 20', [
                'empresa_id'  => $empresaId,
                'cuenta'      => $cuenta,
                'tipo_salida' => $tipoSalida,
                'error'       => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar el detalle de salidas contables');
        }
    }
}
