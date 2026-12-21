<?php

namespace App\Http\Controllers;

use App\Traits\AnalisisGastosTraits;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class AnalisisGastosController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use PlanContableTraits;
    use AnalisisGastosTraits;

    public function actionGestionAnalisisGastos($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Análisis de Gastos Mensual');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $anio = date('Y');
        $arrayAnioPc = $this->pc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc = $this->gn_combo_array('Seleccione año', '', $arrayAnioPc);
        $comboPeriodo = $this->ag_combo_periodo($anio, $empresaId, 'Seleccione periodo');
        $arrayNivelPc = $this->ag_array_nivel_cuentas($empresaId);
        $comboNivelPc = $this->gn_combo_array('Seleccione nivel', '', $arrayNivelPc);
        $comboCuenta = $this->gn_combo_array('Seleccione cuenta contable', '', []);

        return view('pages.analisis_gastos.lista', [
            'idopcion'       => $idopcion,
            'anio'           => $anio,
            'combo_anio_pc'  => $comboAnioPc,
            'combo_periodo'  => $comboPeriodo,
            'combo_nivel_pc' => $comboNivelPc,
            'combo_cuenta'   => $comboCuenta,
            'sel_periodo'    => '',
        ]);
    }

    public function actionAjaxComboCuentaContableNivelGastos(Request $request)
    {
        $nivel = $request->input('nivel');
        $anio = $request->input('anio', date('Y'));
        $empresaId = Session::get('empresa')->COD_EMPR;
        $cuentas = $this->pc_array_nro_cuentas_nombre_xnivel($empresaId, $nivel, $anio);

        return response()->json([
            'success' => true,
            'options' => $this->gn_combo_array('Seleccione cuenta contable', '', $cuentas),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxListarAnalisisGastosTabla(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', 0);

        $request->validate([
            'anio'                   => 'required',
            'periodo_inicio_id'      => 'required',
            'periodo_fin_id'         => 'required',
            'cuenta_contable_id'     => 'required',
            'cuenta_contable_fin_id' => 'required',
        ], [
            'anio.required'                   => 'El campo Año es obligatorio.',
            'periodo_inicio_id.required'      => 'El campo Periodo Inicio es obligatorio.',
            'periodo_fin_id.required'         => 'El campo Periodo Fin es obligatorio.',
            'cuenta_contable_id.required'     => 'El campo Cuenta Inicio es obligatorio.',
            'cuenta_contable_fin_id.required' => 'El campo Cuenta Fin es obligatorio.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();

            $lista = $this->ag_obtener_analisis_gastos(
                (string) $request->input('periodo_inicio_id'),
                (string) $request->input('periodo_fin_id'),
                (string) $request->input('cuenta_contable_id'),
                (string) $request->input('cuenta_contable_fin_id'),
                (string) $request->input('anio'),
                $empresaId
            );

            return response()->json([
                'success' => true,
                'columns' => $this->ag_columnas_dinamicas($lista),
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxListarAnalisisGastosTabla', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar análisis de gastos.');
        }
    }

    public function actionAjaxListarAnalisisGastos(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', 0);

        $request->validate([
            'anio'                   => 'required',
            'periodo_inicio_id'      => 'required',
            'periodo_fin_id'         => 'required',
            'cuenta_contable_id'     => 'required',
            'cuenta_contable_fin_id' => 'required',
        ], [
            'anio.required'                   => 'El campo Año es obligatorio.',
            'periodo_inicio_id.required'      => 'El campo Periodo Inicio es obligatorio.',
            'periodo_fin_id.required'         => 'El campo Periodo Fin es obligatorio.',
            'cuenta_contable_id.required'     => 'El campo Cuenta Inicio es obligatorio.',
            'cuenta_contable_fin_id.required' => 'El campo Cuenta Fin es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        Session::save();

        $lista = $this->ag_obtener_analisis_gastos(
            (string) $request->input('periodo_inicio_id'),
            (string) $request->input('periodo_fin_id'),
            (string) $request->input('cuenta_contable_id'),
            (string) $request->input('cuenta_contable_fin_id'),
            (string) $request->input('anio'),
            $empresaId
        );

        if (empty($lista)) {
            return redirect()->back()->withErrors(['error' => 'No existen registros para exportar.']);
        }

        $nombre = 'REPORTE_GASTOS_MENSUALES_' . date('Ymd_His') . '.xlsx';
        $path = storage_path('reportesgastos/' . $nombre);
        $this->gn_escribir_xlsx($this->ag_columnas_dinamicas($lista), $lista, $path, 'Análisis Gastos', 2);

        return response()->download($path, $nombre);
    }
}
