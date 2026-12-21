<?php

namespace App\Http\Controllers;

use App\Models\Asiento;
use App\Models\AsientoMovimiento;
use App\Models\Categoria;
use App\Models\Periodo;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\RegistroDiarioTraits;
use App\Traits\UserTraits;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador completo para la gestión del Registro Diario de Asientos Contables.
 */
class RegistroDiarioController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use PlanContableTraits;
    use RegistroDiarioTraits;

    /**
     * Muestra la vista principal del Registro Diario con filtros, listado y panel de asiento.
     */
    public function actionListarRegistroDiario($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Asientos Contables');

        $empresaId   = Session::get('empresa')->COD_EMPR;
        $anioDefecto = date('Y');
        $mesDefecto  = date('m');

        $arrayAnioPc = $this->pc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc = $this->gn_combo_array('Seleccione año', '', $arrayAnioPc);

        $comboTipoAsientoFiltro = $this->gn_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo libro', 'TODO');
        $comboTipoAsiento       = $this->gn_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
        $comboPeriodo           = $this->rd_combo_periodo_xanio_xempresa($anioDefecto, $empresaId, '', 'Seleccione periodo');
        $periodoActual          = $this->rd_periodo_actual_xanio_xempresa($anioDefecto, $mesDefecto, $empresaId);
        $periodoDefecto         = !is_null($periodoActual) ? $periodoActual->COD_PERIODO : '';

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

        return view('pages.registro_diario.lista', [
            'idopcion'                  => $idopcion,
            'anio_defecto'              => $anioDefecto,
            'periodo_defecto'           => $periodoDefecto,
            'combo_anio_pc'             => $comboAnioPc,
            'combo_periodo'             => $comboPeriodo,
            'combo_tipo_asiento_filtro' => $comboTipoAsientoFiltro,
            'combo_tipo_asiento'        => $comboTipoAsiento,
            'combo_moneda_asiento'      => $comboMoneda,
            'combo_tipo_documento'      => $comboTipoDocumento,
            'combo_descuento'           => $comboDescuento,
            'combo_nivel_pc'            => $comboNivelPc,
            'combo_cuenta'              => $comboCuenta,
            'combo_partida'             => $comboPartida,
            'combo_tipo_igv'            => $comboTipoIgv,
            'combo_porc_tipo_igv'       => $comboPorcTipoIgv,
            'combo_tipo_ivap'           => $comboTipoIvap,
            'combo_porc_tipo_ivap'      => $comboPorcTipoIvap,
            'combo_activo'              => $comboActivo,
            'lista'                     => [],
        ]);
    }

    /**
     * Retorna los periodos contables para un año y empresa vía AJAX.
     */
    public function actionAjaxComboPeriodoAnioEmpresa(Request $request)
    {
        $anio      = (string) $request->input('anio', date('Y'));
        $empresaId = Session::get('empresa')->COD_EMPR;
        $combo     = $this->rd_combo_periodo_xanio_xempresa($anio, $empresaId, '', 'Seleccione periodo');

        return response()->json([
            'success' => true,
            'data'    => $combo,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Retorna la lista de asientos del Registro Diario en formato JSON para Tabulator.
     */
    public function actionAjaxRegistroDiario(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            $lista     = $this->rd_obtener_asientos_diario($request->all(), $empresaId);

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al consultar registro diario', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al consultar el registro diario.');
        }
    }

    /**
     * Busca empresas/proveedores/clientes por RUC o razón social (Select2 AJAX).
     */
    public function actionAjaxBuscarEmpresa(Request $request)
    {
        $q = trim((string) $request->input('busqueda', $request->input('q', '')));

        $rows = DB::table('STD.EMPRESA')
            ->where('COD_ESTADO', '=', 1)
            ->when($q !== '', function ($query) use ($q) {
                $query->whereRaw("NRO_DOCUMENTO + ' ' + NOM_EMPR LIKE ?", ["%{$q}%"]);
            })
            ->selectRaw("COD_EMPR as id, (NRO_DOCUMENTO + ' ' + NOM_EMPR) as text, NOM_EMPR as nom_empr")
            ->limit(50)
            ->get();

        return response()->json($rows, 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Obtiene el periodo y tipo de cambio de venta para una fecha dada.
     */
    public function actionObtenerPeriodoTipoCambio(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
        ]);

        $dt        = new DateTime((string) $request->input('fecha'));
        $empresaId = Session::get('empresa')->COD_EMPR;

        $tipoCambio = DB::table('CMP.TIPO_CAMBIO')
            ->whereRaw('CAST(FEC_CAMBIO AS DATE) = ?', [$dt->format('Y-m-d')])
            ->where('COD_ESTADO', '=', 1)
            ->first();

        $periodo = Periodo::where('COD_ANIO', '=', $dt->format('Y'))
            ->where('COD_MES', '=', (int) $dt->format('m'))
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->first();

        return response()->json([
            'success'    => true,
            'status'     => 'success',
            'tipoCambio' => $tipoCambio ? (float) $tipoCambio->CAN_VENTA : 0.0000,
            'periodo'    => $periodo ? $periodo->COD_PERIODO : '',
            'anio'       => $periodo ? $periodo->COD_ANIO : $dt->format('Y'),
        ]);
    }

    /**
     * Retorna cabecera y movimientos de un asiento para el panel completo de edición/visualización.
     */
    public function actionAjaxModalDetalleAsiento(Request $request)
    {
        $empresaId = Session::get('empresa')->COD_EMPR;
        $asientoId = (string) $request->input('asiento_id', '');

        $asiento = Asiento::where('COD_ASIENTO', '=', $asientoId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        $asientoMovimiento = AsientoMovimiento::where('COD_ASIENTO', '=', $asientoId)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('NRO_LINEA', 'asc')
            ->get();

        if (empty($asiento) && $request->filled('operacion_id')) {
            $tablas = $this->rd_ejecutar_sp(
                "EXEC [WEB].[GENERAR_ASIENTO_CAJA_BANCOS_SIC]
                    @anio = :anio,
                    @empresa = :empresa,
                    @cod_contable = :cod_contable,
                    @ind_anulado = :ind_anulado,
                    @igv = :igv,
                    @ind_recalcular = :ind_recalcular,
                    @centro_costo = :centro_costo,
                    @ind_igv = :ind_igv,
                    @cod_usuario_registra = :usuario",
                [
                    ':anio'         => date('Y'),
                    ':empresa'      => $empresaId,
                    ':cod_contable' => (string) $request->input('operacion_id'),
                    ':ind_anulado'  => 0,
                    ':igv'          => 0,
                    ':ind_recalcular' => 0,
                    ':centro_costo' => '',
                    ':ind_igv'      => 0,
                    ':usuario'      => Session::get('usuario')->id,
                ]
            );

            $asiento           = $tablas[1][0] ?? [];
            $asientoMovimiento = $tablas[2] ?? [];
        }

        if (empty($asiento)) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró el asiento contable solicitado.',
            ], 404);
        }

        return response()->json([
            'success'           => true,
            'ok'                => true,
            'asiento'           => $asiento,
            'asientomovimiento' => $asientoMovimiento,
            'formulario'        => 'C',
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Gestiona las operaciones de insertar, modificar, anular y eliminar asientos contables.
     */
    public function actionAjaxGestionAsiento(Request $request)
    {
        $request->validate([
            'operacion' => 'required|in:insertar,modificar,anular,eliminar',
            'cabecera'  => 'required|string',
            'detalle'   => 'required|string',
        ]);

        $idopcion  = (string) $request->input('idopcion', '');
        $operacion = (string) $request->input('operacion');

        if ($idopcion !== '') {
            $permiso = match ($operacion) {
                'insertar' => 'anadir',
                'modificar' => 'modificar',
                'anular', 'eliminar' => 'eliminar',
            };
            if ($this->user_url($idopcion, $permiso) !== 'true') {
                return response()->json([
                    'success' => false,
                    'status'  => 'error',
                    'message' => 'No tiene permisos para realizar esta operación.',
                    'mensaje' => 'No tiene permisos para realizar esta operación.',
                ], 403);
            }
        }

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id;

        try {
            DB::beginTransaction();

            $indicador = '';
            $mensaje   = '';
            switch ($operacion) {
                case 'insertar':
                    $mensaje   = 'ASIENTO INSERTADO CORRECTAMENTE. CÓDIGO: ';
                    $indicador = 'I';
                    break;
                case 'modificar':
                    $mensaje   = 'ASIENTO MODIFICADO CORRECTAMENTE. CÓDIGO: ';
                    $indicador = 'U';
                    break;
                case 'anular':
                    $mensaje   = 'ASIENTO ANULADO CORRECTAMENTE. CÓDIGO: ';
                    $indicador = 'A';
                    break;
                case 'eliminar':
                    $mensaje   = 'ASIENTO ELIMINADO CORRECTAMENTE. CÓDIGO: ';
                    $indicador = 'D';
                    break;
            }

            $cabeceras      = json_decode((string) $request->input('cabecera'), true) ?: [];
            $detalleAsiento = json_decode((string) $request->input('detalle'), true) ?: [];

            $codAsiento  = null;
            $idoc        = '';
            $idoctipo    = '';
            $fecAsiento  = date('Y-m-d');

            foreach ($cabeceras as $cab) {
                $codAsientoReq = (string) ($cab['COD_ASIENTO'] ?? '');
                if ($indicador !== 'I' && $codAsientoReq !== '') {
                    $existe = Asiento::where('COD_ASIENTO', '=', $codAsientoReq)
                        ->where('COD_EMPR', '=', $empresaId)
                        ->exists();
                    if (!$existe) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'status'  => 'error',
                            'message' => 'El asiento no pertenece a la empresa activa.',
                            'mensaje' => 'El asiento no pertenece a la empresa activa.',
                        ], 403);
                    }
                }

                $codTipoDoc    = !empty($cab['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cab['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                $codMoneda     = (string) ($cab['COD_CATEGORIA_MONEDA'] ?? 'MON0000000000001');
                $codMonedaConv = (string) ($cab['COD_CATEGORIA_MONEDA_CONVERSION'] ?? $codMoneda);

                $monedaAux = Categoria::where('COD_CATEGORIA', '=', $codMoneda)->first();
                $codigoSunat = $monedaAux ? $monedaAux->CODIGO_SUNAT : '';

                if ($codigoSunat !== 'PEN' || $codMonedaConv === 'MON0000000000002' || $codMoneda === 'MON0000000000002') {
                    $monedaPen = Categoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                    $monedaUsd = Categoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                } else {
                    $monedaPen = Categoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                    $monedaUsd = $monedaPen;
                }

                $empresaCli = DB::table('STD.EMPRESA')->where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $cab['COD_EMPR_CLI'] ?? '')->first();
                $tipoDoc    = DB::table('STD.TIPO_DOCUMENTO')->where('COD_TIPO_DOCUMENTO', '=', $codTipoDoc)->first();
                $tipoDocRef = DB::table('STD.TIPO_DOCUMENTO')->where('COD_TIPO_DOCUMENTO', '=', $cab['COD_CATEGORIA_TIPO_DOCUMENTO_REF'] ?? '')->first();
                $tipoAsiento = Categoria::where('COD_CATEGORIA', '=', $cab['COD_CATEGORIA_TIPO_ASIENTO'] ?? '')->first();

                $idoc       = (string) ($cab['TXT_REFERENCIA'] ?? '');
                $idoctipo   = (string) ($cab['TXT_TIPO_REFERENCIA'] ?? '');
                $fecAsiento = (string) ($cab['FEC_ASIENTO'] ?? date('Y-m-d'));

                $codAsiento = $this->rd_ejecutar_asientos_iud_con_salida([
                    'IND_TIPO_OPERACION'               => $indicador,
                    'COD_ASIENTO'                      => $codAsientoReq,
                    'COD_EMPR'                         => $empresaId,
                    'COD_CENTRO'                       => 'CEN0000000000001',
                    'COD_PERIODO'                      => (string) ($cab['COD_PERIODO'] ?? ''),
                    'COD_CATEGORIA_TIPO_ASIENTO'       => $tipoAsiento ? $tipoAsiento->COD_CATEGORIA : ($cab['COD_CATEGORIA_TIPO_ASIENTO'] ?? ''),
                    'TXT_CATEGORIA_TIPO_ASIENTO'       => $tipoAsiento ? $tipoAsiento->NOM_CATEGORIA : ($cab['TXT_CATEGORIA_TIPO_ASIENTO'] ?? ''),
                    'NRO_ASIENTO'                      => '',
                    'FEC_ASIENTO'                      => $fecAsiento,
                    'TXT_GLOSA'                        => (string) ($cab['TXT_GLOSA'] ?? ''),
                    'COD_CATEGORIA_ESTADO_ASIENTO'     => (string) ($cab['COD_CATEGORIA_ESTADO_ASIENTO'] ?? 'IACHTE0000000025'),
                    'TXT_CATEGORIA_ESTADO_ASIENTO'     => (string) ($cab['TXT_CATEGORIA_ESTADO_ASIENTO'] ?? 'CONFIRMADO'),
                    'COD_CATEGORIA_MONEDA'             => $monedaPen ? $monedaPen->COD_CATEGORIA : $codMoneda,
                    'TXT_CATEGORIA_MONEDA'             => $monedaPen ? $monedaPen->NOM_CATEGORIA : ($cab['TXT_CATEGORIA_MONEDA'] ?? ''),
                    'CAN_TIPO_CAMBIO'                  => (float) ($cab['CAN_TIPO_CAMBIO'] ?? 0),
                    'CAN_TOTAL_DEBE'                   => 0.0000,
                    'CAN_TOTAL_HABER'                  => 0.0000,
                    'COD_ASIENTO_EXTORNO'              => '',
                    'COD_ASIENTO_EXTORNADO'            => '',
                    'IND_EXTORNO'                      => 0,
                    'COD_ASIENTO_MODELO'               => (string) ($cab['COD_ASIENTO_MODELO'] ?? ''),
                    'TXT_TIPO_REFERENCIA'              => $idoctipo,
                    'TXT_REFERENCIA'                   => $idoc,
                    'COD_ESTADO'                       => 1,
                    'COD_USUARIO_REGISTRO'             => $usuarioId,
                    'COD_MOTIVO_EXTORNO'               => '',
                    'GLOSA_EXTORNO'                    => '',
                    'COD_EMPR_CLI'                     => $empresaCli ? $empresaCli->COD_EMPR : ($cab['COD_EMPR_CLI'] ?? ''),
                    'TXT_EMPR_CLI'                     => $empresaCli ? $empresaCli->NOM_EMPR : ($cab['TXT_EMPR_CLI'] ?? ''),
                    'COD_CATEGORIA_TIPO_DOCUMENTO'     => $tipoDoc ? $tipoDoc->COD_TIPO_DOCUMENTO : $codTipoDoc,
                    'TXT_CATEGORIA_TIPO_DOCUMENTO'     => $tipoDoc ? $tipoDoc->TXT_TIPO_DOCUMENTO : ($cab['TXT_CATEGORIA_TIPO_DOCUMENTO'] ?? ''),
                    'NRO_SERIE'                        => (string) ($cab['NRO_SERIE'] ?? ''),
                    'NRO_DOC'                          => (string) ($cab['NRO_DOC'] ?? ''),
                    'FEC_DETRACCION'                   => !empty($cab['FEC_DETRACCION']) ? $cab['FEC_DETRACCION'] : '1901-01-01',
                    'NRO_DETRACCION'                   => (string) ($cab['NRO_DETRACCION'] ?? ''),
                    'CAN_DESCUENTO_DETRACCION'         => (float) ($cab['CAN_DESCUENTO_DETRACCION'] ?? 0),
                    'CAN_TOTAL_DETRACCION'             => (float) ($cab['CAN_TOTAL_DETRACCION'] ?? 0),
                    'COD_CATEGORIA_TIPO_DOCUMENTO_REF' => $tipoDocRef ? $tipoDocRef->COD_TIPO_DOCUMENTO : ($cab['COD_CATEGORIA_TIPO_DOCUMENTO_REF'] ?? ''),
                    'TXT_CATEGORIA_TIPO_DOCUMENTO_REF' => $tipoDocRef ? $tipoDocRef->TXT_TIPO_DOCUMENTO : ($cab['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'] ?? ''),
                    'NRO_SERIE_REF'                    => (string) ($cab['NRO_SERIE_REF'] ?? ''),
                    'NRO_DOC_REF'                      => (string) ($cab['NRO_DOC_REF'] ?? ''),
                    'FEC_VENCIMIENTO'                  => !empty($cab['FEC_VENCIMIENTO']) ? $cab['FEC_VENCIMIENTO'] : '1901-01-01',
                    'IND_AFECTO'                       => 0,
                    'COD_CATEGORIA_MONEDA_CONVERSION'  => $monedaUsd ? $monedaUsd->COD_CATEGORIA : $codMonedaConv,
                    'TXT_CATEGORIA_MONEDA_CONVERSION'  => $monedaUsd ? $monedaUsd->NOM_CATEGORIA : ($cab['TXT_CATEGORIA_MONEDA_CONVERSION'] ?? ''),
                ]);
            }

            if (!empty($codAsiento) && $indicador !== 'A') {
                $contador = 0;
                $mensaje .= trim($codAsiento);

                foreach ($detalleAsiento as $mov) {
                    $codEstado = (int) ($mov['COD_ESTADO'] ?? 1);
                    if ($codEstado === 1) {
                        $contador++;
                    }
                    $codDocRef = (string) ($mov['COD_DOC_CTBLE_REF'] ?? '');

                    $this->rd_ejecutar_asientos_movimientos_iud_con_salida([
                        'op'                => $codEstado === 1 ? $indicador : 'D',
                        'asientoMovimiento' => (string) ($mov['COD_ASIENTO_MOVIMIENTO'] ?? ''),
                        'empresa'           => $empresaId,
                        'centro'            => 'CEN0000000000001',
                        'asiento'           => $codAsiento,
                        'cuenta'            => (string) ($mov['COD_CUENTA_CONTABLE'] ?? ''),
                        'txtCuenta'         => (string) ($mov['TXT_CUENTA_CONTABLE'] ?? ''),
                        'glosa'             => (string) ($mov['TXT_GLOSA'] ?? ''),
                        'debeMN'            => (float) ($mov['CAN_DEBE_MN'] ?? 0),
                        'haberMN'           => (float) ($mov['CAN_HABER_MN'] ?? 0),
                        'debeME'            => (float) ($mov['CAN_DEBE_ME'] ?? 0),
                        'haberME'           => (float) ($mov['CAN_HABER_ME'] ?? 0),
                        'linea'             => $contador,
                        'codCuo'            => (string) ($mov['COD_CUO'] ?? ''),
                        'indExtorno'        => (int) ($mov['IND_EXTORNO'] ?? 0),
                        'txtTipoReferencia' => (string) ($mov['TXT_TIPO_REFERENCIA'] ?? ''),
                        'txtReferencia'     => (string) ($mov['TXT_REFERENCIA'] ?? ''),
                        'codEstado'         => $codEstado,
                        'codUsuario'        => $usuarioId,
                        'codDocCtableRef'   => $codDocRef,
                        'codOrdenRef'       => (string) ($mov['COD_ORDEN_REF'] ?? ''),
                        'indProducto'       => $codDocRef !== '' ? 1 : 0,
                        'codProducto'       => (string) ($mov['COD_PRODUCTO'] ?? ''),
                        'txtNombreProducto' => (string) ($mov['TXT_NOMBRE_PRODUCTO'] ?? ''),
                        'codLote'           => (string) ($mov['COD_LOTE'] ?? ''),
                        'nroLineaProducto'  => (string) ($mov['NRO_LINEA_PRODUCTO'] ?? '0'),
                        'codEmprCliRef'     => (string) ($mov['COD_EMPR_CLI_REF'] ?? ''),
                        'txtEmprCliRef'     => (string) ($mov['TXT_EMPR_CLI_REF'] ?? ''),
                        'documentoRef'      => (string) ($mov['DOCUMENTO_REF'] ?? ''),
                    ]);
                }

                $anioAsiento = !empty($fecAsiento) ? date('Y', strtotime($fecAsiento)) : date('Y');
                $this->rd_generar_destinos_compras($anioAsiento, $empresaId, $codAsiento, '', $usuarioId);
                $this->rd_generar_total_asientos($codAsiento, $empresaId);
                $this->rd_calcular_totales_compras($codAsiento);
            } elseif (!empty($codAsiento)) {
                $mensaje .= trim($codAsiento);
            }

            if ($indicador === 'D' && $idoctipo === 'dbo.FE_DOCUMENTO') {
                $opcionEliminar = (string) $request->input('opcion_eliminar', 'extornar');
                $descripcion    = (string) $request->input('descripcionextorno', '');
                $this->rd_gestionar_extorno_fe_documento($idoc, 1, $opcionEliminar, $descripcion);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'status'  => 'success',
                'message' => $mensaje,
                'mensaje' => $mensaje,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error en gestión de asiento contable', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'operacion'  => $operacion,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al procesar el asiento contable.');
        }
    }

    /**
     * Exporta a Excel (.xls) el detalle de un asiento contable individual.
     */
    public function actionAsientoContableExcelXAsiento($cod_asiento)
    {
        set_time_limit(0);

        $empresaId    = Session::get('empresa')->COD_EMPR;
        $listaasiento = Asiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->where('WEB.asientos.COD_ASIENTO', '=', $cod_asiento)
            ->where('WEB.asientos.COD_EMPR', '=', $empresaId)
            ->orderBy('WEB.asientomovimientos.NRO_LINEA', 'asc')
            ->select(
                'WEB.asientomovimientos.*',
                'WEB.asientos.*',
                'WEB.asientomovimientos.TXT_GLOSA as GLOSA',
                'WEB.asientos.TXT_TIPO_REFERENCIA as TXT_TIPO_REFERENCIA_CAB'
            )
            ->get();

        $nombreEmpresa = preg_replace('/[^A-Za-z0-9_-]/', '_', Session::get('empresa')->NOM_EMPR ?? 'EMPRESA');
        $nombreArchivo = 'ASIENTO-CONTABLE-' . $nombreEmpresa . '.xls';

        $html = view('pages.registro_diario.excel', [
            'listaasiento' => $listaasiento,
        ])->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $nombreArchivo . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
