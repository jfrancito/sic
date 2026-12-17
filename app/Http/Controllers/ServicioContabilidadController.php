<?php

namespace App\Http\Controllers;

use App\Models\ServicioContabilidad;
use App\Traits\GeneralesTraits;
use App\Traits\ServicioContabilidadTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * ServicioContabilidadController
 * Opción: gestion-servicio-contabilidad (migrada desde ConfiguracionServicioContabilidadController de meta).
 * Tabla: WEB.SERVICIO_CONTABILIDAD
 */
class ServicioContabilidadController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ServicioContabilidadTraits;

    /** Pantalla principal de Servicio Contabilidad. */
    public function actionListarServicioContabilidad(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Servicio Contabilidad');

        $arrayCategorias = $this->sc_array_categorias_servicio();

        return View::make('pages.servicio_contabilidad.lista', [
            'idopcion'        => $idopcion,
            'listaservicio'   => $this->sc_listar_servicios(),
            'combo_categoria' => $this->gn_combo_array('Todas las categorías', '', $arrayCategorias),
            'categoria_id'    => '',
        ]);
    }

    /** Listado JSON para recargar Tabulator filtrando por categoría. */
    public function actionAjaxListarServicioContabilidad(Request $request)
    {
        $idopcion  = (string) $request->input('idopcion', '');
        $categoria = (string) $request->input('categoria', '');

        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver aquí.'], 403);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->sc_listar_servicios($categoria),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Contenido HTML del modal para registrar (indicador=1) o modificar (indicador=2). */
    public function actionAjaxListarDetalleServicioContabilidad(Request $request)
    {
        $idopcion    = (string) $request->input('idopcion', '');
        $servicioId  = trim((string) $request->input('data_servicio_id', ''));
        $indRegistro = (int) $request->input('indicador', 1) === 2 ? 2 : 1;

        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $servicio          = null;
        $categoriaEnviarId = '';

        if ($indRegistro === 2 && $servicioId !== '') {
            $servicio = $this->sc_obtener_servicio($servicioId);
            if (!$servicio) {
                return response()->json(['success' => false, 'message' => 'El servicio no existe.'], 404);
            }
            if ((int) $servicio->COD_ESTADO === 0) {
                return response()->json(['success' => false, 'message' => 'Los registros desactivados ya no pueden ser modificados.'], 422);
            }
            $categoriaEnviarId = trim((string) $servicio->COD_CAT_SERV_CONT);
        }

        $arrayCategorias = $this->sc_array_categorias_servicio($categoriaEnviarId);

        return View::make('pages.servicio_contabilidad.partials.modal', [
            'idopcion'                  => $idopcion,
            'servicio'                  => $servicio,
            'ind_registro'              => $indRegistro,
            'combo_enviar_categoria_id' => $this->gn_combo_array('Seleccione Categoría Servicio', '', $arrayCategorias),
            'categoria_enviar_id'       => $categoriaEnviarId,
            'combo_estado'              => ['1' => 'ACTIVO', '0' => 'DESACTIVADO'],
        ]);
    }

    /** Guarda (alta indicador=1 / modificación indicador=2 / baja indicador=3) un Servicio de Contabilidad. */
    public function actionAjaxGuardarServicioContabilidad(Request $request)
    {
        $idopcion    = (string) $request->input('idopcion', '');
        $indRegistro = (int) $request->input('indicador', 1);
        $permiso     = $indRegistro === 1 ? 'anadir' : 'modificar';

        if ($this->user_url($idopcion, $permiso) !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para realizar esta acción.'], 403);
        }

        $request->validate([
            'nombre_servicio' => 'required|string|max:250',
            'categoria_id'    => 'required|string',
            'estado_servicio' => 'required|in:0,1',
        ], [
            'nombre_servicio.required' => 'El nombre del servicio es obligatorio.',
            'categoria_id.required'    => 'Seleccione una categoría de servicio.',
            'estado_servicio.required' => 'Seleccione el estado del servicio.',
        ]);

        $servicioId     = trim((string) $request->input('data_servicio_id', ''));
        $nombreServicio = trim((string) $request->input('nombre_servicio'));
        $codCategoria   = trim((string) $request->input('categoria_id'));
        $codEstado      = (int) $request->input('estado_servicio', 1);
        $usuarioId      = Session::get('usuario')->id;
        $empresaId      = Session::get('empresa')->COD_EMPR ?? '';
        $ahora          = Carbon::now()->format('Ymd H:i:s');

        $categoria = $this->sc_obtener_categoria($codCategoria);
        if (!$categoria) {
            return response()->json(['success' => false, 'message' => 'La categoría seleccionada no existe.'], 422);
        }

        DB::beginTransaction();
        try {
            if ($indRegistro === 1) {
                $duplicado = ServicioContabilidad::where('NOM_SERVICIO', '=', $nombreServicio)
                    ->where('COD_ESTADO', '=', 1)
                    ->exists();
                if ($duplicado) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Ya existe un servicio activo con el nombre "' . $nombreServicio . '".',
                    ], 422);
                }

                $servicio = new ServicioContabilidad();
                $servicio->COD_SERV_CONT        = $this->gn_crear_id_maestra('WEB.SERVICIO_CONTABILIDAD', 'COD_SERV_CONT');
                $servicio->COD_CAT_SERV_CONT    = trim((string) $categoria->COD_CAT_SERV_CONT);
                $servicio->TXT_CAT_SERV_CONT    = trim((string) $categoria->NOM_CATEGORIA);
                $servicio->NOM_SERVICIO         = $nombreServicio;
                $servicio->COD_USUARIO_CREA_AUD = $usuarioId;
                $servicio->FEC_USUARIO_CREA_AUD = $ahora;
                $servicio->COD_ESTADO           = $codEstado;
                $servicio->save();
            } else {
                $servicio = $this->sc_obtener_servicio($servicioId);
                if (!$servicio) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'El servicio que intenta modificar no existe.'], 404);
                }
                if ((int) $servicio->COD_ESTADO === 0) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'Los registros desactivados ya no pueden ser modificados.'], 422);
                }

                if ($indRegistro === 3) {
                    $servicio->COD_ESTADO = 0;
                } else {
                    $duplicado = ServicioContabilidad::where('NOM_SERVICIO', '=', $nombreServicio)
                        ->where('COD_ESTADO', '=', 1)
                        ->whereRaw('RTRIM(COD_SERV_CONT) <> ?', [$servicioId])
                        ->exists();
                    if ($duplicado) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Ya existe otro servicio activo con el nombre "' . $nombreServicio . '".',
                        ], 422);
                    }

                    $servicio->COD_CAT_SERV_CONT = trim((string) $categoria->COD_CAT_SERV_CONT);
                    $servicio->TXT_CAT_SERV_CONT = trim((string) $categoria->NOM_CATEGORIA);
                    $servicio->NOM_SERVICIO      = $nombreServicio;
                    $servicio->COD_ESTADO        = $codEstado;
                }

                $servicio->COD_USUARIO_MODIF_AUD = $usuarioId;
                $servicio->FEC_USUARIO_MODIF_AUD = $ahora;
                $servicio->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Servicio "' . $servicio->NOM_SERVICIO . '" ' . ($indRegistro === 1 ? 'registrado' : 'actualizado') . ' con éxito.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error guardando servicio de contabilidad', [
                'empresa_id'  => $empresaId,
                'usuario_id'  => $usuarioId,
                'indicador'   => $indRegistro,
                'servicio_id' => $servicioId,
                'error'       => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo guardar el servicio de contabilidad');
        }
    }
}
