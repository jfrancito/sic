<?php

namespace App\Http\Controllers;

use App\Models\Asiento;
use App\Models\AsientoMovimiento;
use App\Models\ConPeriodo;
use App\Traits\GeneralesTraits;
use App\Traits\ReporteContableTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use PDO;

class ValidacionDestinoController extends Controller
{
    use UserTraits, GeneralesTraits, ReporteContableTraits;

    public function actionListarValidacionDestinos($idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Validación y Generación de Asientos con Cuentas de Destino');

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

        $comboTipoAsiento = $this->gn_combo_categoria('TIPO_ASIENTO', 'SELECCIONE OPCION', '');

        $comboEstados = [
            'INCONSISTENCIAS'     => 'Solo Inconsistencias (Sin Destino, Descuadrados, Diferencia)',
            'TODOS'               => 'Todos los Asientos con Destino',
            'SIN_DESTINO'         => 'Sin Asiento Destino (Falta Generar)',
            'DESCUADRADO_DESTINO' => 'Destino Descuadrado (Debe != Haber)',
            'DIFERENCIA_MONTO'    => 'Monto Destino Difiere de Base Origen',
            'CORRECTO'            => 'Destino Correcto y Cuadrado',
        ];

        return View::make('pages.validacion_destino.lista', [
            'idopcion'           => $idopcion,
            'combo_anio_pc'      => $comboAnio,
            'combo_mes'          => $comboMes,
            'combo_tipo_asiento' => $comboTipoAsiento,
            'combo_estados'      => $comboEstados,
            'anio'               => $anio,
        ]);
    }

    private function ejecutarSpDestinos(string $codEmpr, int $anio, int $mes, string $tipoAsiento, string $tipoListado): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[VALIDAR_ASIENTOS_DESTINO_DETALLE]
                @COD_EMPR = ?,
                @COD_ANIO = ?,
                @COD_MES = ?,
                @COD_TIPO_ASIENTO = ?,
                @TIPO_LISTADO = ?'
        );
        $stmt->bindValue(1, $codEmpr, PDO::PARAM_STR);
        $stmt->bindValue(2, $anio, PDO::PARAM_INT);
        $stmt->bindValue(3, $mes, PDO::PARAM_INT);
        $stmt->bindValue(4, $tipoAsiento, PDO::PARAM_STR);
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

    public function actionAjaxBuscarValidacionDestinos(Request $request)
    {
        set_time_limit(0);
        $codEmpr      = Session::get('empresa')->COD_EMPR;
        $anio         = (int) $request->input('anio', date('Y'));
        $mes          = (int) $request->input('mes', 0);
        $tipoAsiento  = trim((string) $request->input('tipo_asiento', ''));
        $filtroEstado = trim((string) $request->input('filtro_estado', 'INCONSISTENCIAS'));

        try {
            $resumenRaw = $this->ejecutarSpDestinos($codEmpr, $anio, $mes, $tipoAsiento, 'RESUMEN');
            $resumen    = !empty($resumenRaw) ? $resumenRaw[0] : [];
            $lista      = $this->ejecutarSpDestinos($codEmpr, $anio, $mes, $tipoAsiento, $filtroEstado);

            foreach ($lista as &$fila) {
                $fila['FEC_ASIENTO_FMT'] = !empty($fila['FEC_ASIENTO']) ? date('d/m/Y', strtotime((string) $fila['FEC_ASIENTO'])) : '-';
            }
            unset($fila);

            return response()->json([
                'success' => true,
                'resumen' => $resumen,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en ValidacionDestino', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al consultar validación de destinos.');
        }
    }

    public function actionAjaxVerDetalleMovimientos(Request $request)
    {
        $codAsiento = trim((string) $request->input('cod_asiento', ''));
        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $asiento    = Asiento::where('COD_ASIENTO', $codAsiento)->where('COD_EMPR', $codEmpr)->first();
        if (!$asiento) {
            return response()->json(['success' => false, 'message' => 'Asiento no encontrado.'], 404);
        }

        $origen = DB::connection('sqlsrv')->select("
            SELECT MOV.NRO_LINEA, MOV.TXT_CUENTA_CONTABLE, CTA.nombre AS NOM_CUENTA, MOV.TXT_GLOSA,
                   MOV.CAN_DEBE_MN, MOV.CAN_HABER_MN,
                   CTA.cuenta_contable_transferencia_debe, CTA.transferencia_debe_porcentaje,
                   CTA.cuenta_contable_transferencia_haber
            FROM WEB.asientomovimientos MOV (NOLOCK)
            INNER JOIN WEB.cuentacontables CTA (NOLOCK) ON CTA.id = MOV.COD_CUENTA_CONTABLE
            WHERE MOV.COD_ASIENTO = ? AND MOV.COD_ESTADO = 1 AND MOV.IND_PRODUCTO <> 2
              AND ((CTA.cuenta_contable_transferencia_debe IS NOT NULL AND CTA.cuenta_contable_transferencia_debe <> '' AND CTA.transferencia_debe_porcentaje > 0)
                OR (CTA.cuenta_contable_transferencia_debe02 IS NOT NULL AND CTA.cuenta_contable_transferencia_debe02 <> '' AND CTA.transferencia_debe02_porcentaje > 0))
              AND (CTA.cuenta_contable_transferencia_haber IS NOT NULL AND CTA.cuenta_contable_transferencia_haber <> '')
            ORDER BY MOV.NRO_LINEA
        ", [$codAsiento]);

        $destino = DB::connection('sqlsrv')->select("
            SELECT MOV.NRO_LINEA, MOV.TXT_CUENTA_CONTABLE, CTA.nombre AS NOM_CUENTA, MOV.TXT_GLOSA,
                   MOV.CAN_DEBE_MN, MOV.CAN_HABER_MN
            FROM WEB.asientomovimientos MOV (NOLOCK)
            LEFT JOIN WEB.cuentacontables CTA (NOLOCK) ON CTA.id = MOV.COD_CUENTA_CONTABLE
            WHERE MOV.COD_ASIENTO = ? AND MOV.COD_ESTADO = 1 AND MOV.IND_PRODUCTO = 2
            ORDER BY MOV.NRO_LINEA
        ", [$codAsiento]);

        return response()->json([
            'success' => true,
            'asiento' => $asiento,
            'origen'  => $origen,
            'destino' => $destino,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    private function recalcularDestinoYTotal($anio, string $codEmpr, string $codAsiento, string $codUsuario): void
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.APLICAR_ASIENTO_DESTINO_RECALCULAR_COMPRAS
                @ANIO = ?, @EMPRESA = ?, @COD_ASIENTO_R = ?, @COD_ASIENTO_MOVIMIENTO_R = ?, @COD_USUARIO = ?'
        );
        $anioStr = (string) $anio;
        $empty   = '';
        $stmt->bindParam(1, $anioStr, PDO::PARAM_STR);
        $stmt->bindParam(2, $codEmpr, PDO::PARAM_STR);
        $stmt->bindParam(3, $codAsiento, PDO::PARAM_STR);
        $stmt->bindParam(4, $empty, PDO::PARAM_STR);
        $stmt->bindParam(5, $codUsuario, PDO::PARAM_STR);
        $stmt->execute();

        $asiento = Asiento::where('COD_ASIENTO', '=', $codAsiento)->where('COD_EMPR', '=', $codEmpr)->first();
        if ($asiento) {
            $movs = AsientoMovimiento::where('COD_ASIENTO', '=', $codAsiento)
                ->where('COD_ESTADO', '=', 1)
                ->where('IND_PRODUCTO', '<>', 2)
                ->get();
            $asiento->CAN_TOTAL_DEBE        = $movs->sum('CAN_DEBE_MN');
            $asiento->CAN_TOTAL_HABER       = $movs->sum('CAN_HABER_MN');
            $asiento->COD_USUARIO_MODIF_AUD = $codUsuario;
            $asiento->FEC_USUARIO_MODIF_AUD = Carbon::now()->format('Ymd H:i:s');
            $asiento->save();
        }
    }

    public function actionAjaxGenerarDestinoIndividual(Request $request)
    {
        $codAsiento = trim((string) $request->input('cod_asiento', ''));
        $anio       = $request->input('anio', date('Y'));
        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $codUsuario = Session::get('usuario')->id;

        if ($codAsiento === '') {
            return response()->json(['success' => false, 'message' => 'Código de asiento no proporcionado.'], 422);
        }

        try {
            $this->recalcularDestinoYTotal($anio, $codEmpr, $codAsiento, $codUsuario);
            return response()->json(['success' => true, 'message' => "Destino del asiento {$codAsiento} generado y recalculado correctamente."]);
        } catch (\Throwable $e) {
            Log::error('Error generando destino individual', ['cod_asiento' => $codAsiento, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al generar destino.');
        }
    }

    public function actionAjaxGenerarDestinosLote(Request $request)
    {
        set_time_limit(0);
        $asientos   = $request->input('asientos', []);
        $anio       = $request->input('anio', date('Y'));
        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $codUsuario = Session::get('usuario')->id;

        if (is_string($asientos)) {
            $asientos = json_decode($asientos, true) ?: [];
        }
        if (empty($asientos) || !is_array($asientos)) {
            return response()->json(['success' => false, 'message' => 'No se seleccionaron asientos para procesar.'], 422);
        }

        $ok = 0; $err = 0;
        foreach ($asientos as $codAsiento) {
            try {
                $this->recalcularDestinoYTotal($anio, $codEmpr, trim((string) $codAsiento), $codUsuario);
                $ok++;
            } catch (\Throwable $e) {
                $err++;
                Log::error('Error lote destino', ['cod_asiento' => $codAsiento, 'error' => $e->getMessage()]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Se generaron/recalcularon {$ok} destino(s) correctamente." . ($err > 0 ? " ({$err} errores)." : ''),
        ]);
    }
}
