<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use App\Traits\ValidarBancosCajasTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para la opción Validar Bancos Cajas (gestion-validar-bancos-cajas).
 */
class ValidarBancosCajasController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ValidarBancosCajasTraits;

    /**
     * Vista principal de Validar Bancos Cajas.
     */
    public function actionValidarBancosCajas($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Validar Bancos Cajas');

        $empresaId    = Session::get('empresa')->COD_EMPR;
        $arrayAnioPc  = $this->vbc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc  = $this->gn_combo_array('SELECCIONE OPCION', '', $arrayAnioPc);
        $comboPeriodo = ['' => 'SELECCIONE OPCION'];

        return view('pages.validar_bancos_cajas.lista', [
            'idopcion'      => $idopcion,
            'combo_anio_pc' => $comboAnioPc,
            'combo_periodo' => $comboPeriodo,
            'anio'          => '',
            'sel_periodo'   => '',
        ]);
    }

    /**
     * Busca la reconciliación jerárquica (Validación de Saldos) en JSON para Tabulator dataTree.
     */
    public function actionAjaxBuscarValidarBancosCajas(Request $request)
    {
        $request->validate([
            'anio'              => 'required|string',
            'periodo_inicio_id' => 'required|string',
            'periodo_fin_id'    => 'required|string',
        ], [
            'anio.required'              => 'Seleccione un año.',
            'periodo_inicio_id.required' => 'Seleccione un periodo inicio.',
            'periodo_fin_id.required'    => 'Seleccione un periodo fin.',
        ]);

        $empresaId       = Session::get('empresa')->COD_EMPR;
        $anio            = (string) $request->input('anio');
        $periodoInicioId = (string) $request->input('periodo_inicio_id');
        $periodoFinId    = (string) $request->input('periodo_fin_id');

        try {
            $res = $this->vbc_get_data_reconciliacion($empresaId, $anio, $periodoInicioId, $periodoFinId);

            return response()->json([
                'success' => true,
                'data'    => $res['tree'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en Validar Bancos Cajas', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar la validación de bancos y cajas.');
        }
    }

    /**
     * Retorna el cruce de asientos (Lado Contable vs Lado Gestión) en JSON para Tabulator.
     */
    public function actionAjaxListaAsientosBancosCajas(Request $request)
    {
        $request->validate([
            'anio'              => 'required|string',
            'periodo_inicio_id' => 'required|string',
            'periodo_fin_id'    => 'required|string',
            'cod_cuenta'        => 'required|string',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;

        try {
            $filas = $this->vbc_obtener_conciliacion_asientos(
                $empresaId,
                (string) $request->input('anio'),
                (string) $request->input('periodo_inicio_id'),
                (string) $request->input('periodo_fin_id'),
                (string) $request->input('nivel1', ''),
                (string) $request->input('nivel2', ''),
                (string) $request->input('nivel3', ''),
                (string) $request->input('cod_cuenta', '')
            );

            return response()->json([
                'success'     => true,
                'data'        => $filas,
                'nom_empresa' => (string) $request->input('nom_empresa', ''),
                'v_contable'  => (float) $request->input('v_contable', 0),
                'v_gestion'   => (float) $request->input('v_gestion', 0),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al cargar lista de asientos bancos/cajas', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al cargar el detalle de asientos.');
        }
    }

    /**
     * Retorna el HTML del modal con la lista de asientos de una cuenta.
     */
    public function actionAjaxModalListaAsientosBancosCajas(Request $request)
    {
        DB::statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');

        $empresaId       = Session::get('empresa')->COD_EMPR;
        $anio            = (string) $request->input('anio', '');
        $periodoInicioId = (string) $request->input('periodo_inicio_id', '');
        $periodoFinId    = (string) $request->input('periodo_fin_id', '');
        $nivel1          = (string) $request->input('nivel1', '');
        $nivel2          = (string) $request->input('nivel2', '');
        $nivel3          = (string) $request->input('nivel3', '');
        $nomEmpresa      = (string) $request->input('nom_empresa', '');
        $codCuenta       = (string) $request->input('cod_cuenta', '');

        try {
            $pIni = DB::table('CON.PERIODO')->where('COD_EMPR', $empresaId)->where('COD_PERIODO', $periodoInicioId)->first();
            $pFin = DB::table('CON.PERIODO')->where('COD_EMPR', $empresaId)->where('COD_PERIODO', $periodoFinId)->first();

            if (!$pIni || !$pFin) {
                return response()->json(['success' => false, 'message' => 'Periodos no válidos.'], 422);
            }

            $listaPeriodos = DB::table('CON.PERIODO')
                ->where('COD_EMPR', $empresaId)
                ->where('FEC_INICIO', '>=', date('Ymd', strtotime($pIni->FEC_INICIO)))
                ->where('FEC_FIN', '<=', date('Ymd', strtotime($pFin->FEC_FIN)))
                ->pluck('COD_PERIODO')
                ->toArray();

            $asientosIds = DB::table('WEB_DATOS_BAN_CAJ')
                ->where('COD_EMPR', $empresaId)
                ->whereIn('COD_PERIODO', $listaPeriodos)
                ->where('nivel1', $nivel1)
                ->where('nivel2', $nivel2)
                ->where('nivel3', $nivel3)
                ->where('COD_CUENTA_CONTABLE', $codCuenta)
                ->where('anio', $anio)
                ->distinct()
                ->pluck('COD_ASIENTO')
                ->toArray();

            $listaAsientos = count($asientosIds) > 0
                ? DB::table(DB::raw('WEB.asientos as T WITH (NOLOCK)'))
                    ->where('COD_EMPR', $empresaId)
                    ->whereIn('COD_ASIENTO', $asientosIds)
                    ->get()
                : collect();

            $html = view('pages.validar_bancos_cajas.partials.modal_lista_asientos', [
                'lista_asientos' => $listaAsientos,
                'nom_empresa'    => $nomEmpresa,
            ])->render();

            return response()->json([
                'success' => true,
                'html'    => $html,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en modal lista asientos bancos/cajas', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al cargar la lista de asientos.');
        }
    }

    /**
     * Retorna el HTML del modal con el detalle de movimientos de un asiento (anti-IDOR).
     */
    public function actionAjaxModalDetalleAsientoBancosCajas(Request $request)
    {
        DB::statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');

        $request->validate([
            'cod_asiento' => 'required|string',
        ]);

        $codAsiento = (string) $request->input('cod_asiento');
        $empresaId  = Session::get('empresa')->COD_EMPR;

        try {
            $asiento = DB::table(DB::raw('WEB.asientos as T WITH (NOLOCK)'))
                ->where('COD_EMPR', $empresaId)
                ->where('COD_ASIENTO', $codAsiento)
                ->first();

            if (!$asiento) {
                return response()->json([
                    'success' => false,
                    'message' => 'Asiento no encontrado (ID: ' . $codAsiento . ').',
                ], 404);
            }

            $detalle = DB::table(DB::raw('WEB.asientomovimientos as T WITH (NOLOCK)'))
                ->where('COD_ASIENTO', $codAsiento)
                ->where('COD_ESTADO', 1)
                ->orderBy('NRO_LINEA', 'asc')
                ->get();

            $html = view('pages.validar_bancos_cajas.partials.modal_detalle_asiento', [
                'asiento' => $asiento,
                'detalle' => $detalle,
            ])->render();

            return response()->json([
                'success' => true,
                'html'    => $html,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en modal detalle asiento bancos/cajas', [
                'empresa_id'  => $empresaId,
                'cod_asiento' => $codAsiento,
                'error'       => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al cargar el detalle del asiento.');
        }
    }

    /**
     * Vista independiente con listado de asientos (GET /lista-asientos-bancos-cajas).
     */
    public function actionListaAsientosBancosCajas(Request $request)
    {
        DB::statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');

        $empresaId       = Session::get('empresa')->COD_EMPR;
        $nivel1          = (string) $request->get('nivel1', '');
        $nivel2          = (string) $request->get('nivel2', '');
        $nivel3          = (string) $request->get('nivel3', '');
        $nomEmpresa      = (string) $request->get('nom_empresa', '');
        $anio            = (string) $request->get('anio', '');
        $periodoInicioId = (string) $request->get('periodo_inicio_id', '');
        $periodoFinId    = (string) $request->get('periodo_fin_id', '');
        $idopcion        = (string) $request->get('idopcion', '');

        if ($periodoInicioId === '' || $periodoFinId === '') {
            abort(422, 'Faltan parámetros de periodos para generar la lista.');
        }

        $pIni = DB::table('CON.PERIODO')->where('COD_EMPR', $empresaId)->where('COD_PERIODO', $periodoInicioId)->first();
        $pFin = DB::table('CON.PERIODO')->where('COD_EMPR', $empresaId)->where('COD_PERIODO', $periodoFinId)->first();

        if (!$pIni || !$pFin) {
            abort(404, 'Periodos no encontrados.');
        }

        $listaPeriodos = DB::table('CON.PERIODO')
            ->where('COD_EMPR', $empresaId)
            ->where('FEC_INICIO', '>=', date('Ymd', strtotime($pIni->FEC_INICIO)))
            ->where('FEC_FIN', '<=', date('Ymd', strtotime($pFin->FEC_FIN)))
            ->pluck('COD_PERIODO')
            ->toArray();

        $asientosIds = DB::table('WEB_DATOS_BAN_CAJ')
            ->where('COD_EMPR', $empresaId)
            ->whereIn('COD_PERIODO', $listaPeriodos)
            ->where('nivel1', $nivel1)
            ->where('nivel2', $nivel2)
            ->where('nivel3', $nivel3)
            ->where('nom_empresa', $nomEmpresa)
            ->where('anio', $anio)
            ->distinct()
            ->pluck('COD_ASIENTO')
            ->toArray();

        $listaAsientos = count($asientosIds) > 0
            ? DB::table(DB::raw('WEB.asientos as T WITH (NOLOCK)'))
                ->where('COD_EMPR', $empresaId)
                ->whereIn('COD_ASIENTO', $asientosIds)
                ->get()
            : collect();

        View::share('titulo', 'Listado de Asientos');

        return view('pages.validar_bancos_cajas.listado_asientos', [
            'lista_asientos' => $listaAsientos,
            'nom_empresa'    => $nomEmpresa,
            'idopcion'       => $idopcion,
        ]);
    }

    /**
     * Retorna JSON con el resumen jerárquico para exportar a Excel (.xlsx real vía ExcelJS).
     */
    public function actionExcelValidarBancosCajas(Request $request, $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para exportar.'], 403);
        }

        $request->validate([
            'anio'              => 'required|string',
            'periodo_inicio_id' => 'required|string',
            'periodo_fin_id'    => 'required|string',
        ]);

        $empresaObj = Session::get('empresa');
        $empresaId  = $empresaObj->COD_EMPR;

        try {
            $res = $this->vbc_get_data_reconciliacion(
                $empresaId,
                (string) $request->input('anio'),
                (string) $request->input('periodo_inicio_id'),
                (string) $request->input('periodo_fin_id')
            );

            return response()->json([
                'success'        => true,
                'empresa'        => (string) ($empresaObj->NOM_EMPR ?? ''),
                'rows'           => $res['flat'],
                'nombre_archivo' => 'Validacion_Bancos_Cajas_' . date('Ymd_His'),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al exportar Excel Validar Bancos Cajas', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al exportar el Excel de validación.');
        }
    }

    /**
     * Retorna JSON con la matriz horizontal detallada (hasta 10 movimientos por asiento)
     * para exportar a Excel (.xlsx real vía ExcelJS).
     */
    public function actionExcelDetalladoBancosCajas(Request $request, $idopcion)
    {
        set_time_limit(0);
        ini_set('memory_limit', '1024M');

        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para exportar.'], 403);
        }

        $request->validate([
            'anio'              => 'required|string',
            'periodo_inicio_id' => 'required|string',
            'periodo_fin_id'    => 'required|string',
        ]);

        $empresaObj = Session::get('empresa');
        $empresaId  = $empresaObj->COD_EMPR;

        try {
            $res = $this->vbc_generar_excel_detallado(
                $empresaId,
                (string) $request->input('anio'),
                (string) $request->input('periodo_inicio_id'),
                (string) $request->input('periodo_fin_id')
            );

            return response()->json([
                'success'         => true,
                'empresa'         => (string) ($empresaObj->NOM_EMPR ?? ''),
                'cabecera'        => $res['cabecera'],
                'filas'           => $res['filas'],
                'max_movimientos' => $res['max_movimientos'],
                'nombre_archivo'  => 'Excel_Detallado_Bancos_Cajas_' . date('Ymd_His'),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al exportar Excel Detallado Bancos Cajas', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al exportar el Excel detallado.');
        }
    }
}
