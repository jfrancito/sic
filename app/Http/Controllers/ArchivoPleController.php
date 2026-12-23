<?php

namespace App\Http\Controllers;

use App\Traits\ArchivoPleTraits;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class ArchivoPleController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use PlanContableTraits;
    use ArchivoPleTraits;

    public function actionGestionLibrosElectronicoPle($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Libros Electrónicos - PLE');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $anio = date('Y');
        $arrayAnioPc = $this->pc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc = $this->gn_combo_array('Seleccione año', '', $arrayAnioPc);
        $comboLibro = $this->ple_combo_libro('Seleccione Libro Contable');
        $comboPeriodo = $this->ple_combo_periodo_xanio_xempresa($anio, $empresaId, 'Seleccione periodo');

        return view('pages.archivo_ple.lista', [
            'idopcion'           => $idopcion,
            'ruc_empresa'        => $this->ple_ruc_empresa($empresaId),
            'anio'               => $anio,
            'combo_anio_pc'      => $comboAnioPc,
            'combo_tipo_asiento' => $comboLibro,
            'combo_periodo'      => $comboPeriodo,
            'sel_tipo_asiento'   => '',
            'sel_periodo'        => '',
        ]);
    }

    public function actionAjaxComboPeriodoXAnio(Request $request)
    {
        $anio = $request->input('anio');
        $empresaId = Session::get('empresa')->COD_EMPR;
        $comboPeriodo = $this->ple_combo_periodo_xanio_xempresa($anio, $empresaId, 'Seleccione periodo');

        return response()->json([
            'success'  => true,
            'periodos' => $comboPeriodo,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxPeriodosRangoPle(Request $request)
    {
        $request->validate([
            'anio'              => 'required',
            'periodo_inicio_id' => 'required',
            'periodo_fin_id'    => 'required',
        ], [
            'anio.required'              => 'El campo Año es obligatorio.',
            'periodo_inicio_id.required' => 'El campo Periodo Inicio es obligatorio.',
            'periodo_fin_id.required'    => 'El campo Periodo Fin es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $periodos = $this->ple_periodos_rango(
            $request->input('anio'),
            $empresaId,
            $request->input('periodo_inicio_id'),
            $request->input('periodo_fin_id')
        );

        if ($periodos->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontraron periodos en el rango seleccionado.',
            ], 422);
        }

        return response()->json([
            'success'  => true,
            'periodos' => $periodos->map(fn ($p) => [
                'COD_PERIODO' => $p->COD_PERIODO,
                'TXT_NOMBRE'  => $p->TXT_NOMBRE,
                'COD_MES'     => str_pad($p->COD_MES, 2, '0', STR_PAD_LEFT),
            ])->values(),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxBuscarListaPle(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', 0);

        $request->validate([
            'anio'              => 'required',
            'tipo_asiento_id'   => 'required|in:LC,LV,LD,LM,PC',
            'periodo_inicio_id' => 'required',
            'periodo_fin_id'    => 'required',
        ], [
            'anio.required'              => 'El campo Año es obligatorio.',
            'tipo_asiento_id.required'   => 'El campo Libro Contable es obligatorio.',
            'tipo_asiento_id.in'         => 'El Libro Contable seleccionado no es válido.',
            'periodo_inicio_id.required' => 'El campo Periodo Inicio es obligatorio.',
            'periodo_fin_id.required'    => 'El campo Periodo Fin es obligatorio.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();
            $anio = $request->input('anio');
            $tipo = $request->input('tipo_asiento_id');
            $periodoInicioId = $request->input('periodo_inicio_id');
            $periodoFinId = $request->input('periodo_fin_id');
            $documento = $request->input('documento', 'TODOS');

            $periodosRango = $this->ple_periodos_rango($anio, $empresaId, $periodoInicioId, $periodoFinId);
            if ($periodosRango->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron periodos en el rango seleccionado.',
                ], 422);
            }

            $lista = match ($tipo) {
                'LC' => $this->ple_listar_compras($empresaId, $periodosRango),
                'LV' => $this->ple_listar_ventas($empresaId, $periodosRango, $documento),
                'LD', 'LM', 'PC' => $this->ple_listar_diario_mayor($empresaId, $periodosRango, $tipo),
            };

            return response()->json([
                'success' => true,
                'tipo'    => $tipo,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxBuscarListaPle', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar los libros electrónicos PLE.');
        }
    }

    public function actionDescargarArchivoPle(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'anio'              => 'required',
            'tipo_asiento_id'   => 'required|in:LC,LV,LD,LM,PC',
            'periodo_inicio_id' => 'required',
            'periodo_fin_id'    => 'required',
        ], [
            'anio.required'              => 'El campo Año es obligatorio.',
            'tipo_asiento_id.required'   => 'El campo Libro Contable es obligatorio.',
            'tipo_asiento_id.in'         => 'El Libro Contable seleccionado no es válido.',
            'periodo_inicio_id.required' => 'El campo Periodo Inicio es obligatorio.',
            'periodo_fin_id.required'    => 'El campo Periodo Fin es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        Session::save();
        $anio = $request->input('anio');
        $tipo = $request->input('tipo_asiento_id');
        $periodoInicioId = $request->input('periodo_inicio_id');
        $periodoFinId = $request->input('periodo_fin_id');
        $documento = $request->input('documento', 'TODOS');
        $dataArchivo = $request->input('data_archivo', 'ple');

        $periodosRango = $this->ple_periodos_rango($anio, $empresaId, $periodoInicioId, $periodoFinId);
        if ($periodosRango->isEmpty()) {
            return redirect()->back()->withErrors(['error' => 'No se encontraron periodos en el rango seleccionado.']);
        }

        $periodoFin = $periodosRango->last();
        $mes = str_pad($periodoFin->COD_MES, 2, '0', STR_PAD_LEFT);

        $lista = match ($tipo) {
            'LC' => $this->ple_listar_compras($empresaId, $periodosRango),
            'LV' => $this->ple_listar_ventas($empresaId, $periodosRango, $documento),
            'LD', 'LM', 'PC' => $this->ple_listar_diario_mayor($empresaId, $periodosRango, $tipo),
        };

        $subcarpeta = match ($tipo) {
            'LC' => 'compras/ple/',
            'LV' => 'ventas/',
            'LD' => 'diario/',
            'LM' => 'mayor/',
            'PC' => 'plancontable/',
        };

        if ($dataArchivo === 'excel') {
            $nombre = $this->ple_crear_nombre($tipo, $anio, $mes) . '.xlsx';
            $path = storage_path($subcarpeta . $nombre);
            $this->ple_escribir_xlsx($tipo, $lista, $path);
            return response()->download($path, $nombre);
        }

        $nombre = $this->ple_crear_nombre($tipo, $anio, $mes) . '.txt';
        $path = storage_path($subcarpeta . $nombre);

        $this->ple_escribir_txt($tipo, $lista, $path);

        return response()->download($path, $nombre);
    }
}
