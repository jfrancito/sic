<?php

namespace App\Http\Controllers;

use App\Models\ConPeriodo;
use App\Models\PlanContable;
use App\Traits\GeneralesTraits;
use App\Traits\MigracionComprasTraits;
use App\Traits\ReporteContableTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use PDO;

class ValidacionNeteoController extends Controller
{
    use UserTraits, GeneralesTraits, ReporteContableTraits, MigracionComprasTraits;

    public function actionListarValidacionNeteo($idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Validación y Neteo de Cuentas (Reversión IGV e ITF)');

        $codEmpr   = Session::get('empresa')->COD_EMPR;
        $anio      = (int) date('Y');
        $comboAnio = $this->gn_combo_array('SELECCIONE OPCION', '', $this->rc_array_anio_cuentas_contable($codEmpr));

        $periodos = ConPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $codEmpr)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'asc')
            ->get();

        $comboMes = ['0' => '(TODOS LOS MESES DEL AÑO)'];
        foreach ($periodos as $p) {
            $comboMes[$p->COD_MES] = $p->TXT_NOMBRE;
        }

        $comboImpuesto = [
            'TODO' => 'Todos los Impuestos (IGV 401161 e ITF 401811)',
            'IGV'  => 'Reversión IGV Compras (Cuenta 401161)',
            'ITF'  => 'Regularización ITF Bancos (Cuenta 401811)',
        ];

        $comboEstados = [
            'INCONSISTENCIAS' => 'Solo Inconsistencias (A Corregir / Descuadrados)',
            'TODOS'           => 'Todos los Registros',
            'FALTA_REVERSION' => 'Pendientes de Revertir / Provisionar',
            'DUPLICADOS'      => 'Asientos Duplicados',
            'NETEADO'         => 'Neteados Correctamente (Saldo 0)',
        ];

        return View::make('pages.validacion_neteo.lista', [
            'idopcion'       => $idopcion,
            'combo_anio_pc'  => $comboAnio,
            'combo_mes'      => $comboMes,
            'combo_impuesto' => $comboImpuesto,
            'combo_estados'  => $comboEstados,
            'anio'           => $anio,
        ]);
    }

    public function actionAjaxComboMes(Request $request)
    {
        $anio    = trim((string) $request->input('anio', ''));
        $codEmpr = Session::get('empresa')->COD_EMPR;
        $combo   = ['0' => '(TODOS LOS MESES DEL AÑO)'];

        if ($anio !== '') {
            $periodos = ConPeriodo::where('COD_ANIO', '=', $anio)
                ->where('COD_EMPR', '=', $codEmpr)
                ->where('COD_ESTADO', '=', 1)
                ->orderBy('COD_MES', 'asc')
                ->get();
            foreach ($periodos as $p) {
                $combo[$p->COD_MES] = $p->TXT_NOMBRE;
            }
        }

        return response()->json(['success' => true, 'data' => $combo]);
    }

    private function ejecutarSpNeteo(string $codEmpr, int $anio, int $mes, string $tipoImpuesto, string $tipoListado): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[VALIDAR_NETEO_REVERSIONES_IGV_ITF]
                @COD_EMPR = ?,
                @COD_ANIO = ?,
                @COD_MES = ?,
                @TIPO_IMPUESTO = ?,
                @TIPO_LISTADO = ?'
        );
        $stmt->bindValue(1, $codEmpr, PDO::PARAM_STR);
        $stmt->bindValue(2, $anio, PDO::PARAM_INT);
        $stmt->bindValue(3, $mes, PDO::PARAM_INT);
        $stmt->bindValue(4, $tipoImpuesto, PDO::PARAM_STR);
        $stmt->bindValue(5, $tipoListado, PDO::PARAM_STR);
        $stmt->execute();

        $rows = [];
        do {
            if ($stmt->columnCount() > 0) {
                $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($res) {
                    $rows = $res;
                    break;
                }
            }
        } while ($stmt->nextRowset());

        return $rows;
    }

    public function actionAjaxBuscarValidacionNeteo(Request $request)
    {
        set_time_limit(0);
        $codEmpr      = Session::get('empresa')->COD_EMPR;
        $anio         = (int) $request->input('anio', date('Y'));
        $mes          = (int) $request->input('mes', 0);
        $tipoImpuesto = trim((string) $request->input('tipo_impuesto', 'TODO'));
        $filtroEstado = trim((string) $request->input('filtro_estado', 'INCONSISTENCIAS'));

        try {
            $resumen = $this->ejecutarSpNeteo($codEmpr, $anio, $mes, $tipoImpuesto, 'RESUMEN');
            $detalle = $this->ejecutarSpNeteo($codEmpr, $anio, $mes, $tipoImpuesto, 'DETALLE');

            $listaIgv = [];
            $listaItf = [];
            foreach ($detalle as $d) {
                $est = $d['ESTADO_NETEO'] ?? '';
                $ok = match ($filtroEstado) {
                    'TODOS'           => true,
                    'INCONSISTENCIAS' => $est !== 'NETEADO',
                    'FALTA_REVERSION' => in_array($est, ['FALTA_REVERSION', 'FALTA_ASIENTO_ITF'], true),
                    'DUPLICADOS'      => in_array($est, ['REVERSION_DUPLICADA', 'ASIENTO_ITF_DUPLICADO'], true),
                    'NETEADO'         => $est === 'NETEADO',
                    default           => true,
                };
                if (!$ok) { continue; }
                $d['FECHA_FMT'] = !empty($d['FECHA']) ? date('d/m/Y', strtotime((string) $d['FECHA'])) : '-';
                if (($d['TIPO_IMPUESTO'] ?? '') === 'IGV') {
                    $listaIgv[] = $d;
                } else {
                    $listaItf[] = $d;
                }
            }

            return response()->json([
                'success'   => true,
                'resumen'   => $resumen,
                'lista_igv' => $listaIgv,
                'lista_itf' => $listaItf,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en ValidacionNeteo', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al consultar validación de neteo.');
        }
    }

    public function actionAjaxRevertirIgvIndividual(Request $request)
    {
        $codAsiento = trim((string) $request->input('cod_asiento', ''));
        if ($codAsiento === '') {
            return response()->json(['success' => false, 'message' => 'Código de asiento de compra no especificado.'], 422);
        }
        try {
            DB::connection('sqlsrv')->statement('SET NOCOUNT ON; EXEC [WEB].[APLICAR_REVERSION_COMPRA_IGV] @cod_asiento = ?', [$codAsiento]);
            return response()->json(['success' => true, 'message' => "Reversión de IGV generada para {$codAsiento}."]);
        } catch (\Throwable $e) {
            Log::error('Error revertir IGV individual', ['cod_asiento' => $codAsiento, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al generar reversión de IGV.');
        }
    }

    public function actionAjaxRevertirIgvLote(Request $request)
    {
        $asientos = $request->input('asientos', []);
        if (empty($asientos) || !is_array($asientos)) {
            return response()->json(['success' => false, 'message' => 'No se seleccionaron compras para revertir.'], 422);
        }
        $ok = 0; $err = 0;
        foreach ($asientos as $cod) {
            $cod = trim((string) $cod);
            if ($cod === '') { continue; }
            try {
                DB::connection('sqlsrv')->statement('SET NOCOUNT ON; EXEC [WEB].[APLICAR_REVERSION_COMPRA_IGV] @cod_asiento = ?', [$cod]);
                $ok++;
            } catch (\Throwable $e) {
                $err++;
                Log::error('Error lote IGV', ['cod_asiento' => $cod, 'error' => $e->getMessage()]);
            }
        }
        return response()->json(['success' => true, 'message' => "Se procesaron {$ok} reversión(es) de IGV." . ($err > 0 ? " ({$err} fallos)" : '')]);
    }

    public function actionAjaxGenerarItfIndividual(Request $request)
    {
        $codOp = trim((string) $request->input('cod_operacion_caja', ''));
        if ($codOp === '') {
            return response()->json(['success' => false, 'message' => 'Código de operación bancaria no especificado.'], 422);
        }
        $res = $this->generarAsientoGastoItf($codOp);
        return response()->json(['success' => $res['ok'], 'message' => $res['message']], $res['ok'] ? 200 : 422);
    }

    public function actionAjaxGenerarItfLote(Request $request)
    {
        $ops = $request->input('operaciones', []);
        if (empty($ops) || !is_array($ops)) {
            return response()->json(['success' => false, 'message' => 'No se seleccionaron operaciones para procesar.'], 422);
        }
        $ok = 0; $err = 0;
        foreach ($ops as $codOp) {
            $r = $this->generarAsientoGastoItf(trim((string) $codOp));
            if ($r['ok']) { $ok++; } else { $err++; }
        }
        return response()->json(['success' => true, 'message' => "Se generaron {$ok} asiento(s) de gasto ITF." . ($err > 0 ? " ({$err} fallos)" : '')]);
    }

    private function generarAsientoGastoItf(string $codOperacion): array
    {
        $codEmpr   = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id;

        $op = DB::connection('sqlsrv')->table('TES.OPERACION_CAJA as OC')
            ->leftJoin('TES.CAJA_BANCO as CB', 'CB.COD_CAJA_BANCO', '=', 'OC.COD_CAJA_BANCO')
            ->where('OC.COD_OPERACION_CAJA', $codOperacion)
            ->first();
        if (!$op) {
            return ['ok' => false, 'message' => "Operación {$codOperacion} no encontrada."];
        }

        $astBanco = DB::connection('sqlsrv')->table('WEB.asientos as AST')
            ->join('WEB.asientomovimientos as MOV', 'MOV.COD_ASIENTO', '=', 'AST.COD_ASIENTO')
            ->where('AST.TXT_REFERENCIA', $codOperacion)
            ->where('AST.COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000002')
            ->where('AST.COD_ESTADO', 1)
            ->where('MOV.COD_ESTADO', 1)
            ->where('MOV.TXT_CUENTA_CONTABLE', '401811')
            ->select('AST.*', 'MOV.CAN_DEBE_MN')
            ->first();
        if (!$astBanco) {
            return ['ok' => false, 'message' => "No se encontró asiento de banco con 401811 para {$codOperacion}."];
        }

        $montoMn = (float) $astBanco->CAN_DEBE_MN;
        if ($montoMn <= 0) { $montoMn = (float) ($op->CAN_HABER_MN ?? 0); }

        $periodo = ConPeriodo::where('COD_PERIODO', $astBanco->COD_PERIODO)->first();
        if (!$periodo) {
            return ['ok' => false, 'message' => 'Periodo no encontrado.'];
        }

        $anio = $periodo->COD_ANIO;
        $cta64 = PlanContable::where('empresa_id', $codEmpr)->where('anio', $anio)->where('nro_cuenta', '641201')->first();
        $cta40 = PlanContable::where('empresa_id', $codEmpr)->where('anio', $anio)->where('nro_cuenta', '401811')->first();
        $cta97 = PlanContable::where('empresa_id', $codEmpr)->where('anio', $anio)->where('nro_cuenta', '979112')->first();
        $cta79 = PlanContable::where('empresa_id', $codEmpr)->where('anio', $anio)->where('nro_cuenta', '791101')->first();
        if (!$cta64 || !$cta40) {
            return ['ok' => false, 'message' => "Faltan las cuentas 641201 o 401811 para el año {$anio}."];
        }

        $bancoNombre = trim((string) ($op->TXT_CAJA_BANCO ?? $op->TXT_BANCO ?? 'BANCOS'));
        $glosa       = "304S - ITF / {$bancoNombre}";
        $fechaAsiento = date('Ymd', strtotime((string) $periodo->FEC_FIN));
        $tc          = (float) (($astBanco->CAN_TIPO_CAMBIO ?? 0) > 0 ? $astBanco->CAN_TIPO_CAMBIO : 3.36);
        $montoMe     = $tc > 0 ? round($montoMn / $tc, 4) : 0;

        DB::connection('sqlsrv')->beginTransaction();
        try {
            $existe = DB::connection('sqlsrv')->table('WEB.asientos')
                ->where('TXT_REFERENCIA', $codOperacion)
                ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                ->where('COD_ESTADO', 1)
                ->first();
            if ($existe) {
                DB::connection('sqlsrv')->rollBack();
                return ['ok' => false, 'message' => "La operación {$codOperacion} ya tiene asiento diario activo ({$existe->COD_ASIENTO})."];
            }

            $asientoId = $this->mc_ejecutar_asientos_iud(
                'I', '', $codEmpr, 'CEN0000000000001',
                $periodo->COD_PERIODO, 'TAS0000000000007', 'DIARIO', '',
                $fechaAsiento, $glosa, 'IACHTE0000000025', 'CONFIRMADO',
                'MON0000000000001', 'SOLES', $tc,
                $montoMn, $montoMn, '', '', 0, '1CIX00000816', 'TES.OPERACION_CAJA', $codOperacion, 1,
                $usuarioId, 'PROVISION', 'ITF', '', $bancoNombre,
                '', '', '', '', '19010101', '', 0, 0, '', '', '', '', $fechaAsiento, 0,
                'MON0000000000001', 'SOLES'
            );

            $insertarLinea = function ($cta, $dMn, $hMn, $dMe, $hMe, $linea) use ($codEmpr, $asientoId, $codOperacion, $usuarioId) {
                $this->mc_ejecutar_asientos_movimientos_iud([
                    'op' => 'I', 'asientoMovimiento' => '', 'empresa' => $codEmpr, 'centro' => 'CEN0000000000001',
                    'asiento' => $asientoId, 'cuenta' => $cta->id, 'txtCuenta' => $cta->nro_cuenta, 'glosa' => $cta->nombre,
                    'debeMN' => $dMn, 'haberMN' => $hMn, 'debeME' => $dMe, 'haberME' => $hMe, 'linea' => $linea,
                    'codCuo' => '', 'indExtorno' => 0, 'txtTipoReferencia' => '', 'txtReferencia' => $codOperacion,
                    'codEstado' => 1, 'codUsuario' => $usuarioId, 'codDocCtableRef' => '', 'codOrdenRef' => 0,
                    'indProducto' => ($linea >= 3 ? 2 : 0), 'codProducto' => '', 'txtNombreProducto' => '',
                    'codLote' => '', 'nroLineaProducto' => '', 'codEmprCliRef' => '', 'txtEmprCliRef' => '', 'documentoRef' => '',
                ]);
            };

            $insertarLinea($cta64, $montoMn, 0, $montoMe, 0, 1);
            $insertarLinea($cta40, 0, $montoMn, 0, $montoMe, 2);
            if ($cta97) { $insertarLinea($cta97, $montoMn, 0, $montoMe, 0, 3); }
            if ($cta79) { $insertarLinea($cta79, 0, $montoMn, 0, $montoMe, 4); }

            DB::connection('sqlsrv')->commit();
            return ['ok' => true, 'message' => "Asiento de gasto ITF {$asientoId} generado correctamente."];
        } catch (\Throwable $e) {
            DB::connection('sqlsrv')->rollBack();
            Log::error('Error generando ITF', ['cod_operacion' => $codOperacion, 'error' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'Error al crear asiento ITF: ' . $e->getMessage()];
        }
    }

    public function actionAjaxAnularReversionDuplicada(Request $request)
    {
        $codAsiento = trim((string) $request->input('cod_asiento', ''));
        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $usuarioId  = Session::get('usuario')->id;
        $fechaAud   = Carbon::now()->format('Ymd H:i:s');

        if ($codAsiento === '') {
            return response()->json(['success' => false, 'message' => 'Código de asiento duplicado no especificado.'], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            DB::connection('sqlsrv')->table('WEB.asientomovimientos')
                ->where('COD_ASIENTO', $codAsiento)->where('COD_EMPR', $codEmpr)->where('COD_ESTADO', 1)
                ->update(['COD_ESTADO' => 0, 'COD_USUARIO_MODIF_AUD' => $usuarioId, 'FEC_USUARIO_MODIF_AUD' => $fechaAud]);

            DB::connection('sqlsrv')->table('WEB.asientos')
                ->where('COD_ASIENTO', $codAsiento)->where('COD_EMPR', $codEmpr)->where('COD_ESTADO', 1)
                ->update(['COD_ESTADO' => 0, 'IND_ANULADO' => 1, 'COD_USUARIO_MODIF_AUD' => $usuarioId, 'FEC_USUARIO_MODIF_AUD' => $fechaAud]);

            DB::connection('sqlsrv')->commit();
            return response()->json(['success' => true, 'message' => "El asiento duplicado {$codAsiento} fue anulado con éxito."]);
        } catch (\Throwable $e) {
            DB::connection('sqlsrv')->rollBack();
            Log::error('Error anulando duplicado neteo', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al anular asiento duplicado.');
        }
    }
}
