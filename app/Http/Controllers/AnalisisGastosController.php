<?php

namespace App\Http\Controllers;

use App\Models\Periodo;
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
        $anio = $request->input('anio') ?: date('Y');
        $empresaId = Session::get('empresa')->COD_EMPR;
        $cuentas = $this->pc_array_nro_cuentas_nombre_xnivel($empresaId, $nivel, $anio);

        $ordered = [['id' => '', 'text' => 'Seleccione cuenta contable']];
        foreach ($cuentas as $id => $text) {
            $ordered[] = ['id' => (string) $id, 'text' => (string) $text];
        }

        return response()->json([
            'success' => true,
            'options' => $ordered,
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
            'cuenta_contable_id.required'     => 'El campo Cuenta Contable Inicio es obligatorio.',
            'cuenta_contable_fin_id.required' => 'El campo Cuenta Contable Fin es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id ?? null;

        try {
            session_write_close();

            $lista = $this->ag_obtener_analisis_gastos(
                (string) $request->input('periodo_inicio_id'),
                (string) $request->input('periodo_fin_id'),
                (string) $request->input('cuenta_contable_id'),
                (string) $request->input('cuenta_contable_fin_id'),
                (string) $request->input('anio'),
                $empresaId
            );

            $prep = $this->ag_preparar_datos_web($lista);

            return response()->json([
                'success'  => true,
                'periodos' => $prep['periodos'],
                'data'     => $prep['data'],
                'footer'   => $prep['footer'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxListarAnalisisGastosTabla', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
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
            'cuenta_contable_id.required'     => 'El campo Cuenta Contable Inicio es obligatorio.',
            'cuenta_contable_fin_id.required' => 'El campo Cuenta Contable Fin es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $empresa = Session::get('empresa')->NOM_EMPR ?? 'EMPRESA';
        $periodoIniId = (string) $request->input('periodo_inicio_id');
        $periodoFinId = (string) $request->input('periodo_fin_id');

        session_write_close();

        $lista = $this->ag_obtener_analisis_gastos(
            $periodoIniId,
            $periodoFinId,
            (string) $request->input('cuenta_contable_id'),
            (string) $request->input('cuenta_contable_fin_id'),
            (string) $request->input('anio'),
            $empresaId
        );

        if (empty($lista)) {
            return redirect()->back()->withErrors(['error' => 'No existen registros para exportar.']);
        }

        $periodoIni = Periodo::where('COD_PERIODO', '=', $periodoIniId)->first();
        $periodoFin = Periodo::where('COD_PERIODO', '=', $periodoFinId)->first();

        $iniStr = $periodoIni ? (str_pad((string) $periodoIni->COD_MES, 2, '0', STR_PAD_LEFT) . $periodoIni->COD_ANIO) : '';
        $finStr = $periodoFin ? (str_pad((string) $periodoFin->COD_MES, 2, '0', STR_PAD_LEFT) . $periodoFin->COD_ANIO) : '';

        $titulo = $empresa . ' - ANÁLISIS DE GASTOS MENSUAL DE LOS PERIODOS ' . $iniStr . ' AL ' . $finStr;
        $sheetName = ($iniStr !== '' && $finStr !== '') ? ($iniStr . '-' . $finStr) : 'AnalisisGastos';
        $nombre = 'REPORTEGASTOSMENSUALES(' . $empresa . ').xlsx';
        $tempFile = 'REPORTEGASTOSMENSUALES_' . uniqid() . '.xlsx';
        $path = storage_path('reportesgastos/' . $tempFile);

        $this->ag_escribir_xlsx($lista, $path, $sheetName, $titulo);

        return response()->download($path, $nombre)->deleteFileAfterSend(true);
    }
}
