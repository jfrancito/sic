<?php

namespace App\Http\Controllers;

use App\Traits\ActivoFijoTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * ExportarFormatoIatrController
 * Opción: /reporte-activos-fijos/{idopcion} (y /reporte-formato-contable/{idopcion})
 * Genera los reportes de Control de Activos y Depreciación, PLE 7.1, PLE 7.3 y PLE 7.4.
 */
class ExportarFormatoIatrController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ActivoFijoTraits;

    public function reporteFormatoIATR(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte Activos Fijos');

        $aniosRaw = DB::table('WEB.depreciacionesactivosfijos')
            ->select('anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio', 'anio')
            ->toArray();

        $anioActual = (int) Carbon::now()->year;
        $anioSel    = isset($aniosRaw[$anioActual]) ? $anioActual : (int) (array_key_first($aniosRaw) ?: $anioActual);
        $comboAnios = ['' => 'SELECCIONE OPCION'] + $aniosRaw;

        return View::make('pages.activos_fijos.reporte_iatr', [
            'idopcion'    => $idopcion,
            'anio'        => $anioSel,
            'combo_anios' => $comboAnios,
        ]);
    }

    private function diasMes(int $mes, int $anio): int
    {
        return (int) cal_days_in_month(CAL_GREGORIAN, max(1, min(12, $mes)), $anio);
    }

    private function construirCatalogoReporte(string $empresaId, int $anio, string $formato): array
    {
        $mesesEsp = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Setiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        $depSub = DB::raw("(
            SELECT
                activo_fijo_id,
                SUM(CASE WHEN anio < {$anio} THEN monto ELSE 0 END) as dep_acum_anterior,
                SUM(CASE WHEN anio <= {$anio} THEN monto ELSE 0 END) as dep_acum_total,
                SUM(CASE WHEN anio = {$anio} THEN monto ELSE 0 END) as dep_anio_actual
            FROM WEB.depreciacionesactivosfijos
            GROUP BY activo_fijo_id
        ) as dep_calc");

        if (in_array($formato, ['iatr', 'iach', 'control_depreciacion'], true)) {
            $rows = DB::table('WEB.activosfijos as af')
                ->join('WEB.depreciacionesactivosfijos as d_actual', function ($join) use ($anio, $empresaId) {
                    $join->on('af.id', '=', 'd_actual.activo_fijo_id')
                        ->where('d_actual.anio', '=', $anio)
                        ->where('af.cod_empresa', '=', $empresaId);
                })
                ->join('WEB.categoriaactivofijo as cat', 'af.categoria_activo_fijo_id', '=', 'cat.id')
                ->leftJoin('CMP.DOCUMENTO_CTBLE as doc', 'af.cod_documento_ctble', '=', 'doc.COD_DOCUMENTO_CTBLE')
                ->leftJoin('STD.EMPRESA as emp', 'doc.COD_EMPR_EMISOR', '=', 'emp.COD_EMPR')
                ->leftJoin($depSub, 'af.id', '=', 'dep_calc.activo_fijo_id')
                ->select([
                    'af.*',
                    'cat.nombre as categoria',
                    'cat.cuenta_activo',
                    'd_actual.mes',
                    'd_actual.anio',
                    'd_actual.tasa_depreciacion',
                    'd_actual.monto',
                    'doc.NRO_SERIE',
                    'doc.NRO_DOC',
                    'doc.FEC_EMISION',
                    'doc.CAN_TOTAL',
                    'emp.NRO_DOCUMENTO',
                    'emp.NOM_EMPR',
                    DB::raw('ISNULL(dep_calc.dep_acum_anterior, 0) as depreciacion_acumulada_anio_anterior'),
                    DB::raw('ISNULL(dep_calc.dep_acum_total, 0) as depreciacion_acumulada_total'),
                    DB::raw('ISNULL(dep_calc.dep_anio_actual, 0) as depreciacion_anio'),
                ])
                ->get();
        } else {
            $rows = DB::table('WEB.activosfijos as af')
                ->join('WEB.categoriaactivofijo as cat', 'af.categoria_activo_fijo_id', '=', 'cat.id')
                ->leftJoin('WEB.asientoscompraactivosfijos as asientos', function ($join) use ($anio) {
                    $join->on('af.id', '=', 'asientos.COD_ACTIVO_FIJO')
                        ->where('asientos.FEC_ASIENTO', '>=', $anio . '-01-01')
                        ->where('asientos.FEC_ASIENTO', '<=', $anio . '-12-31');
                })
                ->leftJoin('CMP.DOCUMENTO_CTBLE as doc', 'af.cod_documento_ctble', '=', 'doc.COD_DOCUMENTO_CTBLE')
                ->leftJoin('STD.EMPRESA as emp', 'doc.COD_EMPR_EMISOR', '=', 'emp.COD_EMPR')
                ->leftJoin($depSub, 'af.id', '=', 'dep_calc.activo_fijo_id')
                ->where('af.cod_empresa', '=', $empresaId)
                ->select([
                    'af.*',
                    'cat.nombre as categoria',
                    'cat.cuenta_activo',
                    'cat.tasa_depreciacion',
                    'doc.NRO_SERIE',
                    'doc.NRO_DOC',
                    'doc.FEC_EMISION',
                    'doc.CAN_TOTAL',
                    'emp.NRO_DOCUMENTO',
                    'emp.NOM_EMPR',
                    'asientos.COD_PERIODO',
                    'asientos.NRO_ASIENTO',
                    'asientos.COND_ASIENTO',
                    DB::raw('ISNULL(dep_calc.dep_acum_anterior, 0) as depreciacion_acumulada_anio_anterior'),
                    DB::raw('ISNULL(dep_calc.dep_acum_total, 0) as depreciacion_acumulada_total'),
                    DB::raw('ISNULL(dep_calc.dep_anio_actual, 0) as depreciacion_anio'),
                ])
                ->get();
        }

        $catalogo = [];
        foreach ($rows as $idx => $item) {
            $esControl = in_array($formato, ['iatr', 'iach', 'control_depreciacion'], true);
            $key = $esControl ? trim((string) $item->id) : $idx;

            $depAcumAnt   = (float) ($item->depreciacion_acumulada_anio_anterior ?? 0);
            $depAcumTotal = (float) ($item->depreciacion_acumulada_total ?? 0);
            $depAnio      = (float) ($item->depreciacion_anio ?? 0);

            $saldoIni = ((float) ($item->saldo_inicio_depreciacion_acumulada ?? 0) > 0)
                ? (float) $item->saldo_inicio_depreciacion_acumulada
                : (float) ($item->base_de_calculo ?? 0);

            $fecAdqRaw = !empty($item->fecha_adquision) ? (string) $item->fecha_adquision : (string) ($item->fecha_emision ?? '');
            $fecAdqTs  = $fecAdqRaw !== '' ? strtotime($fecAdqRaw) : false;
            $mesAdq    = $fecAdqTs ? date('m', $fecAdqTs) : '';
            $fecAdqFmt = $fecAdqTs ? date('d/m/Y', $fecAdqTs) : '';
            $anioAdq   = $fecAdqTs ? (int) date('Y', $fecAdqTs) : 0;

            $fecIniRaw = (string) ($item->fecha_inicio_depreciacion ?? '');
            $fecIniTs  = $fecIniRaw !== '' ? strtotime($fecIniRaw) : false;
            $fecIniFmt = $fecIniTs ? date('d/m/Y', $fecIniTs) : '';
            $dias      = $fecIniTs ? ($this->diasMes((int) date('m', $fecIniTs), (int) date('Y', $fecIniTs)) - (int) date('d', $fecIniTs) + 1) : 0;

            if ($esControl) {
                if (!isset($catalogo[$key])) {
                    $depAcumData = isset($item->depreciacion_acumulada_data) ? (float) $item->depreciacion_acumulada_data : $depAcumTotal;
                    $saldoDep    = isset($item->saldo_depreciar)
                        ? (float) $item->saldo_depreciar
                        : ((float) ($item->base_de_calculo ?? 0) - $depAcumData);

                    $catalogo[$key] = [
                        'cuenta_activo'                        => !empty($item->cuenta) ? trim((string) $item->cuenta) : trim((string) ($item->cuenta_activo ?? '')),
                        'periodo'                              => $anio . '0000',
                        'item_ple'                             => trim((string) ($item->item_ple ?? '')),
                        'tipo_activo'                          => trim((string) ($item->tipo_activo ?? '')),
                        'placa'                                => trim((string) ($item->placa ?? '')),
                        'saldo_inicial'                        => round(!empty($item->saldo_inicial) ? (float) $item->saldo_inicial : $saldoIni, 2),
                        'adquisicion'                          => round(!empty($item->adiciones) ? (float) $item->adiciones : (float) ($item->CAN_TOTAL ?? 0), 2),
                        'baja_ejercicios_anteriores'           => round((float) ($item->baja_ejercicios_anteriores ?? 0), 2),
                        'bajas'                                => round((float) ($item->bajas ?? 0), 2),
                        'valor_residual'                       => round((float) ($item->valor_residual ?? 0), 2),
                        'nombre'                               => trim((string) ($item->nombre ?? '')),
                        'factura'                              => !empty($item->factura) ? trim((string) $item->factura) : trim((string) ($item->NRO_SERIE ?? '')) . '-' . trim((string) ($item->NRO_DOC ?? '')),
                        'empresa'                              => trim((string) ($item->NOM_EMPR ?? '')),
                        'ruc'                                  => !empty($item->ruc) ? trim((string) $item->ruc) : trim((string) ($item->NRO_DOCUMENTO ?? '')),
                        'modelo'                               => trim((string) ($item->modelo ?? '')),
                        'marca'                                => trim((string) ($item->marca ?? '')),
                        'numero_serie'                         => trim((string) ($item->numero_serie ?? '')),
                        'centro_costo'                         => trim((string) ($item->centro_costo ?? '')),
                        'proceso'                              => trim((string) ($item->proceso ?? '')),
                        'categoria'                            => trim((string) ($item->categoria ?? '')),
                        'fecha_adquisicion'                    => $fecAdqFmt,
                        'anio_adquisicion'                     => $anioAdq,
                        'mes_adquisicion'                      => $mesAdq,
                        'base_de_calculo'                      => round((float) ($item->base_de_calculo ?? 0), 2),
                        'fecha_inicio_depreciacion'            => $fecIniFmt,
                        'tasa_depreciacion'                    => round((float) ($item->tasa_depreciacion ?? 0), 2),
                        'depreciacion_acumulada_anio_anterior' => round((float) ($item->saldo_inicio_depreciacion_acumulada_data ?? $depAcumAnt), 2),
                        'dias'                                 => $dias,
                        'Dias_depreciar_nuevo_mes'             => (float) ($item->Dias_depreciar_nuevo_mes ?? $dias),
                        'condicion'                            => trim((string) ($item->estado_depreciacion ?? '')),
                        'depreciacion_acumulada_total'         => round($depAcumData, 2),
                        'depreciacion_anio'                    => round($depAnio, 2),
                        'saldo_a_depreciar'                    => round($saldoDep, 2),
                        'meses'                                => [],
                    ];
                }

                if (isset($item->mes)) {
                    $catalogo[$key]['meses'][(int) $item->mes] = round((float) ($item->monto ?? 0), 2);
                }
            } else {
                $catalogo[$key] = [
                    'cuenta_activo'                        => trim((string) ($item->cuenta_activo ?? '')),
                    'periodo'                              => $anio . '0000',
                    'item_ple'                             => trim((string) ($item->item_ple ?? '')),
                    'tipo_activo'                          => '',
                    'placa'                                => trim((string) ($item->placa ?? '')),
                    'saldo_inicial'                        => round($saldoIni, 2),
                    'adquisicion'                          => round((float) ($item->CAN_TOTAL ?? 0), 2),
                    'nombre'                               => trim((string) ($item->nombre ?? '')),
                    'factura'                              => trim((string) ($item->NRO_SERIE ?? '')) . '-' . trim((string) ($item->NRO_DOC ?? '')),
                    'empresa'                              => trim((string) ($item->NOM_EMPR ?? '')),
                    'ruc'                                  => trim((string) ($item->NRO_DOCUMENTO ?? '')),
                    'modelo'                               => trim((string) ($item->modelo ?? '')),
                    'marca'                                => trim((string) ($item->marca ?? '')),
                    'numero_serie'                         => trim((string) ($item->numero_serie ?? '')),
                    'categoria'                            => trim((string) ($item->categoria ?? '')),
                    'fecha_adquisicion'                    => $fecAdqFmt,
                    'anio_adquisicion'                     => $anioAdq,
                    'mes_adquisicion'                      => $mesAdq,
                    'base_de_calculo'                      => round((float) ($item->base_de_calculo ?? 0), 2),
                    'fecha_inicio_depreciacion'            => $fecIniFmt,
                    'tasa_depreciacion'                    => round((float) ($item->tasa_depreciacion ?? 0), 2),
                    'depreciacion_acumulada_anio_anterior' => round($depAcumAnt, 2),
                    'depreciacion_anio'                    => round($depAnio, 2),
                    'depreciacion_acumulada_total'         => round($depAcumTotal, 2),
                    'saldo_a_depreciar'                    => round((float) ($item->base_de_calculo ?? 0) - $depAcumTotal, 2),
                    'condicion'                            => trim((string) ($item->estado_depreciacion ?? '')),
                    'cod_periodo'                          => trim((string) ($item->COD_PERIODO ?? '')),
                    'nro_asiento'                          => trim((string) ($item->NRO_ASIENTO ?? '')),
                    'cond_asiento'                         => trim((string) ($item->COND_ASIENTO ?? '')),
                    'meses'                                => [],
                ];
            }
        }

        $lista = array_values($catalogo);

        $resumenCuentas = [];
        if ($formato === 'control_depreciacion') {
            $glosasCuentas = DB::table('WEB.cuentacontables')
                ->where('empresa_id', $empresaId)
                ->where('anio', $anio)
                ->pluck('nombre', 'nro_cuenta')
                ->toArray();

            foreach ($lista as $itemCat) {
                $cuenta = !empty($itemCat['cuenta_activo']) ? trim($itemCat['cuenta_activo']) : 'SIN_CUENTA';
                if (!isset($resumenCuentas[$cuenta])) {
                    $resumenCuentas[$cuenta] = [
                        'cuenta'        => $cuenta,
                        'glosa'         => $glosasCuentas[$cuenta] ?? $itemCat['categoria'],
                        'saldo_inicial' => 0.0,
                        'meses'         => array_fill(1, 12, 0.0),
                    ];
                }
                $resumenCuentas[$cuenta]['saldo_inicial'] += (float) $itemCat['saldo_inicial'];
                for ($m = 1; $m <= 12; $m++) {
                    if (isset($itemCat['meses'][$m])) {
                        $resumenCuentas[$cuenta]['meses'][$m] += (float) $itemCat['meses'][$m];
                    }
                }
            }
            ksort($resumenCuentas);
        }

        return [
            'catalogo'        => $lista,
            'resumen_cuentas' => array_values($resumenCuentas),
            'meses_esp'       => $mesesEsp,
        ];
    }

    /** Vista previa JSON en Tabulator y fuente de datos para ExcelJS (.xlsx real). */
    public function actionAjaxPreviewReporte(Request $request)
    {
        @set_time_limit(0);
        $empresaId  = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaNom = trim((string) (Session::get('empresa')->NOM_EMPR ?? 'EMPRESA'));
        $rucEmpresa = trim((string) (Session::get('empresa')->NRO_DOCUMENTO ?? ''));
        $anio       = (int) ($request->input('anio') ?: Carbon::now()->year);
        $formato    = trim((string) $request->input('formato', 'control_depreciacion'));

        $resultado = $this->construirCatalogoReporte($empresaId, $anio, $formato);

        return response()->json([
            'success'         => true,
            'data'            => $resultado['catalogo'],
            'resumen_cuentas' => $resultado['resumen_cuentas'],
            'meses_esp'       => $resultado['meses_esp'],
            'empresa'         => $empresaNom,
            'ruc_empresa'     => $rucEmpresa,
            'anio'            => $anio,
            'formato'         => $formato,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Descarga directa servidor (.xls con BOM UTF-8 o .txt CSV). */
    public function exportarFormatoIATR(Request $request)
    {
        @set_time_limit(0);

        $empresaId  = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaNom = trim((string) (Session::get('empresa')->NOM_EMPR ?? 'EMPRESA'));
        $rucEmpresa = trim((string) (Session::get('empresa')->NRO_DOCUMENTO ?? ''));
        $anio       = (int) ($request->input('anio') ?: Carbon::now()->year);
        $formato    = trim((string) $request->input('formato', 'control_depreciacion'));
        $extension  = trim((string) $request->input('extension', 'excel'));

        $resultado = $this->construirCatalogoReporte($empresaId, $anio, $formato);
        $catalogo  = $resultado['catalogo'];

        if ($extension === 'txt') {
            $lineas = [];
            foreach ($catalogo as $c) {
                $lineas[] = implode('|', [
                    $c['periodo'],
                    $c['item_ple'],
                    $c['cuenta_activo'],
                    $c['nombre'],
                    $c['marca'],
                    $c['modelo'],
                    $c['numero_serie'],
                    number_format((float) $c['saldo_inicial'], 2, '.', ''),
                    number_format((float) $c['base_de_calculo'], 2, '.', ''),
                    $c['fecha_inicio_depreciacion'],
                    number_format((float) $c['tasa_depreciacion'], 2, '.', ''),
                    number_format((float) $c['depreciacion_acumulada_anio_anterior'], 2, '.', ''),
                    number_format((float) $c['depreciacion_anio'], 2, '.', ''),
                    number_format((float) $c['depreciacion_acumulada_total'], 2, '.', ''),
                    '',
                ]);
            }
            $archivo = 'PLE_' . strtoupper($formato) . '_' . $anio . '.txt';
            return response(implode("\r\n", $lineas), 200, [
                'Content-Type'        => 'text/plain; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="' . $archivo . '"',
            ]);
        }

        $html = View::make('pages.activos_fijos.excel_reporte_iatr', [
            'catalogo'    => $catalogo,
            'empresa'     => $empresaNom,
            'ruc_empresa' => $rucEmpresa,
            'anio'        => $anio,
            'formato'     => $formato,
        ])->render();

        $archivo = 'Reporte_Activos_Fijos_' . strtoupper($formato) . '_' . $anio . '_' . date('Ymd_His') . '.xls';

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $archivo . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
