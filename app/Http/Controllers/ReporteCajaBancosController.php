<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteCajaBancosTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class ReporteCajaBancosController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteCajaBancosTraits;

    public function actionListarReporteCajaBancos($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte de Movimiento de Caja / Bancos');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $hoy = date('Y-m-d');
        $combosAsiento = $this->rcb_combos_asiento($empresaId);

        return view('pages.reporte_caja_bancos.lista', array_merge([
            'idopcion'     => $idopcion,
            'fecha_inicio' => $hoy,
            'fecha_fin'    => $hoy,
            'combo_centro' => $this->rcb_combo_centro(),
            'combo_caja'   => $this->rcb_combo_caja_banco($empresaId, 'opt_caja'),
        ], $combosAsiento));
    }

    public function actionListarCajaBancosCentro(Request $request)
    {
        $empresaId = Session::get('empresa')->COD_EMPR;
        $codCentro = (string) ($request->input('centro') ?? '');
        $tipo = (string) ($request->input('tipo') ?? 'opt_caja');

        return response()->json([
            'success' => true,
            'options' => $this->rcb_combo_caja_banco($empresaId, $tipo, $codCentro),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionListarReporteCajaBancosAjax(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'startDate' => 'required|date',
            'endDate'   => 'required|date',
            'tipo'      => 'required|in:opt_caja,opt_banco',
        ], [
            'startDate.required' => 'El campo Fecha Inicio es obligatorio.',
            'endDate.required'   => 'El campo Fecha Fin es obligatorio.',
            'tipo.required'      => 'Debe seleccionar Caja o Banco.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();

            $lista = $this->rcb_obtener_reporte(
                $empresaId,
                (string) ($request->input('centro') ?? ''),
                (string) $request->input('startDate'),
                (string) $request->input('endDate'),
                (string) $request->input('tipo'),
                (string) ($request->input('caja') ?? '')
            );

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionListarReporteCajaBancosAjax', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar movimiento de caja / bancos.');
        }
    }

    public function actionListarReporteCajaBancosExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'startDate' => 'required|date',
            'endDate'   => 'required|date',
            'tipo'      => 'required|in:opt_caja,opt_banco',
        ], [
            'startDate.required' => 'El campo Fecha Inicio es obligatorio.',
            'endDate.required'   => 'El campo Fecha Fin es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $empresaNombre = rtrim(trim((string) (Session::get('empresa')->NOM_EMPR ?? '')), '.');
        Session::save();

        $lista = $this->rcb_obtener_reporte(
            $empresaId,
            (string) ($request->input('centro') ?? ''),
            (string) $request->input('startDate'),
            (string) $request->input('endDate'),
            (string) $request->input('tipo', 'opt_caja'),
            (string) ($request->input('caja') ?? '')
        );

        $archivoTemp = 'REPORTE_CAJA_BANCOS_' . date('Ymd_His') . '.xlsx';
        $path = storage_path('reportescaja/' . $archivoTemp);
        $this->rcb_escribir_xlsx($lista, $path);

        $nombreDescarga = 'REPORTE-CAJA-BANCOS-' . $empresaNombre . '.xlsx';
        return response()->download($path, $nombreDescarga)->deleteFileAfterSend(true);
    }

    public function actionAjaxDetalleAsiento(Request $request)
    {
        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            $usuarioId = Session::get('usuario')->id ?? 'USU0000000000001';
            $asientoId = trim((string) ($request->input('asiento_id') ?? ''));
            $operacionId = trim((string) ($request->input('operacion_id') ?? ''));

            $res = $this->rcb_obtener_detalle_asiento($empresaId, $usuarioId, $asientoId, $operacionId);

            return response()->json([
                'success'           => true,
                'asiento'           => $res['asiento'],
                'asientomovimiento' => $res['asientomovimiento'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxDetalleAsiento (Caja/Bancos)', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al cargar el detalle del asiento.');
        }
    }

    public function actionAjaxPeriodoTipoCambio(Request $request)
    {
        $fecha = trim((string) ($request->input('fecha') ?? date('Y-m-d')));
        $empresaId = Session::get('empresa')->COD_EMPR;

        try {
            $dt = new \DateTime($fecha);
            $ymd = $dt->format('Y-m-d');
            $anio = $dt->format('Y');
            $mes = $dt->format('m');

            $tc = DB::connection('sqlsrv')->table('CMP.TIPO_CAMBIO')
                ->whereRaw('CAST(FEC_CAMBIO AS DATE) = ?', [$ymd])
                ->where('COD_ESTADO', 1)
                ->first();

            $periodo = DB::connection('sqlsrv')->table('CON.PERIODO')
                ->where('COD_ANIO', '=', $anio)
                ->where('COD_MES', '=', $mes)
                ->where('COD_EMPR', '=', $empresaId)
                ->where('COD_ESTADO', '=', 1)
                ->first();

            $periodosAnio = DB::connection('sqlsrv')->table('CON.PERIODO')
                ->where('COD_EMPR', '=', $empresaId)
                ->where('COD_ANIO', '=', $anio)
                ->where('COD_ESTADO', '=', 1)
                ->orderBy('COD_MES', 'asc')
                ->pluck('TXT_NOMBRE', 'COD_PERIODO')
                ->toArray();

            return response()->json([
                'success'    => true,
                'anio'       => $periodo ? $periodo->COD_ANIO : $anio,
                'periodo'    => $periodo ? $periodo->COD_PERIODO : '',
                'periodos'   => ['' => 'Seleccione periodo'] + $periodosAnio,
                'tipoCambio' => $tc ? (float) $tc->CAN_VENTA : 0.0,
            ]);
        } catch (\Throwable $e) {
            return $this->gn_error_respuesta($e, 'Error al obtener periodo y tipo de cambio.');
        }
    }

    public function actionAjaxGuardarAsiento(Request $request)
    {
        set_time_limit(0);

        $idopcion = $request->input('idopcion');
        if ($idopcion) {
            $validar = $this->user_url($idopcion, 'modificar');
            if ($validar !== 'true') {
                return response()->json(['success' => false, 'message' => 'No tiene permisos para modificar asientos.'], 403);
            }
        }

        $operacion = (string) $request->input('operacion', 'modificar');
        $mapOp = [
            'insertar'  => ['I', 'ASIENTO INSERTADO CORRECTAMENTE. CÓDIGO: '],
            'modificar' => ['U', 'ASIENTO MODIFICADO CORRECTAMENTE. CÓDIGO: '],
            'anular'    => ['A', 'ASIENTO ANULADO CORRECTAMENTE. CÓDIGO: '],
            'eliminar'  => ['D', 'ASIENTO ELIMINADO CORRECTAMENTE. CÓDIGO: '],
        ];
        if (!isset($mapOp[$operacion])) {
            return response()->json(['success' => false, 'message' => 'Operación no válida.'], 422);
        }
        [$indicador, $prefijoMsg] = $mapOp[$operacion];

        $cabecera = json_decode((string) $request->input('cabecera', '{}'), true);
        $detalle = json_decode((string) $request->input('detalle', '[]'), true);
        if (!is_array($cabecera) || empty($cabecera)) {
            return response()->json(['success' => false, 'message' => 'Datos de cabecera del asiento inválidos.'], 422);
        }

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id ?? 'USU0000000000001';

        try {
            DB::connection('sqlsrv')->beginTransaction();

            $codAsiento = $this->rcb_ejecutar_asiento_iud($cabecera, $indicador, $empresaId, $usuarioId);

            if (!empty($codAsiento) && $indicador !== 'A' && is_array($detalle)) {
                $linea = 0;
                foreach ($detalle as $mov) {
                    $activo = ((int) ($mov['COD_ESTADO'] ?? 1)) === 1;
                    if ($activo) {
                        $linea++;
                        $this->rcb_ejecutar_movimiento_iud($mov, $indicador, $codAsiento, $linea, $empresaId, $usuarioId);
                    } else {
                        $this->rcb_ejecutar_movimiento_iud($mov, 'D', $codAsiento, max(1, $linea), $empresaId, $usuarioId);
                    }
                }
            }

            DB::connection('sqlsrv')->commit();

            return response()->json([
                'success'     => true,
                'cod_asiento' => $codAsiento,
                'message'     => $prefijoMsg . ($codAsiento ?? ''),
            ]);
        } catch (\Throwable $e) {
            DB::connection('sqlsrv')->rollBack();
            Log::error('Error en actionAjaxGuardarAsiento (Caja/Bancos)', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al guardar el asiento.');
        }
    }
}
