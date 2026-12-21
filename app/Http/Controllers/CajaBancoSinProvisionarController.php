<?php

namespace App\Http\Controllers;

use App\Traits\CajaBancoSinProvisionarTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para "Operaciones Caja Bancos sin Provisionar" (directas a cuenta 10).
 */
class CajaBancoSinProvisionarController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use CajaBancoSinProvisionarTraits;

    /**
     * Muestra la pantalla principal de Operaciones Caja Bancos sin Provisionar.
     */
    public function actionListarSinProvisionar($idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Operaciones Caja Bancos sin Provisionar');

        $empresaId   = Session::get('empresa')->COD_EMPR;
        $anioDefecto = date('Y');
        $mesDefecto  = date('m');

        $comboAnios       = $this->cbsp_combo_anios($empresaId);
        $comboPeriodos    = $this->cbsp_combo_periodos($empresaId, $anioDefecto);
        $periodoDefecto   = $this->cbsp_periodo_actual($empresaId, $anioDefecto, $mesDefecto);
        $comboTipoAsiento = $this->cbsp_combo_tipo_asiento();

        $comboNaturaleza = [
            ''        => 'TODOS (INGRESOS Y EGRESOS)',
            'EGRESO'  => 'SOLO EGRESOS / PAGOS',
            'INGRESO' => 'SOLO INGRESOS / COBROS',
        ];

        return view('pages.caja_banco_sin_provisionar.lista', [
            'idopcion'           => $idopcion,
            'combo_tipo_asiento' => $comboTipoAsiento,
            'sel_tipo_asiento'   => 'TODO',
            'combo_anio'         => $comboAnios,
            'sel_anio'           => $anioDefecto,
            'combo_periodo'      => $comboPeriodos,
            'sel_periodo'        => $periodoDefecto,
            'combo_naturaleza'   => $comboNaturaleza,
            'sel_naturaleza'     => '',
        ]);
    }

    /**
     * Retorna en JSON los registros de Caja y Bancos sin provisionar con sus líneas contables.
     */
    public function actionAjaxBuscarSinProvisionar(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'anio'            => 'nullable|string|max:4',
            'periodo_id'      => 'nullable|string|max:30',
            'tipo_asiento_id' => 'nullable|string|max:30',
            'dia'             => 'nullable|integer|min:0|max:31',
            'naturaleza'      => 'nullable|string|in:,INGRESO,EGRESO',
            'cuenta'          => 'nullable|string|max:30',
            'codigo_asiento'  => 'nullable|string|max:40',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            $usuarioId = Session::get('usuario')->id ?? null;
            session_write_close();

            $data = $this->cbsp_buscar_sin_provisionar($empresaId, $request->only([
                'tipo_asiento_id',
                'anio',
                'periodo_id',
                'dia',
                'cuenta',
                'codigo_asiento',
                'naturaleza',
            ]));

            return response()->json([
                'success' => true,
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en Operaciones Caja Bancos sin Provisionar', [
                'empresa_id' => $empresaId ?? null,
                'usuario_id' => $usuarioId ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al consultar las operaciones sin provisionar.');
        }
    }

    /**
     * Retorna el combo de periodos contables para el año seleccionado.
     */
    public function actionAjaxComboPeriodoSinProvisionar(Request $request)
    {
        $request->validate([
            'anio' => 'required|digits:4',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $anio      = (string) $request->input('anio');
        $periodos  = $this->cbsp_combo_periodos($empresaId, $anio);

        return response()->json([
            'success'  => true,
            'periodos' => $periodos,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }
}
