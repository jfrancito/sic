<?php

namespace App\Http\Controllers;

use App\Traits\AnalisisCuentaTraits;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class AnalisisCuentaController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use PlanContableTraits;
    use AnalisisCuentaTraits;

    public function actionListarAnalisisCuenta($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Análisis por Referencia y Documento');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $anio = date('Y');
        $comboCuenta = $this->ac_array_cuentas_sinnivel($empresaId, $anio);
        $arrayNivelPc = $this->ac_array_nivel_cuentas($empresaId);
        $comboNivelPc = $this->gn_combo_array('Seleccione nivel', '', $arrayNivelPc);
        $comboMoneda = $this->gn_combo_categoria('MONEDA', 'Seleccione moneda', 'TODO');
        $comboAnalisis = $this->ac_combo_analisis();
        $comboOrden = $this->ac_combo_orden();

        return view('pages.analisis_cuenta.lista', [
            'idopcion'         => $idopcion,
            'anio'             => $anio,
            'mes'              => (int) date('n'),
            'combo_nivel_pc'   => $comboNivelPc,
            'combo_nro_cuenta' => $comboCuenta,
            'combo_moneda'     => $comboMoneda,
            'combo_analisis'   => $comboAnalisis,
            'combo_orden'      => $comboOrden,
            'defecto_nivel'    => '',
            'defecto_moneda'   => 'MON0000000000001',
            'defecto_analisis' => 'AD',
            'defecto_orden'    => 'C',
        ]);
    }

    public function actionBuscarEmpresa(Request $request)
    {
        $q = trim((string) $request->input('busqueda', $request->input('q', '')));
        return response()->json(
            $this->ac_buscar_empresas($q),
            200,
            [],
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE
        );
    }

    public function actionAjaxComboCuentaContableNivelAnalisisCuenta(Request $request)
    {
        $nivel = $request->input('nivel');
        $anio = $request->input('anio', date('Y'));
        $empresaId = Session::get('empresa')->COD_EMPR;
        $cuentas = $this->pc_array_nro_cuentas_nombre_xnivel($empresaId, $nivel, $anio);

        return response()->json([
            'success' => true,
            'options' => $cuentas,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxListarAnalisisCuentaTabla(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', 0);

        $request->validate([
            'mes'        => 'required|integer|min:1|max:12',
            'cuenta_id'  => 'required|array|min:1',
            'moneda_id'  => 'required',
            'orden_id'   => 'required',
            'analisis_id' => 'required|in:AD,AN,VR',
        ], [
            'mes.required'        => 'El campo Mes es obligatorio.',
            'mes.min'             => 'El mes debe ser entre 1 y 12.',
            'mes.max'             => 'El mes debe ser entre 1 y 12.',
            'cuenta_id.required'  => 'Debe seleccionar al menos una cuenta contable.',
            'moneda_id.required'  => 'El campo Tipo Moneda es obligatorio.',
            'orden_id.required'   => 'El campo Tipo Orden es obligatorio.',
            'analisis_id.required' => 'El campo Tipo Análisis es obligatorio.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();

            $anio = (string) $request->input('anio', date('Y'));
            $mes = (string) $request->input('mes');
            $indDelAl = (string) $request->input('groupmes', '<=');
            $cuentas = (array) $request->input('cuenta_id', []);
            $nroCuentas = ',' . implode(',', $cuentas);
            $codEmpresaIni = (string) ($request->input('cliente_id_inicio') ?? '');
            $codMoneda = (string) $request->input('moneda_id');
            $ordenReporte = (string) $request->input('orden_id');
            $indAnalisis = (string) $request->input('analisis_id');

            $lista = $this->ac_obtener_analisis_cuenta(
                $anio,
                $mes,
                $indDelAl,
                $empresaId,
                $nroCuentas,
                'P',
                $codEmpresaIni,
                $codEmpresaIni,
                $codMoneda,
                $ordenReporte,
                $indAnalisis
            );

            return response()->json([
                'success'     => true,
                'ind_analisis' => $indAnalisis,
                'data'        => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxListarAnalisisCuentaTabla', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar análisis de cuentas.');
        }
    }

    public function actionAjaxListarAnalisisCuenta(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', 0);

        $request->validate([
            'mes'         => 'required|integer|min:1|max:12',
            'cuenta_id'   => 'required|array|min:1',
            'moneda_id'   => 'required',
            'orden_id'    => 'required',
            'analisis_id' => 'required|in:AD,AN,VR',
        ], [
            'mes.required'         => 'El campo Mes es obligatorio.',
            'cuenta_id.required'   => 'Debe seleccionar al menos una cuenta contable.',
            'moneda_id.required'   => 'El campo Tipo Moneda es obligatorio.',
            'orden_id.required'    => 'El campo Tipo Orden es obligatorio.',
            'analisis_id.required' => 'El campo Tipo Análisis es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        Session::save();

        $anio = (string) $request->input('anio', date('Y'));
        $mes = (string) $request->input('mes');
        $indDelAl = (string) $request->input('groupmes', '<=');
        $cuentas = (array) $request->input('cuenta_id', []);
        $nroCuentas = ',' . implode(',', $cuentas);
        $codEmpresaIni = (string) ($request->input('cliente_id_inicio') ?? '');
        $codMoneda = (string) $request->input('moneda_id');
        $ordenReporte = (string) $request->input('orden_id');
        $indAnalisis = (string) $request->input('analisis_id');

        $lista = $this->ac_obtener_analisis_cuenta(
            $anio,
            $mes,
            $indDelAl,
            $empresaId,
            $nroCuentas,
            'P',
            $codEmpresaIni,
            $codEmpresaIni,
            $codMoneda,
            $ordenReporte,
            $indAnalisis
        );

        if (empty($lista)) {
            return redirect()->back()->withErrors(['error' => 'No existen registros para exportar.']);
        }

        $archivoTemp = 'ANALISIS_CUENTAS_' . $indAnalisis . '_' . date('Ymd_His') . '.xlsx';
        $path = storage_path('reportesdiv/' . $archivoTemp);
        $this->gn_escribir_xlsx($this->ac_columnas_excel($indAnalisis), $lista, $path, 'Análisis Cuentas', 2);

        return response()->download($path, 'ANALISIS_CUENTAS.xlsx')->deleteFileAfterSend(true);
    }
}
