<?php

namespace App\Http\Controllers;

use App\Models\FinConfiguracion;
use App\Traits\GeneralesTraits;
use App\Traits\ReporteFinanciamientoTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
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

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();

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
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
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

        $empresaId = Session::get('empresa')->COD_EMPR;
        Session::save();

        $fechaInicio = (string) $request->input('startDate');
        $fechaFin = (string) $request->input('endDate');
        $lista = $this->rf_lista_financiamiento($fechaInicio, $fechaFin, $empresaId);

        $excluidos = ['001694491846', '420546'];
        $filas = [];
        foreach ($lista as $item) {
            $nroPagare = trim((string) ($item['NRO_PAGARE'] ?? ''));
            if (in_array($nroPagare, $excluidos, true)) {
                continue;
            }
            $config = DB::table('FIN_CONFIGURACION')
                ->where('ID_DOCUMENTO', '=', $nroPagare)
                ->where('COD_EMPRESA', '=', $empresaId)
                ->where('COD_ESTADO', '=', 1)
                ->first();
            $fechaPago = $config ? ($config->FECHA_PAGO ?? '') : '';
            $tea = (float) ($item['CAN_TEA'] ?? 0);
            $capital = (float) ($item['CAN_MONTO_MN'] ?? 0);
            $dtea = ((1 + $tea / 100) ** (1 / 360) - 1) * 100;
            $detalles = $this->rf_generar_detalles_pagare($item, $dtea, $capital, $empresaId);

            foreach ($detalles as $det) {
                $filas[] = [
                    'BANCO'                   => $item['TXT_EMPR_BANCO'] ?? '',
                    'NRO_DOCUMENTO'           => $nroPagare,
                    'FEC_DESEMBOLSO'          => $item['FEC_DESEMBOLSO'] ?? '',
                    'FEC_VENCIMIENTO'         => $item['FEC_VENCIMIENTO'] ?? '',
                    'FEC_PAGO'                => $fechaPago,
                    'CAPITAL'                 => $capital,
                    'TEA'                     => $tea,
                    'DTEA'                    => round($dtea, 5),
                    'FECHA_TRANSCURRIDA'      => $det['FECHA_TRANSCURRIDA'],
                    'FECHA_TRANSCURRIDA_PAGO' => $det['FECHA_TRANSCURRIDA_PAGO'],
                    'DIAS_SEGUN_PERIODO'      => $det['DIAS_SEGUN_PERIODO'],
                    'PARTICIPACION'           => $det['PARTICIPACION'],
                ];
            }
        }

        $cols = [
            ['BANCO', 'BANCO', 's'],
            ['NRO DOCUMENTO', 'NRO_DOCUMENTO', 's'],
            ['FECHA DESEMBOLSO', 'FEC_DESEMBOLSO', 's'],
            ['FECHA VENCIMIENTO', 'FEC_VENCIMIENTO', 's'],
            ['FECHA PAGO', 'FEC_PAGO', 's'],
            ['CAPITAL', 'CAPITAL', 'n'],
            ['TEA', 'TEA', 'n'],
            ['DTEA', 'DTEA', 'n'],
            ['FECHA TRANSCURRIDA', 'FECHA_TRANSCURRIDA', 's'],
            ['FECHA FIN PERIODO', 'FECHA_TRANSCURRIDA_PAGO', 's'],
            ['DIAS PERIODO', 'DIAS_SEGUN_PERIODO', 'n'],
            ['INTERES DEVENGADO', 'PARTICIPACION', 'n'],
        ];

        $nombre = 'Financiamiento_' . date('Ymd_His') . '.xlsx';
        $path = storage_path('reportesfinanciamiento/' . $nombre);
        $this->gn_escribir_xlsx($cols, $filas, $path, 'FINANCIAMIENTO', 2);

        return response()->download($path, $nombre);
    }
}
