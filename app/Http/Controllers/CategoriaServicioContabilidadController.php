<?php

namespace App\Http\Controllers;

use App\Models\CategoriaServicioContabilidad;
use App\Traits\CategoriaServicioContabilidadTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * CategoriaServicioContabilidadController
 * Opción: gestion-categoria-servicio-contabilidad (migrada desde ConfiguracionServicioContabilidadController de meta).
 * Tabla: WEB.CATEGORIA_SERVICIO_CONTABILIDAD
 */
class CategoriaServicioContabilidadController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use CategoriaServicioContabilidadTraits;

    /** Pantalla principal de Categoría Servicio Contabilidad. */
    public function actionListarCategoriaServicioContabilidad(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Categoría Servicio Contabilidad');

        return View::make('pages.categoria_servicio_contabilidad.lista', [
            'idopcion'       => $idopcion,
            'listacategoria' => $this->csc_listar_categorias(),
        ]);
    }

    /** Listado JSON para recargar Tabulator por AJAX. */
    public function actionAjaxListarCategoriaServicioContabilidad(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver aquí.'], 403);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->csc_listar_categorias(),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Contenido HTML del modal para registrar (indicador=1) o modificar (indicador=2). */
    public function actionAjaxListarDetalleCategoriaServicioContabilidad(Request $request)
    {
        $idopcion    = (string) $request->input('idopcion', '');
        $categoriaId = trim((string) $request->input('data_categoria_id', ''));
        $indRegistro = (int) $request->input('indicador', 1) === 2 ? 2 : 1;

        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $categoria = null;
        if ($indRegistro === 2 && $categoriaId !== '') {
            $categoria = $this->csc_obtener_categoria($categoriaId);
            if (!$categoria) {
                return response()->json(['success' => false, 'message' => 'La categoría no existe.'], 404);
            }
            if ((int) $categoria->COD_ESTADO === 0) {
                return response()->json(['success' => false, 'message' => 'Los registros desactivados ya no pueden ser modificados.'], 422);
            }
        }

        return View::make('pages.categoria_servicio_contabilidad.partials.modal', [
            'idopcion'          => $idopcion,
            'categoriaservicio' => $categoria,
            'ind_registro'      => $indRegistro,
            'combo_estado'      => ['1' => 'ACTIVADO', '0' => 'DESACTIVADO'],
        ]);
    }

    /** Guarda (alta indicador=1 / modificación indicador=2 / baja indicador=3) una Categoría de Servicio. */
    public function actionAjaxGuardarCategoriaServicioContabilidad(Request $request)
    {
        $idopcion    = (string) $request->input('idopcion', '');
        $indRegistro = (int) $request->input('indicador', 1);
        $permiso     = $indRegistro === 1 ? 'anadir' : 'modificar';

        if ($this->user_url($idopcion, $permiso) !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para realizar esta acción.'], 403);
        }

        $request->validate([
            'nombre_categoria' => 'required|string|max:250',
            'estado_categoria' => 'required|in:0,1',
        ], [
            'nombre_categoria.required' => 'Ingrese el nombre de la categoría.',
            'estado_categoria.required' => 'Seleccione el estado de la categoría.',
        ]);

        $categoriaId     = trim((string) $request->input('data_categoria_id', ''));
        $nombreCategoria = trim((string) $request->input('nombre_categoria'));
        $codEstado       = (int) $request->input('estado_categoria', 1);
        $usuarioId       = Session::get('usuario')->id;
        $empresaId       = Session::get('empresa')->COD_EMPR ?? '';
        $ahora           = Carbon::now()->format('Ymd H:i:s');

        DB::beginTransaction();
        try {
            if ($indRegistro === 1) {
                $duplicado = CategoriaServicioContabilidad::where('NOM_CATEGORIA', '=', $nombreCategoria)
                    ->where('COD_ESTADO', '=', 1)
                    ->exists();
                if ($duplicado) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Ya existe una categoría activa con el nombre "' . $nombreCategoria . '".',
                    ], 422);
                }

                $categoria = new CategoriaServicioContabilidad();
                $categoria->COD_CAT_SERV_CONT    = $this->gn_crear_id_maestra('WEB.CATEGORIA_SERVICIO_CONTABILIDAD', 'COD_CAT_SERV_CONT');
                $categoria->NOM_CATEGORIA        = $nombreCategoria;
                $categoria->COD_USUARIO_CREA_AUD = $usuarioId;
                $categoria->FEC_USUARIO_CREA_AUD = $ahora;
                $categoria->COD_ESTADO           = $codEstado;
                $categoria->save();
            } else {
                $categoria = $this->csc_obtener_categoria($categoriaId);
                if (!$categoria) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'La categoría que intenta modificar no existe.'], 404);
                }
                if ((int) $categoria->COD_ESTADO === 0) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'Los registros desactivados ya no pueden ser modificados.'], 422);
                }

                if ($indRegistro === 3) {
                    $categoria->COD_ESTADO = 0;
                } else {
                    $duplicado = CategoriaServicioContabilidad::where('NOM_CATEGORIA', '=', $nombreCategoria)
                        ->where('COD_ESTADO', '=', 1)
                        ->whereRaw('RTRIM(COD_CAT_SERV_CONT) <> ?', [$categoriaId])
                        ->exists();
                    if ($duplicado) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Ya existe otra categoría activa con el nombre "' . $nombreCategoria . '".',
                        ], 422);
                    }

                    $categoria->NOM_CATEGORIA = $nombreCategoria;
                    $categoria->COD_ESTADO    = $codEstado;
                }

                $categoria->COD_USUARIO_MODIF_AUD = $usuarioId;
                $categoria->FEC_USUARIO_MODIF_AUD = $ahora;
                $categoria->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Categoría "' . $categoria->NOM_CATEGORIA . '" ' . ($indRegistro === 1 ? 'registrada' : 'actualizada') . ' con éxito.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error guardando categoría servicio contabilidad', [
                'empresa_id'   => $empresaId,
                'usuario_id'   => $usuarioId,
                'indicador'    => $indRegistro,
                'categoria_id' => $categoriaId,
                'error'        => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo guardar la categoría de servicio');
        }
    }
}
