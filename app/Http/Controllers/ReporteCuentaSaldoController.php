<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteCuentaSaldoTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * ReporteCuentaSaldoController
 * Opción: gestion-saldos-cobrar-pagar (migrada desde ReporteCuentaSaldoController de meta).
 * SP: RPS.REPORTE_CUENTAS_COBRAR_PAGAR_CONTABILIDAD
 */
class ReporteCuentaSaldoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReporteCuentaSaldoTraits;

    /** Pantalla principal de Cuentas por Cobrar / Pagar - Saldos. */
    public function actionReporteCuentaSaldo(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $codEmpresa          = Session::get('empresa')->COD_EMPR;
        $combo_tipo_contrato = $this->rcs_combo_tipo_contrato($codEmpresa);
        $combo_centro        = $this->rcs_combo_centro();
        $fecha_fin           = date('Y-m-d');
        $tipo_cambio         = $this->rcs_obtener_tipo_cambio($fecha_fin);

        View::share('titulo', 'Reporte Cuentas por Saldo');

        return View::make('pages.saldos_cobrar_pagar.lista', [
            'combo_tipo_contrato' => $combo_tipo_contrato,
            'combo_centro'        => $combo_centro,
            'fecha_fin'           => $fecha_fin,
            'tipo_cambio'         => $tipo_cambio,
            'idopcion'            => $idopcion,
        ]);
    }

    /** Obtiene el tipo de cambio para la fecha seleccionada. */
    public function actionObtenerTipoCambio(Request $request)
    {
        $request->validate([
            'endDate' => 'required|date',
        ], [
            'endDate.required' => 'Seleccione una fecha.',
        ]);

        try {
            $tc = $this->rcs_obtener_tipo_cambio((string) $request->input('endDate'));

            return response()->json([
                'success'    => true,
                'CAN_VENTA'  => $tc['CAN_VENTA'],
                'CAN_COMPRA' => $tc['CAN_COMPRA'],
                'FEC_CAMBIO' => $tc['FEC_CAMBIO'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al obtener tipo de cambio en Saldos Cobrar/Pagar', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? '',
                'usuario_id' => Session::get('usuario')->id ?? '',
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al obtener el tipo de cambio');
        }
    }

    /** Consulta AJAX en JSON de las 4 pestañas de saldos. */
    public function actionAjaxListarReporteCuentasSaldo(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2048M');

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para consultar este reporte.',
            ], 403, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }

        $request->validate([
            'fecha_fin' => 'required|date',
        ], [
            'fecha_fin.required' => 'Seleccione una fecha fin.',
        ]);

        $codEmpresa        = Session::get('empresa')->COD_EMPR;
        $fechaHabilitacion = (string) $request->input('fecha_fin');
        $tcVenta           = (string) ($request->input('tc_venta') ?? '0');
        $tcCompra          = (string) ($request->input('tc_compra') ?? '0');
        $codCentro         = (string) ($request->input('cod_centro') ?? '');
        $tipoCuenta        = (string) ($request->input('tipo_cuenta') ?? '');
        $forzar            = (bool) $request->input('forzar', false);

        try {
            $res = $this->rcs_generar_reporte(
                $codEmpresa,
                $fechaHabilitacion,
                $tcVenta,
                $tcCompra,
                $codCentro,
                $tipoCuenta,
                $forzar
            );

            return response()->json([
                'success'          => true,
                'tipo_cuenta'      => $tipoCuenta,
                'cxc_terceros'     => $res['cxc_terceros'],
                'cxc_relacionadas' => $res['cxc_relacionadas'],
                'cxp_terceros'     => $res['cxp_terceros'],
                'cxp_relacionadas' => $res['cxp_relacionadas'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Reporte Cuentas por Saldo', [
                'empresa_id' => $codEmpresa,
                'usuario_id' => Session::get('usuario')->id ?? '',
                'fecha_fin'  => $fechaHabilitacion,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al ejecutar el Reporte de Cuentas por Saldo');
        }
    }

    /** Ruta equivalente de descarga Excel (devuelve JSON para generación .xlsx multi-hoja en cliente). */
    public function actionAjaxListarReporteCuentasSaldoExcel(Request $request)
    {
        if (!$request->has('fecha_fin') && $request->has('endDate')) {
            $request->merge([
                'fecha_fin'   => $request->input('endDate'),
                'cod_centro'  => $request->input('centro', ''),
                'tipo_cuenta' => $request->input('tipocontrato', ''),
            ]);
        }

        return $this->actionAjaxListarReporteCuentasSaldo($request);
    }
}
