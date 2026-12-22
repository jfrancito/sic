<?php

namespace App\Http\Controllers;

use App\Models\Periodo;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ReporteContabilidadOperativoTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class ReporteContabilidadOperativoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use PlanContableTraits;
    use ReporteContabilidadOperativoTraits;

    public function actionGestionReportesContabilidadOperativo($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reportes Validaciones Contabilidad Operativo');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $anio = date('Y');
        $arrayAnioPc = $this->pc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc = $this->gn_combo_array('Seleccione año', '', $arrayAnioPc);
        $comboPeriodo = $this->rco_combo_periodo($anio, $empresaId, 'Seleccione periodo');
        $comboReporte = $this->rco_combo_reporte();

        return view('pages.reporte_contabilidad_operativo.lista', [
            'idopcion'      => $idopcion,
            'anio'          => $anio,
            'combo_anio_pc' => $comboAnioPc,
            'combo_periodo' => $comboPeriodo,
            'combo_reporte' => $comboReporte,
            'sel_reporte'   => '0',
            'sel_periodo'   => '',
        ]);
    }

    public function actionAjaxBuscarReportesContabilidadOperativo(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', 0);

        $request->validate([
            'periodo_inicio_id' => 'required',
            'periodo_fin_id'    => 'required',
            'reporte_id'        => 'required|in:0,1,2,3,4,5',
        ], [
            'periodo_inicio_id.required' => 'El campo Periodo Inicio es obligatorio.',
            'periodo_fin_id.required'    => 'El campo Periodo Fin es obligatorio.',
            'reporte_id.required'        => 'El campo Tipo Reporte es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR ?? null;
        $usuarioId = Session::get('usuario')->id ?? null;

        try {
            session_write_close();
            $reporteId = (string) $request->input('reporte_id');
            $lista = $this->rco_obtener_datos(
                (string) $request->input('periodo_inicio_id'),
                (string) $request->input('periodo_fin_id'),
                $reporteId
            );

            $datosWeb = $this->rco_preparar_datos_web($reporteId, $lista);

            return response()->json([
                'success'    => true,
                'reporte_id' => $reporteId,
                'data'       => $datosWeb,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxBuscarReportesContabilidadOperativo', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar reportes de contabilidad operativo.');
        }
    }

    public function actionDescargarReportesContabilidadOperativo(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', 0);

        $request->validate([
            'periodo_inicio_id' => 'required',
            'periodo_fin_id'    => 'required',
            'reporte_id'        => 'required|in:0,1,2,3,4,5',
        ], [
            'periodo_inicio_id.required' => 'El campo Periodo Inicio es obligatorio.',
            'periodo_fin_id.required'    => 'El campo Periodo Fin es obligatorio.',
            'reporte_id.required'        => 'El campo Tipo Reporte es obligatorio.',
        ]);

        $empresa = Session::get('empresa')->NOM_EMPR ?? 'EMPRESA';
        $periodoIniId = (string) $request->input('periodo_inicio_id');
        $periodoFinId = (string) $request->input('periodo_fin_id');
        $reporteId = (string) $request->input('reporte_id');

        session_write_close();

        $lista = $this->rco_obtener_datos($periodoIniId, $periodoFinId, $reporteId);

        if (empty($lista)) {
            return redirect()->back()->withErrors(['error' => 'No existen registros para exportar.']);
        }

        $periodoIni = Periodo::where('COD_PERIODO', '=', $periodoIniId)->first();
        $periodoFin = Periodo::where('COD_PERIODO', '=', $periodoFinId)->first();

        $titulo = $this->rco_titulo_reporte($reporteId, $empresa, $periodoIni, $periodoFin);
        $sheetName = ($periodoIni && $periodoFin)
            ? ($periodoIni->COD_MES . $periodoIni->COD_ANIO . ' AL ' . $periodoFin->COD_MES . $periodoFin->COD_ANIO)
            : 'Operativo';

        $nombre = 'ValidacionesAsientosContabilidad(' . $empresa . ').xlsx';
        $tempFile = 'ValidacionesAsientosContabilidad_' . $reporteId . '_' . uniqid() . '.xlsx';
        $path = storage_path('reportesoperativo/' . $tempFile);

        $this->rco_escribir_xlsx($reporteId, $lista, $path, $sheetName, $titulo);

        return response()->download($path, $nombre)->deleteFileAfterSend(true);
    }
}
