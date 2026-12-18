<?php

namespace App\Http\Controllers;

use App\Models\PlanContable;
use App\Models\ServContServOsiris;
use App\Traits\GeneralesTraits;
use App\Traits\ReporteServicioPlanillaTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * ReporteServicioPlanillaController
 * Opción: reporte-servicios-planilla (migrada desde ReporteServicioPlanillaController de meta).
 * SP: WEB.RPT_SERVICIOS_PLANILLA_CUENTAS | Tabla: WEB.SERV_CONT_SERV_OSIRIS
 */
class ReporteServicioPlanillaController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteServicioPlanillaTraits;

    /** Pantalla principal del reporte de servicios en planillas contables. */
    public function actionListarServiciosPlanilla(string $idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Servicios en Planilla y Cuentas Contables');

        $empresaSesion = Session::get('empresa');
        $codEmpr       = $empresaSesion ? trim((string) $empresaSesion->COD_EMPR) : '';
        $fechaInicio   = date('Y-01-01');
        $fechaFin      = date('Y-m-d');
        $estadoCuenta  = '';

        $listaServicios = [];
        try {
            $listaServicios = $this->rsp_ejecutar_sp_servicios_planilla($fechaInicio, $fechaFin, $codEmpr, $estadoCuenta);
        } catch (\Throwable $e) {
            Log::error('Error inicial en Reporte Servicios en Planilla', [
                'empresa_id' => $codEmpr,
                'error'      => $e->getMessage(),
            ]);
        }

        return View::make('pages.reporte_servicios_planilla.lista', [
            'idopcion'            => $idopcion,
            'fecha_inicio'        => $fechaInicio,
            'fecha_fin'           => $fechaFin,
            'cod_empr'            => $codEmpr,
            'estado_cuenta'       => $estadoCuenta,
            'combo_empresa'       => $this->rsp_combo_empresas(),
            'combo_estado_cuenta' => $this->rsp_combo_estado_cuenta(),
            'listaservicios'      => $listaServicios,
            'resumen'             => $this->rsp_resumen_servicios($listaServicios),
        ]);
    }

    /** Consulta AJAX en JSON para recargar Tabulator con filtros interactivos. */
    public function actionAjaxListarServiciosPlanilla(Request $request)
    {
        $idopcion = trim((string) $request->input('idopcion', ''));
        if ($idopcion !== '' && $this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para consultar este reporte.'], 403);
        }

        $request->validate([
            'fecha_inicio'  => 'required|date',
            'fecha_fin'     => 'required|date|after_or_equal:fecha_inicio',
            'cod_empr'      => 'nullable|string|max:20',
            'estado_cuenta' => 'nullable|in:TODOS,CON_CUENTA,SIN_CUENTA',
        ], [
            'fecha_inicio.required'    => 'Seleccione una fecha de inicio.',
            'fecha_fin.required'       => 'Seleccione una fecha fin.',
            'fecha_fin.after_or_equal' => 'La fecha fin no puede ser menor que la fecha de inicio.',
        ]);

        $fechaInicio  = (string) $request->input('fecha_inicio');
        $fechaFin     = (string) $request->input('fecha_fin');
        $codEmpr      = trim((string) $request->input('cod_empr', ''));
        $estadoCuenta = trim((string) $request->input('estado_cuenta', 'TODOS')) ?: 'TODOS';

        try {
            $lista = $this->rsp_ejecutar_sp_servicios_planilla($fechaInicio, $fechaFin, $codEmpr, $estadoCuenta);

            return response()->json([
                'success' => true,
                'data'    => $lista,
                'resumen' => $this->rsp_resumen_servicios($lista),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error consultando Servicios en Planilla', [
                'empresa_id'   => $codEmpr,
                'usuario_id'   => Session::get('usuario')->id ?? '',
                'fecha_inicio' => $fechaInicio,
                'fecha_fin'    => $fechaFin,
                'error'        => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al consultar servicios en planilla');
        }
    }

    /** Modal AJAX para ver y cambiar la cuenta de gasto asignada en WEB.SERV_CONT_SERV_OSIRIS. */
    public function actionAjaxModalCambiarCuentaGasto(Request $request)
    {
        $idopcion = trim((string) $request->input('idopcion', ''));
        if ($idopcion !== '' && $this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver esta configuración.'], 403);
        }

        $codProducto = trim((string) $request->input('cod_producto', ''));
        $servicio    = trim((string) $request->input('servicio', ''));
        $codEmpr     = trim((string) $request->input('cod_empr', ''));
        $ejercicio   = (int) $request->input('ejercicio', date('Y'));

        if ($codEmpr === '') {
            $codEmpr = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        }
        if ($ejercicio < 2000 || $ejercicio > 2100) {
            $ejercicio = (int) date('Y');
        }

        if ($codProducto === '' || $codEmpr === '') {
            return response()->json(['success' => false, 'message' => 'Parámetros incompletos para abrir el modal.'], 422);
        }

        $nomEmpr           = $this->rsp_obtener_nombre_empresa($codEmpr);
        $servCont          = $this->rsp_obtener_servicio_osiris($codProducto, $codEmpr, $ejercicio);
        $nroCuentaActual   = $servCont ? trim((string) $servCont->NRO_CUENTA_GASTO) : '';
        $nombreCuentaAct   = '';
        $cuentaActualIdSel = '';

        if ($nroCuentaActual !== '') {
            $cuentaObj = PlanContable::where('empresa_id', '=', $codEmpr)
                ->where('anio', '=', $ejercicio)
                ->where('nro_cuenta', '=', $nroCuentaActual)
                ->first(['id', 'nombre']);

            if ($cuentaObj) {
                $cuentaActualIdSel = trim((string) $cuentaObj->id);
                $nombreCuentaAct   = trim((string) $cuentaObj->nombre);
            }
        }

        return View::make('pages.reporte_servicios_planilla.partials.modal_cuenta_gasto', [
            'idopcion'             => $idopcion,
            'cod_producto'         => $codProducto,
            'servicio'             => $servicio,
            'cod_empr'             => $codEmpr,
            'nom_empr'             => $nomEmpr,
            'ejercicio'            => $ejercicio,
            'nro_cuenta_actual'    => $nroCuentaActual,
            'nombre_cuenta_actual' => $nombreCuentaAct,
            'cuenta_actual_id'     => $cuentaActualIdSel,
            'combo_cuentas'        => $this->rsp_combo_cuentas_empresa($codEmpr, $ejercicio),
        ]);
    }

    /** Guarda o actualiza la cuenta de gasto en WEB.SERV_CONT_SERV_OSIRIS. */
    public function actionAjaxGuardarCuentaGasto(Request $request)
    {
        $idopcion = trim((string) $request->input('idopcion', ''));
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true' && $this->user_url($idopcion, 'anadir') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para modificar la cuenta de gasto.'], 403);
        }

        $request->validate([
            'cod_producto' => 'required|string|max:25',
            'cod_empr'     => 'required|string|max:20',
            'ejercicio'    => 'required|integer|min:2000|max:2100',
            'cuenta_id'    => 'nullable|string|max:25',
        ], [
            'cod_producto.required' => 'El código de producto/servicio es obligatorio.',
            'cod_empr.required'     => 'La empresa del registro es obligatoria.',
            'ejercicio.required'    => 'El ejercicio contable es obligatorio.',
        ]);

        $codProducto = trim((string) $request->input('cod_producto'));
        $codEmpr     = trim((string) $request->input('cod_empr'));
        $ejercicio   = (int) $request->input('ejercicio');
        $cuentaId    = trim((string) $request->input('cuenta_id', ''));
        $usuarioId   = trim((string) (Session::get('usuario')->id ?? ''));
        $ahora       = Carbon::now()->format('Ymd H:i:s');

        $empresaExiste = DB::connection('sqlsrv')
            ->table('STD.EMPRESA')
            ->where('COD_EMPR', '=', $codEmpr)
            ->where('COD_ESTADO', '=', 1)
            ->exists();

        if (!$empresaExiste) {
            return response()->json(['success' => false, 'message' => 'La empresa seleccionada no existe o no está activa.'], 422);
        }

        $codCuentaGasto = '';
        $nroCuentaGasto = '';

        if ($cuentaId !== '') {
            // Aislamiento multi-empresa: validar que la cuenta pertenezca a la misma empresa y ejercicio
            $cuenta = PlanContable::where('id', '=', $cuentaId)
                ->where('empresa_id', '=', $codEmpr)
                ->where('anio', '=', $ejercicio)
                ->where('activo', '=', 1)
                ->first(['id', 'nro_cuenta']);

            if (!$cuenta) {
                return response()->json([
                    'success' => false,
                    'message' => 'La cuenta contable seleccionada no pertenece a la empresa o ejercicio indicado.',
                ], 422);
            }

            $codCuentaGasto = trim((string) $cuenta->id);
            $nroCuentaGasto = trim((string) $cuenta->nro_cuenta);
        }

        DB::beginTransaction();
        try {
            $servCont = ServContServOsiris::where('COD_PRODUCTO', '=', $codProducto)
                ->where('COD_EMPR', '=', $codEmpr)
                ->where('EJERCICIO', '=', $ejercicio)
                ->where('COD_ESTADO', '=', 1)
                ->first();

            if ($servCont) {
                $servCont->COD_CUENTA_GASTO      = $codCuentaGasto;
                $servCont->NRO_CUENTA_GASTO      = $nroCuentaGasto;
                $servCont->COD_USUARIO_MODIF_AUD = $usuarioId;
                $servCont->FEC_USUARIO_MODIF_AUD = $ahora;
                $servCont->save();
            } else {
                $producto = DB::connection('sqlsrv')
                    ->table('ALM.PRODUCTO')
                    ->where('COD_PRODUCTO', '=', $codProducto)
                    ->first(['COD_PRODUCTO', 'NOM_PRODUCTO', 'COD_CATEGORIA_SERVICIO']);

                if (!$producto) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'El servicio/producto indicado no existe en ALM.PRODUCTO.'], 404);
                }

                $codCatServicio = trim((string) ($producto->COD_CATEGORIA_SERVICIO ?? ''));
                $categoria      = $codCatServicio !== ''
                    ? DB::connection('sqlsrv')->table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $codCatServicio)->first(['NOM_CATEGORIA'])
                    : null;

                $nuevoId = $this->gn_crear_id_maestra('WEB.SERV_CONT_SERV_OSIRIS', 'COD_SERV_CONT_SERV_OSIRIS');

                $nuevo = new ServContServOsiris();
                $nuevo->COD_SERV_CONT_SERV_OSIRIS               = $nuevoId;
                $nuevo->COD_TIPO_PRODUCTO                       = 'CTP0000000000001';
                $nuevo->TXT_TIPO_PRODUCTO                       = 'SERVICIO';
                $nuevo->COD_CAT_SERV_CONT                       = '';
                $nuevo->TXT_CAT_SERV_CONT                       = '';
                $nuevo->COD_SERV_CONT                           = '';
                $nuevo->TXT_SERV_CONT                           = '';
                $nuevo->COD_CATEGORIA_PRODUCTO                  = $codCatServicio;
                $nuevo->TXT_CATEGORIA_PRODUCTO                  = $categoria ? trim((string) $categoria->NOM_CATEGORIA) : '';
                $nuevo->COD_PRODUCTO                            = $codProducto;
                $nuevo->TXT_PRODUCTO                            = trim((string) ($producto->NOM_PRODUCTO ?? ''));
                $nuevo->COD_EMPR                                = $codEmpr;
                $nuevo->EJERCICIO                               = $ejercicio;
                $nuevo->COD_CUENTA_VENTA_TERCERO                = '';
                $nuevo->NRO_CUENTA_VENTA_TERCERO                = '';
                $nuevo->COD_CUENTA_VENTA_RELACIONADO            = '';
                $nuevo->NRO_CUENTA_VENTA_RELACIONADO            = '';
                $nuevo->COD_CUENTA_GASTO                        = $codCuentaGasto;
                $nuevo->NRO_CUENTA_GASTO                        = $nroCuentaGasto;
                $nuevo->COD_CUENTA_COSTO                        = '';
                $nuevo->NRO_CUENTA_COSTO                        = '';
                $nuevo->COD_CUENTA_EXISTENCIA                   = '';
                $nuevo->NRO_CUENTA_EXISTENCIA                   = '';
                $nuevo->COD_CUENTA_COSTO_VENTA                  = '';
                $nuevo->NRO_CUENTA_COSTO_VENTA                  = '';
                $nuevo->COD_CUENTA_COMPRA                       = '';
                $nuevo->NRO_CUENTA_COMPRA                       = '';
                $nuevo->COD_CUENTA_CONSUMO                      = '';
                $nuevo->NRO_CUENTA_CONSUMO                      = '';
                $nuevo->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA     = '';
                $nuevo->NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA     = '';
                $nuevo->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = '';
                $nuevo->NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = '';
                $nuevo->COD_CUENTA_EXISTENCIA_NO_EMITIDA        = '';
                $nuevo->NRO_CUENTA_EXISTENCIA_NO_EMITIDA        = '';
                $nuevo->COD_CUENTA_COSTO_VENTA_NO_EMITIDA       = '';
                $nuevo->NRO_CUENTA_COSTO_VENTA_NO_EMITIDA       = '';
                $nuevo->COD_USUARIO_CREA_AUD                    = $usuarioId;
                $nuevo->FEC_USUARIO_CREA_AUD                    = $ahora;
                $nuevo->COD_ESTADO                              = 1;
                $nuevo->IND_CENTRO_COSTO                        = 0;
                $nuevo->IND_ESTIBA                              = 0;
                $nuevo->IND_TRANSPORTE                          = 0;
                $nuevo->COD_CUENTA_COSTO_NO_EMITIDA             = '';
                $nuevo->NRO_CUENTA_COSTO_NO_EMITIDA             = '';
                $nuevo->COD_CUENTA_GASTO_NO_EMITIDA             = '';
                $nuevo->NRO_CUENTA_GASTO_NO_EMITIDA             = '';
                $nuevo->GLOSA                                   = '';
                $nuevo->IND_ENERGIA                             = 0;
                $nuevo->save();
            }

            DB::commit();

            $mensaje = $nroCuentaGasto !== ''
                ? 'Cuenta de gasto ' . $nroCuentaGasto . ' guardada correctamente.'
                : 'Se quitó la cuenta de gasto asignada al servicio.';

            return response()->json([
                'success'    => true,
                'message'    => $mensaje,
                'nro_cuenta' => $nroCuentaGasto,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error guardando cuenta de gasto en Servicios Planilla', [
                'empresa_id'   => $codEmpr,
                'usuario_id'   => $usuarioId,
                'cod_producto' => $codProducto,
                'ejercicio'    => $ejercicio,
                'cuenta_id'    => $cuentaId,
                'error'        => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al guardar la cuenta de gasto');
        }
    }

    /** Respaldo servidor de descarga Excel (equivalente de ruta de meta con BOM UTF-8). */
    public function actionDescargarExcel(Request $request)
    {
        set_time_limit(0);

        $idopcion = trim((string) $request->input('idopcion', ''));
        if ($idopcion !== '' && $this->user_url($idopcion, 'ver') !== 'true') {
            return redirect()->back()->with('errorurl', 'No tiene autorización para ver aquí');
        }

        $fechaInicio  = (string) $request->input('fecha_inicio', date('Y-01-01'));
        $fechaFin     = (string) $request->input('fecha_fin', date('Y-m-d'));
        $codEmpr      = trim((string) $request->input('cod_empr', ''));
        $estadoCuenta = trim((string) $request->input('estado_cuenta', 'TODOS')) ?: 'TODOS';

        try {
            $lista  = $this->rsp_ejecutar_sp_servicios_planilla($fechaInicio, $fechaFin, $codEmpr, $estadoCuenta);
            $nombre = 'Servicios_Planilla_Cuentas_' . date('Ymd_His') . '.xls';
            $html   = View::make('pages.reporte_servicios_planilla.excel', [
                'listaservicios' => $lista,
            ])->render();

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error exportando Excel Servicios en Planilla', [
                'empresa_id' => $codEmpr,
                'error'      => $e->getMessage(),
            ]);
            return redirect()->back()->with('errorurl', 'Error al generar Excel: ' . $e->getMessage());
        }
    }
}
