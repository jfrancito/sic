<?php

namespace App\Http\Controllers;

use App\Facades\Hashids;
use App\Traits\FlujoCajaItemTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * FlujoCajaItemController
 * Opción: registro-flujo-item (migrada desde FlujoCajaItemController de meta).
 * Pestaña 1: Flujo Caja (CON.FLUJO_CAJA + CON.FLUJO_CAJA_ITEM_MOV)
 * Pestaña 2: Ítem Movimiento (CON.ITEM_MOVIMIENTO + CON.ITEM_MOV_CTA_CTBLE)
 * Con replicación automática en todas las empresas activas de STD.EMPRESA.
 */
class FlujoCajaItemController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use FlujoCajaItemTraits;

    /** Pantalla principal con pestañas: Flujo Caja e Ítem Movimiento. */
    public function actionRegistroFlujoItem(string $idopcion = '')
    {
        if (trim($idopcion) === '') {
            $op = DB::table('WEB.opciones')->where('pagina', '=', 'registro-flujo-item')->first();
            $idopcion = $op ? Hashids::encode((int) substr(trim((string) $op->id), -8)) : 'QOq';
        }

        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Registro de Flujo Caja e Ítem Movimiento');

        $codEmpresa    = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $codCentro     = $this->fci_cod_centro();
        $comboEmpresas = $this->fci_combo_empresas();
        $comboTiposF   = $this->gn_combo_categoria('TIPO_FLUJO', 'SELECCIONE OPCION', '');
        $comboTiposIM  = $this->gn_combo_categoria('TIPO_ITEM_MOVIMIENTO', 'SELECCIONE OPCION', '');

        $listaFlujoCaja      = $this->fci_listar_flujo_caja($codEmpresa);
        $listaItemMovimiento = $this->fci_listar_item_movimiento($codEmpresa, false);

        return View::make('pages.flujo_caja_item.lista', [
            'idopcion'              => $idopcion,
            'cod_empresa'           => $codEmpresa,
            'cod_centro'            => $codCentro,
            'combo_empresas'        => $comboEmpresas,
            'combo_tipos_flujo'     => $comboTiposF,
            'combo_tipos_item_mov'  => $comboTiposIM,
            'lista_flujo_caja'      => $listaFlujoCaja,
            'lista_item_movimiento' => $listaItemMovimiento,
            'anio_actual'           => (int) Carbon::now()->year,
        ]);
    }

    // =========================================================================
    // TAB 1: FLUJO CAJA
    // =========================================================================

    public function actionAjaxListarFlujoCaja(Request $request)
    {
        $codEmpr = trim((string) $request->input('cod_empr', Session::get('empresa')->COD_EMPR ?? ''));

        return response()->json([
            'success' => true,
            'data'    => $this->fci_listar_flujo_caja($codEmpr),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxDetalleFlujoCaja(Request $request)
    {
        $codFlujoCaja = trim((string) $request->input('cod_flujo_caja', ''));
        $codEmpr      = trim((string) $request->input('cod_empr', Session::get('empresa')->COD_EMPR ?? ''));

        $items = DB::select(
            'EXEC CON.FLUJO_CAJA_ITEM_MOV_LISTAR ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?',
            ['GEN', '', $codEmpr, '', $codFlujoCaja, '', '', '', '', '', 1]
        );

        return response()->json([
            'success' => true,
            'items'   => $items,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxValidarItemEnFlujo(Request $request)
    {
        $codItemMov = trim((string) $request->input('cod_item_mov', ''));
        $codEmpr    = trim((string) $request->input('cod_empr', Session::get('empresa')->COD_EMPR ?? ''));
        $codCentro  = $this->fci_cod_centro();

        $det = DB::select(
            'EXEC CON.FLUJO_CAJA_ITEM_MOV_LISTAR ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?',
            ['GEN', '', $codEmpr, $codCentro, '', '', $codItemMov, '', '', '', 1]
        );

        return response()->json([
            'existe'     => count($det) > 0,
            'flujo_caja' => count($det) > 0 ? trim((string) ($det[0]->TXT_FLUJO_CAJA ?? '')) : '',
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxGuardarFlujoCaja(Request $request)
    {
        $codFlujoCaja = trim((string) $request->input('cod_flujo_caja', ''));
        $idopcion     = (string) $request->input('idopcion', '');
        $permiso      = $codFlujoCaja !== '' ? 'modificar' : 'anadir';

        if ($idopcion !== '' && $this->user_url($idopcion, $permiso) !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para guardar aquí.'], 403);
        }

        $request->validate([
            'nombre'             => 'required|string|max:200',
            'cod_tipo_flujo'     => 'required|string|max:50',
            'ind_ingreso_egreso' => 'required|in:1,-1',
            'codigo'             => 'nullable|string|max:20',
            'ind_activo'         => 'required|in:0,1',
            'cod_estado'         => 'nullable|in:0,1',
        ], [
            'nombre.required'         => 'Por favor, ingrese un nombre válido.',
            'cod_tipo_flujo.required' => 'Por favor, seleccione tipo de flujo.',
        ]);

        $codUsuario   = $this->fci_cod_usuario();
        $codCentro    = $this->fci_cod_centro();
        $codEmprOrig  = trim((string) $request->input('cod_empr', Session::get('empresa')->COD_EMPR ?? ''));
        $codigo       = mb_strtoupper(trim((string) ($request->input('codigo', '') ?? '')), 'UTF-8');
        $nombre       = mb_strtoupper(trim((string) $request->input('nombre', '')), 'UTF-8');
        $indIngEgr    = (int) $request->input('ind_ingreso_egreso', 1);
        $glosa        = trim((string) ($request->input('glosa', '') ?? ''));
        $codTipoFlujo = trim((string) $request->input('cod_tipo_flujo', ''));
        $indActivo    = (int) $request->input('ind_activo', 1);
        $codEstado    = (int) $request->input('cod_estado', 1);
        $items        = $request->input('items', []);

        if ($codFlujoCaja === '') {
            $duplicado = DB::table('CON.FLUJO_CAJA')
                ->where('COD_EMPR', '=', $codEmprOrig)
                ->where('TXT_NOMBRE', '=', $nombre)
                ->where('IND_INGRESO_EGRESO', '=', $indIngEgr)
                ->where('COD_ESTADO', '=', 1)
                ->where('IND_ACTIVO', '=', 1)
                ->exists();

            if ($duplicado) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe un Flujo de Caja activo con ese nombre y movimiento en esta empresa.',
                ], 422);
            }
        }

        $empresas = $this->fci_empresas_activas($codEmprOrig);

        try {
            DB::statement('SET LOCK_TIMEOUT 5000;');
            $codigoPrincipal = $codFlujoCaja;

            foreach ($empresas as $emp) {
                $idFlujoEmp = '';
                if ($emp === $codEmprOrig && $codFlujoCaja !== '') {
                    $idFlujoEmp = $codFlujoCaja;
                } else {
                    $existente = DB::table('CON.FLUJO_CAJA')
                        ->where('COD_EMPR', '=', $emp)
                        ->where('TXT_NOMBRE', '=', $nombre)
                        ->where('IND_INGRESO_EGRESO', '=', $indIngEgr)
                        ->value('COD_FLUJO_CAJA');
                    if ($existente) {
                        $idFlujoEmp = trim((string) $existente);
                    }
                }

                $res = DB::select(
                    'SET NOCOUNT ON; EXEC CON.FLUJO_CAJA_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?',
                    [
                        'I',
                        $idFlujoEmp,
                        $emp,
                        $codCentro,
                        $codigo,
                        $nombre,
                        $indIngEgr,
                        $glosa,
                        '',
                        '',
                        $codEstado,
                        $codUsuario,
                        $codTipoFlujo,
                        $indActivo,
                    ]
                );

                $nuevoCodigo = $idFlujoEmp;
                if (!empty($res)) {
                    $first       = (array) $res[0];
                    $nuevoCodigo = trim((string) (reset($first) ?: $idFlujoEmp));
                }
                if ($emp === $codEmprOrig) {
                    $codigoPrincipal = $nuevoCodigo;
                }

                if (is_array($items)) {
                    foreach ($items as $item) {
                        $codDet    = ($emp === $codEmprOrig) ? trim((string) ($item['cod_flujo_caja_item_mov'] ?? '')) : '';
                        $codIm     = trim((string) ($item['cod_item_mov'] ?? ''));
                        $txtIm     = trim((string) ($item['item_mov'] ?? ''));
                        $codEstado = !empty($item['cod_estado']) ? 1 : 0;

                        if ($emp !== $codEmprOrig) {
                            $imDest = DB::table('CON.ITEM_MOVIMIENTO')
                                ->where('COD_EMPR', '=', $emp)
                                ->where('TXT_NOMBRE', '=', $txtIm)
                                ->where('IND_INGRESO_EGRESO', '=', $indIngEgr)
                                ->where('COD_ESTADO', '=', 1)
                                ->value('COD_ITEM_MOVIMIENTO');
                            if (!$imDest) {
                                continue;
                            }
                            $codIm = trim((string) $imDest);

                            $detDest = DB::table('CON.FLUJO_CAJA_ITEM_MOV')
                                ->where('COD_EMPR', '=', $emp)
                                ->where('COD_FLUJO_CAJA', '=', $nuevoCodigo)
                                ->where('COD_ITEM_MOV', '=', $codIm)
                                ->value('COD_FLUJO_CAJA_ITEM_MOV');
                            if ($detDest) {
                                $codDet = trim((string) $detDest);
                            }
                        }

                        if ($codDet === '' && $codEstado === 0) {
                            continue;
                        }

                        DB::statement(
                            'EXEC CON.FLUJO_CAJA_ITEM_MOV_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?',
                            [
                                'I',
                                $codDet,
                                $emp,
                                $codCentro,
                                $nuevoCodigo,
                                $nombre,
                                $codIm,
                                $txtIm,
                                '',
                                '',
                                $codEstado,
                                $codUsuario,
                            ]
                        );
                    }
                }
            }

            return response()->json([
                'success'        => true,
                'cod_flujo_caja' => $codigoPrincipal,
                'message'        => 'Flujo de Caja guardado y replicado correctamente.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error guardando Flujo Caja', [
                'empresa_id' => $codEmprOrig,
                'usuario'    => $codUsuario,
                'nombre'     => $nombre,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al guardar el Flujo de Caja');
        }
    }

    public function actionAjaxEliminarFlujoCaja(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'eliminar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para eliminar aquí.'], 403);
        }

        $request->validate([
            'cod_flujo_caja' => 'required|string|max:50',
        ]);

        $codUsuario   = $this->fci_cod_usuario();
        $codCentro    = $this->fci_cod_centro();
        $codFlujoCaja = trim((string) $request->input('cod_flujo_caja', ''));
        $codEmprOrig  = trim((string) $request->input('cod_empr', Session::get('empresa')->COD_EMPR ?? ''));
        $nombre       = trim((string) $request->input('nombre', ''));
        $indIngEgr    = (int) $request->input('ind_ingreso_egreso', 1);
        $empresas     = $this->fci_empresas_activas($codEmprOrig);

        DB::beginTransaction();
        try {
            foreach ($empresas as $emp) {
                $idDel = ($emp === $codEmprOrig)
                    ? $codFlujoCaja
                    : DB::table('CON.FLUJO_CAJA')
                        ->where('COD_EMPR', '=', $emp)
                        ->where('TXT_NOMBRE', '=', $nombre)
                        ->where('IND_INGRESO_EGRESO', '=', $indIngEgr)
                        ->where('COD_ESTADO', '=', 1)
                        ->value('COD_FLUJO_CAJA');

                if ($idDel) {
                    DB::statement(
                        'EXEC CON.FLUJO_CAJA_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?',
                        ['D', trim((string) $idDel), $emp, $codCentro, '', '', 0, '', '', '', 0, $codUsuario, '', 0]
                    );
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Flujo de Caja eliminado correctamente en todas las empresas.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error eliminando Flujo Caja', [
                'empresa_id' => $codEmprOrig,
                'usuario'    => $codUsuario,
                'id'         => $codFlujoCaja,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al eliminar el Flujo de Caja');
        }
    }

    // =========================================================================
    // TAB 2: ÍTEM MOVIMIENTO
    // =========================================================================

    public function actionAjaxListarItemMovimiento(Request $request)
    {
        $codEmpr     = trim((string) $request->input('cod_empr', Session::get('empresa')->COD_EMPR ?? ''));
        $soloActivos = filter_var($request->input('solo_activos', false), FILTER_VALIDATE_BOOLEAN);

        return response()->json([
            'success' => true,
            'data'    => $this->fci_listar_item_movimiento($codEmpr, $soloActivos),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxDetalleItemMovimiento(Request $request)
    {
        $codItemMov = trim((string) $request->input('cod_item_mov', ''));

        $cuentas = DB::select(
            'EXEC CON.ITEM_MOV_CTA_CTBLE_LISTAR ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?',
            ['GEN', '', '', '', $codItemMov, 0, '', '', '', '', '', 1]
        );

        return response()->json([
            'success' => true,
            'cuentas' => $cuentas,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxListarCuentasContables(Request $request)
    {
        $codEmpr   = trim((string) $request->input('cod_empr', Session::get('empresa')->COD_EMPR ?? ''));
        $ejercicio = (int) $request->input('ejercicio', Carbon::now()->year);

        $cuentas = DB::table('CON.CUENTA_CONTABLE')
            ->where('COD_EMPR', '=', $codEmpr)
            ->where('EJERCICIO', '=', $ejercicio)
            ->where('COD_ESTADO', '=', 1)
            ->select('NRO_CUENTA', 'TXT_DESCRIPCION', 'IND_GASTO_FUNCION', 'IND_MOVIMIENTO')
            ->orderBy('NRO_CUENTA', 'asc')
            ->get();

        $ctaGasto   = [];
        $ctaFuncion = [];
        $ctaOtros   = [];

        foreach ($cuentas as $c) {
            $nro  = trim((string) $c->NRO_CUENTA);
            $desc = trim((string) $c->TXT_DESCRIPCION);
            if (strlen($nro) === 6) {
                $ctaGasto[] = ['nro' => $nro, 'desc' => $desc];
            }
            if ((int) $c->IND_GASTO_FUNCION === 1) {
                $ctaFuncion[] = ['nro' => $nro, 'desc' => $desc];
            }
            if ((int) $c->IND_MOVIMIENTO === 1 && (str_starts_with($nro, '14') || str_starts_with($nro, '41') || str_starts_with($nro, '16'))) {
                $ctaOtros[] = ['nro' => $nro, 'desc' => $desc];
            }
        }

        return response()->json([
            'success'     => true,
            'cta_gasto'   => $ctaGasto,
            'cta_funcion' => $ctaFuncion,
            'cta_otros'   => $ctaOtros,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxGuardarItemMovimiento(Request $request)
    {
        $codItemMov = trim((string) $request->input('cod_item_mov', ''));
        $idopcion   = (string) $request->input('idopcion', '');
        $permiso    = $codItemMov !== '' ? 'modificar' : 'anadir';

        if ($idopcion !== '' && $this->user_url($idopcion, $permiso) !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para guardar aquí.'], 403);
        }

        $request->validate([
            'nombre'            => 'required|string|max:200',
            'cod_tipo_item_mov' => 'required|string|max:50',
            'ingreso_egreso'    => 'required|in:1,-1',
            'codigo'            => 'nullable|string|max:20',
            'ind_activo'        => 'required|in:0,1',
            'cod_estado'        => 'nullable|in:0,1',
        ], [
            'nombre.required'            => 'Ingrese un nombre para el ítem movimiento.',
            'cod_tipo_item_mov.required' => 'Seleccione el tipo de Ítem Movimiento.',
        ]);

        $codUsuario     = $this->fci_cod_usuario();
        $codCentro      = $this->fci_cod_centro();
        $codEmprOrig    = trim((string) $request->input('cod_empr', Session::get('empresa')->COD_EMPR ?? ''));
        $codigo         = mb_strtoupper(trim((string) ($request->input('codigo', '') ?? '')), 'UTF-8');
        $nombre         = mb_strtoupper(trim((string) $request->input('nombre', '')), 'UTF-8');
        $ingresoEgreso  = (int) $request->input('ingreso_egreso', 1);
        $codTipoItemMov = trim((string) $request->input('cod_tipo_item_mov', ''));
        $txtTipoItemMov = trim((string) $request->input('txt_tipo_item_mov', ''));
        $glosa          = trim((string) ($request->input('glosa', '') ?? ''));
        $indActivo      = (int) $request->input('ind_activo', 1);
        $codEstado      = (int) $request->input('cod_estado', 1);
        $cuentas        = $request->input('cuentas', []);

        if ($codItemMov === '') {
            $duplicado = DB::table('CON.ITEM_MOVIMIENTO')
                ->where('COD_EMPR', '=', $codEmprOrig)
                ->where('TXT_NOMBRE', '=', $nombre)
                ->where('IND_INGRESO_EGRESO', '=', $ingresoEgreso)
                ->where('COD_ESTADO', '=', 1)
                ->where('IND_ACTIVO', '=', 1)
                ->exists();

            if ($duplicado) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe un Ítem Movimiento activo con ese nombre y movimiento en esta empresa.',
                ], 422);
            }
        }

        $empresas = $this->fci_empresas_activas($codEmprOrig);

        try {
            DB::statement('SET LOCK_TIMEOUT 5000;');
            $codigoPrincipal = $codItemMov;

            foreach ($empresas as $emp) {
                $idItemEmp = '';
                if ($emp === $codEmprOrig && $codItemMov !== '') {
                    $idItemEmp = $codItemMov;
                } else {
                    $existente = DB::table('CON.ITEM_MOVIMIENTO')
                        ->where('COD_EMPR', '=', $emp)
                        ->where('TXT_NOMBRE', '=', $nombre)
                        ->where('IND_INGRESO_EGRESO', '=', $ingresoEgreso)
                        ->value('COD_ITEM_MOVIMIENTO');
                    if ($existente) {
                        $idItemEmp = trim((string) $existente);
                    }
                }

                $res = DB::select(
                    'SET NOCOUNT ON; EXEC CON.ITEM_MOVIMIENTO_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?',
                    [
                        'I',
                        $idItemEmp,
                        $emp,
                        $codCentro,
                        $codigo,
                        $nombre,
                        $ingresoEgreso,
                        $glosa,
                        $codTipoItemMov,
                        $txtTipoItemMov,
                        '',
                        '',
                        $codEstado,
                        $codUsuario,
                        $indActivo,
                    ]
                );

                $nuevoCodigo = $idItemEmp;
                if (!empty($res)) {
                    $first       = (array) $res[0];
                    $nuevoCodigo = trim((string) (reset($first) ?: $idItemEmp));
                }
                if ($emp === $codEmprOrig) {
                    $codigoPrincipal = $nuevoCodigo;
                }

                if (is_array($cuentas)) {
                    foreach ($cuentas as $cta) {
                        $codDet    = ($emp === $codEmprOrig) ? trim((string) ($cta['cod_item_mov_cta_ctble'] ?? '')) : '';
                        $ejercicio = (int) ($cta['ejercicio'] ?? Carbon::now()->year);
                        $ctaGasto  = trim((string) ($cta['cuenta_gasto'] ?? ''));
                        $ctaFunc   = trim((string) ($cta['cuenta_funcion'] ?? ''));
                        $ctaOtros  = trim((string) ($cta['cuenta_otros'] ?? ''));
                        $codEstado = !empty($cta['cod_estado']) ? 1 : 0;

                        if ($emp !== $codEmprOrig) {
                            $detDest = DB::table('CON.ITEM_MOV_CTA_CTBLE')
                                ->where('COD_EMPR', '=', $emp)
                                ->where('COD_ITEM_MOVIMIENTO', '=', $nuevoCodigo)
                                ->where('EJERCICIO', '=', $ejercicio)
                                ->value('COD_ITEM_MOV_CTA_CTBLE');
                            if ($detDest) {
                                $codDet = trim((string) $detDest);
                            }
                        }

                        if ($codDet === '' && $codEstado === 0) {
                            continue;
                        }

                        DB::statement(
                            'EXEC CON.ITEM_MOV_CTA_CTBLE_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?',
                            [
                                'I',
                                $codDet,
                                $emp,
                                $codCentro,
                                $nuevoCodigo,
                                $ejercicio,
                                $ctaGasto,
                                $ctaFunc,
                                $ctaOtros,
                                '',
                                '',
                                $codEstado,
                                $codUsuario,
                            ]
                        );
                    }
                }
            }

            return response()->json([
                'success'      => true,
                'cod_item_mov' => $codigoPrincipal,
                'message'      => 'Ítem Movimiento guardado y replicado correctamente.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error guardando Ítem Movimiento', [
                'empresa_id' => $codEmprOrig,
                'usuario'    => $codUsuario,
                'nombre'     => $nombre,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al guardar el Ítem Movimiento');
        }
    }

    public function actionAjaxEliminarItemMovimiento(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'eliminar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para eliminar aquí.'], 403);
        }

        $request->validate([
            'cod_item_mov' => 'required|string|max:50',
        ]);

        $codUsuario    = $this->fci_cod_usuario();
        $codCentro     = $this->fci_cod_centro();
        $codItemMov    = trim((string) $request->input('cod_item_mov', ''));
        $codEmprOrig   = trim((string) $request->input('cod_empr', Session::get('empresa')->COD_EMPR ?? ''));
        $nombre        = trim((string) $request->input('nombre', ''));
        $ingresoEgreso = (int) $request->input('ingreso_egreso', 1);
        $empresas      = $this->fci_empresas_activas($codEmprOrig);

        DB::beginTransaction();
        try {
            foreach ($empresas as $emp) {
                $idDel = ($emp === $codEmprOrig)
                    ? $codItemMov
                    : DB::table('CON.ITEM_MOVIMIENTO')
                        ->where('COD_EMPR', '=', $emp)
                        ->where('TXT_NOMBRE', '=', $nombre)
                        ->where('IND_INGRESO_EGRESO', '=', $ingresoEgreso)
                        ->where('COD_ESTADO', '=', 1)
                        ->value('COD_ITEM_MOVIMIENTO');

                if ($idDel) {
                    DB::statement(
                        'EXEC CON.ITEM_MOVIMIENTO_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?',
                        ['D', trim((string) $idDel), $emp, $codCentro, '', '', 0, '', '', '', '', '', 0, $codUsuario, 0]
                    );
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Ítem Movimiento eliminado correctamente en todas las empresas.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error eliminando Ítem Movimiento', [
                'empresa_id' => $codEmprOrig,
                'usuario'    => $codUsuario,
                'id'         => $codItemMov,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al eliminar el Ítem Movimiento');
        }
    }
}
