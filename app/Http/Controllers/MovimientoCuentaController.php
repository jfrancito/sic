<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\MovimientoCuentaTraits;
use App\Traits\PlanContableTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class MovimientoCuentaController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use PlanContableTraits;
    use MovimientoCuentaTraits;

    public function actionListarMovimientoCuenta($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Movimientos Cuenta');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $anio = date('Y');
        $arrayAnioPc = $this->pc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc = $this->gn_combo_array('Seleccione año', '', $arrayAnioPc);
        $comboPeriodo = $this->gn_combo_array('Seleccione periodo', '', []);
        $arrayNivelPc = $this->mc_array_nivel_cuentas_contable($empresaId);
        $comboNivelPc = $this->gn_combo_array('Seleccione nivel', '', $arrayNivelPc);
        $comboCuenta = $this->gn_combo_array('Seleccione cuenta contable', '', []);

        return view('pages.movimiento_cuenta.lista', [
            'idopcion'       => $idopcion,
            'anio'           => $anio,
            'digitos'        => 2,
            'combo_anio_pc'  => $comboAnioPc,
            'combo_periodo'  => $comboPeriodo,
            'combo_nivel_pc' => $comboNivelPc,
            'combo_cuenta'   => $comboCuenta,
            'sel_periodo'    => '',
            'defecto_nivel'  => '',
            'defecto_cuenta' => '',
        ]);
    }

    public function actionAjaxListarMovimientoCuenta(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', 0);

        $request->validate([
            'fecha_inicio' => 'required',
            'fecha_fin'    => 'required',
            'nro_cuenta'   => 'required',
            'decimales'    => 'required|integer|min:2|max:10',
        ], [
            'fecha_inicio.required' => 'El campo Periodo Inicio es obligatorio.',
            'fecha_fin.required'    => 'El campo Periodo Fin es obligatorio.',
            'nro_cuenta.required'   => 'El campo Cuenta Contable es obligatorio.',
            'decimales.required'    => 'El campo Decimales es obligatorio.',
            'decimales.min'         => 'La cantidad de decimales debe ser mayor o igual a 2.',
            'decimales.max'         => 'La cantidad de decimales debe ser menor o igual a 10.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();

            $lista = $this->mc_obtener_movimiento_cuenta(
                (string) $request->input('fecha_inicio'),
                (string) $request->input('fecha_fin'),
                $empresaId,
                (string) $request->input('nro_cuenta'),
                (int) $request->input('decimales', 2)
            );

            $data = [];
            foreach ($lista as $idx => $row) {
                $row['ID'] = $idx + 1;
                $data[] = $row;
            }

            return response()->json([
                'success' => true,
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxListarMovimientoCuenta', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar movimientos de cuenta.');
        }
    }

    public function actionAjaxListarMovimientoCuentaExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', 0);

        $request->validate([
            'periodo_inicio_id'  => 'required',
            'periodo_fin_id'     => 'required',
            'cuenta_contable_id' => 'required',
            'digitos'            => 'required|integer|min:2|max:10',
        ], [
            'periodo_inicio_id.required'  => 'El campo Periodo Inicio es obligatorio.',
            'periodo_fin_id.required'     => 'El campo Periodo Fin es obligatorio.',
            'cuenta_contable_id.required' => 'El campo Cuenta Contable es obligatorio.',
            'digitos.required'            => 'El campo Decimales es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        Session::save();

        $decimales = (int) $request->input('digitos', 2);
        $lista = $this->mc_obtener_movimiento_cuenta(
            (string) $request->input('periodo_inicio_id'),
            (string) $request->input('periodo_fin_id'),
            $empresaId,
            (string) $request->input('cuenta_contable_id'),
            $decimales
        );

        if (empty($lista)) {
            return redirect()->back()->withErrors(['error' => 'No existen registros para exportar.']);
        }

        $archivoTemp = 'MovimientoCuenta_' . date('Ymd_His') . '.xlsx';
        $path = storage_path('reportesdiv/' . $archivoTemp);
        $this->mc_escribir_xlsx($lista, $path, $decimales);

        return response()->download($path, 'MovimientoCuenta.xlsx')->deleteFileAfterSend(true);
    }
}
