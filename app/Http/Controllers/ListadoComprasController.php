<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ListadoComprasTraits;
use App\Traits\PlanContableTraits;
use App\Traits\RegistroDiarioTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para la opción Estado de Operaciones Compras (gestion-listado-compras).
 */
class ListadoComprasController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use PlanContableTraits;
    use RegistroDiarioTraits;
    use ListadoComprasTraits;

    /**
     * Muestra la vista principal de Listado de Compras con filtros, tabla y panel de asiento.
     */
    public function actionListarCompras($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Estado de Operaciones Compras');

        $empresaId   = Session::get('empresa')->COD_EMPR;
        $anioDefecto = date('Y');
        $mesDefecto  = date('m');

        $arrayAnioPc    = $this->pc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc    = $this->gn_combo_array('Seleccione año', '', $arrayAnioPc);
        $comboPeriodo   = $this->rd_combo_periodo_xanio_xempresa($anioDefecto, $empresaId, '', 'Seleccione periodo');
        $periodoActual  = $this->rd_periodo_actual_xanio_xempresa($anioDefecto, $mesDefecto, $empresaId);
        $periodoDefecto = !is_null($periodoActual) ? $periodoActual->COD_PERIODO : '';

        $comboTipoAsiento   = $this->gn_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
        $comboMoneda        = $this->gn_combo_categoria('MONEDA', 'Seleccione moneda', '');
        $comboTipoDocumento = $this->rd_combo_tipo_documento_sunat('Seleccione tipo documento');
        $comboDescuento     = $this->rd_combo_detraccion('Seleccione tipo descuento');

        $arrayNivelPc = $this->rd_array_nivel_cuentas_contable($empresaId, $anioDefecto);
        $comboNivelPc = $this->gn_combo_array('Seleccione nivel', '', $arrayNivelPc);

        $arrayCuenta = $this->pc_array_nro_cuentas_nombre_xnivel($empresaId, '6', $anioDefecto);
        $comboCuenta = $this->gn_combo_array('Seleccione cuenta contable', '', $arrayCuenta);

        $comboPartida      = $this->gn_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');
        $comboTipoIgv      = $this->gn_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');
        $comboPorcTipoIgv  = ['' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '10.5' => '10.5%', '18' => '18%'];
        $comboTipoIvap     = $this->gn_combo_categoria('CONTABILIDAD_IVAP', 'Seleccione tipo ivap', '');
        $comboPorcTipoIvap = ['' => 'Seleccione porcentaje', '0' => '0%', '4' => '4%'];
        $comboActivo       = ['1' => 'ACTIVO', '0' => 'ELIMINAR'];

        return view('pages.listado_compras.lista', [
            'idopcion'             => $idopcion,
            'anio_defecto'         => $anioDefecto,
            'periodo_defecto'      => $periodoDefecto,
            'combo_anio_pc'        => $comboAnioPc,
            'combo_periodo'        => $comboPeriodo,
            'combo_tipo_asiento'   => $comboTipoAsiento,
            'combo_moneda_asiento' => $comboMoneda,
            'combo_tipo_documento' => $comboTipoDocumento,
            'combo_descuento'      => $comboDescuento,
            'combo_nivel_pc'       => $comboNivelPc,
            'combo_cuenta'         => $comboCuenta,
            'combo_partida'        => $comboPartida,
            'combo_tipo_igv'       => $comboTipoIgv,
            'combo_porc_tipo_igv'  => $comboPorcTipoIgv,
            'combo_tipo_ivap'      => $comboTipoIvap,
            'combo_porc_tipo_ivap' => $comboPorcTipoIvap,
            'combo_activo'         => $comboActivo,
            'lista'                => [],
        ]);
    }

    /**
     * Lista los asientos de compras terminados (IACHTE0000000025) en JSON para Tabulator.
     */
    public function actionAjaxListarComprasTerminado(Request $request)
    {
        return $this->consultarComprasPorEstado($request, 'IACHTE0000000025');
    }

    /**
     * Lista los asientos de compras en transición (IACHTE0000000032) en JSON para Tabulator.
     */
    public function actionAjaxListarComprasTransicion(Request $request)
    {
        return $this->consultarComprasPorEstado($request, 'IACHTE0000000032');
    }

    /**
     * Ejecuta la consulta de compras por estado de asiento con validación y control de errores.
     */
    private function consultarComprasPorEstado(Request $request, string $codEstado)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'anio'       => 'required|integer|min:2000|max:2100',
            'periodo_id' => 'required|string',
        ], [
            'anio.required'       => 'Seleccione un año.',
            'periodo_id.required' => 'Seleccione un periodo.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            $usuarioId = Session::get('usuario')->id ?? null;
            session_write_close();

            $periodoId = (string) $request->input('periodo_id');
            $serie     = trim((string) $request->input('serie', ''));
            $documento = trim((string) $request->input('documento', ''));

            $lista = $this->lc_obtener_compras(
                $empresaId,
                $periodoId,
                $codEstado,
                $serie !== '' ? $serie : null,
                $documento !== '' ? $documento : null
            );

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al consultar listado de compras', [
                'empresa_id' => $empresaId ?? null,
                'usuario_id' => $usuarioId ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al consultar el listado de compras.');
        }
    }
}
