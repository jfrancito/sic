<?php

namespace App\Http\Controllers;

use App\Models\ServContServOsiris;
use App\Traits\GeneralesTraits;
use App\Traits\ServicioContabilidadOsirisTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * ServicioContabilidadOsirisController
 * Opción: gestion-servicio-contabilidad-osiris (migrada desde ConfiguracionServicioContabilidadController de meta).
 * Tablas: WEB.SERV_CONT_SERV_OSIRIS, CMP.CATEGORIA, WEB.cuentacontables, ALM.PRODUCTO.
 */
class ServicioContabilidadOsirisController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ServicioContabilidadOsirisTraits;

    private const COD_MATERIAL = 'CTP0000000000002';

    /** Pantalla principal de Servicio Contabilidad - Osiris (Configuración Cuentas). */
    public function actionListarServicioContabilidadOsiris(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Servicio Contabilidad - Osiris');

        $empresaId = (string) Session::get('empresa')->COD_EMPR;
        $anio      = (int) Carbon::now()->year;

        $arrayAnios = $this->sco_array_anios_plan_contable($empresaId);
        if (!isset($arrayAnios[(string) $anio]) && !empty($arrayAnios)) {
            $anio = (int) array_key_first($arrayAnios);
        }

        $listaservicio = $this->sco_listar_todo(self::COD_MATERIAL, '', '', '', '', $empresaId, $anio);

        return View::make('pages.servicio_contabilidad_osiris.lista', [
            'idopcion'                         => $idopcion,
            'listaservicio'                    => $listaservicio,
            'combo_anio_pc'                    => $this->gn_combo_array('SELECCIONE OPCION', '', $arrayAnios),
            'anio'                             => (string) $anio,
            'tipo_producto_listar'             => self::COD_MATERIAL,
            'combo_tipo_producto_listar'       => $this->gn_combo_array('SELECCIONE OPCION', '', $this->sco_array_cmp_categoria('CATEGORIA_PRODUCTO')),
            'familia_producto_listar'          => '',
            'combo_categoria_producto_listar'  => $this->gn_combo_array('SELECCIONE OPCION', '', $this->sco_array_cmp_categoria('FAMILIA_MATERIAL')),
            'subfamilia_producto_listar'       => '',
            'combo_sub_categoria_listar'       => ['' => 'SELECCIONE OPCION'],
            'categoria_id'                     => '',
            'combo_categoria'                  => $this->gn_combo_array('SELECCIONE OPCION', '', $this->sco_array_categorias_servicio()),
            'sel_servicio_id'                  => '',
            'combo_servicio'                   => ['' => 'SELECCIONE OPCION'],
        ]);
    }

    /** Listado JSON filtrado para recargar Tabulator. */
    public function actionAjaxListarServicioContabilidadOsiris(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver aquí.'], 403);
        }

        $empresaId     = (string) Session::get('empresa')->COD_EMPR;
        $anio          = (int) ($request->input('anio') ?: Carbon::now()->year);
        $tipoProducto  = trim((string) $request->input('tipo_producto_id', ''));
        $familia       = trim((string) $request->input('familia_id', ''));
        $subfamilia    = trim((string) $request->input('subfamilia_id', ''));
        $categoria     = trim((string) $request->input('categoria', ''));
        $servicio      = trim((string) $request->input('servicio', ''));

        try {
            $lista = $this->sco_listar_todo($tipoProducto, $familia, $subfamilia, $categoria, $servicio, $empresaId, $anio);

            return response()->json([
                'success' => true,
                'message' => 'Listado obtenido correctamente.',
                'modo'    => 'GENERAL',
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error listando Servicio Contabilidad - Osiris', ['empresa_id' => $empresaId, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al consultar la configuración de cuentas');
        }
    }

    /** Helper común para los 4 reportes SP de Compras/Ventas (Pendientes / Configuradas). */
    private function sco_responder_lista_sp(Request $request, string $indCompraVenta, string $indProductoModelo, string $modoEtiqueta)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver aquí.'], 403);
        }

        $empresaId = (string) Session::get('empresa')->COD_EMPR;
        $periodo   = trim((string) $request->input('periodo', ''));
        $anio      = (int) ($request->input('anio') ?: Carbon::now()->year);

        try {
            $lista = $periodo !== ''
                ? $this->sco_sp_lista_por_periodo($indCompraVenta, $indProductoModelo, $periodo, $empresaId)
                : $this->sco_sp_lista_por_anio($indCompraVenta, $indProductoModelo, $anio, $empresaId);

            return response()->json([
                'success'          => true,
                'message'          => $modoEtiqueta . ' cargado correctamente.',
                'modo'             => $modoEtiqueta,
                'ind_compra_venta' => $indCompraVenta,
                'data'             => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en SP ' . $modoEtiqueta, ['empresa_id' => $empresaId, 'anio' => $anio, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al consultar ' . $modoEtiqueta);
        }
    }

    public function actionAjaxListarServicioContabilidadOsirisCompras(Request $request)
    {
        return $this->sco_responder_lista_sp($request, 'C', 'P', 'Cuentas Compras Sin Configurar');
    }

    public function actionAjaxListarServicioContabilidadOsirisComprasConfigurado(Request $request)
    {
        return $this->sco_responder_lista_sp($request, 'C', 'C', 'Cuentas Compras Configuradas');
    }

    public function actionAjaxListarServicioContabilidadOsirisVentas(Request $request)
    {
        return $this->sco_responder_lista_sp($request, 'V', 'P', 'Cuentas Ventas Sin Configurar');
    }

    public function actionAjaxListarServicioContabilidadOsirisVentasConfigurado(Request $request)
    {
        return $this->sco_responder_lista_sp($request, 'V', 'C', 'Cuentas Ventas Configuradas');
    }

    /** Combo dependiente de Servicios Contabilidad (filtro principal). */
    public function actionAjaxListarServicioCombo(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $codCategoria = trim((string) $request->input('categoria', ''));
        $items        = $this->sco_array_servicios_contabilidad($codCategoria);

        return response()->json([
            'success' => true,
            'data'    => $this->gn_combo_array('SELECCIONE OPCION', '', $items),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Combo dependiente de Servicios Contabilidad (dentro del modal). */
    public function actionAjaxListarServicioComboModal(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $codCategoria = trim((string) $request->input('categoria_enviar_id', ''));
        $items        = $this->sco_array_servicios_contabilidad($codCategoria);

        return response()->json([
            'success' => true,
            'data'    => $this->gn_combo_array('SELECCIONE OPCION', '', $items),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Combo Familia / Categoría Osiris según Tipo Material (modal). */
    public function actionAjaxListarFamiliaSubFamilia(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $tipo     = trim((string) $request->input('categoria_producto_id', ''));
        $esMat    = ($tipo === self::COD_MATERIAL);
        $familias = $this->sco_array_cmp_categoria($esMat ? 'FAMILIA_MATERIAL' : 'CATEGORIA_SERVICIO');

        return response()->json([
            'success'       => true,
            'label_familia' => $esMat ? 'Familia Osiris' : 'Categoría Servicio Osiris',
            'label_subfam'  => $esMat ? 'Sub Familia Osiris' : 'Servicio Osiris',
            'familias'      => $this->gn_combo_array('SELECCIONE OPCION', '', $familias),
            'subfamilias'   => ['' => 'SELECCIONE OPCION'],
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Combo Subfamilia / Servicio Osiris según Familia (modal). */
    public function actionAjaxListarSubFamiliaxFamilia(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $tipo    = trim((string) $request->input('categoria_producto_id', ''));
        $familia = trim((string) $request->input('familia_id', ''));
        $esMat   = ($tipo === self::COD_MATERIAL);

        $subfamilias = $esMat
            ? $this->sco_array_subfamilias_por_familia('SUB_FAMILIA_MATERIAL', $familia)
            : $this->sco_array_servicios_osiris_categoria($familia);

        return response()->json([
            'success'     => true,
            'subfamilias' => $this->gn_combo_array('SELECCIONE OPCION', '', $subfamilias),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Combo Familia / Categoría Osiris según Tipo Material (filtros principales). */
    public function actionAjaxListarFamiliaSubFamiliaListar(Request $request)
    {
        return $this->actionAjaxListarFamiliaSubFamilia($request);
    }

    /** Combo Subfamilia / Servicio Osiris según Familia (filtros principales). */
    public function actionAjaxListarSubFamiliaxFamiliaListar(Request $request)
    {
        return $this->actionAjaxListarSubFamiliaxFamilia($request);
    }

    /** Contenido HTML del modal de registro / edición individual / asignación masiva. */
    public function actionAjaxListarDetalleServicioContabilidadOsiris(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $empresaId      = (string) Session::get('empresa')->COD_EMPR;
        $indRegistro    = (int) $request->input('indicador', 1) === 2 ? 2 : 1;
        $codRegistro    = trim((string) $request->input('data_servicio_meta_osiris_id', ''));
        $arrayProductos = $request->input('array_productos', []);

        if (is_string($arrayProductos)) {
            $decoded        = json_decode($arrayProductos, true);
            $arrayProductos = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($arrayProductos)) {
            $arrayProductos = [];
        }

        $esMasivo = count($arrayProductos) > 0;
        if ($esMasivo && $codRegistro === '') {
            $codRegistro = trim((string) ($arrayProductos[0]['data_servicio_meta_osiris_id'] ?? ''));
        }

        $categoriaEnviarId    = '';
        $servicioEnviarId     = '';
        $selTipoProducto      = self::COD_MATERIAL;
        $selCategoriaProducto = '';
        $selSubCategoriaId    = '';
        $anio                 = (int) ($request->input('anio') ?: Carbon::now()->year);
        $nroCuentaCompra      = '';

        if ($codRegistro !== '') {
            $registro = $this->sco_obtener_registro($codRegistro, $empresaId);
            if (!$registro) {
                return response()->json(['success' => false, 'message' => 'El registro solicitado no existe o no pertenece a la empresa activa.'], 404);
            }
            if (!$esMasivo && (int) $registro->COD_ESTADO === 0) {
                return response()->json(['success' => false, 'message' => 'Los registros desactivados ya no pueden ser modificados.'], 422);
            }

            $categoriaEnviarId    = trim((string) $registro->COD_CAT_SERV_CONT);
            $servicioEnviarId     = trim((string) $registro->COD_SERV_CONT);
            $selTipoProducto      = trim((string) $registro->COD_TIPO_PRODUCTO) ?: self::COD_MATERIAL;
            $selCategoriaProducto = trim((string) $registro->COD_CATEGORIA_PRODUCTO);
            $selSubCategoriaId    = trim((string) $registro->COD_PRODUCTO);
            $anio                 = (int) ($registro->EJERCICIO ?: $anio);
            $nroCuentaCompra      = trim((string) $registro->NRO_CUENTA_COMPRA);
        } else {
            $registro                   = new ServContServOsiris();
            $registro->COD_ESTADO       = 1;
            $registro->IND_ESTIBA       = 0;
            $registro->IND_TRANSPORTE   = 0;
            $registro->IND_CENTRO_COSTO = 0;
            $registro->IND_ENERGIA      = 0;
        }

        $esMat = ($selTipoProducto === self::COD_MATERIAL);
        $comboTipoProducto = $this->gn_combo_array('SELECCIONE OPCION', '', $this->sco_array_cmp_categoria('CATEGORIA_PRODUCTO'));
        $comboFamilia      = $this->gn_combo_array('SELECCIONE OPCION', '', $this->sco_array_cmp_categoria($esMat ? 'FAMILIA_MATERIAL' : 'CATEGORIA_SERVICIO'));
        $comboSubfamilia   = $selCategoriaProducto !== ''
            ? $this->gn_combo_array(
                'SELECCIONE OPCION',
                '',
                $esMat
                    ? $this->sco_array_subfamilias_por_familia('SUB_FAMILIA_MATERIAL', $selCategoriaProducto)
                    : $this->sco_array_servicios_osiris_categoria($selCategoriaProducto)
            )
            : ['' => 'SELECCIONE OPCION'];

        $comboCategoriaCont = $this->gn_combo_array('SELECCIONE OPCION', '', $this->sco_array_categorias_servicio($categoriaEnviarId));
        $comboServicioCont  = $categoriaEnviarId !== ''
            ? $this->gn_combo_array('SELECCIONE OPCION', '', $this->sco_array_servicios_contabilidad($categoriaEnviarId, $servicioEnviarId))
            : ['' => 'SELECCIONE OPCION'];

        $comboCuentas = $this->gn_combo_array('SELECCIONE OPCION', '', $this->sco_array_cuentas_contables($empresaId, $anio));
        $destinos     = $this->sco_cargar_destinos_modal($empresaId, $anio, $nroCuentaCompra);

        // Determinar valor inicial del radio de indicadores (0=Estiba, 1=Transporte, 2=CCosto, 3=Energía, 4=Sin indicador)
        $indElemento = 4;
        if ((int) ($registro->IND_ESTIBA ?? 0) === 1) {
            $indElemento = 0;
        } elseif ((int) ($registro->IND_TRANSPORTE ?? 0) === 1) {
            $indElemento = 1;
        } elseif ((int) ($registro->IND_CENTRO_COSTO ?? 0) === 1) {
            $indElemento = 2;
        } elseif ((int) ($registro->IND_ENERGIA ?? 0) === 1) {
            $indElemento = 3;
        }

        return View::make('pages.servicio_contabilidad_osiris.partials.modal_configuracion', array_merge([
            'idopcion'                   => $idopcion,
            'ind_registro'               => $indRegistro,
            'es_masivo'                  => $esMasivo,
            'cantidad_masivo'            => count($arrayProductos),
            'array_productos_json'       => $esMasivo ? json_encode($arrayProductos, JSON_UNESCAPED_UNICODE) : '',
            'anio'                       => $anio,
            'registro'                   => $registro,
            'ind_elemento'               => $indElemento,
            'tipo_producto'              => $selTipoProducto,
            'familia_producto'           => $selCategoriaProducto,
            'subfamilia_producto'        => $selSubCategoriaId,
            'combo_tipo_producto'        => $comboTipoProducto,
            'combo_categoria_producto'   => $comboFamilia,
            'combo_sub_categoria'        => $comboSubfamilia,
            'combo_enviar_categoria_id'  => $comboCategoriaCont,
            'categoria_enviar_id'        => $categoriaEnviarId,
            'combo_enviar_servicio_id'   => $comboServicioCont,
            'servicio_enviar_id'         => $servicioEnviarId,
            'combo_cuentas'              => $comboCuentas,
            'label_familia'              => $esMat ? 'Familia Osiris (*)' : 'Categoría Servicio Osiris (*)',
            'label_subfamilia'           => $esMat ? 'Sub Familia Osiris (*)' : 'Servicio Osiris (*)',
        ], $destinos));
    }

    /** Contenido HTML del modal de Documentos Asociados (con datos JSON para Tabulator). */
    public function actionAjaxListarDocumentosAsociados(Request $request)
    {
        $idopcion = (string) ($request->input('idopcion') ?: $request->input('id_opcion', ''));
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $empresaId      = (string) Session::get('empresa')->COD_EMPR;
        $codRegistro    = trim((string) $request->input('data_servicio_meta_osiris_id', ''));
        $codProducto    = trim((string) $request->input('data_servicio_osiris_id', ''));
        $indCompraVenta = trim((string) $request->input('ind_compra_venta', ''));
        $periodo        = trim((string) $request->input('periodo', ''));

        $registro = $this->sco_obtener_registro($codRegistro, $empresaId);
        if (!$registro) {
            return response()->json(['success' => false, 'message' => 'No se encontró la configuración solicitada.'], 404);
        }

        try {
            $documentos = $this->sco_sp_documentos_asociados($indCompraVenta, $periodo, $codProducto, $empresaId);

            return View::make('pages.servicio_contabilidad_osiris.partials.modal_documentos', [
                'serviciometa' => $registro,
                'documentos'   => $documentos,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error consultando documentos asociados', ['empresa_id' => $empresaId, 'producto' => $codProducto, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al consultar los documentos asociados');
        }
    }

    /** Guarda (individual o masivo) la configuración contable de Servicio Contabilidad - Osiris. */
    public function actionAjaxGuardarServicioContabilidadOsiris(Request $request)
    {
        $idopcion   = (string) $request->input('idopcion', '');
        $indicador  = (int) $request->input('indicador', 1);
        $permiso    = $indicador === 1 ? 'anadir' : 'modificar';

        if ($this->user_url($idopcion, $permiso) !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para realizar esta acción.'], 403);
        }

        $arrayProductosRaw = $request->input('array_productos', '');
        $arrayProductos    = is_array($arrayProductosRaw)
            ? $arrayProductosRaw
            : (is_string($arrayProductosRaw) && trim($arrayProductosRaw) !== '' ? (json_decode($arrayProductosRaw, true) ?: []) : []);
        $esMasivo = count($arrayProductos) > 0;

        $rules = [
            'indicador'                 => 'required|in:1,2,3',
            'estado_servicio'           => 'required|in:0,1',
            'indicador_elemento'        => 'required|in:0,1,2,3,4',
            'anio'                      => 'required|integer|min:2015|max:2100',
            'porcentaje_producccion'    => 'nullable|numeric|min:0|max:100',
            'porcentaje_administracion' => 'nullable|numeric|min:0|max:100',
        ];

        if (!$esMasivo && $indicador !== 3) {
            $rules['tipo_producto_id']    = 'required|string|max:30';
            $rules['familia_id']          = 'required|string|max:30';
            $rules['subfamilia_id']       = 'required|string|max:30';
            $rules['categoria_enviar_id'] = 'required|string|max:30';
            $rules['servicio_enviar_id']  = 'required|string|max:30';
        }

        $request->validate($rules, [
            'tipo_producto_id.required'    => 'Seleccione el Tipo de Material.',
            'familia_id.required'          => 'Seleccione la Familia o Categoría Osiris.',
            'subfamilia_id.required'       => 'Seleccione la Sub Familia o Servicio Osiris.',
            'categoria_enviar_id.required' => 'Seleccione la Familia o Categoría Contabilidad.',
            'servicio_enviar_id.required'  => 'Seleccione la Sub Familia o Servicio Contabilidad.',
        ]);

        // Validación de negocio para Energía Eléctrica (porcentajes = 100%)
        $indElemento = (int) $request->input('indicador_elemento', 4);
        if ($indicador !== 3 && $indElemento === 3) {
            $pctProd = (float) $request->input('porcentaje_producccion', 0);
            $pctAdmi = (float) $request->input('porcentaje_administracion', 0);
            if (abs(($pctProd + $pctAdmi) - 100.0) > 0.001) {
                return response()->json([
                    'success' => false,
                    'message' => 'El porcentaje de Energía para Producción y Administración debe sumar exactamente 100%.',
                ], 422);
            }
            if (trim((string) $request->input('cuenta_contable_energia_prod_id', '')) === '' ||
                trim((string) $request->input('cuenta_contable_energia_admi_id', '')) === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Seleccione la cuenta de energía para Producción y para Administración.',
                ], 422);
            }
        }

        $empresaId = (string) Session::get('empresa')->COD_EMPR;
        $usuarioId = (string) Session::get('usuario')->id;
        $payload   = $request->all();

        DB::beginTransaction();
        try {
            if (!$esMasivo) {
                $guardado = $this->sco_guardar_configuracion($payload, $empresaId, $usuarioId);
                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => $indicador === 1
                        ? 'Configuración registrada exitosamente.'
                        : ($indicador === 3 ? 'Configuración desactivada exitosamente.' : 'Configuración actualizada exitosamente.'),
                    'data'    => $this->sco_normalizar_fila($guardado),
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            $procesados = 0;
            foreach ($arrayProductos as $item) {
                $idItem = trim((string) ($item['data_servicio_meta_osiris_id'] ?? ''));
                if ($idItem === '') {
                    continue;
                }
                $regItem = $this->sco_obtener_registro($idItem, $empresaId);
                if (!$regItem) {
                    continue;
                }

                $itemPayload                                         = $payload;
                $itemPayload['data_servicio_contabilidad_osiris_id'] = trim((string) $regItem->COD_SERV_CONT_SERV_OSIRIS);
                $itemPayload['subfamilia_id']                        = trim((string) $regItem->COD_PRODUCTO);
                $itemPayload['familia_id']                           = trim((string) $regItem->COD_CATEGORIA_PRODUCTO);
                $itemPayload['tipo_producto_id']                     = trim((string) $regItem->COD_TIPO_PRODUCTO);
                if (trim((string) ($itemPayload['categoria_enviar_id'] ?? '')) === '') {
                    $itemPayload['categoria_enviar_id'] = trim((string) $regItem->COD_CAT_SERV_CONT);
                }
                if (trim((string) ($itemPayload['servicio_enviar_id'] ?? '')) === '') {
                    $itemPayload['servicio_enviar_id'] = trim((string) $regItem->COD_SERV_CONT);
                }

                $this->sco_guardar_configuracion($itemPayload, $empresaId, $usuarioId);
                $procesados++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Se actualizaron {$procesados} configuraciones contables exitosamente.",
                'data'    => ['procesados' => $procesados],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\RuntimeException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error guardando Servicio Contabilidad - Osiris', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'indicador'  => $indicador,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo guardar la configuración contable');
        }
    }
}
