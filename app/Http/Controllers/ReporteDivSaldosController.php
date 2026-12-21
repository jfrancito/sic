<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteDivSaldosTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class ReporteDivSaldosController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteDivSaldosTraits;

    public function actionListarDivSaldos($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte DIV Saldos');

        return view('pages.reporte_div_saldos.lista', [
            'idopcion'  => $idopcion,
            'fecha_fin' => date('Y-m-d'),
        ]);
    }

    public function actionAjaxListarDivSaldos(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fecha_fin' => 'required|date',
            'opcion'    => 'required|in:A,B',
        ], [
            'fecha_fin.required' => 'El campo Fecha Corte es obligatorio.',
            'opcion.required'    => 'Debe seleccionar un Tipo Reporte.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();

            $lista = $this->rds_obtener_div_saldos(
                (string) $request->input('fecha_fin'),
                $empresaId,
                (string) $request->input('opcion')
            );

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxListarDivSaldos', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar reporte DIV saldos.');
        }
    }

    public function actionAjaxListarDivSaldosExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'endDate' => 'required|date',
            'opcion'  => 'required|in:A,B',
        ], [
            'endDate.required' => 'El campo Fecha Corte es obligatorio.',
            'opcion.required'  => 'Debe seleccionar un Tipo Reporte.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        Session::save();

        $lista = $this->rds_obtener_div_saldos(
            (string) $request->input('endDate'),
            $empresaId,
            (string) $request->input('opcion')
        );

        $archivoTemp = 'ReporteDivSaldos_' . date('Ymd_His') . '.xlsx';
        $path = storage_path('reportesdiv/' . $archivoTemp);
        $this->rds_escribir_xlsx($lista, $path);

        return response()->download($path, 'ReporteDivSaldos.xlsx')->deleteFileAfterSend(true);
    }
}
