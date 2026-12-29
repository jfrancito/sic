<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteCajaContabilidadTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class ReporteCajaContabilidadController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteCajaContabilidadTraits;

    public function actionListarReporteCajaContabilidad($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte Caja Contabilidad');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $hoy = date('Y-m-d');

        return view('pages.reporte_caja_contabilidad.lista', [
            'idopcion'     => $idopcion,
            'fecha_inicio' => $hoy,
            'fecha_fin'    => $hoy,
            'combo_centro' => $this->rcc_combo_centro(),
            'combo_caja'   => $this->rcc_combo_caja($empresaId),
        ]);
    }

    public function actionListarCajaCentro(Request $request)
    {
        $empresaId = Session::get('empresa')->COD_EMPR;
        $codCentro = (string) ($request->input('centro') ?? '');

        return response()->json([
            'success' => true,
            'options' => $this->rcc_combo_caja($empresaId, $codCentro),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionListarReporteCajaContabilidadAjax(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'startDate' => 'required|date',
            'endDate'   => 'required|date',
        ], [
            'startDate.required' => 'El campo Fecha Inicio es obligatorio.',
            'endDate.required'   => 'El campo Fecha Fin es obligatorio.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();

            $lista = $this->rcc_obtener_reporte_caja(
                $empresaId,
                (string) ($request->input('centro') ?? ''),
                (string) $request->input('startDate'),
                (string) $request->input('endDate'),
                (string) ($request->input('caja') ?? '')
            );

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionListarReporteCajaContabilidadAjax', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar reporte de caja contabilidad.');
        }
    }

    public function actionListarReporteCajaContabilidadExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'startDate' => 'required|date',
            'endDate'   => 'required|date',
        ], [
            'startDate.required' => 'El campo Fecha Inicio es obligatorio.',
            'endDate.required'   => 'El campo Fecha Fin es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        Session::save();

        $lista = $this->rcc_obtener_reporte_caja(
            $empresaId,
            (string) ($request->input('centro') ?? ''),
            (string) $request->input('startDate'),
            (string) $request->input('endDate'),
            (string) ($request->input('caja') ?? '')
        );

        $empresaNombre = trim((string) (Session::get('empresa')->NOM_EMPR ?? ''));
        $archivoTemp = 'REPORTE_CAJA_' . date('Ymd_His') . '.xlsx';
        $path = storage_path('reportescaja/' . $archivoTemp);
        $this->rcc_escribir_xlsx($lista, $path);

        $nombreDescarga = 'REPORTE-CAJA-' . $empresaNombre . '.xlsx';
        return response()->download($path, $nombreDescarga)->deleteFileAfterSend(true);
    }
}
