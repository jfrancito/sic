<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteIntegridadLiquidacionTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class ReporteIntegridadLiquidacionController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteIntegridadLiquidacionTraits;

    public function actionListarReporteIntegridadLiquidacion($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte Integridad Liquidación');

        $hoy = date('Y-m-d');

        return view('pages.reporte_integridad_liquidacion.lista', [
            'idopcion'     => $idopcion,
            'fecha_inicio' => $hoy,
            'fecha_fin'    => $hoy,
        ]);
    }

    public function actionAjaxListarReporteIntegridadLiquidacion(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date',
        ], [
            'fecha_inicio.required' => 'El campo Fecha Inicio es obligatorio.',
            'fecha_fin.required'    => 'El campo Fecha Fin es obligatorio.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();

            $lista = $this->ril_obtener_integridad_liquidacion(
                (string) $request->input('fecha_inicio'),
                (string) $request->input('fecha_fin'),
                $empresaId
            );

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxListarReporteIntegridadLiquidacion', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar integridad de liquidación.');
        }
    }

    public function actionAjaxListarReporteIntegridadLiquidacionExcel(Request $request)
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

        $lista = $this->ril_obtener_integridad_liquidacion(
            (string) $request->input('startDate'),
            (string) $request->input('endDate'),
            $empresaId
        );

        $nombre = 'ReporteIntegridadLiquidacion.xlsx';
        $path = storage_path('reportesintegridad/compras/' . $nombre);
        $this->ril_escribir_xlsx($lista, $path);

        return response()->download($path, $nombre);
    }

    public function actionAjaxGenerarAsientosLiquidacionMasivo(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $idopcion = $request->input('idopcion');
        if ($idopcion) {
            $validar = $this->user_url($idopcion, 'modificar');
            if ($validar !== 'true') {
                return response()->json([
                    'success' => false,
                    'status'  => 'ERROR',
                    'message' => 'No tiene permisos para generar asientos masivos.',
                ], 403);
            }
        }

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date',
        ], [
            'fecha_inicio.required' => 'Seleccione una fecha de inicio.',
            'fecha_fin.required'    => 'Seleccione una fecha fin.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            $usuario = Session::get('usuario')->nombre ?? Session::get('usuario')->name ?? 'ADMIN';
            $regenerar = !empty($request->input('regenerar')) ? 1 : 0;

            $resultado = $this->ril_generar_asientos_masivo(
                (string) $request->input('fecha_inicio'),
                (string) $request->input('fecha_fin'),
                $empresaId,
                (string) $usuario,
                $regenerar
            );

            $esExito = ($resultado['status'] ?? 'SUCCESS') === 'SUCCESS';

            return response()->json([
                'success'   => $esExito,
                'resultado' => $resultado,
                'message'   => $resultado['mensaje'] ?? ($resultado['error_message'] ?? 'Proceso ejecutado sin resultados.'),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxGenerarAsientosLiquidacionMasivo', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'success'       => false,
                'status'        => 'ERROR',
                'error_message' => $e->getMessage(),
                'message'       => $e->getMessage(),
            ], 500, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }
    }
}
