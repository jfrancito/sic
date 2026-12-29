<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\SituacionFinancieraCuentaSaldoTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

/**
 * Controlador para la opción Situación Financiera Cuenta Saldo
 * (gestion-situacion-financiera-cuenta-saldo).
 */
class SituacionFinancieraCuentaSaldoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use SituacionFinancieraCuentaSaldoTraits;

    /**
     * Vista principal de Situación Financiera Cuenta Saldo.
     */
    public function actionSituacionFinancieraCuentaSaldo($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Cuenta Saldo');

        $empresaId    = Session::get('empresa')->COD_EMPR;
        $arrayAnioPc  = $this->sfcs_array_anio_cuentas_contable($empresaId);
        $comboAnioPc  = $this->gn_combo_array('SELECCIONE OPCION', '', $arrayAnioPc);
        $comboPeriodo = ['' => 'SELECCIONE OPCION'];

        return view('pages.situacion_financiera_cuenta_saldo.lista', [
            'idopcion'      => $idopcion,
            'combo_anio_pc' => $comboAnioPc,
            'combo_periodo' => $comboPeriodo,
            'anio'          => '',
            'sel_periodo'   => '',
        ]);
    }

    /**
     * Consulta y cruza SF auxiliar + DIV Saldos + Pagar Saldo 485.
     * Retorna JSON jerárquico para Tabulator (`dataTree: true`).
     */
    public function actionAjaxBuscarSituacionFinancieraCuentaSaldo(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2048M');

        $request->validate([
            'anio'              => 'required|string',
            'periodo_inicio_id' => 'required|string',
            'periodo_fin_id'    => 'required|string',
        ], [
            'anio.required'              => 'Seleccione un año.',
            'periodo_inicio_id.required' => 'Seleccione un periodo inicio.',
            'periodo_fin_id.required'    => 'Seleccione un periodo fin.',
        ]);

        $anio            = (string) $request->input('anio');
        $periodoInicioId = (string) $request->input('periodo_inicio_id');
        $periodoFinId    = (string) $request->input('periodo_fin_id');
        $codEmpr         = Session::get('empresa')->COD_EMPR;

        try {
            $periodosObj = DB::table('CON.PERIODO')
                ->where('COD_EMPR', $codEmpr)
                ->whereIn('COD_PERIODO', [$periodoInicioId, $periodoFinId])
                ->get()
                ->keyBy('COD_PERIODO');

            $pIni = $periodosObj[$periodoInicioId] ?? null;
            $pFin = $periodosObj[$periodoFinId] ?? null;

            if (!$pIni || !$pFin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Los periodos seleccionados no son válidos para la empresa activa.',
                ], 422);
            }

            $fInicio = date('Ymd', strtotime($pIni->FEC_INICIO));
            $fFin    = date('Ymd', strtotime($pFin->FEC_FIN));

            $listaPeriodos = DB::table('CON.PERIODO')
                ->where('COD_EMPR', $codEmpr)
                ->where('FEC_INICIO', '>=', $fInicio)
                ->where('FEC_FIN', '<=', $fFin)
                ->pluck('COD_PERIODO')
                ->toArray();

            $periodosQuoted = "'" . implode("','", $listaPeriodos) . "'";
            $rowsSf         = $this->sfcs_generar_estado_situacion_financiera($codEmpr, $periodosQuoted, 'D');

            $fIniYmd = date('Y-m-d', strtotime($pIni->FEC_INICIO));
            $fFinYmd = date('Y-m-d', strtotime($pFin->FEC_FIN));

            $divData  = $this->sfcs_get_div_saldos_data($codEmpr, $fIniYmd, $fFinYmd, false);
            $data485  = $this->sfcs_get_pagar_saldo_485_data($codEmpr, $fFinYmd, false);
            $agrupado = $this->sfcs_build_agrupado($rowsSf, $periodoFinId, $divData['totales'] ?? [], $data485['totales'] ?? []);
            $built    = $this->sfcs_build_tree_and_flat($agrupado);

            $cacheKeyFilters = 'sf_cuenta_saldo_filtros_' . $codEmpr . '_' . Session::getId();
            $cacheKey = 'sf_cuenta_saldo_agrupado_' . $codEmpr . '_' . $periodoInicioId . '_' . $periodoFinId;
            Cache::put($cacheKey, $built['flat'], now()->addMinutes(120));
            Cache::put('sf_cuenta_saldo_agrupado_' . $codEmpr . '_' . Session::getId(), $built['flat'], now()->addMinutes(120));
            Cache::put($cacheKeyFilters, [
                'anio'              => $anio,
                'periodo_inicio_id' => $periodoInicioId,
                'periodo_fin_id'    => $periodoFinId,
            ], now()->addMinutes(120));

            return response()->json([
                'success' => true,
                'data'    => $built['tree'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en Situación Financiera Cuenta Saldo', [
                'empresa_id' => $codEmpr,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al generar el reporte Cuenta Saldo.');
        }
    }

    /**
     * Precarga en segundo plano DIV Saldos y Pagar Saldo 485 al cambiar el rango de periodos.
     */
    public function actionAjaxPreloadReporteAdmin(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2048M');

        $codEmpr         = Session::get('empresa')->COD_EMPR;
        $periodoInicioId = (string) $request->input('periodo_inicio_id', '');
        $periodoFinId    = (string) $request->input('periodo_fin_id', '');

        if ($periodoFinId === '') {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Periodo fin requerido']);
        }

        try {
            $periodosIds = array_filter([$periodoInicioId, $periodoFinId]);
            $periodosObj = DB::table('CON.PERIODO')
                ->where('COD_EMPR', $codEmpr)
                ->whereIn('COD_PERIODO', $periodosIds)
                ->get()
                ->keyBy('COD_PERIODO');

            $pFin = $periodosObj[$periodoFinId] ?? null;
            $pIni = ($periodoInicioId !== '' && isset($periodosObj[$periodoInicioId])) ? $periodosObj[$periodoInicioId] : $pFin;

            if (!$pFin) {
                return response()->json(['success' => false, 'status' => 'error', 'message' => 'Periodo no encontrado']);
            }

            $fIniYmd = date('Y-m-d', strtotime($pIni->FEC_INICIO));
            $fFinYmd = date('Y-m-d', strtotime($pFin->FEC_FIN));

            $cacheKeyFilters = 'sf_cuenta_saldo_filtros_' . $codEmpr . '_' . Session::getId();
            $cachedFilters   = Cache::get($cacheKeyFilters);

            $force = !$cachedFilters
                || ($cachedFilters['periodo_inicio_id'] ?? '') !== $periodoInicioId
                || ($cachedFilters['periodo_fin_id'] ?? '') !== $periodoFinId;

            if ($force) {
                $this->sfcs_get_div_saldos_data($codEmpr, $fIniYmd, $fFinYmd, false);
                $this->sfcs_get_pagar_saldo_485_data($codEmpr, $fFinYmd, false);
                Cache::put($cacheKeyFilters, [
                    'periodo_inicio_id' => $periodoInicioId,
                    'periodo_fin_id'    => $periodoFinId,
                ], now()->addMinutes(120));
            }

            return response()->json(['success' => true, 'status' => 'success']);
        } catch (\Throwable $e) {
            Log::error('Error en precarga Cuenta Saldo', [
                'empresa_id' => $codEmpr,
                'error'      => $e->getMessage(),
            ]);
            return response()->json(['success' => false, 'status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Retorna JSON con las filas planas jerárquicas para exportar a Excel (.xlsx real con ExcelJS).
     */
    public function actionDescargarSituacionFinancieraCuentaSaldoExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2048M');

        $request->validate([
            'anio'              => 'required|string',
            'periodo_inicio_id' => 'required|string',
            'periodo_fin_id'    => 'required|string',
        ]);

        $periodoInicioId = (string) $request->input('periodo_inicio_id');
        $periodoFinId    = (string) $request->input('periodo_fin_id');
        $empresaObj      = Session::get('empresa');
        $codEmpr         = $empresaObj->COD_EMPR;
        $nombreEmpresa   = (string) ($empresaObj->NOM_EMPR ?? '');

        try {
            $pIni = DB::table('CON.PERIODO')->where('COD_EMPR', $codEmpr)->where('COD_PERIODO', $periodoInicioId)->first();
            $pFin = DB::table('CON.PERIODO')->where('COD_EMPR', $codEmpr)->where('COD_PERIODO', $periodoFinId)->first();

            if (!$pIni || !$pFin) {
                return response()->json(['success' => false, 'message' => 'Periodos no válidos.'], 422);
            }

            $subtitulo = 'Del ' . Carbon::parse($pIni->FEC_INICIO)->format('d/m/Y')
                . ' Al ' . Carbon::parse($pFin->FEC_FIN)->format('d/m/Y');

            $cacheKey = 'sf_cuenta_saldo_agrupado_' . $codEmpr . '_' . $periodoInicioId . '_' . $periodoFinId;
            $flat     = Cache::get($cacheKey) ?: Cache::get('sf_cuenta_saldo_agrupado_' . $codEmpr . '_' . Session::getId());

            if (!$flat) {
                $fIniYmd = date('Y-m-d', strtotime($pIni->FEC_INICIO));
                $fFinYmd = date('Y-m-d', strtotime($pFin->FEC_FIN));

                $listaPeriodos = DB::table('CON.PERIODO')
                    ->where('COD_EMPR', $codEmpr)
                    ->where('FEC_INICIO', '>=', date('Ymd', strtotime($pIni->FEC_INICIO)))
                    ->where('FEC_FIN', '<=', date('Ymd', strtotime($pFin->FEC_FIN)))
                    ->pluck('COD_PERIODO')
                    ->toArray();

                $periodosQuoted = "'" . implode("','", $listaPeriodos) . "'";
                $rowsSf         = $this->sfcs_generar_estado_situacion_financiera($codEmpr, $periodosQuoted, 'D');
                $divData        = $this->sfcs_get_div_saldos_data($codEmpr, $fIniYmd, $fFinYmd, false);
                $data485        = $this->sfcs_get_pagar_saldo_485_data($codEmpr, $fFinYmd, false);
                $agrupado       = $this->sfcs_build_agrupado($rowsSf, $periodoFinId, $divData['totales'] ?? [], $data485['totales'] ?? []);
                $flat           = $this->sfcs_build_tree_and_flat($agrupado)['flat'];
            }

            return response()->json([
                'success'        => true,
                'titulo'         => $nombreEmpresa,
                'subtitulo'      => $subtitulo,
                'rows'           => $flat,
                'nombre_archivo' => 'SF_CUENTA_SALDO_' . date('Ymd_His'),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al exportar Excel Cuenta Saldo', [
                'empresa_id' => $codEmpr,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al exportar Excel Cuenta Saldo.');
        }
    }

    /**
     * Retorna JSON con las 2 hojas (DIV Saldos + Pagar Saldo 485) para una empresa específica
     * al hacer doble clic en la fila de entidad, para generar `.xlsx` real vía ExcelJS.
     */
    public function actionDescargarDetalleComparativoEmpresaExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        $request->validate([
            'periodo_inicio_id' => 'required|string',
            'periodo_fin_id'    => 'required|string',
            'nom_empresa'       => 'required|string',
        ]);

        $periodoInicioId = (string) $request->input('periodo_inicio_id');
        $periodoFinId    = (string) $request->input('periodo_fin_id');
        $nomEmpresa      = trim((string) $request->input('nom_empresa'));
        $codEmpr         = Session::get('empresa')->COD_EMPR;

        try {
            $periodosObj = DB::table('CON.PERIODO')
                ->where('COD_EMPR', $codEmpr)
                ->whereIn('COD_PERIODO', [$periodoInicioId, $periodoFinId])
                ->get()
                ->keyBy('COD_PERIODO');

            $pIni = $periodosObj[$periodoInicioId] ?? null;
            $pFin = $periodosObj[$periodoFinId] ?? null;

            if (!$pIni || !$pFin) {
                return response()->json(['success' => false, 'message' => 'Periodo no encontrado.'], 422);
            }

            $fInicioYmd    = date('Y-m-d', strtotime($pIni->FEC_INICIO));
            $fFinYmd       = date('Y-m-d', strtotime($pFin->FEC_FIN));
            $nomEmpresaKey = mb_strtoupper($nomEmpresa, 'UTF-8');

            $divData   = $this->sfcs_get_div_saldos_data($codEmpr, $fInicioYmd, $fFinYmd, false);
            $detallePa = $divData['detalle'][$nomEmpresaKey] ?? [];
            if (empty($detallePa)) {
                foreach ($divData['detalle'] ?? [] as $k => $rows) {
                    if (strcasecmp(trim((string) $k), $nomEmpresa) === 0) {
                        $detallePa = $rows;
                        break;
                    }
                }
            }

            $data485    = $this->sfcs_get_pagar_saldo_485_data($codEmpr, $fFinYmd, false);
            $detalle485 = $data485['detalle'][$nomEmpresaKey] ?? [];
            if (empty($detalle485)) {
                foreach ($data485['detalle'] ?? [] as $k => $rows) {
                    if (strcasecmp(trim((string) $k), $nomEmpresa) === 0) {
                        $detalle485 = $rows;
                        break;
                    }
                }
            }

            if (empty($detallePa) && empty($detalle485)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron documentos para ' . $nomEmpresa,
                ], 404);
            }

            return response()->json([
                'success'        => true,
                'nom_empresa'    => $nomEmpresa,
                'detalle_pa'     => $detallePa,
                'detalle_485'    => $detalle485,
                'nombre_archivo' => 'SALDOS_' . Str::slug($nomEmpresa) . '_' . date('Ymd_His'),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al descargar detalle comparativo empresa', [
                'empresa_id'  => $codEmpr,
                'nom_empresa' => $nomEmpresa,
                'error'       => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al obtener el detalle comparativo de la empresa.');
        }
    }
}
