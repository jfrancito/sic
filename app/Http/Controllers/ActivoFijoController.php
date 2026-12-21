<?php

namespace App\Http\Controllers;

use App\Models\ActivoFijo;
use App\Models\CategoriaActivoFijo;
use App\Traits\ActivoFijoTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * ActivoFijoController
 * Opción principal: /catalogo-activos-fijos/{idopcion}
 * Incluye además las acciones enlazadas desde Almacén de Activos y Transferidos:
 *  - registrarActivoFijo, registrarActivoCompuesto, modificarActivoFijo
 *  - registrarObraActivoFijo, modificarObra, iniciarDepreciacionObra
 */
class ActivoFijoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ActivoFijoTraits;

    private function generarItemPle(int $cantidad = 1): array|string
    {
        $max = DB::table('WEB.activosfijos')
            ->selectRaw("MAX(CAST(REPLACE(REPLACE(item_ple, 'AF', ''), '-', '') AS BIGINT)) as max_num")
            ->whereRaw("ISNUMERIC(REPLACE(REPLACE(item_ple, 'AF', ''), '-', '')) = 1")
            ->value('max_num');

        $base = (int) $max;
        if ($cantidad <= 1) {
            return 'AF' . str_pad((string) ($base + 1), 6, '0', STR_PAD_LEFT);
        }

        $items = [];
        for ($i = 1; $i <= $cantidad; $i++) {
            $items[] = 'AF' . str_pad((string) ($base + $i), 6, '0', STR_PAD_LEFT);
        }
        return $items;
    }

    private function comboTrabajadores(string $empresaId): array
    {
        $lista = DB::table('WEB.ListaplatrabajadoresGenereal')
            ->where('empresa_osiris_id', '=', $empresaId)
            ->where('cadsituacion', '=', 'ACTIVO O SUBSIDIADO')
            ->selectRaw("dni, CONCAT(apellidopaterno, ' ', apellidomaterno, ' ', nombres) AS trabajador")
            ->pluck('trabajador', 'dni')
            ->toArray();

        $out = ['' => 'SELECCIONE OPCION'];
        foreach ($lista as $k => $v) {
            $out[trim((string) $k)] = trim((string) $v);
        }
        return $out;
    }

    private function comboObras(string $empresaId): array
    {
        $lista = ActivoFijo::where('modalidad_adquisicion', '=', 'OBRA')
            ->where('cod_empresa', '=', $empresaId)
            ->orderBy('nombre', 'asc')
            ->pluck('nombre', 'id')
            ->toArray();

        $out = ['' => 'SELECCIONE OPCION'];
        foreach ($lista as $k => $v) {
            $out[trim((string) $k)] = trim((string) $v);
        }
        return $out;
    }

    private function construirCatalogo(string $empresaId, int $anio): array
    {
        $rows = DB::table('WEB.depreciacionesactivosfijos as D')
            ->join('WEB.activosfijos as A', function ($join) use ($anio, $empresaId) {
                $join->on('D.activo_fijo_id', '=', 'A.id')
                    ->where('D.anio', '=', $anio)
                    ->where('A.cod_empresa', '=', $empresaId);
            })
            ->select(
                'A.id',
                'A.item_ple',
                'A.nombre',
                'A.fecha_inicio_depreciacion',
                'D.mes',
                'D.anio',
                'D.tasa_depreciacion',
                'D.monto'
            )
            ->get();

        $ids = $rows->pluck('id')->unique()->values()->all();
        $acumulados = [];
        if (!empty($ids)) {
            $acumulados = DB::table('WEB.depreciacionesactivosfijos')
                ->whereIn('activo_fijo_id', $ids)
                ->where('anio', '<', (int) Carbon::now()->year)
                ->groupBy('activo_fijo_id')
                ->selectRaw('activo_fijo_id, SUM(monto) as total')
                ->pluck('total', 'activo_fijo_id')
                ->toArray();
        }

        $mapa = [];
        foreach ($rows as $item) {
            $id = trim((string) $item->id);
            if (!isset($mapa[$id])) {
                $fecStr = (string) ($item->fecha_inicio_depreciacion ?? '');
                $mapa[$id] = [
                    'id'              => $id,
                    'item_ple'        => trim((string) ($item->item_ple ?? '')),
                    'nombre'          => trim((string) ($item->nombre ?? '')),
                    'fecha_inicio'    => $fecStr !== '' ? date('d/m/Y', strtotime($fecStr)) : '',
                    'tasa'            => (float) ($item->tasa_depreciacion ?? 0),
                    'monto_acumulado' => round((float) ($acumulados[$id] ?? 0), 2),
                    'm1'  => null, 'm2'  => null, 'm3'  => null, 'm4'  => null,
                    'm5'  => null, 'm6'  => null, 'm7'  => null, 'm8'  => null,
                    'm9'  => null, 'm10' => null, 'm11' => null, 'm12' => null,
                ];
            }
            $mes = (int) ($item->mes ?? 0);
            if ($mes >= 1 && $mes <= 12) {
                $mapa[$id]['m' . $mes] = round((float) ($item->monto ?? 0), 2);
            }
        }

        return array_values($mapa);
    }

    /** Opción principal: /catalogo-activos-fijos/{idopcion} */
    public function catalogoActivosFijos(string $idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Catálogo Depreciación Activos Fijos');

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $aniosRaw  = DB::table('WEB.depreciacionesactivosfijos')
            ->select('anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio', 'anio')
            ->toArray();

        $anioActual = (int) Carbon::now()->year;
        $anio       = (int) ($request->input('anio') ?: (isset($aniosRaw[$anioActual]) ? $anioActual : (array_key_first($aniosRaw) ?: $anioActual)));
        $comboAnios = ['' => 'SELECCIONE OPCION'] + $aniosRaw;
        $catalogo   = $this->construirCatalogo($empresaId, $anio);

        return View::make('pages.activos_fijos.catalogo', [
            'idopcion'    => $idopcion,
            'anio'        => $anio,
            'combo_anios' => $comboAnios,
            'catalogo'    => $catalogo,
        ]);
    }

    /** AJAX recarga catálogo por año (/ajaxbuscarcatalogo). */
    public function AjaxCatalogoActivosFijos(Request $request)
    {
        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $anio      = (int) ($request->input('anio') ?: Carbon::now()->year);

        return response()->json([
            'success' => true,
            'data'    => $this->construirCatalogo($empresaId, $anio),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Culminar obra e iniciar depreciación (POST /iniciar-depreciacion-obra/{idopcion}). */
    public function iniciarDepreciacionObra(string $idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'modificar');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $request->validate([
            'obra_id'                   => 'required|string|max:50',
            'fecha_inicio_depreciacion' => 'required|string|max:30',
            'categoria_id'              => 'nullable|string|max:50',
        ]);

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $obraId    = trim((string) $request->input('obra_id'));
        $fechaRaw  = trim((string) $request->input('fecha_inicio_depreciacion'));
        $catId     = trim((string) $request->input('categoria_id', ''));
        $ahora     = Carbon::now()->format('Ymd H:i:s');

        try {
            DB::beginTransaction();

            $obra = ActivoFijo::where('id', '=', $obraId)
                ->where('cod_empresa', '=', $empresaId)
                ->firstOrFail();

            $totalAcumulado = (float) DB::table('WEB.activosfijos')
                ->where('activo_principal', '=', $obra->id)
                ->where('estado', '=', 'OPERATIVO')
                ->sum('base_de_calculo');

            if ($totalAcumulado > 0) {
                $obra->base_de_calculo = $totalAcumulado;
                $obra->saldo_depreciar = $totalAcumulado;
            } elseif ((float) $obra->base_de_calculo > 0 && (float) $obra->saldo_depreciar <= 0) {
                $obra->saldo_depreciar = (float) $obra->base_de_calculo;
            }

            $ts                              = strtotime(str_replace('/', '-', $fechaRaw));
            $obra->fecha_inicio_depreciacion = date('Ymd', $ts);
            $obra->fecha_inicio              = date('Y-m-d', $ts);
            $obra->estado_depreciacion       = 'DEPRECIANDOSE';
            $obra->fecha_modificacion        = $ahora;

            if ($catId !== '') {
                $cat = CategoriaActivoFijo::find($catId);
                if ($cat) {
                    $obra->categoria_activo_fijo_id = $cat->id;
                    $dniTrab = trim((string) ($obra->COD_ASIGNA ?: $this->af_nro_documento_usuario()));
                    $cons    = $this->af_cuenta_debe_segun_trabajador($dniTrab, $empresaId);
                    $colDebe = $cons['cuenta_debe'];
                    if (!empty($cat->$colDebe)) {
                        $obra->cuenta_debe = $cat->$colDebe;
                        $obra->cuenta      = $cat->$colDebe;
                    }
                    if (!empty($cat->cuenta_haber)) {
                        $obra->cuenta_haber = $cat->cuenta_haber;
                    }
                }
            }

            $obra->save();
            DB::commit();

            return redirect('/gestion-almacen-activos/' . $idopcion)
                ->with('mensaje', '¡Obra culminada con éxito! Se inició la depreciación del activo ' . $obra->item_ple . ' con un costo consolidado de S/ ' . number_format((float) $obra->base_de_calculo, 2));
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error iniciando depreciación de obra', ['obra_id' => $obraId, 'error' => $e->getMessage()]);
            return redirect()->back()->with('errorurl', 'Ocurrió un error al iniciar depreciación: ' . $e->getMessage());
        }
    }

    /** Registrar activo fijo individual desde almacén (/registrar-activo-fijo/{idopcion}/{idproducto}/{iddocumento}/{cantidad}). */
    public function registrarActivoFijo(string $idopcion, string $idproducto, string $iddocumento, int $cantidad, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'anadir');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $empresaId       = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $idopcionDestino = $this->af_opcion_hash_por_pagina('gestion-almacen-activos-transferidos', 'ver') ?: $idopcion;

        if ($request->isMethod('post')) {
            $request->validate([
                'nomproducto'      => 'required|string|max:250',
                'producto_cat'     => 'required|string|max:50',
                'trab_asigna_bien' => 'required|string|max:30',
                'basedecalculo'    => 'required|numeric|min:0',
            ]);

            $categoriaId = trim((string) $request->input('producto_cat'));
            $categoria   = CategoriaActivoFijo::find($categoriaId);
            $consultaCat = $this->af_cuenta_debe_segun_trabajador(trim((string) $request->input('trab_asigna_bien')), $empresaId);

            if ($consultaCat['error']) {
                return redirect()->back()->withInput()->with('errorurl', $consultaCat['mensaje']);
            }
            $colDebe = $consultaCat['cuenta_debe'];

            $ahora     = Carbon::now()->format('Ymd H:i:s');
            $usuarioId = trim((string) (Session::get('usuario')->id ?? ''));
            $dniAsigna = $this->af_nro_documento_usuario();
            $nomAsigna = trim((string) (Session::get('usuario')->nombre ?? Session::get('usuario')->name ?? ''));
            $cantReg   = max(1, (int) $request->input('canproducto', 1));
            $tipoAct   = trim((string) $request->input('tipoactivo', 'INDIVIDUAL'));
            $fecEmisTs = strtotime(str_replace('/', '-', (string) $request->input('hfechaemision', date('Y-m-d'))));
            $fecIniRaw = trim((string) $request->input('fechainiciodepreciacion', ''));
            $fecIniVal = $fecIniRaw !== '' ? date('Ymd', strtotime(str_replace('/', '-', $fecIniRaw))) : null;
            $baseCalc  = (float) $request->input('basedecalculo', 0);
            $saldoIni  = (float) $request->input('saldoiniciodepreciacionacumulada', 0);

            if ($saldoIni > 0 && $saldoIni >= $baseCalc) {
                return redirect()->back()->withInput()->with('errorurl', 'El saldo inicial de depreciación acumulada no puede ser mayor o igual a la base de cálculo.');
            }

            try {
                DB::beginTransaction();

                $nIter = ($cantReg > 1 && $tipoAct !== 'COMPUESTO') ? $cantReg : 1;
                $ples  = (array) $request->input('itemples', []);

                for ($i = 0; $i < $nIter; $i++) {
                    $cab = new ActivoFijo();
                    $cab->id         = $this->af_crear_id_activo_fijo('WEB.activosfijos');
                    $cab->item_ple   = trim((string) ($ples[$i] ?? $request->input('itemple') ?: $this->generarItemPle(1)));
                    $cab->nombre     = trim((string) $request->input('nomproducto'));
                    $cab->observacion = trim((string) $request->input('observacion', ''));
                    $cab->estado     = trim((string) $request->input('estado', 'OPERATIVO'));
                    $cab->origen     = 'MANUAL';
                    $cab->ruc_empresa = trim((string) $request->input('hruc_empresa', ''));
                    $cab->factura    = trim((string) $request->input('hfactura', ''));
                    $cab->fecha_emision = date('Ymd', $fecEmisTs);
                    $cab->proveedor  = trim((string) $request->input('hproveedor', ''));
                    $cab->tipo_activo = $tipoAct === 'COMPUESTO' ? 'COMPUESTO' : ($categoria ? $categoria->nombre : $tipoAct);
                    $cab->estado_conservacion = trim((string) $request->input('estadoconservacion', 'BUENO'));
                    $cab->catnombre  = $categoria ? $categoria->nombre : '';
                    $cab->cuenta_debe  = $categoria ? ($categoria->$colDebe ?? '') : '';
                    $cab->cuenta_haber = $categoria ? ($categoria->cuenta_haber ?? '') : '';
                    $cab->base_de_calculo = $baseCalc;
                    $cab->saldo_inicio_depreciacion_acumulada = $saldoIni;
                    $cab->depreciacion_acumulada = $saldoIni;
                    $cab->fecha_inicio_depreciacion = $fecIniVal;
                    $cab->categoria_activo_fijo_id = $categoriaId;
                    $cab->usuario_id = $usuarioId;
                    $cab->fecha_registro = $ahora;
                    $cab->fecha_modificacion = $ahora;
                    $cab->cod_empresa = $empresaId;
                    $cab->cod_centro = 'CEN0000000000001';
                    $cab->estado_depreciacion = $saldoIni > 0 ? 'DEPRECIANDOSE' : 'SIN DEPRECIAR';
                    $cab->modalidad_adquisicion = 'COMPRA';
                    $cab->cod_producto = trim((string) $request->input('codproducto', $idproducto));
                    $cab->cod_documento_ctble = trim((string) $request->input('coddocumentoctble', $iddocumento));
                    $cab->cod_tabla = trim((string) $request->input('codtabla', ''));
                    $cab->cod_tabla_asoc = trim((string) $request->input('codtablaasoc', ''));
                    $cab->cantidad = $tipoAct === 'COMPUESTO' ? $cantReg : 1;
                    if ($tipoAct === 'COMPUESTO') {
                        $cab->activo_principal = trim((string) $request->input('activoprincipal', ''));
                    } else {
                        $cab->marca = is_array($request->input('marca')) ? trim((string) ($request->input('marca')[$i] ?? '')) : trim((string) $request->input('marca', ''));
                        $cab->modelo = is_array($request->input('modelo')) ? trim((string) ($request->input('modelo')[$i] ?? '')) : trim((string) $request->input('modelo', ''));
                        $cab->numero_serie = is_array($request->input('numero_serie')) ? trim((string) ($request->input('numero_serie')[$i] ?? '')) : trim((string) $request->input('numero_serie', ''));
                        $cab->descripcion = is_array($request->input('descripcion')) ? trim((string) ($request->input('descripcion')[$i] ?? '')) : trim((string) $request->input('descripcion', ''));
                    }
                    $cab->COD_ASIGNA = $dniAsigna;
                    $cab->CAD_ASIGNA = $nomAsigna;
                    $cab->COD_RECIBE = trim((string) $request->input('trab_asigna_bien'));
                    $cab->CAD_RECIBE = trim((string) $request->input('cad_trab_asigna_bien', ''));
                    $cab->cuenta = $cab->cuenta_debe;
                    $cab->ruc = $cab->ruc_empresa;
                    $cab->centro_data = 'CEN0000000000001';
                    $cab->centro_costo = 'Producción';
                    $cab->proceso = 'Pilado';
                    $cab->saldo_inicial = 0.00;
                    $cab->adiciones = $baseCalc;
                    $cab->baja_ejercicios_anteriores = 0.00;
                    $cab->bajas = 0.00;
                    $cab->valor_residual = 0.00;
                    $cab->fecha_adquision = date('Y-m-d', $fecEmisTs);
                    $cab->fecha_inicio = $fecIniVal ? date('Y-m-d', strtotime($fecIniVal)) : date('Y-m-d');
                    $cab->Dias_depreciar_nuevo_mes = 0.00;
                    $cab->saldo_inicio_depreciacion_acumulada_data = 0.00;
                    $cab->depreciacion_data = 0.00;
                    $cab->depreciacion_acumulada_data = 0.00;
                    $cab->depreciacion_por_hora = 0.00;
                    $cab->saldo_depreciar = $baseCalc - $saldoIni;
                    $cab->save();
                }

                DB::commit();
                return redirect('/gestion-almacen-activos-transferidos/' . $idopcionDestino)->with('mensaje', 'Activo transferido con éxito.');
            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('Error registrando activo fijo', ['error' => $e->getMessage()]);
                return redirect()->back()->withInput()->with('errorurl', 'Error al registrar activo: ' . $e->getMessage());
            }
        }

        $afModel  = new ActivoFijo();
        $prodList = $afModel->obtenerActivoFijoAlmacen($idproducto, $iddocumento);
        if (empty($prodList)) {
            return redirect('/gestion-almacen-activos/' . $idopcion)->with('errorurl', 'No se encontró el producto en el almacén de activos fijos.');
        }

        $producto    = $prodList[0];
        $productoCat = $afModel->obtenerCategoriaActivoFijo($producto);
        $cantDisp    = isset($producto->CAN_PRODUCTO) ? (int) $producto->CAN_PRODUCTO : $cantidad;
        $cantProd    = max(1, min($cantidad, $cantDisp > 0 ? $cantDisp : $cantidad));
        $anioDoc     = !empty($producto->FEC_EMISION) ? (int) date('Y', strtotime((string) $producto->FEC_EMISION)) : (int) date('Y');
        $regUit      = DB::table('WEB.uit_anual')->where('anio', '=', $anioDoc)->first();
        $cuartoUit   = $regUit ? (float) $regUit->cuarto_uit : 1337.50;
        $idcategoriasdatoscompra = implode(',', \App\Models\CategoriaActivoFijo::where('inddatoscompra', 1)->pluck('id')->toArray());

        return View::make('pages.activos_fijos.form_activo', [
            'modo'                        => 'registrar',
            'idopcion'                    => $idopcion,
            'producto'                    => $producto,
            'producto_cat'                => $productoCat,
            'cantidad_productos'          => $cantProd,
            'cuarto_uit'                  => $cuartoUit,
            'idcategoriasdatoscompra'     => $idcategoriasdatoscompra,
            'item_ple'                    => $this->generarItemPle($cantProd),
            'combo_categoria_activo_fijo' => $this->af_combo_categoria_activo_fijo('SELECCIONE OPCION'),
            'combo_obra'                  => $this->comboObras($empresaId),
            'combo_trabajadores'          => $this->comboTrabajadores($empresaId),
            'combo_estado_conservacion'   => $this->af_combo_estado_conservacion(),
            'combo_tipo_activo'           => ['INDIVIDUAL' => 'INDIVIDUAL', 'COMPUESTO' => 'COMPUESTO'],
            'combo_estado'                => ['OPERATIVO' => 'OPERATIVO', 'BAJA' => 'BAJA'],
        ]);
    }

    /** Modificar activo fijo (/modificar-activo-fijo/{idopcion}/{idactivofijo}). */
    public function modificarActivoFijo(string $idopcion, string $idactivofijo, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $empresaId  = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $activofijo = ActivoFijo::where('id', '=', $idactivofijo)
            ->where('cod_empresa', '=', $empresaId)
            ->firstOrFail();

        if ($request->isMethod('post')) {
            if ($this->user_url($idopcion, 'modificar') !== 'true') {
                return redirect()->back()->with('errorurl', 'No tiene permisos para modificar.');
            }
            $ahora = Carbon::now()->format('Ymd H:i:s');
            try {
                DB::beginTransaction();
                $activofijo->estado              = trim((string) $request->input('estado', $activofijo->estado));
                $activofijo->estado_conservacion = trim((string) $request->input('estadoconservacion', $activofijo->estado_conservacion));
                $activofijo->observacion         = trim((string) $request->input('observacion', $activofijo->observacion ?? ''));
                $activofijo->fecha_modificacion  = $ahora;

                if (trim((string) $activofijo->estado_depreciacion) === 'SIN DEPRECIAR' && $request->filled('fechainiciodepreciacion')) {
                    $activofijo->fecha_inicio_depreciacion = date('Ymd', strtotime(str_replace('/', '-', (string) $request->input('fechainiciodepreciacion'))));
                }
                if ($activofijo->estado === 'BAJA') {
                    $activofijo->fecha_baja = $ahora;
                }
                $activofijo->save();
                DB::commit();

                return redirect('/gestion-almacen-activos-transferidos/' . $idopcion)
                    ->with('mensaje', 'Se modificó con éxito el registro ' . $activofijo->item_ple);
            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('Error modificando activo fijo', ['id' => $idactivofijo, 'error' => $e->getMessage()]);
                return redirect()->back()->withInput()->with('errorurl', 'Error al modificar: ' . $e->getMessage());
            }
        }

        return View::make('pages.activos_fijos.form_activo', [
            'modo'                        => 'modificar',
            'idopcion'                    => $idopcion,
            'activofijo'                  => $activofijo,
            'combo_categoria_activo_fijo' => $this->af_combo_categoria_activo_fijo('SELECCIONE OPCION'),
            'combo_obra'                  => $this->comboObras($empresaId),
            'combo_trabajadores'          => $this->comboTrabajadores($empresaId),
            'combo_estado_conservacion'   => $this->af_combo_estado_conservacion(),
            'combo_tipo_activo'           => ['INDIVIDUAL' => 'INDIVIDUAL', 'COMPUESTO' => 'COMPUESTO', 'PRINCIPAL' => 'PRINCIPAL'],
            'combo_estado'                => ['OPERATIVO' => 'OPERATIVO', 'BAJA' => 'BAJA'],
        ]);
    }

    /** Registrar obra (/registrar-obra-activo-fijo/{idopcion}). */
    public function registrarObraActivoFijo(string $idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'anadir');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));

        if ($request->isMethod('post')) {
            $request->validate([
                'nomproducto'      => 'required|string|max:250',
                'categoria'        => 'required|string|max:50',
                'trab_asigna_bien' => 'required|string|max:30',
            ]);

            $ahora     = Carbon::now()->format('Ymd H:i:s');
            $usuarioId = trim((string) (Session::get('usuario')->id ?? ''));
            $categoria = CategoriaActivoFijo::find(trim((string) $request->input('categoria')));

            try {
                DB::beginTransaction();

                $cab = new ActivoFijo();
                $cab->id          = $this->af_crear_id_activo_fijo('WEB.activosfijos');
                $cab->item_ple    = trim((string) ($request->input('itemple') ?: $this->generarItemPle(1)));
                $cab->nombre      = trim((string) $request->input('nomproducto'));
                $cab->observacion = trim((string) $request->input('observacion', ''));
                $cab->estado      = trim((string) $request->input('estado', 'OPERATIVO'));
                $cab->origen      = 'MANUAL';
                $cab->tipo_activo = 'PRINCIPAL';
                $cab->base_de_calculo = (float) $request->input('basedecalculo', 0);
                $cab->saldo_inicio_depreciacion_acumulada = (float) $request->input('saldoiniciodepreciacionacumulada', 0);
                $cab->depreciacion_acumulada = (float) $request->input('saldoiniciodepreciacionacumulada', 0);
                $cab->estado_conservacion = trim((string) $request->input('estadoconservacion', 'BUENO'));
                $cab->categoria_activo_fijo_id = trim((string) $request->input('categoria'));
                $cab->fecha_inicio_depreciacion = ($categoria && (int) $categoria->inddepaut === 1 && $request->filled('fechainiciodepreciacion'))
                    ? date('Ymd', strtotime(str_replace('/', '-', (string) $request->input('fechainiciodepreciacion'))))
                    : null;
                $cab->usuario_id          = $usuarioId;
                $cab->fecha_registro      = $ahora;
                $cab->fecha_modificacion  = $ahora;
                $cab->cod_empresa         = $empresaId;
                $cab->cod_centro          = 'CEN0000000000001';
                $cab->estado_depreciacion = ((float) $request->input('saldoiniciodepreciacionacumulada', 0) > 0) ? 'DEPRECIANDOSE' : 'SIN DEPRECIAR';
                $cab->modalidad_adquisicion = 'OBRA';
                $cab->cantidad            = 1;
                $cab->COD_ASIGNA          = $this->af_nro_documento_usuario();
                $cab->CAD_ASIGNA          = trim((string) (Session::get('usuario')->nombre ?? Session::get('usuario')->name ?? ''));
                $cab->COD_RECIBE          = trim((string) $request->input('trab_asigna_bien'));
                $cab->CAD_RECIBE          = trim((string) $request->input('cad_trab_asigna_bien', ''));
                $cab->descripcion         = trim((string) $request->input('descripcion', ''));
                $cab->save();

                DB::commit();
                return redirect('/gestion-almacen-activos/' . $idopcion)->with('mensaje', 'Obra registrada con éxito.');
            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('Error registrando obra', ['error' => $e->getMessage()]);
                return redirect()->back()->withInput()->with('errorurl', 'Error al registrar obra: ' . $e->getMessage());
            }
        }

        return View::make('pages.activos_fijos.form_obra', [
            'modo'                        => 'registrar',
            'idopcion'                    => $idopcion,
            'item_ple'                    => $this->generarItemPle(1),
            'combo_categoria_activo_fijo' => $this->af_combo_categoria_activo_fijo('SELECCIONE OPCION'),
            'combo_trabajadores'          => $this->comboTrabajadores($empresaId),
            'combo_estado_conservacion'   => $this->af_combo_estado_conservacion(),
            'combo_estado'                => ['OPERATIVO' => 'OPERATIVO', 'BAJA' => 'BAJA'],
        ]);
    }

    /** Modificar obra (/modificar-obra/{idopcion}/{idactivofijo}). */
    public function modificarObra(string $idopcion, string $idactivofijo, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $empresaId  = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $activofijo = ActivoFijo::where('id', '=', $idactivofijo)
            ->where('cod_empresa', '=', $empresaId)
            ->firstOrFail();

        if ($request->isMethod('post')) {
            if ($this->user_url($idopcion, 'modificar') !== 'true') {
                return redirect()->back()->with('errorurl', 'No tiene permisos para modificar.');
            }
            $ahora = Carbon::now()->format('Ymd H:i:s');
            try {
                DB::beginTransaction();
                $activofijo->observacion         = trim((string) $request->input('observacion', ''));
                $activofijo->estado              = trim((string) $request->input('estado', $activofijo->estado));
                $activofijo->estado_conservacion = trim((string) $request->input('estadoconservacion', $activofijo->estado_conservacion));
                $activofijo->fecha_modificacion  = $ahora;

                if (trim((string) $activofijo->estado_depreciacion) === 'SIN DEPRECIAR' && $request->filled('fechainiciodepreciacion')) {
                    $activofijo->fecha_inicio_depreciacion = date('Ymd', strtotime(str_replace('/', '-', (string) $request->input('fechainiciodepreciacion'))));
                }
                if ($activofijo->estado === 'BAJA') {
                    $activofijo->fecha_baja = $ahora;
                }
                $activofijo->save();
                DB::commit();

                return redirect('/gestion-almacen-activos-transferidos/' . $idopcion)
                    ->with('mensaje', 'Se modificó con éxito la obra ' . $activofijo->item_ple);
            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('Error modificando obra', ['id' => $idactivofijo, 'error' => $e->getMessage()]);
                return redirect()->back()->withInput()->with('errorurl', 'Error al modificar obra: ' . $e->getMessage());
            }
        }

        $activosObra = DB::table('WEB.activosfijos')->where('activo_principal', '=', $idactivofijo)->where('estado', '=', 'OPERATIVO')->get();
        $bajasObra   = DB::table('WEB.activosfijos')->where('activo_principal', '=', $idactivofijo)->where('estado', '=', 'BAJA')->get();

        return View::make('pages.activos_fijos.form_obra', [
            'modo'                        => 'modificar',
            'idopcion'                    => $idopcion,
            'activofijo'                  => $activofijo,
            'activos_obra'                => $activosObra,
            'bajas_obra'                  => $bajasObra,
            'total_activos_obra'          => $activosObra->sum('base_de_calculo'),
            'total_bajas_obra'            => $bajasObra->sum('base_de_calculo'),
            'combo_categoria_activo_fijo' => $this->af_combo_categoria_activo_fijo('SELECCIONE OPCION'),
            'combo_trabajadores'          => $this->comboTrabajadores($empresaId),
            'combo_estado_conservacion'   => $this->af_combo_estado_conservacion(),
            'combo_estado'                => ['OPERATIVO' => 'OPERATIVO', 'BAJA' => 'BAJA'],
        ]);
    }

    /** Registrar activo compuesto (/registrar-activo-compuesto/{idopcion}/{iddocumento}). */
    public function registrarActivoCompuesto(string $idopcion, string $iddocumento, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'anadir');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $empresaId       = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $idopcionDestino = $this->af_opcion_hash_por_pagina('gestion-almacen-activos-transferidos', 'ver') ?: $idopcion;

        if ($request->isMethod('post')) {
            $itemsSel = $request->input('items_seleccionados', []);
            if (empty($itemsSel)) {
                return redirect()->back()->withInput()->with('errorurl', 'Debe seleccionar al menos un ítem de la factura.');
            }

            $fecEmisYmd = date('Y-m-d', strtotime((string) $request->input('hfechaemision')));
            if ($fecEmisYmd <= '2026-10-31') {
                return redirect()->back()->withInput()->with('errorurl', 'OPERACIÓN DENEGADA: El documento corresponde a un periodo cerrado (hasta 31/10/2026).');
            }

            $categoriaId = trim((string) $request->input('categoria'));
            $categoria   = CategoriaActivoFijo::find($categoriaId);
            $consultaCat = $this->af_cuenta_debe_segun_trabajador(trim((string) $request->input('trab_asigna_bien')), $empresaId);
            if ($consultaCat['error']) {
                return redirect()->back()->withInput()->with('errorurl', $consultaCat['mensaje']);
            }
            $colDebe   = $consultaCat['cuenta_debe'];
            $ahora     = Carbon::now()->format('Ymd H:i:s');
            $usuarioId = trim((string) (Session::get('usuario')->id ?? 'SISTEMA'));

            try {
                DB::beginTransaction();

                $idActivo   = $this->af_crear_id_activo_fijo('WEB.activosfijos');
                $itemPle    = (string) $this->generarItemPle(1);
                $cantidades = $request->input('cantidades', []);
                $precios    = $request->input('precios', []);
                $nombres    = $request->input('nombres', []);
                $baseTotal  = 0.0;

                foreach ($itemsSel as $codProd) {
                    $cant     = isset($cantidades[$codProd]) ? (float) $cantidades[$codProd] : 1.0;
                    $prec     = isset($precios[$codProd]) ? (float) $precios[$codProd] : 0.0;
                    $nom      = isset($nombres[$codProd]) ? trim((string) $nombres[$codProd]) : '';
                    $totalIt  = round($cant * $prec, 4);
                    $baseTotal += $totalIt;

                    DB::table('WEB.activosfijos_detalle')->insert([
                        'activofijo_id'       => $idActivo,
                        'cod_documento_ctble' => $iddocumento,
                        'cod_orden'           => null,
                        'cod_producto'        => $codProd,
                        'nombre_producto'     => $nom,
                        'cantidad'            => $cant,
                        'precio_unitario'     => $prec,
                        'total_item'          => $totalIt,
                        'fecha_creacion'      => $ahora,
                        'usuario_creacion'    => $usuarioId,
                    ]);
                }

                $fecIniRaw = trim((string) $request->input('fechainiciodepreciacion', ''));
                $fecIniVal = $fecIniRaw !== '' ? date('Ymd', strtotime(str_replace('/', '-', $fecIniRaw))) : null;

                $cab = new ActivoFijo();
                $cab->id          = $idActivo;
                $cab->item_ple    = $itemPle;
                $cab->nombre      = trim((string) $request->input('nomproducto'));
                $cab->observacion = trim((string) $request->input('observacion', ''));
                $cab->estado      = 'OPERATIVO';
                $cab->origen      = 'MANUAL';
                $cab->ruc_empresa = trim((string) $request->input('hruc_empresa', ''));
                $cab->factura     = trim((string) $request->input('hfactura', ''));
                $cab->fecha_emision = date('Ymd', strtotime($fecEmisYmd));
                $cab->proveedor   = trim((string) $request->input('hproveedor', ''));
                $cab->tipo_activo = 'COMPUESTO';
                $cab->activo_principal = trim((string) $request->input('activoprincipal', ''));
                $cab->estado_conservacion = trim((string) $request->input('estadoconservacion', 'BUENO'));
                $cab->base_de_calculo = $baseTotal;
                $cab->saldo_inicio_depreciacion_acumulada = 0.0;
                $cab->depreciacion_acumulada = 0.0;
                $cab->cantidad    = 1;
                $cab->modalidad_adquisicion = 'COMPRA';
                $cab->catnombre   = $categoria ? $categoria->nombre : 'COMPUESTO';
                $cab->cuenta_debe = $categoria ? ($categoria->$colDebe ?? '333111') : '333111';
                $cab->cuenta_haber = $categoria ? ($categoria->cuenta_haber ?? '395211') : '395211';
                $cab->categoria_activo_fijo_id = $categoriaId;
                $cab->fecha_inicio_depreciacion = $fecIniVal;
                $cab->estado_depreciacion = 'SIN DEPRECIAR';
                $cab->cod_empresa = $empresaId;
                $cab->cod_centro  = 'CEN0000000000001';
                $cab->COD_ASIGNA  = $this->af_nro_documento_usuario();
                $cab->CAD_ASIGNA  = trim((string) (Session::get('usuario')->nombre ?? Session::get('usuario')->name ?? ''));
                $cab->COD_RECIBE  = trim((string) $request->input('trab_asigna_bien'));
                $cab->CAD_RECIBE  = trim((string) $request->input('cad_trab_asigna_bien', ''));
                $cab->cod_documento_ctble = $iddocumento;
                $cab->usuario_id  = $usuarioId;
                $cab->fecha_registro = $ahora;
                $cab->fecha_modificacion = $ahora;
                $cab->cuenta      = $cab->cuenta_debe;
                $cab->ruc         = $cab->ruc_empresa;
                $cab->centro_data = 'CEN0000000000001';
                $cab->centro_costo = 'Producción';
                $cab->proceso     = 'Pilado';
                $cab->saldo_inicial = 0.00;
                $cab->adiciones   = $baseTotal;
                $cab->baja_ejercicios_anteriores = 0.00;
                $cab->bajas       = 0.00;
                $cab->valor_residual = 0.00;
                $cab->fecha_adquision = $fecEmisYmd;
                $cab->fecha_inicio = $fecIniVal ? date('Y-m-d', strtotime($fecIniVal)) : date('Y-m-d');
                $cab->Dias_depreciar_nuevo_mes = 0.00;
                $cab->saldo_inicio_depreciacion_acumulada_data = 0.00;
                $cab->depreciacion_data = 0.00;
                $cab->depreciacion_acumulada_data = 0.00;
                $cab->depreciacion_por_hora = 0.00;
                $cab->saldo_depreciar = $baseTotal;
                $cab->save();

                DB::commit();
                return redirect('/gestion-almacen-activos-transferidos/' . $idopcionDestino)
                    ->with('mensaje', 'Activo Compuesto transferido con éxito (Costo total: S/ ' . number_format($baseTotal, 2) . ' con ' . count($itemsSel) . ' ítems).');
            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('Error registrando activo compuesto', ['error' => $e->getMessage()]);
                return redirect()->back()->withInput()->with('errorurl', 'Error al registrar activo compuesto: ' . $e->getMessage());
            }
        }

        $todos = DB::select("EXEC WEB.LISTAR_ACTIVOS_FIJOS_NEWPRC ' ', ' '");
        $itemsDoc = collect($todos)->filter(fn($it) => trim((string) ($it->COD_DOCUMENTO_CTBLE ?? '')) === trim($iddocumento))->values()->all();

        if (empty($itemsDoc)) {
            return redirect('/gestion-almacen-activos/' . $idopcion)->with('errorurl', 'No se encontraron ítems disponibles en el documento seleccionado.');
        }

        $docCab = $itemsDoc[0];
        if (substr((string) $docCab->FEC_EMISION, 0, 10) <= '2026-10-31') {
            return redirect('/gestion-almacen-activos/' . $idopcion)->with('errorurl', 'OPERACIÓN DENEGADA: El documento corresponde a un periodo cerrado (hasta 31/10/2026).');
        }

        $anioDoc   = (int) date('Y', strtotime((string) $docCab->FEC_EMISION));
        $regUit    = DB::table('WEB.uit_anual')->where('anio', '=', $anioDoc)->first();
        $cuartoUit = $regUit ? (float) $regUit->cuarto_uit : 1337.50;

        return View::make('pages.activos_fijos.form_compuesto', [
            'idopcion'                    => $idopcion,
            'iddocumento'                 => $iddocumento,
            'item_ple'                    => $this->generarItemPle(1),
            'doc_cabecera'                => $docCab,
            'items_documento'             => $itemsDoc,
            'cuarto_uit'                  => $cuartoUit,
            'combo_categoria_activo_fijo' => $this->af_combo_categoria_activo_fijo('SELECCIONE OPCION'),
            'combo_obra'                  => $this->comboObras($empresaId),
            'combo_trabajadores'          => $this->comboTrabajadores($empresaId),
            'combo_estado_conservacion'   => $this->af_combo_estado_conservacion(),
        ]);
    }
}
