<?php

namespace App\Http\Controllers;

use App\Models\FinConfiguracion;
use App\Traits\GeneralesTraits;
use App\Traits\ReporteFinanciamientoTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class ReporteFinanciamientoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteFinanciamientoTraits;

    public function actionListarReporteFinanciamiento($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte Financiamiento');

        $hoy = date('Y-m-d');

        return view('pages.reporte_financiamiento.lista', [
            'idopcion'     => $idopcion,
            'fecha_inicio' => $hoy,
            'fecha_fin'    => $hoy,
        ]);
    }

    public function actionAjaxListarReporteFinanciamiento(Request $request)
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

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id ?? null;

        try {
            session_write_close();

            $lista = $this->rf_lista_financiamiento(
                (string) $request->input('fecha_inicio'),
                (string) $request->input('fecha_fin'),
                $empresaId
            );

            $data = [];
            foreach ($lista as $idx => $row) {
                $row['ITEM'] = $idx + 1;
                $data[] = $row;
            }

            return response()->json([
                'success' => true,
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionAjaxListarReporteFinanciamiento', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar reporte de financiamiento.');
        }
    }

    public function actionAjaxListarReporteFinanciamientoFechaPago(Request $request)
    {
        $nroPagare = trim((string) $request->input('data_refinanciamineto_id', ''));
        $empresaId = Session::get('empresa')->COD_EMPR;

        $config = DB::table('FIN_CONFIGURACION')
            ->where('ID_DOCUMENTO', '=', $nroPagare)
            ->where('COD_EMPRESA', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->first();

        return response()->json([
            'success'    => true,
            'nroPagare'  => $nroPagare,
            'fecha_pago' => $config ? ($config->FECHA_PAGO ?? '') : '',
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionGuardarAsociacionFechaPago($idopcion, Request $request)
    {
        $validar = $this->user_url($idopcion, 'modificar');
        if ($validar !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para modificar la fecha de pago.',
            ], 403);
        }

        $request->validate([
            'nroPagare' => 'required|string|max:60',
            'fechapago' => 'required|date',
        ], [
            'nroPagare.required' => 'El número de pagaré es obligatorio.',
            'fechapago.required' => 'La fecha de pago es obligatoria.',
            'fechapago.date'     => 'La fecha de pago no tiene un formato válido.',
        ]);

        $empresa = Session::get('empresa');
        $empresaId = $empresa->COD_EMPR;
        $usuarioId = Session::get('usuario')->id;
        $ahora = Carbon::now()->format('Ymd H:i:s');
        $nroPagare = trim((string) $request->input('nroPagare'));
        $fechaPago = (string) $request->input('fechapago');

        DB::beginTransaction();
        try {
            $existe = DB::table('FIN_CONFIGURACION')
                ->where('ID_DOCUMENTO', '=', $nroPagare)
                ->where('COD_EMPRESA', '=', $empresaId)
                ->where('COD_ESTADO', '=', 1)
                ->first();

            if ($existe) {
                FinConfiguracion::where('ID_DOCUMENTO', '=', $nroPagare)
                    ->where('COD_EMPRESA', '=', $empresaId)
                    ->where('COD_ESTADO', '=', 1)
                    ->update([
                        'FECHA_PAGO'  => $fechaPago,
                        'FECHA_MOD'   => $ahora,
                        'USUARIO_MOD' => $usuarioId,
                    ]);
            } else {
                $reg = new FinConfiguracion();
                $reg->ID_DOCUMENTO = $nroPagare;
                $reg->FECHA_PAGO   = $fechaPago;
                $reg->COD_ESTADO   = 1;
                $reg->COD_EMPRESA  = $empresaId;
                $reg->TXT_EMPRESA  = $empresa->NOM_EMPR ?? '';
                $reg->USUARIO_CREA = $usuarioId;
                $reg->FECHA_CREA   = $ahora;
                $reg->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Fecha de pago asociada correctamente.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error en actionGuardarAsociacionFechaPago', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al guardar la asociación de fecha de pago.');
        }
    }

    public function actionAjaxListarReporteFinanciamientoExcel(Request $request)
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

        $empresa = Session::get('empresa');
        $empresaId = $empresa->COD_EMPR;
        $nomEmpr = trim((string) ($empresa->NOM_EMPR ?? 'EMPRESA'));

        session_write_close();

        $fechaInicio = (string) $request->input('startDate');
        $fechaFin = (string) $request->input('endDate');
        $date = new DateTime($fechaFin);
        $anoSel = (int) $date->format('Y');
        $mesSel = (int) $date->format('m');

        $lista = $this->rf_lista_financiamiento($fechaInicio, $fechaFin, $empresaId);

        // Precargar FIN_CONFIGURACION en una sola consulta
        $configMap = [];
        $configs = DB::table('FIN_CONFIGURACION')
            ->where('COD_EMPRESA', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->get(['ID_DOCUMENTO', 'FECHA_PAGO']);
        foreach ($configs as $cfg) {
            $configMap[trim((string) $cfg->ID_DOCUMENTO)] = (string) ($cfg->FECHA_PAGO ?? '');
        }

        // Precargar en lote amortizaciones (fechas reales de pago) y cronogramas de cuotas (CAN_CUOTAS > 1)
        $todosCodPagares = [];
        $codPagaresConCuotas = [];
        foreach ($lista as $item) {
            $codPagare = trim((string) ($item['COD_PAGARE'] ?? ''));
            if ($codPagare === '') {
                continue;
            }
            $todosCodPagares[] = $codPagare;
            if ((int) ($item['CAN_CUOTAS'] ?? 0) > 1) {
                $codPagaresConCuotas[] = $codPagare;
            }
        }
        $amortMap = $this->rf_precargar_amortizaciones_pagares($todosCodPagares);
        $cuotasMap = $this->rf_precargar_cuotas_pagares($codPagaresConCuotas);

        $excluidos = ['001694491846', '420546'];
        $resultados = [];

        foreach ($lista as $item) {
            $nroPagare = trim((string) ($item['NRO_PAGARE'] ?? ''));
            if (in_array($nroPagare, $excluidos, true)) {
                continue;
            }

            $codPagare = trim((string) ($item['COD_PAGARE'] ?? ''));
            $canCuotas = (int) ($item['CAN_CUOTAS'] ?? 0);

            // Prioridad FECHA_PAGO: manual en FIN_CONFIGURACION; si no existe y el préstamo está cancelado, fecha real de CON.PAGARE_DETALLE_AMORTIZACION
            $fechaPago = $configMap[$nroPagare] ?? '';
            if ($fechaPago === '' && $codPagare !== '' && isset($amortMap[$codPagare])) {
                $cuotasRequeridas = max(1, $canCuotas);
                if ($amortMap[$codPagare]['CUOTAS_PAGADAS'] >= $cuotasRequeridas && $amortMap[$codPagare]['MAX_FEC_AMORT'] !== '') {
                    $fechaPago = $amortMap[$codPagare]['MAX_FEC_AMORT'];
                }
            }

            $tea = (float) ($item['CAN_TEA'] ?? 0);
            $capital = (float) ($item['CAN_MONTO_MN'] ?? 0);
            $dtea = ((1 + $tea / 100) ** (1 / 360) - 1) * 100;

            if ($canCuotas > 1 && $codPagare !== '' && !empty($cuotasMap[$codPagare])) {
                $detalles = $this->rf_generar_detalles_pagare_cuotas($item, $cuotasMap[$codPagare]);
            } else {
                $detalles = $this->rf_generar_detalles_pagare($item, $dtea, $capital, $empresaId, $fechaPago);
            }
            $sumaTotalParticipacion = array_sum(array_column($detalles, 'PARTICIPACION'));

            $resultados[] = [
                'cabecera' => [
                    'BANCO'           => $item['TXT_EMPR_BANCO'] ?? '',
                    'NRO_DOCUMENTO'   => $item['NRO_PAGARE'] ?? '',
                    'FEC_DESEMBOLSO'  => $item['FEC_DESEMBOLSO'] ?? '',
                    'FEC_VENCIMIENTO' => $item['FEC_VENCIMIENTO'] ?? '',
                    'FEC_PAGO'        => $fechaPago,
                    'CAPITAL'         => $capital,
                    'TEA'             => $item['CAN_TEA'] ?? 0,
                    'DTEA'            => round($dtea, 5),
                    'INTERESES'       => $sumaTotalParticipacion,
                ],
                'detalles' => $detalles,
            ];
        }

        // Hoja 1 (DISTRIBUCION): ordenado por BANCO y FEC_DESEMBOLSO
        $resultadostop = $this->rf_ordenar_resultados($resultados);

        // Hoja 2 (DETALLE): ordenado por FEC_DESEMBOLSO, BANCO y NRO_DOCUMENTO, filtrado por año de vencimiento y detalles <= periodo fin
        usort($resultados, static function ($a, $b) {
            $cmpFecha = strcmp((string) $a['cabecera']['FEC_DESEMBOLSO'], (string) $b['cabecera']['FEC_DESEMBOLSO']);
            if ($cmpFecha !== 0) {
                return $cmpFecha;
            }
            $cmpBanco = strcmp((string) $a['cabecera']['BANCO'], (string) $b['cabecera']['BANCO']);
            if ($cmpBanco !== 0) {
                return $cmpBanco;
            }
            return strcmp(trim((string) $a['cabecera']['NRO_DOCUMENTO']), trim((string) $b['cabecera']['NRO_DOCUMENTO']));
        });

        $resultadosDetalle = array_values(array_filter($resultados, static function ($r) use ($anoSel) {
            return Carbon::parse($r['cabecera']['FEC_VENCIMIENTO'])->year >= $anoSel;
        }));

        foreach ($resultadosDetalle as &$r) {
            $r['detalles'] = array_values(array_filter($r['detalles'], static function ($d) use ($anoSel, $mesSel) {
                $fecha = Carbon::parse($d['FECHA_TRANSCURRIDA']);
                return $fecha->year < $anoSel || ($fecha->year === $anoSel && $fecha->month <= $mesSel);
            }));
        }
        unset($r);

        $path = storage_path('app/temp/financiamiento_' . uniqid('', true) . '.xlsx');
        $this->rf_escribir_xlsx_multi_hoja($resultadostop, $resultadosDetalle, $anoSel, $mesSel, $path);
        $nombreArchivo = 'Financiamiento ' . $nomEmpr . '.xlsx';

        return response()->download($path, $nombreArchivo)->deleteFileAfterSend(true);
    }
}
