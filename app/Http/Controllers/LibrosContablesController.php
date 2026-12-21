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

class LibrosContablesController extends Controller
{
    use UserTraits, GeneralesTraits, ReporteContableTraits;

    public function actionListarLibrosContables($idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Libros Contables');

        $codEmpresa   = Session::get('empresa')->COD_EMPR;
        $anioDefecto  = (int) date('Y');
        $comboAnio    = $this->gn_combo_array('SELECCIONE OPCION', '', $this->rc_array_anio_cuentas_contable($codEmpresa));
        $comboPeriodo = $this->rc_combo_periodo_xanio_xempresa($anioDefecto, $codEmpresa);
        $comboTipoAs  = $this->gn_combo_categoria('TIPO_ASIENTO', 'SELECCIONE OPCION', '');

        $tiposDoc = DB::table('STD.TIPO_DOCUMENTO')
            ->where('COD_ESTADO', 1)
            ->orderByRaw("CASE WHEN TXT_CODIGO IS NOT NULL AND TXT_CODIGO <> '' AND TXT_CODIGO <> '00' THEN 0 ELSE 1 END")
            ->orderBy('TXT_CODIGO', 'asc')
            ->orderBy('TXT_TIPO_DOCUMENTO', 'asc')
            ->get();

        $comboTipoDoc = ['' => 'SELECCIONE OPCION'];
        foreach ($tiposDoc as $td) {
            $codS = trim((string) $td->TXT_CODIGO);
            $nomS = trim((string) $td->TXT_TIPO_DOCUMENTO);
            $comboTipoDoc[$td->COD_TIPO_DOCUMENTO] = ($codS ? "[{$codS}] " : '') . $nomS;
        }

        return View::make('pages.libros_contables.lista', [
            'idopcion'             => $idopcion,
            'combo_anio_pc'        => $comboAnio,
            'combo_periodo'        => $comboPeriodo,
            'combo_tipo_asiento'   => $comboTipoAs,
            'combo_tipo_documento' => $comboTipoDoc,
            'anio'                 => $anioDefecto,
        ]);
    }

    public function actionAjaxBuscarAsientos(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $codEmpresa        = Session::get('empresa')->COD_EMPR;
        $anio              = trim((string) $request->input('anio', date('Y')));
        $periodoId         = trim((string) $request->input('periodo_id', ''));
        $tipoAsientoId     = trim((string) $request->input('tipo_asiento_id', ''));
        $dia               = trim((string) $request->input('dia', ''));
        $tipoDocumento     = trim((string) $request->input('tipo_documento', ''));
        $numeroComprobante = trim((string) $request->input('numero_comprobante', ''));
        $codigoDocumento   = trim((string) $request->input('codigo_documento', ''));
        $cuenta            = trim((string) $request->input('cuenta', ''));
        $codigoAsiento     = trim((string) $request->input('codigo_asiento', ''));

        try {
            $query = DB::table('WEB.asientos as AST')
                ->where('AST.COD_EMPR', $codEmpresa)
                ->where('AST.COD_ESTADO', 1);

            if ($codigoAsiento !== '') {
                $query->where('AST.COD_ASIENTO', $codigoAsiento);
            } else {
                $esCompEsp = ($numeroComprobante !== '' && (strpos($numeroComprobante, '-') !== false || strlen($numeroComprobante) >= 6));
                if (!$esCompEsp && $periodoId !== '' && $periodoId !== 'TODO') {
                    $query->where('AST.COD_PERIODO', $periodoId);
                } elseif ($anio !== '') {
                    $periodos = DB::table('CON.PERIODO')
                        ->where('COD_EMPR', $codEmpresa)
                        ->where('COD_ANIO', $anio)
                        ->pluck('COD_PERIODO')->toArray();
                    if (!empty($periodos)) {
                        $query->whereIn('AST.COD_PERIODO', $periodos);
                    }
                }

                if ($tipoAsientoId !== '' && $tipoAsientoId !== 'TODO') {
                    $query->where('AST.COD_CATEGORIA_TIPO_ASIENTO', $tipoAsientoId);
                }
                if ($dia !== '' && (int) $dia > 0) {
                    $query->whereRaw('DAY(AST.FEC_ASIENTO) = ?', [(int) $dia]);
                }
                if ($tipoDocumento !== '') {
                    $query->where(function ($q) use ($tipoDocumento) {
                        $q->where('AST.TXT_CATEGORIA_TIPO_DOCUMENTO', 'like', '%' . $tipoDocumento . '%')
                            ->orWhere('AST.COD_CATEGORIA_TIPO_DOCUMENTO', $tipoDocumento);
                    });
                }
                if ($numeroComprobante !== '') {
                    if (strpos($numeroComprobante, '-') !== false) {
                        [$serie, $num] = explode('-', $numeroComprobante, 2);
                        $query->where('AST.NRO_SERIE', 'like', '%' . trim($serie) . '%')
                            ->where('AST.NRO_DOC', 'like', '%' . trim($num) . '%');
                    } else {
                        $query->where(function ($q) use ($numeroComprobante) {
                            $q->where('AST.NRO_DOC', 'like', '%' . $numeroComprobante . '%')
                                ->orWhere('AST.NRO_SERIE', 'like', '%' . $numeroComprobante . '%')
                                ->orWhere('AST.NRO_ASIENTO', 'like', '%' . $numeroComprobante . '%');
                        });
                    }
                }
                if ($codigoDocumento !== '') {
                    $query->where('AST.TXT_REFERENCIA', 'like', '%' . $codigoDocumento . '%');
                }
                if ($cuenta !== '') {
                    $query->whereExists(function ($q) use ($cuenta) {
                        $q->select(DB::raw(1))
                            ->from('WEB.asientomovimientos as MOV')
                            ->whereRaw('MOV.COD_ASIENTO = AST.COD_ASIENTO')
                            ->where('MOV.TXT_CUENTA_CONTABLE', 'like', $cuenta . '%');
                    });
                }
            }

            $lista = $query->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'AST.COD_EMPR_CLI')
                ->select(
                    'AST.COD_ASIENTO',
                    'AST.TXT_CATEGORIA_TIPO_ASIENTO',
                    'AST.FEC_ASIENTO',
                    'AST.NRO_ASIENTO',
                    'AST.TXT_CATEGORIA_TIPO_DOCUMENTO',
                    'AST.NRO_SERIE',
                    'AST.NRO_DOC',
                    'AST.TXT_CATEGORIA_TIPO_DOCUMENTO_REF',
                    'AST.NRO_SERIE_REF',
                    'AST.NRO_DOC_REF',
                    'EMP.NRO_DOCUMENTO as RUC_CLI',
                    'AST.TXT_EMPR_CLI',
                    'AST.TXT_REFERENCIA',
                    'AST.CAN_TOTAL_DEBE',
                    'AST.CAN_TOTAL_HABER',
                    'AST.TXT_GLOSA',
                    DB::raw("CASE WHEN (
                        AST.COD_CATEGORIA_TIPO_ASIENTO IN ('TAS0000000000001', 'TAS0000000000002')
                        OR UPPER(ISNULL(AST.TXT_CATEGORIA_TIPO_ASIENTO, '')) LIKE '%CAJA%'
                        OR UPPER(ISNULL(AST.TXT_CATEGORIA_TIPO_ASIENTO, '')) LIKE '%BANCO%'
                    ) AND EXISTS (
                        SELECT 1
                        FROM WEB.asientomovimientos MOV
                        INNER JOIN WEB.asientos AST_REF ON AST_REF.TXT_REFERENCIA = MOV.DOCUMENTO_REF AND AST_REF.COD_ESTADO = 1
                        WHERE MOV.COD_ASIENTO = AST.COD_ASIENTO
                          AND MOV.COD_ESTADO = 1
                          AND ISNULL(MOV.DOCUMENTO_REF, '') <> ''
                    ) THEN 1 ELSE 0 END as IND_TIENE_REF_CLICKABLE")
                )
                ->orderBy('AST.FEC_ASIENTO', 'asc')
                ->orderBy('AST.COD_ASIENTO', 'asc')
                ->limit(5000)
                ->get();

            $data = [];
            foreach ($lista as $item) {
                $serie = trim((string) ($item->NRO_SERIE ?? ''));
                $doc   = trim((string) ($item->NRO_DOC ?? ''));
                $tipo  = trim((string) ($item->TXT_CATEGORIA_TIPO_DOCUMENTO ?? ''));
                $comp  = ($serie !== '' || $doc !== '') ? trim(($tipo ? substr($tipo, 0, 3) . '. / ' : '') . $serie . ($serie && $doc ? '-' : '') . $doc) : '-';

                $sRef    = trim((string) ($item->NRO_SERIE_REF ?? ''));
                $dRef    = trim((string) ($item->NRO_DOC_REF ?? ''));
                $tipoRef = trim((string) ($item->TXT_CATEGORIA_TIPO_DOCUMENTO_REF ?? ''));
                $abrevRef = $tipoRef !== '' ? substr($tipoRef, 0, 3) . '. ' : '';
                $serieDocRef = ($sRef !== '' || $dRef !== '') ? ($sRef . ($sRef && $dRef ? '-' : '') . $dRef) : '';
                $ncndRef = $serieDocRef !== ''
                    ? ($abrevRef !== '' ? $abrevRef . ' / ' . $serieDocRef : $serieDocRef)
                    : ($tipoRef !== '' ? $tipoRef : '-');

                $data[] = [
                    'COD_ASIENTO'   => trim((string) $item->COD_ASIENTO),
                    'LIBRO'         => trim((string) ($item->TXT_CATEGORIA_TIPO_ASIENTO ?? '')),
                    'FEC_ASIENTO'   => !empty($item->FEC_ASIENTO) ? date('d/m/Y', strtotime((string) $item->FEC_ASIENTO)) : '-',
                    'NRO_ASIENTO'   => trim((string) ($item->NRO_ASIENTO ?? '')),
                    'TIPO_DOCUMENTO'=> $tipo !== '' ? $tipo : '-',
                    'COMPROBANTE'   => $comp,
                    'RUC_CLI'       => trim((string) ($item->RUC_CLI ?? '')),
                    'RAZON_SOCIAL'  => trim((string) ($item->TXT_EMPR_CLI ?? '')),
                    'REFERENCIA'    => trim((string) ($item->TXT_REFERENCIA ?? '')) ?: '-',
                    'NCND_REF_TXT'  => $ncndRef,
                    'TOTAL_DEBE'               => (float) ($item->CAN_TOTAL_DEBE ?? 0),
                    'TOTAL_HABER'              => (float) ($item->CAN_TOTAL_HABER ?? 0),
                    'GLOSA'                    => trim((string) ($item->TXT_GLOSA ?? '')),
                    'IND_TIENE_REF_CLICKABLE'  => (int) ($item->IND_TIENE_REF_CLICKABLE ?? 0),
                ];
            }

            return response()->json([
                'success' => true,
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error buscando Libros Contables', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al consultar Libros Contables.');
        }
    }

    public function actionAjaxDetalleAsiento(Request $request)
    {
        $asientoId  = trim((string) $request->input('asiento_id', ''));
        $codEmpresa = Session::get('empresa')->COD_EMPR;

        $asiento = DB::table('WEB.asientos as AST')
            ->leftJoin('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'AST.COD_PERIODO')
            ->where('AST.COD_ASIENTO', $asientoId)
            ->where('AST.COD_EMPR', $codEmpresa)
            ->select('AST.*', 'PER.TXT_NOMBRE as NOM_PERIODO')
            ->first();

        if (!$asiento) {
            return response()->json(['success' => false, 'message' => 'Asiento no encontrado.'], 404);
        }

        $movs = DB::table('WEB.asientomovimientos as MOV')
            ->leftJoin('WEB.cuentacontables as CTA', 'CTA.id', '=', 'MOV.COD_CUENTA_CONTABLE')
            ->leftJoin('STD.EMPRESA as EMP_REF', 'EMP_REF.COD_EMPR', '=', 'MOV.COD_EMPR_CLI_REF')
            ->where('MOV.COD_ASIENTO', $asientoId)
            ->where('MOV.COD_ESTADO', 1)
            ->orderByRaw('CASE WHEN MOV.IND_PRODUCTO = 2 THEN 1 ELSE 0 END ASC, CASE WHEN ISNULL(MOV.CAN_DEBE_MN, 0) > 0 THEN 0 ELSE 1 END ASC, MOV.NRO_LINEA ASC')
            ->select(
                'MOV.NRO_LINEA',
                'MOV.TXT_CUENTA_CONTABLE',
                'CTA.nombre as NOM_CUENTA',
                'MOV.TXT_GLOSA',
                'MOV.CAN_DEBE_MN',
                'MOV.CAN_HABER_MN',
                'MOV.CAN_DEBE_ME',
                'MOV.CAN_HABER_ME',
                'MOV.DOCUMENTO_REF',
                'MOV.IND_PRODUCTO',
                'MOV.COD_EMPR_CLI_REF',
                'EMP_REF.NOM_EMPR as NOM_REF',
                'EMP_REF.NRO_DOCUMENTO as RUC_REF'
            )
            ->get();

        $txtTipo = strtoupper(trim((string) ($asiento->TXT_CATEGORIA_TIPO_ASIENTO ?? '')));
        $esCajaBanco = in_array(trim((string) ($asiento->COD_CATEGORIA_TIPO_ASIENTO ?? '')), ['TAS0000000000001', 'TAS0000000000002'], true)
            || strpos($txtTipo, 'CAJA') !== false
            || strpos($txtTipo, 'BANCO') !== false;

        $asientosReferenciados = [];
        if ($esCajaBanco) {
            $documentosRef = $movs->pluck('DOCUMENTO_REF')
                ->map(function ($v) { return trim((string) $v); })
                ->filter(function ($v) { return $v !== ''; })
                ->unique()->values()->toArray();
            if (!empty($documentosRef)) {
                $asientosRef = DB::table('WEB.asientos')
                    ->whereIn('TXT_REFERENCIA', $documentosRef)
                    ->where('COD_ESTADO', 1)
                    ->select('COD_ASIENTO', 'NRO_ASIENTO', 'TXT_CATEGORIA_TIPO_ASIENTO', 'TXT_REFERENCIA', 'TXT_GLOSA', 'FEC_ASIENTO')
                    ->get();
                foreach ($asientosRef as $ar) {
                    $asientosReferenciados[trim((string) $ar->TXT_REFERENCIA)] = $ar;
                }
            }
        }
        foreach ($movs as $m) {
            $k = trim((string) ($m->DOCUMENTO_REF ?? ''));
            $m->ASIENTO_REF = ($k !== '' && isset($asientosReferenciados[$k])) ? $asientosReferenciados[$k] : null;
        }

        return response()->json([
            'success' => true,
            'asiento' => $asiento,
            'data'    => $movs,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionDescargarExcel(Request $request)
    {
        $codEmpresa    = Session::get('empresa')->COD_EMPR;
        $anio          = trim((string) $request->input('anio', ''));
        $periodoId     = trim((string) $request->input('periodo_id', ''));
        $tipoAsientoId = trim((string) $request->input('tipo_asiento_id', ''));
        $dia           = (int) $request->input('dia', 0);
        $tipoDoc       = trim((string) $request->input('tipo_documento', ''));
        $numComp       = trim((string) $request->input('numero_comprobante', ''));
        $codDoc        = trim((string) $request->input('codigo_documento', ''));
        $cuenta        = trim((string) $request->input('cuenta', ''));
        $codAsiento    = trim((string) $request->input('codigo_asiento', ''));

        $q = DB::table('WEB.asientos as AST')
            ->join('WEB.asientomovimientos as MOV', function ($j) {
                $j->on('MOV.COD_ASIENTO', '=', 'AST.COD_ASIENTO')->where('MOV.COD_ESTADO', 1);
            })
            ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'AST.COD_EMPR_CLI')
            ->where('AST.COD_EMPR', $codEmpresa)
            ->where('AST.COD_ESTADO', 1);

        if ($anio !== '') {
            $q->whereIn('AST.COD_PERIODO', function ($sub) use ($codEmpresa, $anio) {
                $sub->select('COD_PERIODO')->from('CON.PERIODO')->where('COD_EMPR', $codEmpresa)->where('COD_ANIO', $anio);
            });
        }
        if ($periodoId !== '')     { $q->where('AST.COD_PERIODO', $periodoId); }
        if ($tipoAsientoId !== '') { $q->where('AST.COD_CATEGORIA_TIPO_ASIENTO', $tipoAsientoId); }
        if ($dia > 0)              { $q->whereRaw('DAY(AST.FEC_ASIENTO) = ?', [$dia]); }
        if ($tipoDoc !== '')       { $q->where('AST.COD_CATEGORIA_TIPO_DOCUMENTO', $tipoDoc); }
        if ($numComp !== '')       { $q->whereRaw("(ISNULL(AST.NRO_SERIE,'') + '-' + ISNULL(AST.NRO_DOC,'')) LIKE ?", ['%' . $numComp . '%']); }
        if ($codDoc !== '')        { $q->where('AST.TXT_REFERENCIA', 'like', '%' . $codDoc . '%'); }
        if ($codAsiento !== '')    { $q->where('AST.COD_ASIENTO', 'like', '%' . $codAsiento . '%'); }
        if ($cuenta !== '')        { $q->where('MOV.TXT_CUENTA_CONTABLE', 'like', $cuenta . '%'); }

        $rows = $q->select(
            'AST.COD_ASIENTO', 'AST.FEC_ASIENTO', 'AST.TXT_CATEGORIA_TIPO_ASIENTO',
            'AST.TXT_CATEGORIA_TIPO_DOCUMENTO', 'AST.NRO_SERIE', 'AST.NRO_DOC',
            'EMP.NRO_DOCUMENTO as RUC_CLI', 'AST.TXT_EMPR_CLI', 'AST.TXT_REFERENCIA',
            'AST.TXT_CATEGORIA_TIPO_DOCUMENTO_REF', 'AST.NRO_SERIE_REF', 'AST.NRO_DOC_REF',
            'MOV.TXT_CUENTA_CONTABLE', 'MOV.TXT_GLOSA', 'MOV.CAN_DEBE_MN', 'MOV.CAN_HABER_MN',
            'MOV.CAN_DEBE_ME', 'MOV.CAN_HABER_ME', 'MOV.DOCUMENTO_REF'
        )->orderBy('AST.FEC_ASIENTO', 'asc')->orderBy('AST.COD_ASIENTO', 'asc')->orderByRaw('CASE WHEN ISNULL(MOV.CAN_DEBE_MN, 0) > 0 THEN 0 ELSE 1 END ASC, MOV.NRO_LINEA ASC')->limit(15000)->get();

        $out = [];
        foreach ($rows as $it) {
            $comp = trim(($it->TXT_CATEGORIA_TIPO_DOCUMENTO ? substr(trim($it->TXT_CATEGORIA_TIPO_DOCUMENTO), 0, 3) . '. / ' : '') . trim($it->NRO_SERIE ?? '') . ($it->NRO_SERIE && $it->NRO_DOC ? '-' : '') . trim($it->NRO_DOC ?? '')) ?: '-';
            $ncnd = trim(($it->NRO_SERIE_REF ?? '') . ($it->NRO_SERIE_REF && $it->NRO_DOC_REF ? '-' : '') . ($it->NRO_DOC_REF ?? '')) ?: '-';
            $d = (float) ($it->CAN_DEBE_MN ?? 0);
            $out[] = [
                $it->COD_ASIENTO,
                !empty($it->FEC_ASIENTO) ? date('d/m/Y', strtotime((string) $it->FEC_ASIENTO)) : '-',
                trim((string) ($it->TXT_CATEGORIA_TIPO_ASIENTO ?? '')),
                trim((string) ($it->TXT_CATEGORIA_TIPO_DOCUMENTO ?? '-')),
                $comp,
                trim((string) ($it->RUC_CLI ?? '')),
                trim((string) ($it->TXT_EMPR_CLI ?? '')),
                trim((string) ($it->TXT_CUENTA_CONTABLE ?? '')),
                trim((string) ($it->TXT_GLOSA ?? '')),
                $d > 0 ? 'D' : 'H',
                $d, (float) ($it->CAN_HABER_MN ?? 0),
                (float) ($it->CAN_DEBE_ME ?? 0), (float) ($it->CAN_HABER_ME ?? 0),
                '-', '-',
                trim((string) ($it->TXT_REFERENCIA ?? '-')) ?: '-',
                $ncnd,
                trim((string) ($it->DOCUMENTO_REF ?? '-')) ?: '-',
            ];
        }
        return response()->json(['success' => true, 'data' => $out], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionDescargarDetalleExcel(Request $request, $asiento_id = '')
    {
        $asientoId  = trim((string) ($asiento_id ?: $request->input('asiento_id', '')));
        $codEmpresa = Session::get('empresa')->COD_EMPR;
        $emp        = Session::get('empresa');

        $asiento = DB::table('WEB.asientos as AST')
            ->leftJoin('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'AST.COD_PERIODO')
            ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'AST.COD_EMPR_CLI')
            ->where('AST.COD_ASIENTO', $asientoId)
            ->where('AST.COD_EMPR', $codEmpresa)
            ->select('AST.*', 'PER.TXT_NOMBRE as NOM_PERIODO', 'EMP.NRO_DOCUMENTO as RUC_CLI')
            ->first();

        $movs = DB::table('WEB.asientomovimientos as MOV')
            ->leftJoin('STD.EMPRESA as EMP_REF', 'EMP_REF.COD_EMPR', '=', 'MOV.COD_EMPR_CLI_REF')
            ->where('MOV.COD_ASIENTO', $asientoId)
            ->where('MOV.COD_ESTADO', 1)
            ->orderByRaw('CASE WHEN ISNULL(MOV.CAN_DEBE_MN, 0) > 0 THEN 0 ELSE 1 END ASC, MOV.NRO_LINEA ASC')
            ->select('MOV.*', 'EMP_REF.NOM_EMPR as NOM_REF', 'EMP_REF.NRO_DOCUMENTO as RUC_REF')
            ->get();

        $out = [];
        $totD = 0; $totH = 0; $totDme = 0; $totHme = 0;
        foreach ($movs as $m) {
            $d = (float) ($m->CAN_DEBE_MN ?? 0); $h = (float) ($m->CAN_HABER_MN ?? 0);
            $dme = (float) ($m->CAN_DEBE_ME ?? 0); $hme = (float) ($m->CAN_HABER_ME ?? 0);
            $totD += $d; $totH += $h; $totDme += $dme; $totHme += $hme;
            $out[] = [
                $m->TXT_CUENTA_CONTABLE, $m->TXT_GLOSA, $d > 0 ? 'D' : 'H', '',
                $d, $h, $m->DOCUMENTO_REF ?: '-', '', '', $dme, $hme,
                $m->COD_EMPR_CLI_REF ?: '-', $m->NOM_REF ?? '', $m->RUC_REF ?? '',
            ];
        }
        return response()->json([
            'success' => true,
            'empresa' => ($emp->NOM_EMPR ?? '') . ' (' . ($emp->NRO_DOCUMENTO ?? '') . ')',
            'asiento' => $asiento,
            'rows'    => $out,
            'totales' => ['TOTALES:', abs($totD - $totH) < 0.01 ? 'CUADRADO' : 'DESCUADRADO', '', '', $totD, $totH, '', '', '', $totDme, $totHme, '', '', ''],
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }
}
