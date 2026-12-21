<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteContableTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class NeteoCajaBancosController extends Controller
{
    use UserTraits, GeneralesTraits, ReporteContableTraits;

    public function actionListarNeteoCajaBancos($idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Neteo de Caja y Bancos');

        $codEmpresa   = Session::get('empresa')->COD_EMPR;
        $anioDefecto  = (int) date('Y');
        $comboAnio    = $this->gn_combo_array('SELECCIONE OPCION', '', $this->rc_array_anio_cuentas_contable($codEmpresa));
        $comboPeriodo = $this->rc_combo_periodo_xanio_xempresa($anioDefecto, $codEmpresa);

        $tiposCB = DB::table('CMP.CATEGORIA')
            ->where('COD_ESTADO', 1)
            ->where('TXT_GRUPO', 'TIPO_ASIENTO')
            ->where(function ($q) {
                $q->whereIn('COD_CATEGORIA', ['TAS0000000000001', 'TAS0000000000002'])
                    ->orWhere('NOM_CATEGORIA', 'like', '%CAJA%')
                    ->orWhere('NOM_CATEGORIA', 'like', '%BANCO%');
            })
            ->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')
            ->toArray();

        $comboTipoAsiento = ['' => 'SELECCIONE OPCION'] + $tiposCB;

        $comboEstadoNeteo = [
            ''             => 'SELECCIONE OPCION',
            'COINCIDE'     => 'CUENTA COINCIDE',
            'DISCREPANCIA' => 'DISCREPANCIA DE CUENTA',
            'NETEADO'      => 'NETEADO AL 100%',
            'PENDIENTE'    => 'SALDO PENDIENTE',
        ];

        return View::make('pages.neteo_caja_bancos.lista', [
            'idopcion'           => $idopcion,
            'combo_anio_pc'      => $comboAnio,
            'combo_periodo'      => $comboPeriodo,
            'combo_tipo_asiento' => $comboTipoAsiento,
            'combo_estado_neteo' => $comboEstadoNeteo,
            'anio'               => $anioDefecto,
        ]);
    }

    public function actionAjaxBuscarNeteo(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $codEmpresa        = Session::get('empresa')->COD_EMPR;
        $anio              = trim((string) $request->input('anio', date('Y')));
        $periodoId         = trim((string) $request->input('periodo_id', ''));
        $tipoAsientoId     = trim((string) $request->input('tipo_asiento_id', ''));
        $numeroComprobante = trim((string) $request->input('numero_comprobante', ''));
        $cuenta            = trim((string) $request->input('cuenta', ''));
        $codigoAsiento     = trim((string) $request->input('codigo_asiento', ''));
        $filtroEstado      = trim((string) $request->input('filtro_estado_neteo', ''));

        try {
            $query = DB::table('WEB.asientomovimientos as MOV_PAGO')
                ->join('WEB.asientos as AST_PAGO', 'AST_PAGO.COD_ASIENTO', '=', 'MOV_PAGO.COD_ASIENTO')
                ->join('WEB.asientos as AST_PROV', function ($join) use ($codEmpresa) {
                    $join->on('AST_PROV.TXT_REFERENCIA', '=', 'MOV_PAGO.DOCUMENTO_REF')
                        ->where('AST_PROV.COD_EMPR', '=', $codEmpresa)
                        ->where('AST_PROV.COD_ESTADO', '=', 1);
                })
                ->leftJoin('WEB.asientomovimientos as MOV_PROV', function ($join) {
                    $join->on('MOV_PROV.COD_ASIENTO', '=', 'AST_PROV.COD_ASIENTO')
                        ->where('MOV_PROV.COD_ESTADO', '=', 1)
                        ->whereRaw("SUBSTRING(MOV_PROV.TXT_CUENTA_CONTABLE, 1, 2) IN ('12','13','14','16','17','41','42','43','44','45','46','47')");
                })
                ->where('AST_PAGO.COD_EMPR', $codEmpresa)
                ->where('AST_PAGO.COD_ESTADO', 1)
                ->where('MOV_PAGO.COD_ESTADO', 1)
                ->whereIn('AST_PAGO.COD_CATEGORIA_TIPO_ASIENTO', ['TAS0000000000001', 'TAS0000000000002'])
                ->whereRaw("ISNULL(RTRIM(LTRIM(MOV_PAGO.DOCUMENTO_REF)), '') <> ''")
                ->whereRaw("ISNULL(RTRIM(LTRIM(AST_PROV.TXT_REFERENCIA)), '') <> ''");

            if ($codigoAsiento !== '') {
                $query->where(function ($q) use ($codigoAsiento) {
                    $q->where('AST_PAGO.COD_ASIENTO', $codigoAsiento)
                        ->orWhere('AST_PROV.COD_ASIENTO', $codigoAsiento);
                });
            } else {
                $esCompEsp = ($numeroComprobante !== '' && (strpos($numeroComprobante, '-') !== false || strlen($numeroComprobante) >= 6));
                if (!$esCompEsp && $periodoId !== '' && $periodoId !== 'TODO') {
                    $query->where('AST_PAGO.COD_PERIODO', $periodoId);
                } elseif ($anio !== '') {
                    $periodos = DB::table('CON.PERIODO')->where('COD_EMPR', $codEmpresa)->where('COD_ANIO', $anio)->pluck('COD_PERIODO')->toArray();
                    if (!empty($periodos)) {
                        $query->whereIn('AST_PAGO.COD_PERIODO', $periodos);
                    }
                }
                if ($tipoAsientoId !== '' && $tipoAsientoId !== 'TODO') {
                    $query->where('AST_PAGO.COD_CATEGORIA_TIPO_ASIENTO', $tipoAsientoId);
                }
                if ($codigoAsiento !== '') {
                    $query->where(function ($q) use ($codigoAsiento) {
                        $q->where('AST_PAGO.COD_ASIENTO', 'like', '%' . $codigoAsiento . '%')
                            ->orWhere('AST_PROV.COD_ASIENTO', 'like', '%' . $codigoAsiento . '%');
                    });
                }
                if ($numeroComprobante !== '') {
                    if (strpos($numeroComprobante, '-') !== false) {
                        [$s, $n] = explode('-', $numeroComprobante, 2);
                        $query->where('AST_PROV.NRO_SERIE', 'like', '%' . trim($s) . '%')->where('AST_PROV.NRO_DOC', 'like', '%' . trim($n) . '%');
                    } else {
                        $query->where(function ($q) use ($numeroComprobante) {
                            $q->where('AST_PROV.NRO_DOC', 'like', '%' . $numeroComprobante . '%')
                                ->orWhere('AST_PROV.NRO_SERIE', 'like', '%' . $numeroComprobante . '%');
                        });
                    }
                }
                if ($cuenta !== '') {
                    $query->where(function ($q) use ($cuenta) {
                        $q->where('MOV_PAGO.TXT_CUENTA_CONTABLE', 'like', $cuenta . '%')
                            ->orWhere('MOV_PROV.TXT_CUENTA_CONTABLE', 'like', $cuenta . '%');
                    });
                }
                if ($filtroEstado === 'COINCIDE') {
                    $query->whereRaw('LTRIM(RTRIM(MOV_PAGO.TXT_CUENTA_CONTABLE)) = LTRIM(RTRIM(MOV_PROV.TXT_CUENTA_CONTABLE))');
                } elseif ($filtroEstado === 'DISCREPANCIA') {
                    $query->whereRaw("LTRIM(RTRIM(MOV_PAGO.TXT_CUENTA_CONTABLE)) <> LTRIM(RTRIM(ISNULL(MOV_PROV.TXT_CUENTA_CONTABLE, '')))");
                }
            }

            $registros = $query->select(
                'AST_PAGO.COD_ASIENTO as ASIENTO_PAGO',
                'AST_PAGO.FEC_ASIENTO as FEC_PAGO',
                'AST_PAGO.TXT_CATEGORIA_TIPO_ASIENTO as AUX_PAGO',
                'MOV_PAGO.TXT_CUENTA_CONTABLE as CTA_PAGO',
                'MOV_PAGO.CAN_DEBE_MN as DEBE_PAGO_MN',
                'MOV_PAGO.CAN_HABER_MN as HABER_PAGO_MN',
                'MOV_PAGO.DOCUMENTO_REF',
                'AST_PROV.COD_ASIENTO as ASIENTO_PROV',
                'AST_PROV.FEC_ASIENTO as FEC_PROV',
                'AST_PROV.TXT_CATEGORIA_TIPO_DOCUMENTO as TIPO_DOC_PROV',
                'AST_PROV.NRO_SERIE as SERIE_PROV',
                'AST_PROV.NRO_DOC as DOC_PROV',
                'AST_PROV.TXT_EMPR_CLI as EMPR_PROV',
                'MOV_PROV.TXT_CUENTA_CONTABLE as CTA_PROV',
                'MOV_PROV.CAN_DEBE_MN as DEBE_PROV_MN',
                'MOV_PROV.CAN_HABER_MN as HABER_PROV_MN'
            )
            ->orderBy('AST_PAGO.FEC_ASIENTO', 'asc')
            ->limit(3000)
            ->get();

            $docRefs = $registros->pluck('DOCUMENTO_REF')->filter()->unique()->values()->toArray();
            $acumulados = [];
            $detallePagos = [];
            foreach (array_chunk($docRefs, 1000) as $chunk) {
                $pagos = DB::table('WEB.asientomovimientos as MOV')
                    ->join('WEB.asientos as AST', 'AST.COD_ASIENTO', '=', 'MOV.COD_ASIENTO')
                    ->whereIn('MOV.DOCUMENTO_REF', $chunk)
                    ->where('AST.COD_EMPR', $codEmpresa)
                    ->where('AST.COD_ESTADO', 1)
                    ->where('MOV.COD_ESTADO', 1)
                    ->whereIn('AST.COD_CATEGORIA_TIPO_ASIENTO', ['TAS0000000000001', 'TAS0000000000002'])
                    ->select('MOV.DOCUMENTO_REF', 'AST.COD_ASIENTO', 'AST.FEC_ASIENTO', 'AST.TXT_CATEGORIA_TIPO_ASIENTO', 'MOV.TXT_CUENTA_CONTABLE', 'MOV.CAN_DEBE_MN', 'MOV.CAN_HABER_MN', 'AST.TXT_GLOSA')
                    ->orderBy('AST.FEC_ASIENTO', 'asc')
                    ->get();

                foreach ($pagos as $pd) {
                    $ref = trim((string) $pd->DOCUMENTO_REF);
                    $d = (float) $pd->CAN_DEBE_MN;
                    $h = (float) $pd->CAN_HABER_MN;
                    $detallePagos[$ref][] = [
                        'asiento' => trim((string) $pd->COD_ASIENTO),
                        'fecha'   => !empty($pd->FEC_ASIENTO) ? date('d/m/Y', strtotime((string) $pd->FEC_ASIENTO)) : '-',
                        'libro'   => trim((string) $pd->TXT_CATEGORIA_TIPO_ASIENTO),
                        'cuenta'  => trim((string) $pd->TXT_CUENTA_CONTABLE),
                        'debe'    => $d,
                        'haber'   => $h,
                        'glosa'   => trim((string) $pd->TXT_GLOSA),
                    ];
                    if (!isset($acumulados[$ref])) {
                        $acumulados[$ref] = ['debe' => 0.0, 'haber' => 0.0, 'asientos' => []];
                    }
                    $acumulados[$ref]['debe']  += $d;
                    $acumulados[$ref]['haber'] += $h;
                    $acumulados[$ref]['asientos'][trim((string) $pd->COD_ASIENTO)] = true;
                }
            }

            $data = [];
            $vistos = [];
            foreach ($registros as $row) {
                $refKey = trim((string) $row->DOCUMENTO_REF);
                if ($refKey !== '' && isset($vistos[$refKey])) { continue; }
                if ($refKey !== '') { $vistos[$refKey] = true; }

                $ctaPago   = trim((string) ($row->CTA_PAGO ?? ''));
                $ctaProv   = trim((string) ($row->CTA_PROV ?? ''));
                $totalProv = ((float) $row->DEBE_PROV_MN > 0) ? (float) $row->DEBE_PROV_MN : (float) $row->HABER_PROV_MN;
                $ac        = $acumulados[$refKey] ?? null;
                $totPagado = $ac ? (($ac['debe'] > 0) ? $ac['debe'] : $ac['haber']) : (((float) $row->DEBE_PAGO_MN > 0) ? (float) $row->DEBE_PAGO_MN : (float) $row->HABER_PAGO_MN);
                $nroPagos  = $ac ? count($ac['asientos']) : 1;
                $saldoDoc  = round($totalProv - $totPagado, 2);
                if (abs($saldoDoc) < 0.01) { $saldoDoc = 0.0; }

                if ($filtroEstado === 'PENDIENTE' && $saldoDoc <= 0) { continue; }
                if ($filtroEstado === 'NETEADO' && $saldoDoc != 0.0) { continue; }

                $serie = trim((string) ($row->SERIE_PROV ?? ''));
                $doc   = trim((string) ($row->DOC_PROV ?? ''));
                $comp  = ($serie || $doc) ? ($serie . ($serie && $doc ? '-' : '') . $doc) : '-';

                $estadoCanc = $saldoDoc == 0.0
                    ? ($nroPagos > 1 ? "NETEADO 100% ({$nroPagos} PAGOS)" : 'NETEADO 100%')
                    : ($saldoDoc > 0 ? 'AMORTIZACIÓN (SALDO PENDIENTE)' : 'PAGO EN EXCESO');

                $data[] = [
                    'ASIENTO_PAGO'       => trim((string) $row->ASIENTO_PAGO),
                    'FEC_PAGO'           => !empty($row->FEC_PAGO) ? date('d/m/Y', strtotime((string) $row->FEC_PAGO)) : '-',
                    'AUX_PAGO'           => trim((string) $row->AUX_PAGO),
                    'CTA_PAGO'           => $ctaPago,
                    'DEBE_PAGO'          => (float) ($row->DEBE_PAGO_MN ?? 0),
                    'HABER_PAGO'         => (float) ($row->HABER_PAGO_MN ?? 0),
                    'FEC_PROV'           => !empty($row->FEC_PROV) ? date('d/m/Y', strtotime((string) $row->FEC_PROV)) : '-',
                    'ASIENTO_PROV'       => trim((string) $row->ASIENTO_PROV),
                    'COMPROBANTE'        => $comp,
                    'RUC_PROV'           => trim((string) ($row->RUC_PROV ?? '')),
                    'ENTIDAD'            => trim((string) ($row->EMPR_PROV ?? '')),
                    'CTA_PROV'           => $ctaProv,
                    'DEBE_PROV'          => (float) ($row->DEBE_PROV_MN ?? 0),
                    'HABER_PROV'         => (float) ($row->HABER_PROV_MN ?? 0),
                    'TOTAL_PROV'         => $totalProv,
                    'TOTAL_PAGADO'       => $totPagado,
                    'SALDO_PENDIENTE'    => $saldoDoc,
                    'NRO_PAGOS'          => $nroPagos,
                    'ESTADO_CUENTA'      => ($ctaPago !== '' && $ctaPago === $ctaProv) ? 'CORRECTA' : 'DISCREPANCIA',
                    'ESTADO_CANCELACION' => $estadoCanc,
                    'DOCUMENTO_REF'      => $refKey,
                    'DETALLE_PAGOS'      => $detallePagos[$refKey] ?? [],
                ];
            }

            return response()->json([
                'success' => true,
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en NeteoCajaBancos', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al consultar Neteo de Caja y Bancos.');
        }
    }
}
