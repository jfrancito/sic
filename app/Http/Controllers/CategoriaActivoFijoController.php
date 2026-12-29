<?php

namespace App\Http\Controllers;

use App\Models\CategoriaActivoFijo;
use App\Traits\CategoriaActivoFijoTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * CategoriaActivoFijoController
 * Opción: porcentaje-depreciacion (migrada desde CategoriaActivoFijoController de meta).
 * Tabla: WEB.categoriaactivofijo
 */
class CategoriaActivoFijoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use CategoriaActivoFijoTraits;

    /** Pantalla principal de Configuración de Porcentaje de Depreciación. */
    public function actionListarPorcentajeDepreciacion(string $idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Configuración de Porcentaje de Depreciación');

        $empresaId      = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $listacategoria = $this->caf_listar_categorias();
        $comboCuentas   = $this->caf_combo_cuentas($empresaId, (int) Carbon::now()->year);

        return View::make('pages.categoria_activo_fijo.lista', [
            'idopcion'       => $idopcion,
            'listacategoria' => $listacategoria,
            'combo_cuentas'  => $comboCuentas,
        ]);
    }

    /** Recarga AJAX JSON de la tabla de categorías de activo fijo. */
    public function actionAjaxListarPorcentajeDepreciacion(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver aquí.'], 403);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->caf_listar_categorias(),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Guarda la tasa de depreciación y cuentas contables en WEB.categoriaactivofijo. */
    public function actionAjaxGuardarPorcentajeDepreciacion(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para modificar aquí.'], 403);
        }

        $request->validate([
            'data_depreciacion'                     => 'required|array|min:1',
            'data_depreciacion.*.id'                => 'required|string|max:50',
            'data_depreciacion.*.tasa_depreciacion' => 'required|numeric|min:0|max:100',
            'data_depreciacion.*.cuenta_activo'     => 'nullable|string|max:30',
            'data_depreciacion.*.cuenta_haber'      => 'nullable|string|max:30',
            'data_depreciacion.*.cuenta_debe_admi'  => 'nullable|string|max:30',
            'data_depreciacion.*.cuenta_debe_vtas'  => 'nullable|string|max:30',
            'data_depreciacion.*.cuenta_debe_prod'  => 'nullable|string|max:30',
        ], [
            'data_depreciacion.required'                    => 'No se enviaron cambios para guardar.',
            'data_depreciacion.*.tasa_depreciacion.numeric' => 'La tasa de depreciación debe ser numérica.',
            'data_depreciacion.*.tasa_depreciacion.min'     => 'La tasa de depreciación no puede ser menor a 0%.',
            'data_depreciacion.*.tasa_depreciacion.max'     => 'La tasa de depreciación no puede superar el 100%.',
        ]);

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $usuarioId = trim((string) (Session::get('usuario')->id ?? ''));
        $items     = $request->input('data_depreciacion', []);

        try {
            DB::beginTransaction();

            foreach ($items as $item) {
                $id   = trim((string) $item['id']);
                $tasa = (float) str_replace(',', '', (string) $item['tasa_depreciacion']);

                CategoriaActivoFijo::where('id', '=', $id)->update([
                    'tasa_depreciacion' => $tasa,
                    'cuenta_activo'     => trim((string) ($item['cuenta_activo'] ?? '')),
                    'cuenta_haber'      => trim((string) ($item['cuenta_haber'] ?? '')),
                    'cuenta_debe_admi'  => trim((string) ($item['cuenta_debe_admi'] ?? '')),
                    'cuenta_debe_vtas'  => trim((string) ($item['cuenta_debe_vtas'] ?? '')),
                    'cuenta_debe_prod'  => trim((string) ($item['cuenta_debe_prod'] ?? '')),
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Porcentajes de depreciación y cuentas actualizados correctamente.',
                'data'    => $this->caf_listar_categorias(),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error guardando Porcentaje Depreciación', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al guardar los porcentajes de depreciación');
        }
    }

    /** Exportación servidor (.xls con BOM UTF-8; la UI principal usa Tabulator + ExcelJS .xlsx). */
    public function actionDescargarExcelPorcentajeDepreciacion(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $listacategoria = $this->caf_listar_categorias();
        $empresa        = Session::get('empresa')->NOM_EMPR ?? 'EMPRESA';

        $html = View::make('pages.categoria_activo_fijo.excel', [
            'listacategoria' => $listacategoria,
            'empresa'        => $empresa,
        ])->render();

        $archivo = 'Porcentajes_Depreciacion_Activo_Fijo_' . date('Ymd_His') . '.xls';

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $archivo . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
