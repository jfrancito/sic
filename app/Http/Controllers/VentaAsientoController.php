<?php

namespace App\Http\Controllers;

use App\Models\ServContServOsiris;
use App\Traits\GeneralesTraits;
use App\Traits\ReporteContableTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class VentaAsientoController extends Controller
{
    use UserTraits, GeneralesTraits, ReporteContableTraits;

    public function actionListarAsientosVentas($idopcion = 'asientos-ventas')
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Auditoría y Gestión de Asientos de Ventas');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $anio      = (int) date('Y');

        $empresas = DB::table('STD.EMPRESA')
            ->where('COD_ESTADO', '=', 1)
            ->where(function ($q) {
                $q->where('IND_SISTEMA', '=', 1)
                    ->orWhere('IND_CLIENTE', '=', 1)
                    ->orWhere('IND_PROVEEDOR', '=', 1);
            })
            ->orderBy('NOM_EMPR', 'asc')
            ->pluck('NOM_EMPR', 'COD_EMPR')
            ->toArray();

        $comboEmpresa = ['' => 'SELECCIONE OPCION'] + $empresas;
        $comboAnio    = $this->gn_combo_array('SELECCIONE OPCION', '', $this->rc_array_anio_cuentas_contable($empresaId));
        $comboPeriodo = $this->rc_combo_periodo_xanio_xempresa($anio, $empresaId);

        $comboTipoDoc = [
            ''                 => 'SELECCIONE OPCION',
            'TDO0000000000001' => 'FACTURA',
            'TDO0000000000003' => 'BOLETA DE VENTA',
            'TDO0000000000007' => 'NOTA DE CRÉDITO',
            'TDO0000000000008' => 'NOTA DE DÉBITO',
        ];

        $comboEstadoAsiento = [
            ''            => 'SELECCIONE OPCION',
            'CUADRADO'    => 'CUADRADOS (Debe = Haber)',
            'DESCUADRADO' => 'DESCUADRADOS (Debe != Haber)',
            'FALTANTE'    => 'FALTANTES (Sin Asiento)',
        ];

        return View::make('pages.venta_asiento.lista', [
            'idopcion'             => $idopcion,
            'combo_empresa'        => $comboEmpresa,
            'combo_anio_pc'        => $comboAnio,
            'combo_periodo'        => $comboPeriodo,
            'combo_tipo_doc'       => $comboTipoDoc,
            'combo_estado_asiento' => $comboEstadoAsiento,
            'anio'                 => $anio,
            'sel_empresa'          => $empresaId,
            'fec_inicio'           => date('Y-m-01'),
            'fec_fin'              => date('Y-m-d'),
        ]);
    }

    public function actionAjaxListarAsientosVentas(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $empresaId     = trim((string) $request->input('empresa_id', '')) ?: Session::get('empresa')->COD_EMPR;
        $anio          = trim((string) $request->input('anio', date('Y')));
        $periodoId     = trim((string) $request->input('periodo_id', ''));
        $fecInicio     = trim((string) $request->input('fec_inicio', ''));
        $fecFin        = trim((string) $request->input('fec_fin', ''));
        $tipoDoc       = trim((string) $request->input('tipo_doc', ''));
        $estadoAsiento = trim((string) $request->input('estado_asiento', ''));

        try {
            $query = DB::table('CMP.DOCUMENTO_CTBLE as DOC')
                ->leftJoin('WEB.asientos as AST', function ($join) {
                    $join->on('AST.TXT_REFERENCIA', '=', 'DOC.COD_DOCUMENTO_CTBLE')
                        ->where('AST.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000003')
                        ->where('AST.COD_ESTADO', '=', 1);
                })
                ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'DOC.COD_EMPR_RECEPTOR')
                ->leftJoin('WEB.historialmigrar as MIG', function ($join) {
                    $join->on('MIG.COD_REFERENCIA', '=', 'DOC.COD_DOCUMENTO_CTBLE')
                        ->where('MIG.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000003');
                })
                ->where('DOC.COD_EMPR', $empresaId)
                ->where('DOC.IND_COMPRA_VENTA', 'V')
                ->where('DOC.COD_ESTADO', 1)
                ->whereIn('DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE', ['EDC0000000000003', 'EDC0000000000002'])
                ->whereNotNull('DOC.ESTADO_ELEC')
                ->whereNotIn('DOC.ESTADO_ELEC', ['', 'C'])
                ->whereIn('DOC.COD_CATEGORIA_TIPO_DOC', ['TDO0000000000001', 'TDO0000000000003', 'TDO0000000000008', 'TDO0000000000007']);

            if ($periodoId !== '' && $periodoId !== 'TODOS') {
                $query->where('DOC.COD_PERIODO', $periodoId);
            } elseif ($fecInicio !== '' && $fecFin !== '') {
                $query->whereRaw('CONVERT(VARCHAR(10), DOC.FEC_EMISION, 120) BETWEEN ? AND ?', [
                    date('Y-m-d', strtotime($fecInicio)),
                    date('Y-m-d', strtotime($fecFin)),
                ]);
            } elseif ($anio !== '') {
                $query->whereRaw('YEAR(DOC.FEC_EMISION) = ?', [(int) $anio]);
            }

            if ($tipoDoc !== '') {
                $query->where('DOC.COD_CATEGORIA_TIPO_DOC', $tipoDoc);
            }

            $raw = $query->select(
                'DOC.COD_DOCUMENTO_CTBLE',
                'DOC.TXT_CATEGORIA_TIPO_DOC',
                'DOC.NRO_SERIE',
                'DOC.NRO_DOC',
                'DOC.FEC_EMISION',
                'DOC.TXT_EMPR_RECEPTOR',
                'DOC.TXT_CATEGORIA_MONEDA',
                'DOC.CAN_TOTAL',
                'EMP.NRO_DOCUMENTO as RUC_RECEPTOR',
                'AST.COD_ASIENTO',
                'AST.NRO_ASIENTO',
                'AST.CAN_TOTAL_DEBE',
                'AST.CAN_TOTAL_HABER',
                'MIG.TXT_ERROR'
            )->orderBy('DOC.FEC_EMISION', 'desc')->get();

            $kpis = [
                'total_ventas'       => count($raw),
                'total_cuadrados'    => 0,
                'total_descuadrados' => 0,
                'total_faltantes'    => 0,
                'monto_total_ventas' => 0.0,
            ];

            $rows = [];
            foreach ($raw as $item) {
                $kpis['monto_total_ventas'] += (float) $item->CAN_TOTAL;
                $hasAsiento = !empty($item->COD_ASIENTO);
                $debe       = (float) ($item->CAN_TOTAL_DEBE ?? 0);
                $haber      = (float) ($item->CAN_TOTAL_HABER ?? 0);
                $diff       = round(abs($debe - $haber), 2);

                if (!$hasAsiento) {
                    $est = 'FALTANTE';
                    $kpis['total_faltantes']++;
                } elseif ($diff <= 0.01) {
                    $est = 'CUADRADO';
                    $kpis['total_cuadrados']++;
                } else {
                    $est = 'DESCUADRADO';
                    $kpis['total_descuadrados']++;
                }

                if ($estadoAsiento !== '' && $est !== $estadoAsiento) {
                    continue;
                }

                $rows[] = [
                    'COD_DOCUMENTO_CTBLE' => trim((string) $item->COD_DOCUMENTO_CTBLE),
                    'TIPO_DOC'            => trim((string) $item->TXT_CATEGORIA_TIPO_DOC),
                    'COMPROBANTE'         => trim((string) $item->NRO_SERIE) . '-' . trim((string) $item->NRO_DOC),
                    'FEC_EMISION'         => !empty($item->FEC_EMISION) ? date('d/m/Y', strtotime((string) $item->FEC_EMISION)) : '-',
                    'RUC_RECEPTOR'        => trim((string) ($item->RUC_RECEPTOR ?? '')),
                    'CLIENTE'             => trim((string) ($item->TXT_EMPR_RECEPTOR ?? '')),
                    'MONEDA'              => trim((string) ($item->TXT_CATEGORIA_MONEDA ?? 'SOLES')),
                    'CAN_TOTAL'           => (float) $item->CAN_TOTAL,
                    'COD_ASIENTO'         => trim((string) ($item->COD_ASIENTO ?? '')),
                    'NRO_ASIENTO'         => trim((string) ($item->NRO_ASIENTO ?? '')),
                    'DEBE'                => $debe,
                    'HABER'               => $haber,
                    'DIFERENCIA'          => $diff,
                    'ESTADO_ASIENTO'      => $est,
                    'TXT_ERROR'           => trim((string) ($item->TXT_ERROR ?? '')),
                ];
            }

            return response()->json([
                'success' => true,
                'kpis'    => $kpis,
                'data'    => $rows,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error listando asientos ventas', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al consultar la auditoría de asientos de ventas.');
        }
    }

    public function actionAjaxModalDetalleAsientoVenta(Request $request)
    {
        $codAsiento   = trim((string) $request->input('cod_asiento', ''));
        $codDocumento = trim((string) $request->input('cod_documento', ''));

        $asiento = null;
        if ($codAsiento !== '') {
            $asiento = DB::table('WEB.asientos')->where('COD_ASIENTO', $codAsiento)->first()
                ?: DB::table('CON.ASIENTO')->where('COD_ASIENTO', $codAsiento)->first();
        }
        if (!$asiento && $codDocumento !== '') {
            $asiento = DB::table('WEB.asientos')->where('TXT_REFERENCIA', $codDocumento)->first()
                ?: DB::table('CON.ASIENTO')->where('TXT_REFERENCIA', $codDocumento)->first();
        }

        $documento = null;
        if ($codDocumento !== '') {
            $documento = DB::table('CMP.DOCUMENTO_CTBLE')->where('COD_DOCUMENTO_CTBLE', $codDocumento)->first();
        }

        $movimientos = [];
        if ($asiento && !empty($asiento->COD_ASIENTO)) {
            $movs = DB::table('WEB.asientomovimientos as MOV')
                ->leftJoin('WEB.cuentacontables as CTA', 'CTA.id', '=', 'MOV.COD_CUENTA_CONTABLE')
                ->where('MOV.COD_ASIENTO', $asiento->COD_ASIENTO)
                ->where('MOV.COD_ESTADO', 1)
                ->orderBy('MOV.NRO_LINEA', 'asc')
                ->select(
                    'MOV.NRO_LINEA', 'MOV.TXT_CUENTA_CONTABLE', 'CTA.nombre as NOM_CUENTA',
                    'MOV.TXT_GLOSA', 'MOV.TXT_NOMBRE_PRODUCTO',
                    'MOV.CAN_DEBE_MN', 'MOV.CAN_HABER_MN', 'MOV.CAN_DEBE_ME', 'MOV.CAN_HABER_ME'
                )
                ->get();
            $movimientos = $movs->toArray();
        }

        return response()->json([
            'success'     => true,
            'asiento'     => $asiento,
            'documento'   => $documento,
            'movimientos' => $movimientos,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxModalConfigurarCuentaProductoVenta(Request $request)
    {
        $codDocumento = trim((string) $request->input('cod_documento', ''));
        $empresaId    = trim((string) $request->input('empresa_id', '')) ?: Session::get('empresa')->COD_EMPR;
        $anio         = (int) $request->input('anio', date('Y'));

        $documento = DB::table('CMP.DOCUMENTO_CTBLE as DOC')
            ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'DOC.COD_EMPR_RECEPTOR')
            ->where('DOC.COD_DOCUMENTO_CTBLE', $codDocumento)
            ->select('DOC.*', 'EMP.NOM_EMPR as NOM_CLIENTE', 'EMP.IND_RELACIONADO')
            ->first();

        if ($documento && !empty($documento->FEC_EMISION)) {
            $anio = (int) date('Y', strtotime((string) $documento->FEC_EMISION));
        }

        $isRelacionado = ($documento && (int) ($documento->IND_RELACIONADO ?? 0) === 1);
        $todosConfigurados = true;

        $detalles = DB::table('CMP.DETALLE_PRODUCTO as DP')
            ->leftJoin('ALM.PRODUCTO as PR', 'PR.COD_PRODUCTO', '=', 'DP.COD_PRODUCTO')
            ->where('DP.COD_TABLA', $codDocumento)
            ->select('DP.COD_PRODUCTO', 'DP.TXT_NOMBRE_PRODUCTO', 'DP.CAN_PRODUCTO', 'DP.CAN_VALOR_VTA', 'PR.NOM_PRODUCTO', 'PR.IND_MATERIAL_SERVICIO', 'PR.COD_CATEGORIA_SUB_FAMILIA')
            ->get();

        $items = [];
        foreach ($detalles as $det) {
            $indTipo     = trim((string) ($det->IND_MATERIAL_SERVICIO ?? '')) ?: 'M';
            $matchCodigo = ($indTipo === 'M') ? trim((string) ($det->COD_CATEGORIA_SUB_FAMILIA ?? '')) : trim((string) ($det->COD_PRODUCTO ?? ''));

            $sc = DB::table('WEB.SERV_CONT_SERV_OSIRIS')
                ->where('COD_EMPR', $empresaId)
                ->where('EJERCICIO', $anio)
                ->where('COD_PRODUCTO', $matchCodigo)
                ->where('COD_ESTADO', 1)
                ->first();

            $nroTer = $sc ? trim((string) $sc->NRO_CUENTA_VENTA_TERCERO) : '';
            $nroRel = $sc ? trim((string) $sc->NRO_CUENTA_VENTA_RELACIONADO) : '';
            $tieneCuenta = $isRelacionado ? ($nroRel !== '' || $nroTer !== '') : ($nroTer !== '' || $nroRel !== '');
            if (!$tieneCuenta) {
                $todosConfigurados = false;
            }

            $items[] = [
                'cod_producto_doc'      => trim((string) ($det->COD_PRODUCTO ?? '')),
                'nombre_producto'       => $det->TXT_NOMBRE_PRODUCTO ?: $det->NOM_PRODUCTO,
                'ind_material_servicio' => $indTipo,
                'match_codigo'          => $matchCodigo,
                'can_producto'          => (float) ($det->CAN_PRODUCTO ?? 0),
                'can_valor_vta'         => (float) ($det->CAN_VALOR_VTA ?? 0),
                'cod_cta_tercero'       => $sc ? trim((string) $sc->COD_CUENTA_VENTA_TERCERO) : '',
                'nro_cta_tercero'       => $nroTer,
                'cod_cta_relacionado'   => $sc ? trim((string) $sc->COD_CUENTA_VENTA_RELACIONADO) : '',
                'nro_cta_relacionado'   => $nroRel,
                'tiene_cuenta'          => $tieneCuenta,
            ];
        }

        $cuentasVentas = DB::table('WEB.cuentacontables')
            ->where('empresa_id', $empresaId)
            ->where('anio', $anio)
            ->where('activo', 1)
            ->where(function ($q) {
                $q->where('nro_cuenta', 'LIKE', '70%')
                    ->orWhere('nro_cuenta', 'LIKE', '75%');
            })
            ->whereRaw('LEN(nro_cuenta) >= 4')
            ->orderBy('nro_cuenta', 'asc')
            ->get(['id', 'nro_cuenta', 'nombre']);

        return response()->json([
            'success'            => true,
            'empresa_id'         => $empresaId,
            'anio'               => $anio,
            'cod_documento'      => $codDocumento,
            'documento'          => $documento,
            'is_relacionado'     => $isRelacionado,
            'todos_configurados' => $todosConfigurados,
            'items'              => $items,
            'cuentas_ventas'     => $cuentasVentas,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxGuardarCuentaProductoVenta(Request $request)
    {
        try {
            $matchCodigo  = trim((string) $request->input('match_codigo', ''));
            $indMatServ   = trim((string) $request->input('ind_material_servicio', 'M'));
            $empresaId    = trim((string) $request->input('empresa_id', '')) ?: Session::get('empresa')->COD_EMPR;
            $anio         = (int) $request->input('anio', date('Y'));
            $ctaTerId     = trim((string) $request->input('cuenta_tercero_id', ''));
            $ctaRelId     = trim((string) $request->input('cuenta_relacionada_id', ''));

            if ($matchCodigo === '' || $ctaTerId === '') {
                return response()->json(['success' => false, 'message' => 'Seleccione al menos la cuenta contable de venta terceros.'], 422);
            }

            $ctaTer = DB::table('WEB.cuentacontables')->where('id', $ctaTerId)->first();
            $ctaRel = $ctaRelId !== '' ? DB::table('WEB.cuentacontables')->where('id', $ctaRelId)->first() : $ctaTer;
            if (!$ctaTer) {
                return response()->json(['success' => false, 'message' => 'Cuenta contable no encontrada.'], 422);
            }

            $usuarioId = Session::get('usuario')->id;
            $ahora     = Carbon::now()->format('Ymd H:i:s');

            DB::beginTransaction();
            $serv = ServContServOsiris::where('COD_PRODUCTO', $matchCodigo)
                ->where('COD_EMPR', $empresaId)
                ->where('EJERCICIO', $anio)
                ->where('COD_ESTADO', 1)
                ->first();

            if ($serv) {
                $serv->COD_CUENTA_VENTA_TERCERO     = $ctaTer->id;
                $serv->NRO_CUENTA_VENTA_TERCERO     = $ctaTer->nro_cuenta;
                $serv->COD_CUENTA_VENTA_RELACIONADO = $ctaRel ? $ctaRel->id : $ctaTer->id;
                $serv->NRO_CUENTA_VENTA_RELACIONADO = $ctaRel ? $ctaRel->nro_cuenta : $ctaTer->nro_cuenta;
                $serv->COD_USUARIO_MODIF_AUD        = $usuarioId;
                $serv->FEC_USUARIO_MODIF_AUD        = $ahora;
                $serv->save();
            } else {
                $txtProd = $matchCodigo;
                $codCat  = '';
                if ($indMatServ === 'M') {
                    $sf = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', $matchCodigo)->first();
                    if ($sf) { $txtProd = $sf->NOM_CATEGORIA; }
                } else {
                    $pr = DB::table('ALM.PRODUCTO')->where('COD_PRODUCTO', $matchCodigo)->first();
                    if ($pr) { $txtProd = $pr->NOM_PRODUCTO; $codCat = $pr->COD_CATEGORIA_SERVICIO ?? ''; }
                }

                $nuevo = new ServContServOsiris();
                $nuevo->COD_SERV_CONT_SERV_OSIRIS            = $this->gn_crear_id_maestra('WEB.SERV_CONT_SERV_OSIRIS', 'COD_SERV_CONT_SERV_OSIRIS');
                $nuevo->COD_TIPO_PRODUCTO                    = ($indMatServ === 'M') ? 'CTP0000000000002' : 'CTP0000000000001';
                $nuevo->TXT_TIPO_PRODUCTO                    = ($indMatServ === 'M') ? 'MATERIAL' : 'SERVICIO';
                $nuevo->COD_CAT_SERV_CONT                    = '';
                $nuevo->TXT_CAT_SERV_CONT                    = '';
                $nuevo->COD_SERV_CONT                        = '';
                $nuevo->TXT_SERV_CONT                        = '';
                $nuevo->COD_CATEGORIA_PRODUCTO               = $codCat;
                $nuevo->TXT_CATEGORIA_PRODUCTO               = '';
                $nuevo->COD_PRODUCTO                         = $matchCodigo;
                $nuevo->TXT_PRODUCTO                         = $txtProd;
                $nuevo->COD_EMPR                             = $empresaId;
                $nuevo->EJERCICIO                            = $anio;
                $nuevo->COD_CUENTA_VENTA_TERCERO             = $ctaTer->id;
                $nuevo->NRO_CUENTA_VENTA_TERCERO             = $ctaTer->nro_cuenta;
                $nuevo->COD_CUENTA_VENTA_RELACIONADO         = $ctaRel ? $ctaRel->id : $ctaTer->id;
                $nuevo->NRO_CUENTA_VENTA_RELACIONADO         = $ctaRel ? $ctaRel->nro_cuenta : $ctaTer->nro_cuenta;
                $nuevo->COD_USUARIO_CREA_AUD                 = $usuarioId;
                $nuevo->FEC_USUARIO_CREA_AUD                 = $ahora;
                $nuevo->COD_ESTADO                           = 1;
                $nuevo->IND_CENTRO_COSTO                     = 0;
                $nuevo->IND_ESTIBA                           = 0;
                $nuevo->IND_TRANSPORTE                       = 0;
                $nuevo->IND_ENERGIA                          = 0;
                $nuevo->save();
            }
            DB::commit();

            return response()->json(['success' => true, 'message' => 'Cuenta de ventas guardada correctamente.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error guardando cuenta producto venta', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al guardar la cuenta de ventas.');
        }
    }

    public function actionAjaxGenerarAsientoVenta(Request $request)
    {
        $codDocumento = trim((string) $request->input('cod_documento', ''));
        if ($codDocumento === '') {
            return response()->json(['success' => false, 'message' => 'Código de comprobante no especificado.'], 422);
        }

        try {
            $docObj = DB::table('CMP.DOCUMENTO_CTBLE')->where('COD_DOCUMENTO_CTBLE', $codDocumento)->first();
            if (!$docObj) {
                return response()->json(['success' => false, 'message' => 'No se encontró el comprobante en la base de datos.'], 404);
            }

            $spName = ($docObj->COD_CATEGORIA_TIPO_DOC === 'TDO0000000000007')
                ? '[WEB].[APLICAR_ASIENTO_VENTA_NC_MASIVO]'
                : '[WEB].[APLICAR_ASIENTO_VENTA_EMITIDO_MASIVO]';

            $fecDoc = date('Y-m-d', strtotime((string) $docObj->FEC_EMISION));
            DB::statement("EXEC {$spName} @COD_EMPRESA = ?, @FECHA_INICIO = ?, @FECHA_FIN = ?, @COD_DOCUMENTO_RECALCULAR = ?", [
                $docObj->COD_EMPR,
                $fecDoc,
                $fecDoc,
                $codDocumento,
            ]);

            $asiento = DB::table('WEB.asientos')
                ->where('TXT_REFERENCIA', $codDocumento)
                ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000003')
                ->where('COD_ESTADO', 1)
                ->first();

            if ($asiento) {
                $diff = round(abs((float) $asiento->CAN_TOTAL_DEBE - (float) $asiento->CAN_TOTAL_HABER), 2);
                return response()->json([
                    'success' => true,
                    'message' => 'Asiento generado exitosamente: ' . $asiento->NRO_ASIENTO . ($diff <= 0.01 ? ' (CUADRADO)' : ' (DESCUADRADO)'),
                ]);
            }

            return response()->json(['success' => false, 'message' => 'No se pudo generar el asiento. Verifique que los productos tengan cuenta configurada.'], 422);
        } catch (\Throwable $e) {
            Log::error('Error generando asiento venta', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al generar el asiento de venta.');
        }
    }

    public function actionAjaxGenerarAsientosVentasMasivo(Request $request)
    {
        set_time_limit(0);
        $documentos = $request->input('documentos', []);
        if (is_string($documentos)) {
            $documentos = json_decode($documentos, true) ?: [];
        }
        if (empty($documentos) || !is_array($documentos)) {
            return response()->json(['success' => false, 'message' => 'No se seleccionaron comprobantes para procesar.'], 422);
        }

        $generados  = 0;
        $observados = 0;

        foreach ($documentos as $codDoc) {
            try {
                $docObj = DB::table('CMP.DOCUMENTO_CTBLE')->where('COD_DOCUMENTO_CTBLE', $codDoc)->first();
                if ($docObj) {
                    $spName = ($docObj->COD_CATEGORIA_TIPO_DOC === 'TDO0000000000007')
                        ? '[WEB].[APLICAR_ASIENTO_VENTA_NC_MASIVO]'
                        : '[WEB].[APLICAR_ASIENTO_VENTA_EMITIDO_MASIVO]';
                    $fecDoc = date('Y-m-d', strtotime((string) $docObj->FEC_EMISION));
                    DB::statement("EXEC {$spName} @COD_EMPRESA = ?, @FECHA_INICIO = ?, @FECHA_FIN = ?, @COD_DOCUMENTO_RECALCULAR = ?", [
                        $docObj->COD_EMPR,
                        $fecDoc,
                        $fecDoc,
                        $codDoc,
                    ]);
                }
                $asiento = DB::table('WEB.asientos')
                    ->where('TXT_REFERENCIA', $codDoc)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000003')
                    ->where('COD_ESTADO', 1)
                    ->first();
                if ($asiento) { $generados++; } else { $observados++; }
            } catch (\Throwable $ex) {
                $observados++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Proceso masivo completado: {$generados} generados, {$observados} observados.",
        ]);
    }
}
