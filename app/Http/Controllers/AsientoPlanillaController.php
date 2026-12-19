<?php

namespace App\Http\Controllers;

use App\Models\AjustePlame;
use App\Models\PlanillaGratificacion;
use App\Models\PlanContable;
use App\Models\VerificacionPlanilla;
use App\Traits\AsientoPlanillaTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * AsientoPlanillaController
 * Opción: gestion-asiento-planilla ("Asiento Laborales" migrado desde PlanillaController de meta).
 */
class AsientoPlanillaController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use AsientoPlanillaTraits;

    /** Pantalla principal: Lista de Periodos para Asientos Laborales. */
    public function actionListarAsientoPlanilla(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Lista de Asientos Laborales');

        $codEmprOsiris   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaPlanilla = $this->ap_planilla_cod_empresa($codEmprOsiris);
        $listaPeriodos   = [];
        $comboAnios      = ['' => 'SELECCIONE OPCION'];

        try {
            $listaPeriodos = $this->ap_listar_periodos($codEmprOsiris);
            $comboAnios    = $this->ap_combo_anios($codEmprOsiris);
        } catch (\Throwable $e) {
            Log::error('Error cargando periodos de asiento planilla', [
                'empresa_id' => $codEmprOsiris,
                'error'      => $e->getMessage(),
            ]);
        }

        return View::make('pages.asiento_planilla.lista', [
            'idopcion'          => $idopcion,
            'listaperiodo'      => $listaPeriodos,
            'combo_anios'       => $comboAnios,
            'empresa_id'        => $empresaPlanilla,
            'tiene_empresa_pla' => ($empresaPlanilla !== ''),
        ]);
    }

    /** Recarga AJAX JSON de periodos contables para Tabulator. */
    public function actionAjaxListarPeriodosPlanilla(Request $request)
    {
        $idopcion = trim((string) $request->input('idopcion', ''));
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para consultar periodos.'], 403);
        }

        $codEmprOsiris = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $anio          = trim((string) $request->input('anio', ''));

        try {
            $lista = $this->ap_listar_periodos($codEmprOsiris, $anio);

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error AJAX listando periodos asiento planilla', [
                'empresa_id' => $codEmprOsiris,
                'anio'       => $anio,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo obtener la lista de periodos');
        }
    }

    /** 01. Modal AJAX: Verificación y generación de ajustes de Gratificación/CTS. */
    public function actionAjaxModalListarCrearVerificacionPlanilla(Request $request)
    {
        $idopcion  = trim((string) ($request->input('data_opcion') ?: $request->input('idopcion', '')));
        $idperiodo = trim((string) $request->input('data_codperiodo', ''));

        if ($idopcion !== '' && $this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ejecutar la verificación.'], 403);
        }

        $codEmprOsiris   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaPlanilla = $this->ap_planilla_cod_empresa($codEmprOsiris);
        $periodoActual   = $this->ap_obtener_periodo_contable($idperiodo, $codEmprOsiris);

        if (!$periodoActual) {
            return View::make('pages.asiento_planilla.partials.modal_verificacion', [
                'periodoactual' => null,
                'idopcion'      => $idopcion,
                'mensaje_error' => 'El periodo seleccionado no existe o no pertenece a la empresa activa.',
            ]);
        }

        if ($empresaPlanilla === '') {
            return View::make('pages.asiento_planilla.partials.modal_verificacion', [
                'periodoactual' => $periodoActual,
                'idopcion'      => $idopcion,
                'mensaje_error' => 'La empresa activa no tiene equivalencia configurada en la base de Planillas.',
            ]);
        }

        DB::beginTransaction();
        try {
            if ((int) $periodoActual->COD_MES === 1) {
                $periodoNov = $this->ap_obtener_periodo_por_anio_mes((int) $periodoActual->COD_ANIO - 1, 11, $codEmprOsiris);
                $periodoDic = $this->ap_obtener_periodo_por_anio_mes((int) $periodoActual->COD_ANIO - 1, 12, $codEmprOsiris);
                $periodos   = array_values(array_filter([
                    $periodoNov ? $periodoNov->COD_PERIODO : null,
                    $periodoDic ? $periodoDic->COD_PERIODO : null,
                    $idperiodo,
                ]));
            } else {
                $periodos = [$idperiodo];
            }

            foreach ($periodos as $codPer) {
                DB::table('VERIFICACION')
                    ->where('COD_PERIODO', '=', $codPer)
                    ->where('EMPRESA_ID', '=', $codEmprOsiris)
                    ->delete();
            }

            $procesados = 0;
            foreach ($periodos as $codPer) {
                $perIter = $this->ap_obtener_periodo_contable((string) $codPer, $codEmprOsiris);
                if (!$perIter) {
                    continue;
                }
                $periodoPla = $this->ap_obtener_periodo_planilla($perIter, $empresaPlanilla);
                if (!$periodoPla) {
                    continue;
                }
                $planillaReal = $this->ap_obtener_planilla_consolidada((string) $periodoPla->id, $empresaPlanilla);
                if (!$planillaReal) {
                    continue;
                }

                $planillaGratificacion = PlanillaGratificacion::where('activo', '=', 1)
                    ->where('fechafin', '<', $periodoPla->fechafin)
                    ->where('codempresa', '=', $empresaPlanilla)
                    ->orderBy('fechafin', 'desc')
                    ->first();

                $valoresPlanilla = $this->ap_buscar_planilla_curl(
                    "rerpote-planilla-mensual-plantilla02-excel-api/Ev/{$planillaReal->id}/{$empresaPlanilla}"
                );
                $datosplanilla   = $this->ap_array_calculo($valoresPlanilla, $empresaPlanilla);
                $datosplanillali = DB::connection('sqlsrv_p')->select(
                    'exec sp_plame_liquidaciones_meta ?,?',
                    [$periodoPla->id, $empresaPlanilla]
                );

                $this->ap_procesar_verificacion_periodo(
                    $datosplanilla,
                    $perIter,
                    $planillaGratificacion,
                    $periodoActual,
                    $datosplanillali,
                    $empresaPlanilla,
                    $codEmprOsiris,
                    $idperiodo
                );
                $procesados++;
            }

            DB::commit();

            $totalRegistrosAnio = VerificacionPlanilla::where('TXT_ANIO', '=', $periodoActual->COD_ANIO)
                ->where('EMPRESA_ID', '=', $codEmprOsiris)
                ->count();

            return View::make('pages.asiento_planilla.partials.modal_verificacion', [
                'periodoactual'        => $periodoActual,
                'idopcion'             => $idopcion,
                'procesados'           => $procesados,
                'total_registros_anio' => $totalRegistrosAnio,
                'mensaje_error'        => null,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error generando verificación de planilla', [
                'empresa_id' => $codEmprOsiris,
                'periodo_id' => $idperiodo,
                'error'      => $e->getMessage(),
            ]);

            return View::make('pages.asiento_planilla.partials.modal_verificacion', [
                'periodoactual' => $periodoActual,
                'idopcion'      => $idopcion,
                'mensaje_error' => $e->getMessage(),
            ]);
        }
    }

    /** Descarga Excel (.xlsx vía JSON/ExcelJS o respaldo .xls) de Verificación por Año (ruta exacta de meta: /decargar-veificacion-ajuste/{anio}). */
    public function actionAjaxModalExcelVerificacionPlanilla(int $anio, Request $request)
    {
        $codEmprOsiris = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));

        $results = VerificacionPlanilla::where('TXT_ANIO', '=', $anio)
            ->where('EMPRESA_ID', '=', $codEmprOsiris)
            ->orderBy('COD_PERIODO', 'asc')
            ->orderBy('NOTA', 'desc')
            ->get();

        if ($request->ajax() || $request->wantsJson()) {
            $filas = [];
            foreach ($results as $item) {
                $filas[] = [
                    'TXT_PERIODO'        => trim((string) ($item->TXT_PERIODO ?? '')),
                    'ESTADO'             => trim((string) ($item->ESTADO ?? '')),
                    'TXT_TRABAJADOR'     => trim((string) ($item->TXT_TRABAJADOR ?? '')),
                    'GRATIFICACION'      => (float) ($item->GRATIFICACION ?? 0),
                    'BONIFICACION'       => (float) ($item->BONIFICACION ?? 0),
                    'TOTALGRATIFICACION' => (float) ($item->TOTALGRATIFICACION ?? 0),
                    'CTS'                => (float) ($item->CTS ?? 0),
                    'CENTROCOSTO'        => trim((string) ($item->CENTROCOSTO ?? '')),
                    'NOTA'               => trim((string) ($item->NOTA ?? '')),
                    'SEDE'               => trim((string) ($item->SEDE ?? '')),
                    'GRUPOCOSTO'         => trim((string) ($item->GRUPOCOSTO ?? '')),
                ];
            }

            return response()->json([
                'success' => true,
                'anio'    => $anio,
                'data'    => $filas,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }

        $html     = View::make('pages.asiento_planilla.excel.verificacion', ['results' => $results, 'anio' => $anio])->render();
        $filename = 'Verificacion ' . $anio . '.xls';

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /** 02. Modal AJAX: Crear Asiento Planilla. */
    public function actionAjaxModalListarCrearPlanilla(Request $request)
    {
        return $this->ap_renderizar_modal_asiento($request, 'PLANILLA', 'ASIENTO DE PLANILLAS');
    }

    /** 03. Modal AJAX: Crear Asiento Liquidación. */
    public function actionAjaxModalListarCrearLiquidacion(Request $request)
    {
        return $this->ap_renderizar_modal_asiento($request, 'LIQUIDACION', 'ASIENTO DE LIQUIDACION');
    }

    /** 04. Modal AJAX: Crear Asiento Gratificación. */
    public function actionAjaxModalListarCrearGratificacion(Request $request)
    {
        return $this->ap_renderizar_modal_asiento($request, 'GRATIFICACION', 'ASIENTO DE GRATIFICACION');
    }

    /** 05. Modal AJAX: Crear Asiento CTS. */
    public function actionAjaxModalListarCts(Request $request)
    {
        return $this->ap_renderizar_modal_asiento($request, 'CTS', 'ASIENTO DE CTS');
    }

    /** 06. Modal AJAX: Crear Asiento Vacaciones. */
    public function actionAjaxModalListarVacaciones(Request $request)
    {
        return $this->ap_renderizar_modal_asiento($request, 'VACACIONES', 'ASIENTO DE VACACIONES');
    }

    /**
     * Orquestador común para los 5 modales de vista previa de asientos laborales (02 al 06).
     */
    private function ap_renderizar_modal_asiento(Request $request, string $tipoModal, string $glosa)
    {
        $idopcion  = trim((string) ($request->input('data_opcion') ?: $request->input('idopcion', '')));
        $idperiodo = trim((string) $request->input('data_codperiodo', ''));

        if ($idopcion !== '' && $this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para consultar asientos.'], 403);
        }

        $codEmprOsiris   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaPlanilla = $this->ap_planilla_cod_empresa($codEmprOsiris);
        $periodo         = $this->ap_obtener_periodo_contable($idperiodo, $codEmprOsiris);

        if (!$periodo) {
            return View::make('pages.asiento_planilla.partials.modal_asiento', [
                'array_cabecera' => [],
                'array_detalle'  => [],
                'listacc'        => [],
                'periodo'        => null,
                'glosa'          => $glosa,
                'tipo_modal'     => $tipoModal,
                'idopcion'       => $idopcion,
                'asiento_previo' => '',
                'mensaje_error'  => 'El periodo seleccionado no existe o no pertenece a la empresa activa.',
            ]);
        }

        $arrayCabecera = [];
        $arrayDetalle  = [];
        $listaCc       = [];
        $mensajeError  = null;
        $asientoPrevio = $this->ap_encontrar_cod_asiento_existente(
            $codEmprOsiris,
            'CEN0000000000001',
            (string) $periodo->COD_PERIODO,
            'TAS0000000000006',
            '',
            $glosa
        );

        try {
            $periodoPla   = $this->ap_obtener_periodo_planilla($periodo, $empresaPlanilla);
            $planillaReal = $periodoPla
                ? $this->ap_obtener_planilla_consolidada((string) $periodoPla->id, $empresaPlanilla)
                : null;

            if ($periodoPla && $planillaReal) {
                $values = [$periodoPla->id, $empresaPlanilla];

                if ($tipoModal === 'PLANILLA') {
                    $datosplanilla = DB::connection('sqlsrv_p')->select('exec sp_plame_planilla_meta ?, ?', $values);
                    $listaCc       = $this->ap_validar_centro_costo_objetos($datosplanilla);
                    $tc            = $this->ap_tipo_cambio((string) $periodo->FEC_FIN);
                    $res           = $this->ap_calcular_asiento_planilla($datosplanilla, $periodo, $codEmprOsiris, $tc);
                    $arrayCabecera = $res['cabecera'];
                    $arrayDetalle  = $res['detalle'];
                } elseif ($tipoModal === 'LIQUIDACION') {
                    $datosplanilla = DB::connection('sqlsrv_p')->select('exec sp_plame_liquidaciones_meta ?, ?', $values);
                    $listaCc       = $this->ap_validar_centro_costo_objetos($datosplanilla);
                    $tc            = $this->ap_tipo_cambio_sbs((string) $periodo->FEC_FIN);
                    $res           = $this->ap_calcular_asiento_liquidacion($datosplanilla, $periodo, $codEmprOsiris, $tc);
                    $arrayCabecera = $res['cabecera'];
                    $arrayDetalle  = $res['detalle'];
                } elseif ($tipoModal === 'GRATIFICACION') {
                    $listaAjustes    = $this->ap_obtener_ajustes_verificacion($periodo, $codEmprOsiris, $empresaPlanilla);
                    $valoresPlanilla = $this->ap_buscar_planilla_curl(
                        "rerpote-planilla-mensual-plantilla02-excel-api/Ev/{$planillaReal->id}/{$empresaPlanilla}"
                    );
                    $datosplanilla   = $this->ap_array_calculo($valoresPlanilla, $empresaPlanilla);
                    $listaCc         = $this->ap_validar_centro_costo_array($datosplanilla);
                    $tc              = $this->ap_tipo_cambio((string) $periodo->FEC_FIN);
                    $res             = $this->ap_calcular_asiento_gratificacion($datosplanilla, $periodo, $codEmprOsiris, $tc, $listaAjustes);
                    $arrayCabecera   = $res['cabecera'];
                    $arrayDetalle    = $res['detalle'];
                } elseif ($tipoModal === 'CTS') {
                    $listaAjustes    = $this->ap_obtener_ajustes_verificacion($periodo, $codEmprOsiris, $empresaPlanilla);
                    $valoresPlanilla = $this->ap_buscar_planilla_curl(
                        "rerpote-planilla-mensual-plantilla02-excel-api/Ev/{$planillaReal->id}/{$empresaPlanilla}"
                    );
                    $datosplanilla   = $this->ap_array_calculo($valoresPlanilla, $empresaPlanilla);
                    $listaCc         = $this->ap_validar_centro_costo_array($datosplanilla);
                    $planillaGrati   = PlanillaGratificacion::where('activo', '=', 1)
                        ->where('fechafin', '<=', $periodoPla->fechafin)
                        ->where('codempresa', '=', $empresaPlanilla)
                        ->orderBy('fechafin', 'desc')
                        ->first();
                    $tc              = $this->ap_tipo_cambio((string) $periodo->FEC_FIN);
                    $res             = $this->ap_calcular_asiento_cts($datosplanilla, $periodo, $codEmprOsiris, $tc, $planillaGrati, $listaAjustes);
                    $arrayCabecera   = $res['cabecera'];
                    $arrayDetalle    = $res['detalle'];
                } elseif ($tipoModal === 'VACACIONES') {
                    $datosplanillaLiq  = DB::connection('sqlsrv_p')->select('exec sp_plame_liquidaciones_meta ?, ?', $values);
                    $valoresPlanillaVa = $this->ap_buscar_planilla_curl(
                        "descargar-excel-reporte-remuneracion-vacaciones-api/5yB/{$periodoPla->id}/{$empresaPlanilla}"
                    );
                    $valoresPlanillaVa = $this->ap_enriquecer_vacaciones_centros_costo($valoresPlanillaVa, $empresaPlanilla);
                    $listaCc           = $this->ap_validar_centro_costo_vacaciones($valoresPlanillaVa);
                    $dnisVa            = array_column($valoresPlanillaVa['listadata'] ?? [], 'dni_trab');
                    $noEnArray02       = array_values(array_filter($datosplanillaLiq, fn($item) => !in_array($item->C, $dnisVa, true)));
                    $tc                = $this->ap_tipo_cambio((string) $periodo->FEC_FIN);
                    $res               = $this->ap_calcular_asiento_vacaciones($valoresPlanillaVa, $noEnArray02, $periodo, $codEmprOsiris, $tc, $periodoPla, $empresaPlanilla);
                    $arrayCabecera     = $res['cabecera'];
                    $arrayDetalle      = $res['detalle'];
                }
            }
        } catch (\Throwable $e) {
            Log::error("Error calculando vista previa de {$glosa}", [
                'empresa_id' => $codEmprOsiris,
                'periodo_id' => $idperiodo,
                'tipo'       => $tipoModal,
                'error'      => $e->getMessage(),
            ]);
            $mensajeError = $e->getMessage();
        }

        return View::make('pages.asiento_planilla.partials.modal_asiento', [
            'array_cabecera' => $arrayCabecera,
            'array_detalle'  => $arrayDetalle,
            'listacc'        => $listaCc,
            'periodo'        => $periodo,
            'glosa'          => $glosa,
            'tipo_modal'     => $tipoModal,
            'idopcion'       => $idopcion,
            'asiento_previo' => $asientoPrevio,
            'mensaje_error'  => $mensajeError,
        ]);
    }

    /** Guardado AJAX de Asiento Contable de Planilla (Cabecera + Movimientos). */
    public function actionGuardarPlanillaCuentaContable(string $idopcion, Request $request)
    {
        if ($this->user_url($idopcion, 'anadir') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para registrar asientos contables.'], 403);
        }

        $request->validate([
            'periodog_id'    => 'required|string|max:30',
            'array_cabecera' => 'required|string',
            'array_detalle'  => 'required|string',
        ], [
            'periodog_id.required'    => 'El periodo contable es obligatorio.',
            'array_cabecera.required' => 'No se recibió la cabecera del asiento.',
            'array_detalle.required'  => 'No se recibió el detalle del asiento.',
        ]);

        $codEmprOsiris = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $usuarioId     = trim((string) (Session::get('usuario')->id ?? ''));
        $usuarioNombre = trim((string) (Session::get('usuario')->name ?? Session::get('usuario')->nombre ?? $usuarioId));
        $periodoId     = trim((string) $request->input('periodog_id'));

        $periodo = $this->ap_obtener_periodo_contable($periodoId, $codEmprOsiris);
        if (!$periodo) {
            return response()->json([
                'success' => false,
                'message' => 'El periodo contable no existe o no pertenece a la empresa activa.',
            ], 422);
        }

        $cabecera = json_decode((string) $request->input('array_cabecera'), false);
        $detalle  = json_decode((string) $request->input('array_detalle'), false);

        if (!is_array($cabecera) || count($cabecera) === 0 || !is_array($detalle) || count($detalle) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'El asiento no contiene líneas válidas para registrar.',
            ], 422);
        }

        // Validación anti-IDOR sobre todas las cuentas contables enviadas en el detalle
        $idsCuentas = array_values(array_unique(array_filter(array_map(
            fn($d) => trim((string) ($d->COD_CUENTA_CONTABLE ?? '')),
            $detalle
        ))));

        $cuentasValidas = PlanContable::whereIn('id', $idsCuentas)
            ->where('empresa_id', '=', $codEmprOsiris)
            ->where('anio', '=', $periodo->COD_ANIO)
            ->count();

        if ($cuentasValidas !== count($idsCuentas)) {
            return response()->json([
                'success' => false,
                'message' => 'Una o más cuentas contables del detalle no pertenecen a la empresa o ejercicio seleccionado.',
            ], 422);
        }

        $centroId      = 'CEN0000000000001';
        $tipoAsientoId = 'TAS0000000000006';
        $fecAsientoIso = Carbon::parse((string) $periodo->FEC_FIN)->format('Ymd');
        $glosaGuardada = '';
        $codAsientoGen = '';

        DB::beginTransaction();
        try {
            foreach ($cabecera as $item) {
                $glosaGuardada  = trim((string) ($item->glosa ?? ''));
                $tipoReferencia = trim((string) ($item->tipo_referencia ?? ''));

                $asientoExistenteId = $this->ap_encontrar_cod_asiento_existente(
                    $codEmprOsiris,
                    $centroId,
                    (string) $periodo->COD_PERIODO,
                    $tipoAsientoId,
                    $tipoReferencia,
                    $glosaGuardada
                );

                if ($asientoExistenteId !== '') {
                    $this->ap_anular_asiento_existente($asientoExistenteId, $codEmprOsiris, $usuarioNombre);
                }

                $codAsientoGen = $this->ap_crear_asiento_cabecera_sp([
                    'IND_TIPO_OPERACION'              => 'I',
                    'COD_ASIENTO'                     => '',
                    'COD_EMPR'                        => $codEmprOsiris,
                    'COD_CENTRO'                      => $centroId,
                    'COD_PERIODO'                     => (string) $periodo->COD_PERIODO,
                    'COD_CATEGORIA_TIPO_ASIENTO'      => $tipoAsientoId,
                    'TXT_CATEGORIA_TIPO_ASIENTO'      => 'PLANILLAS',
                    'NRO_ASIENTO'                     => '',
                    'FEC_ASIENTO'                     => $fecAsientoIso,
                    'TXT_GLOSA'                       => $glosaGuardada,
                    'COD_CATEGORIA_ESTADO_ASIENTO'    => 'IACHTE0000000025',
                    'TXT_CATEGORIA_ESTADO_ASIENTO'    => 'CONFIRMADO',
                    'COD_CATEGORIA_MONEDA'            => trim((string) ($item->moneda_id ?? 'MON0000000000001')),
                    'TXT_CATEGORIA_MONEDA'            => trim((string) ($item->moneda ?? 'SOLES')),
                    'CAN_TIPO_CAMBIO'                 => (float) ($item->tipo_cambio ?? 0),
                    'CAN_TOTAL_DEBE'                  => (float) ($item->total_debe ?? 0),
                    'CAN_TOTAL_HABER'                 => (float) ($item->total_haber ?? 0),
                    'COD_ASIENTO_EXTORNO'             => '',
                    'COD_ASIENTO_EXTORNADO'           => '',
                    'IND_EXTORNO'                     => '0',
                    'COD_ASIENTO_MODELO'              => '',
                    'TXT_TIPO_REFERENCIA'             => $tipoReferencia,
                    'TXT_REFERENCIA'                  => '',
                    'COD_ESTADO'                      => '1',
                    'COD_USUARIO_REGISTRO'            => $usuarioId,
                    'COD_MOTIVO_EXTORNO'              => '',
                    'GLOSA_EXTORNO'                   => '',
                    'COD_EMPR_CLI'                    => '',
                    'TXT_EMPR_CLI'                    => '',
                    'COD_CATEGORIA_TIPO_DOCUMENTO'    => '',
                    'TXT_CATEGORIA_TIPO_DOCUMENTO'    => '',
                    'NRO_SERIE'                       => '',
                    'NRO_DOC'                         => '',
                    'FEC_DETRACCION'                  => '19010101',
                    'NRO_DETRACCION'                  => '',
                    'CAN_DESCUENTO_DETRACCION'         => '0',
                    'CAN_TOTAL_DETRACCION'            => '0',
                    'COD_CATEGORIA_TIPO_DOCUMENTO_REF'=> '',
                    'TXT_CATEGORIA_TIPO_DOCUMENTO_REF'=> '',
                    'NRO_SERIE_REF'                   => '',
                    'NRO_DOC_REF'                     => '',
                    'FEC_VENCIMIENTO'                 => '19010101',
                    'IND_AFECTO'                      => '0',
                    'PREFIJO'                         => 'ASIPLA',
                ]);
            }

            foreach ($detalle as $item) {
                $this->ap_crear_asiento_detalle_sp([
                    'IND_TIPO_OPERACION'     => 'I',
                    'COD_ASIENTO_MOVIMIENTO' => '',
                    'COD_EMPR'               => $codEmprOsiris,
                    'COD_CENTRO'             => $centroId,
                    'COD_ASIENTO'            => $codAsientoGen,
                    'COD_CUENTA_CONTABLE'    => trim((string) $item->COD_CUENTA_CONTABLE),
                    'TXT_CUENTA_CONTABLE'    => trim((string) $item->TXT_CUENTA_CONTABLE),
                    'TXT_GLOSA'              => trim((string) $item->TXT_GLOSA),
                    'CAN_DEBE_MN'            => (float) $item->CAN_DEBE_MN,
                    'CAN_HABER_MN'           => (float) $item->CAN_HABER_MN,
                    'CAN_DEBE_ME'            => (float) $item->CAN_DEBE_ME,
                    'CAN_HABER_ME'           => (float) $item->CAN_HABER_ME,
                    'NRO_LINEA'              => (int) $item->NRO_LINEA,
                    'COD_CUO'                => '',
                    'IND_EXTORNO'            => '0',
                    'TXT_TIPO_REFERENCIA'    => '',
                    'TXT_REFERENCIA'         => '',
                    'COD_ESTADO'             => '1',
                    'COD_USUARIO_REGISTRO'   => $usuarioId,
                    'COD_DOC_CTBLE_REF'      => '',
                    'COD_ORDEN_REF'          => '',
                    'IND_PRODUCTO'           => '0',
                    'COD_PRODUCTO'           => '',
                    'TXT_NOMBRE_PRODUCTO'    => '',
                    'COD_LOTE'               => '',
                    'NRO_LINEA_PRODUCTO'     => '0',
                    'COD_EMPR_CLI_REF'       => '',
                    'TXT_EMPR_CLI_REF'       => '',
                    'DOCUMENTO_REF'          => '',
                    'PREFIJO'                => 'ASPLCS',
                ]);
            }

            DB::commit();

            return response()->json([
                'success'     => true,
                'cod_asiento' => $codAsientoGen,
                'message'     => "Registro de {$glosaGuardada} ({$codAsientoGen}) guardado exitosamente.",
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error guardando asiento contable de planilla', [
                'empresa_id' => $codEmprOsiris,
                'usuario_id' => $usuarioId,
                'periodo_id' => $periodoId,
                'glosa'      => $glosaGuardada,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Ocurrió un error al registrar el asiento contable');
        }
    }

    /** Descarga Excel multi-hoja (.xlsx vía JSON/ExcelJS o respaldo XML) — Resumen Plame + Consolidado Plame. */
    public function actionDescargarDeclaracionPlame(string $idopcion, string $idperiodo, Request $request)
    {
        $esAjax = $request->ajax() || $request->wantsJson();
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $esAjax
                ? response()->json(['success' => false, 'message' => 'No tiene permisos para descargar PLAME.'], 403)
                : $validarurl;
        }

        $codEmprOsiris   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaPlanilla = $this->ap_planilla_cod_empresa($codEmprOsiris);
        $periodo         = $this->ap_obtener_periodo_contable($idperiodo, $codEmprOsiris);

        if (!$periodo) {
            $msg = 'El periodo seleccionado no existe o no pertenece a la empresa activa.';
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect('/gestion-asiento-planilla/' . $idopcion)->with('errorurl', $msg);
        }

        $periodoPla   = $this->ap_obtener_periodo_planilla($periodo, $empresaPlanilla);
        $planillaReal = $periodoPla
            ? $this->ap_obtener_planilla_consolidada((string) $periodoPla->id, $empresaPlanilla)
            : null;

        if (!$periodoPla || !$planillaReal) {
            $msg = 'No se puede exportar reportes en este periodo, porque la Planilla no ha sido consolidada y enviada.';
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect('/gestion-asiento-planilla/' . $idopcion)->with('errorurl', $msg);
        }

        $meses       = ['ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 'JULIO', 'AGOSTO', 'SETIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE'];
        $periodomes  = (int) $periodoPla->mes;
        $periodoanio = (int) $periodoPla->anio;
        $titulo1     = ($meses[$periodomes - 1] ?? '') . ' - ' . $periodoanio;
        $periodoid   = (string) $periodoPla->id;
        $values      = [$periodoid, $empresaPlanilla];

        $datosplanilla      = DB::connection('sqlsrv_p')->select('exec sp_plame_planilla ?,?', $values);
        $datosliquidaciones = DB::connection('sqlsrv_p')->select('exec sp_plame_liquidaciones ?,?', $values);

        $reintegros  = AjustePlame::where('periodo', '=', $periodoid)->where('codempresa', '=', $empresaPlanilla)->where('tipo', '=', 1)->first();
        $ajustes     = AjustePlame::where('periodo', '=', $periodoid)->where('codempresa', '=', $empresaPlanilla)->where('tipo', '=', 2)->first();
        $excesos     = AjustePlame::where('periodo', '=', $periodoid)->where('codempresa', '=', $empresaPlanilla)->where('tipo', '=', 3)->first();
        $epss        = AjustePlame::where('periodo', '=', $periodoid)->where('codempresa', '=', $empresaPlanilla)->where('tipo', '=', 4)->first();
        $inafectos   = AjustePlame::where('periodo', '=', $periodoid)->where('codempresa', '=', $empresaPlanilla)->where('tipo', '=', 5)->first();
        $rentacuarta = AjustePlame::where('periodo', '=', $periodoid)->where('codempresa', '=', $empresaPlanilla)->where('tipo', '=', 6)->first();

        $arrPla = json_decode(json_encode($datosplanilla), true) ?: [];

        $pensiones = [
            array_sum(array_map(fn($i) => ($i['AN'] ?? '') === 'SPP HABITAT' ? ((float) $i['AO'] + (float) $i['AP'] + (float) $i['AQ']) : 0.0, $arrPla)),
            array_sum(array_map(fn($i) => ($i['AN'] ?? '') === 'SPP INTEGRA' ? ((float) $i['AO'] + (float) $i['AP'] + (float) $i['AQ']) : 0.0, $arrPla)),
            array_sum(array_map(fn($i) => ($i['AN'] ?? '') === 'SPP PRIMA' ? ((float) $i['AO'] + (float) $i['AP'] + (float) $i['AQ']) : 0.0, $arrPla)),
            array_sum(array_map(fn($i) => ($i['AN'] ?? '') === 'SPP PROFUTURO' ? ((float) $i['AO'] + (float) $i['AP'] + (float) $i['AQ']) : 0.0, $arrPla)),
            array_sum(array_map(fn($i) => ($i['AN'] ?? '') === 'DL 19990 - SIST NAC DE PENS - ONP' ? (float) $i['AM'] : 0.0, $arrPla)),
        ];

        $tributos = [
            $pensiones[4],
            array_sum(array_map(fn($i) => (float) ($i['BF'] ?? 0), $arrPla)),
            array_sum(array_map(fn($i) => (float) ($i['AU'] ?? 0), $arrPla)),
            array_sum(array_map(fn($i) => (float) ($i['AR'] ?? 0), $arrPla)),
            0.0,
            array_sum(array_map(fn($i) => (float) ($i['BG'] ?? 0), $arrPla)),
        ];

        if ($esAjax) {
            $payload = $this->ap_armar_payload_plame(
                $datosplanilla,
                $datosliquidaciones,
                $pensiones,
                $tributos,
                $reintegros,
                $ajustes,
                $excesos,
                $epss,
                $inafectos,
                $rentacuarta,
                $titulo1
            );
            return response()->json(['success' => true] + $payload, 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }

        $xml = View::make('pages.asiento_planilla.excel.plame_xml', [
            'datosplanilla'      => $datosplanilla,
            'datosliquidaciones' => $datosliquidaciones,
            'pensiones'          => $pensiones,
            'tributos'           => $tributos,
            'reintegros'         => $reintegros,
            'ajustes'            => $ajustes,
            'excesos'            => $excesos,
            'epss'               => $epss,
            'inafectos'          => $inafectos,
            'rentacuarta'        => $rentacuarta,
            'fecha'              => $titulo1,
        ])->render();

        $filename = 'Resumen Plame - 004 (' . Carbon::now()->format('Y-m-d') . ').xls';

        return response($xml, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /** Descarga Excel (.xlsx vía JSON/ExcelJS o respaldo .xls) de Planilla Mensual (Plantilla 02). */
    public function actionDescargarPlanilla(string $idopcion, string $idperiodo, Request $request)
    {
        $esAjax = $request->ajax() || $request->wantsJson();
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $esAjax
                ? response()->json(['success' => false, 'message' => 'No tiene permisos para descargar Planilla.'], 403)
                : $validarurl;
        }

        $codEmprOsiris   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaPlanilla = $this->ap_planilla_cod_empresa($codEmprOsiris);
        $periodo         = $this->ap_obtener_periodo_contable($idperiodo, $codEmprOsiris);

        if (!$periodo) {
            $msg = 'El periodo seleccionado no existe o no pertenece a la empresa activa.';
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect('/gestion-asiento-planilla/' . $idopcion)->with('errorurl', $msg);
        }

        $periodoPla   = $this->ap_obtener_periodo_planilla($periodo, $empresaPlanilla);
        $planillaReal = $periodoPla
            ? $this->ap_obtener_planilla_consolidada((string) $periodoPla->id, $empresaPlanilla)
            : null;

        if (!$periodoPla || !$planillaReal) {
            $msg = 'No se puede exportar reportes en este periodo, porque la Planilla no ha sido consolidada y enviada.';
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect('/gestion-asiento-planilla/' . $idopcion)->with('errorurl', $msg);
        }

        try {
            $valoresPlanilla = $this->ap_buscar_planilla_curl(
                "rerpote-planilla-mensual-plantilla02-excel-api/Ev/{$planillaReal->id}/{$empresaPlanilla}"
            );
        } catch (\Throwable $e) {
            Log::error('Error descargando reporte de planilla mensual', [
                'empresa_id' => $codEmprOsiris,
                'periodo_id' => $idperiodo,
                'error'      => $e->getMessage(),
            ]);
            $msg = 'No se pudo obtener el reporte desde el servidor de Planillas: ' . $e->getMessage();
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 500)
                : redirect('/gestion-asiento-planilla/' . $idopcion)->with('errorurl', $msg);
        }

        if ($esAjax) {
            $payload = $this->ap_armar_payload_planilla($valoresPlanilla, trim((string) $periodo->TXT_CODIGO));
            return response()->json(['success' => true] + $payload, 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }

        $planillaH     = $valoresPlanilla['planillaH'] ?? [];
        $periodoCodigo = $planillaH['periodocodigo'] ?? trim((string) $periodo->TXT_CODIGO);
        $codigoPla     = $planillaH['codigo'] ?? '';

        $html = View::make('pages.asiento_planilla.excel.planilla', [
            'listatrabajadores'        => collect($valoresPlanilla['listatrabajadores'] ?? []),
            'datosListaTrabPla'        => $valoresPlanilla['datosListaTrabPla'] ?? [],
            'l_ingresos'               => $valoresPlanilla['l_ingresos'] ?? [],
            'l_aporte_tra'             => $valoresPlanilla['l_aporte_tra'] ?? [],
            'l_tr_descuento'           => $valoresPlanilla['l_tr_descuento'] ?? [],
            'l_aporte_emp'             => $valoresPlanilla['l_aporte_emp'] ?? [],
            'periodo_codigo'           => $periodoCodigo,
            'datosListaResumTrab'      => $valoresPlanilla['datosListaResumTrab'] ?? [],
            'datosListaHExtrasTrab'    => $valoresPlanilla['datosListaHExtrasTrab'] ?? [],
            'abreviatura_empresa'      => $valoresPlanilla['abreviatura_empresa'] ?? '',
            'planillaH'                => $planillaH,
            'periodo'                  => $valoresPlanilla['periodo'] ?? [],
            'datosListaTrabPlaSumTotal'=> $valoresPlanilla['datosListaTrabPlaSumTotal'] ?? [],
            'datosSumTotalHExtrasTrab' => $valoresPlanilla['datosSumTotalHExtrasTrab'] ?? [],
            'l_ingrBaseAFP'            => $valoresPlanilla['l_ingrBaseAFP'] ?? [],
            'VALOR_PORC_SENT'          => $valoresPlanilla['VALOR_PORC_SENT'] ?? '',
        ])->render();

        $filename = "Reporte de planilla -{$periodoCodigo} ({$codigoPla}).xls";

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /** Descarga Excel (.xlsx vía JSON/ExcelJS o respaldo .xls) de Remuneración Computable de Vacaciones. */
    public function actionDescargarVacaciones(string $idopcion, string $idperiodo, string $empresaid, Request $request)
    {
        $esAjax = $request->ajax() || $request->wantsJson();
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $esAjax
                ? response()->json(['success' => false, 'message' => 'No tiene permisos para descargar Vacaciones.'], 403)
                : $validarurl;
        }

        $codEmprOsiris   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $nomEmprOsiris   = trim((string) (Session::get('empresa')->NOM_EMPR ?? ''));
        $empresaPlanilla = $this->ap_planilla_cod_empresa($codEmprOsiris);
        $periodo         = $this->ap_obtener_periodo_contable($idperiodo, $codEmprOsiris);

        if (!$periodo) {
            $msg = 'El periodo seleccionado no existe o no pertenece a la empresa activa.';
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect('/gestion-asiento-planilla/' . $idopcion)->with('errorurl', $msg);
        }

        $periodoPla   = $this->ap_obtener_periodo_planilla($periodo, $empresaPlanilla);
        $planillaReal = $periodoPla
            ? $this->ap_obtener_planilla_consolidada((string) $periodoPla->id, $empresaPlanilla)
            : null;

        if (!$periodoPla || !$planillaReal) {
            $msg = 'No se puede exportar reportes en este periodo, porque la Planilla no ha sido consolidada y enviada.';
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect('/gestion-asiento-planilla/' . $idopcion)->with('errorurl', $msg);
        }

        try {
            $valoresPlanilla = $this->ap_buscar_planilla_curl(
                "descargar-excel-reporte-remuneracion-vacaciones-excel-api/Ev/{$periodoPla->id}/{$empresaPlanilla}"
            );
        } catch (\Throwable $e) {
            Log::error('Error descargando reporte de vacaciones', [
                'empresa_id' => $codEmprOsiris,
                'periodo_id' => $idperiodo,
                'error'      => $e->getMessage(),
            ]);
            $msg = 'No se pudo obtener el reporte de Vacaciones desde el servidor de Planillas: ' . $e->getMessage();
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 500)
                : redirect('/gestion-asiento-planilla/' . $idopcion)->with('errorurl', $msg);
        }

        if ($esAjax) {
            $payload = $this->ap_armar_payload_vacaciones($valoresPlanilla, trim((string) $periodo->TXT_CODIGO), $nomEmprOsiris);
            return response()->json(['success' => true] + $payload, 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }

        $planillaH     = $valoresPlanilla['planillaH'] ?? [];
        $periodoApi    = $valoresPlanilla['periodo'] ?? [];
        $periodoCodigo = $planillaH['periodocodigo'] ?? trim((string) $periodo->TXT_CODIGO);
        $periodoAnio   = $planillaH['periodoanio'] ?? (string) $periodo->COD_ANIO;

        $html = View::make('pages.asiento_planilla.excel.vacaciones', [
            'datos_trabajadores'  => collect($valoresPlanilla['datos_trabajadores'] ?? []),
            'planillaH'           => collect($planillaH),
            'periodo'             => $periodoApi,
            'periodo_codigo'      => $periodoCodigo,
            'periodo_anio'        => $periodoAnio,
            'descripcion_empresa' => $nomEmprOsiris,
            'funcion'             => $this,
        ])->render();

        $filename = "Reporte REMUN VAC ({$periodoCodigo}).xls";

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /** Helper privado para obtener un periodo contable por Año y Mes en la empresa activa. */
    private function ap_obtener_periodo_por_anio_mes(int $anio, int $mes, string $codEmprOsiris): ?\App\Models\ConPeriodo
    {
        return \App\Models\ConPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_MES', '=', $mes)
            ->where('COD_EMPR', '=', $codEmprOsiris)
            ->first();
    }
}
